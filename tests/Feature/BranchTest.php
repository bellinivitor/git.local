<?php

use App\GitHub\Cli;
use App\GitHub\GitHubError;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Http::preventStrayRequests();
    $this->cli = new class extends Cli
    {
        public string $value = 'fake-active-session';

        public int $calls = 0;

        public int $changeAt = 0;

        public function credential(): string
        {
            if ($this->value === '') {
                throw new GitHubError('Sessão desconectada.', 401);
            }
            if (++$this->calls === $this->changeAt) {
                $this->value = 'second-session';
            }

            return $this->value;
        }
    };
    app()->instance(Cli::class, $this->cli);
    $this->headersForSession = [
        'Origin' => config('app.url'), 'X-Branch' => 'local',
        'X-Branch-Session' => hash_hmac('sha256', $this->cli->value, config('app.key')),
    ];
});

it('serves the panel with no registration, password or login endpoints', function () {
    $this->withoutVite()->get('/')->assertOk()->assertDontSee('fake-active-session');
    foreach (['/login', '/register', '/forgot-password'] as $route) {
        $this->get($route)->assertNotFound();
    }
});

it('rejects remote and cross site access before consulting gh', function () {
    $this->getJson('/api/dashboard')->assertForbidden();
    $this->getJson('/api/dashboard', ['Origin' => 'https://other.test'] + $this->headersForSession)->assertForbidden();
    $this->getJson('/api/dashboard', ['Sec-Fetch-Site' => 'cross-site'] + $this->headersForSession)->assertForbidden();
    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.3'])->getJson('/api/dashboard', $this->headersForSession)->assertForbidden();
    expect($this->cli->calls)->toBe(0);
});

it('handles logout without falling back to a different identity', function () {
    $this->cli->value = '';
    $this->getJson('/api/session', $this->headersForSession)->assertUnauthorized();
    Http::assertNothingSent();
});

it('rejects a stale tab on read and write', function () {
    $this->cli->value = 'changed';
    $this->getJson('/api/queue', $this->headersForSession)->assertConflict();
    $this->postJson('/api/comment', ['actor' => 'dev', 'repo' => 'org/sample', 'number' => 3, 'body' => 'Review'], $this->headersForSession)->assertConflict();
    Http::assertNothingSent();
});

it('checks the active credential again between verification and publishing', function () {
    $this->cli->changeAt = 2;
    Http::fake(['api.github.com/user' => Http::response(['login' => 'dev'])]);
    $this->postJson('/api/comment', ['actor' => 'dev', 'repo' => 'org/sample', 'number' => 3, 'body' => 'Review'], $this->headersForSession)->assertConflict();
    Http::assertSentCount(1);
});

it('never trusts an actor submitted by the browser', function () {
    Http::fake(['api.github.com/user' => Http::response(['login' => 'dev'])]);
    $this->postJson('/api/new-repo', ['actor' => 'different', 'repo' => 'org/sample'], $this->headersForSession)->assertConflict();
    Http::assertSentCount(1);
});

it('paginates repositories and never returns a credential', function () {
    $profile = ['databaseId' => 7, 'login' => 'dev', 'name' => 'Example', 'organizations' => ['nodes' => [['login' => 'org']], 'pageInfo' => ['hasNextPage' => false]], 'contributionsCollection' => ['contributionCalendar' => ['weeks' => []]]];
    $page = fn ($id, $more) => ['data' => ['viewer' => $profile + ['repositories' => ['nodes' => [['id' => $id]], 'pageInfo' => ['hasNextPage' => $more, 'endCursor' => 'cursor']]]]];
    Http::fake(['api.github.com/graphql' => Http::sequence()->push($page('one', true))->push($page('two', false))]);
    $this->getJson('/api/dashboard', $this->headersForSession)->assertOk()->assertJsonCount(2, 'repos')->assertJsonPath('login', 'dev')->assertDontSee('fake-active-session');
    Http::assertSentCount(2);
});

it('separates favorites and preferences by the authenticated GitHub id', function () {
    Http::fake(['api.github.com/user' => Http::sequence()->push(['id' => 11])->push(['id' => 11])->push(['id' => 22])]);
    foreach ([['key' => 'favorite', 'enabled' => true, 'repo' => 'node1'], ['key' => 'activity', 'enabled' => false]] as $body) {
        $this->postJson('/api/preference', $body, $this->headersForSession)->assertOk();
    }
    $this->cli->value = 'different';
    $this->headersForSession['X-Branch-Session'] = hash_hmac('sha256', 'different', config('app.key'));
    $this->postJson('/api/preference', ['key' => 'favorite', 'enabled' => false, 'repo' => 'node1'], $this->headersForSession)->assertOk();
    expect(DB::table('github_favorites')->where('github_id', 11)->count())->toBe(1);
    $this->assertDatabaseHas('github_preferences', ['github_id' => 11, 'show_activity' => false]);
});

it('prevents traversal and does not expose an arbitrary proxy', function () {
    $this->getJson('/api/contents?repo=org/sample&path=../other', $this->headersForSession)->assertUnprocessable();
    $this->getJson('/api/contents?repo=org/..', $this->headersForSession)->assertUnprocessable();
    $this->getJson('/api/delete', $this->headersForSession)->assertNotFound();
    Http::assertNothingSent();
});

it('rejects changes to a pull request since the reviewed commit', function (string $operation) {
    Http::fake(['api.github.com/user' => Http::response(['login' => 'dev']), 'api.github.com/repos/org/sample/pulls/2' => Http::response(['state' => 'open', 'head' => ['sha' => str_repeat('b', 40)]])]);
    $this->postJson('/api/'.$operation, ['actor' => 'dev', 'repo' => 'org/sample', 'number' => 2, 'sha' => str_repeat('a', 40)], $this->headersForSession)->assertUnprocessable();
    Http::assertSentCount(2);
})->with(['approve', 'merge']);

it('publishes only the supported operation, bound to the pinned credential', function ($operation, $method, $path) {
    $sha = str_repeat('a', 40);
    Http::fake(function (Request $request) use ($sha) {
        if ($request->url() === 'https://api.github.com/user') {
            return Http::response(['login' => 'dev']);
        }
        if ($request->method() === 'GET') {
            return Http::response(['state' => 'open', 'head' => ['sha' => $sha]]);
        }

        return Http::response(['merged' => true, 'number' => 5]);
    });
    $this->postJson('/api/'.$operation, ['actor' => 'dev', 'repo' => 'org/sample', 'number' => 2, 'sha' => $sha, 'title' => 'Title', 'body' => 'Body', 'head' => 'feature', 'base' => 'main'], $this->headersForSession)->assertOk();
    Http::assertSent(fn (Request $req) => $req->method() === $method && $req->url() === 'https://api.github.com/'.$path && $req->hasHeader('Authorization', 'Bearer fake-active-session'));
})->with([
    ['new-repo', 'POST', 'orgs/org/repos'], ['new-pr', 'POST', 'repos/org/sample/pulls'], ['new-issue', 'POST', 'repos/org/sample/issues'],
    ['close', 'PATCH', 'repos/org/sample/issues/2'], ['reopen', 'PATCH', 'repos/org/sample/issues/2'], ['rerun', 'POST', 'repos/org/sample/actions/runs/2/rerun'],
    ['comment', 'POST', 'repos/org/sample/issues/2/comments'], ['approve', 'POST', 'repos/org/sample/pulls/2/reviews'], ['merge', 'PUT', 'repos/org/sample/pulls/2/merge'],
]);

it('returns only an opaque session stamp on connect', function () {
    $this->getJson('/api/connect', ['X-Branch' => 'local'])->assertExactJson(['stamp' => $this->headersForSession['X-Branch-Session']])->assertDontSee('fake-active-session');
});

it('discards in-flight data when gh switches during a response', function () {
    $this->cli->changeAt = 2;
    Http::fake(['api.github.com/graphql' => Http::response(['data' => ['private-data']])]);
    $this->getJson('/api/queue', $this->headersForSession)->assertConflict()->assertDontSee('private-data');
});

it('ignores inherited CI tokens and selects the active account on github.com', function () {
    if (PHP_OS_FAMILY === 'Windows') {
        $this->markTestSkipped();
    }
    $fake = tempnam(sys_get_temp_dir(), 'branch-gh');
    file_put_contents($fake, <<<'SH'
    #!/bin/sh
    test -z "$GH_TOKEN" && test -z "$GITHUB_TOKEN" && test "$*" = "auth token --hostname github.com" && printf '%s' fake-cli-session
    SH);
    chmod($fake, 0700);
    $oldGh = getenv('GH_TOKEN');
    $oldGithub = getenv('GITHUB_TOKEN');
    try {
        putenv('GH_TOKEN=unexpected-gh');
        putenv('GITHUB_TOKEN=unexpected-github');
        config(['branch.gh' => $fake]);
        expect((new Cli)->credential())->toBe('fake-cli-session');
    } finally {
        putenv($oldGh === false ? 'GH_TOKEN' : 'GH_TOKEN='.$oldGh);
        putenv($oldGithub === false ? 'GITHUB_TOKEN' : 'GITHUB_TOKEN='.$oldGithub);
        unlink($fake);
    }
});

it('isolates queue cache entries, expires them, and honors manual refresh', function () {
    $items = Http::sequence();
    foreach (['first', 'fresh', 'expired', 'other'] as $title) {
        $items->push(['data' => ['title' => $title]]);
    }
    Http::fake(['api.github.com/graphql' => $items]);
    $read = fn ($suffix = '') => $this->getJson('/api/queue'.$suffix, $this->headersForSession)->assertOk();
    $read()->assertJsonPath('title', 'first');
    $read()->assertJsonPath('title', 'first');
    $read('?fresh=true')->assertJsonPath('title', 'fresh');
    $read()->assertJsonPath('title', 'fresh');
    $this->travel(61)->seconds();
    $read()->assertJsonPath('title', 'expired');
    $this->cli->value = 'other';
    $this->headersForSession['X-Branch-Session'] = hash_hmac('sha256', 'other', config('app.key'));
    $read()->assertJsonPath('title', 'other');
    Http::assertSentCount(4);
});

it('rechecks the gh identity before returning cached data', function () {
    Http::fake(['api.github.com/graphql' => Http::response(['data' => ['first-account']])]);
    $this->getJson('/api/queue', $this->headersForSession)->assertOk();
    $this->cli->changeAt = $this->cli->calls + 2;
    $this->getJson('/api/queue', $this->headersForSession)->assertConflict()->assertDontSee('first-account');
    Http::assertSentCount(1);
});

it('refreshes the queue after a write and never caches errors', function () {
    Http::fake([
        'api.github.com/graphql' => Http::sequence()->push([], 403)->push(['data' => ['before']])->push(['data' => ['after']]),
        'api.github.com/user' => Http::response(['login' => 'dev']),
        'api.github.com/repos/org/sample/issues/2/comments' => Http::response([]),
    ]);
    $this->getJson('/api/queue', $this->headersForSession)->assertUnprocessable();
    $this->getJson('/api/queue', $this->headersForSession)->assertExactJson(['before']);
    $this->postJson('/api/comment', ['repo' => 'org/sample', 'number' => 2, 'actor' => 'dev', 'body' => 'Hello'], $this->headersForSession)->assertOk();
    $this->getJson('/api/queue', $this->headersForSession)->assertExactJson(['after']);
});

it('reads local links separately from the cached profile and scopes them by account', function () {
    $page = fn ($id) => ['data' => ['viewer' => ['databaseId' => $id, 'name' => null, 'login' => 'test', 'organizations' => ['nodes' => [], 'pageInfo' => ['hasNextPage' => false]], 'contributionsCollection' => ['contributionCalendar' => ['weeks' => []]], 'repositories' => ['nodes' => [['id' => 'repo1']], 'pageInfo' => ['hasNextPage' => false, 'endCursor' => null]]]]];
    Http::fake(['api.github.com/graphql' => Http::sequence()->push($page(7))->push($page(8)),
        'api.github.com/user' => Http::response(['id' => 7])]);
    $list = fn () => $this->getJson('/api/dashboard', $this->headersForSession)->assertOk();
    $save = fn ($links) => $this->postJson('/api/links', ['repo' => 'repo1', 'links' => $links], $this->headersForSession)->assertOk();
    $list()->assertJsonPath('repos.0.links', []);
    $links = [['label' => 'Campanha', 'url' => 'https://example.org/a?x=3'], ['label' => 'Local', 'url' => 'http://localhost:8888']];
    $save($links);
    $list()->assertJsonPath('repos.0.links', $links);
    $save([$links[0]]);
    $list()->assertJsonCount(1, 'repos.0.links');
    $this->cli->value = 'other';
    $this->headersForSession['X-Branch-Session'] = hash_hmac('sha256', 'other', config('app.key'));
    $list()->assertJsonPath('repos.0.links', []);
    $this->cli->value = 'fake-active-session';
    $this->headersForSession['X-Branch-Session'] = hash_hmac('sha256', $this->cli->value, config('app.key'));
    $save([]);
    $this->assertDatabaseCount('repository_links', 0);
    Http::assertSentCount(5);
});

it('rejects invalid or credential-bearing link URLs before accessing GitHub', function ($url) {
    $this->postJson('/api/links', ['repo' => 'repo1', 'links' => [['label' => 'Test', 'url' => $url]]], $this->headersForSession)->assertUnprocessable();
    Http::assertNothingSent();
})->with(['javascript:alert(1)', 'data:text/plain,hello', 'https://secret@example.org', '//example.org', 'file:///tmp/file']);

it('validates organization and registry and caches packages by page and type', function () {
    Http::fake(['api.github.com/orgs/sample/packages*' => Http::response([['id' => 17, 'name' => 'app', 'updated_at' => '2026-12-20', 'html_url' => 'https://github.com/orgs/sample/packages', 'visibility' => 'private', 'repository' => ['full_name' => 'sample/app']]])]);
    $list = fn ($org, $type, $page) => $this->getJson("/api/packages?org=$org&type=$type&page=$page", $this->headersForSession);
    $list('../sample', 'npm', 1)->assertUnprocessable();
    $list('sample', 'unknown', 1)->assertUnprocessable();
    $list('sample', 'container', 1)->assertOk()->assertJsonPath('0.repo', 'sample/app');
    $list('sample', 'container', 1)->assertOk();
    $list('sample', 'npm', 1)->assertOk();
    $list('sample', 'npm', 2)->assertOk();
    Http::assertSentCount(3);
    Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r['package_type'] === 'npm' && $r['page'] == 2);
});
