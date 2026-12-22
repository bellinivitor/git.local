<?php

namespace App\Http\Controllers;

use App\GitHub\Dashboard;
use App\GitHub\GitHub;
use App\GitHub\GitHubError;
use App\GitHub\PanelCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class BranchController
{
    public function __construct(private readonly PanelCache $cache) {}

    public function __invoke(Request $request, string $operation, GitHub $gh, Dashboard $dashboard): JsonResponse
    {
        $writing = ! $request->isMethodSafe();
        $stamp = $request->header('X-Branch-Session');
        if ($operation === 'connect') {
            return response()->json(['stamp' => $gh->stamp]);
        }
        $gh->verify($stamp);
        $fresh = $request->boolean('fresh');
        $data = match ($operation) {
            'dashboard' => $dashboard->profile($gh, $fresh),
            'session' => ['active' => true],
            'queue' => $dashboard->queue($gh, $fresh),
            'packages' => $this->packages($request, $gh, $fresh),
            'links' => $this->links($request, $gh),
            'preference' => $this->preference($request, $gh),
            default => $this->repository($request, $gh, $operation, $writing),
        };
        if (! $writing && $operation !== 'session') {
            $gh->verify($gh->stamp, true);
        }

        return response()->json($data);
    }

    /** @return array<mixed> */
    private function packages(Request $request, GitHub $gh, bool $fresh): array
    {
        $data = $request->validate([
            'org' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D'],
            'type' => ['required', Rule::in(['container', 'npm', 'maven', 'rubygems', 'nuget', 'docker'])],
            'page' => ['required', 'integer', 'between:1,10000'],
        ]);
        $section = 'packages:'.hash('sha256', implode(':', $data));

        return $this->cache->read($gh, $section, 300, $fresh, function () use ($data, $gh) {
            $packages = $gh->call('orgs/'.$data['org'].'/packages', 'GET', [
                'package_type' => $data['type'], 'page' => $data['page'], 'per_page' => 50,
            ]);

            return array_map(fn ($item) => [
                'id' => $item['id'], 'name' => $item['name'], 'visibility' => $item['visibility'],
                'updated' => $item['updated_at'], 'url' => $item['html_url'],
                'repo' => $item['repository']['full_name'] ?? null,
            ], $packages);
        });
    }

    /** @return array<string,bool> */
    private function links(Request $request, GitHub $gh): array
    {
        $data = $request->validate([
            'repo' => ['required', 'string', 'max:128'],
            'links' => ['present', 'array', 'list', 'max:12'],
            'links.*' => ['array:label,url'],
            'links.*.label' => ['required', 'string', 'max:60'],
            'links.*.url' => ['required', 'string', 'max:2048', 'url:http,https', 'distinct:strict',
                function (string $attribute, mixed $url, \Closure $fail) {
                    if (! is_string($url) || parse_url($url, PHP_URL_USER) !== null || str_contains($url, chr(92))) {
                        $fail('Use um endereço HTTP ou HTTPS sem credenciais.');
                    }
                }],
        ], ['links.*.url.url' => 'Informe uma URL completa com http:// ou https://.',
            'links.*.url.distinct' => 'Cada endereço deve aparecer apenas uma vez.']);
        $key = ['github_id' => $gh->viewer()['id'], 'repository_id' => $data['repo']];
        $gh->verify($gh->stamp, true);
        if ($data['links'] === []) {
            DB::table('repository_links')->where($key)->delete();
        } else {
            DB::table('repository_links')->upsert([$key + ['links' => json_encode($data['links'], JSON_THROW_ON_ERROR)]], array_keys($key), ['links']);
        }

        return ['ok' => true];
    }

    /** @return array<string, bool> */
    private function preference(Request $request, GitHub $gh): array
    {
        $data = $request->validate([
            'key' => ['required', Rule::in(['activity', 'favorite', 'seen'])],
            'enabled' => 'required|boolean', 'repo' => 'required_if:key,favorite|string|max:128',
        ]);
        $user = ['github_id' => $gh->viewer()['id']];
        $gh->verify($gh->stamp, true);
        if ($data['key'] === 'favorite') {
            $key = $user + ['repository_id' => $data['repo']];
            if ($data['enabled']) {
                DB::table('github_favorites')->insertOrIgnore($key);
            } else {
                DB::table('github_favorites')->where($key)->delete();
            }
        } else {
            $fields = $data['key'] === 'seen' ? ['seen_at' => now()] : ['show_activity' => $data['enabled']];
            DB::table('github_preferences')->upsert([$user + $fields], ['github_id'], array_keys($fields));
        }

        return ['ok' => true];
    }

    /** @return array<mixed> */
    private function repository(Request $request, GitHub $gh, string $op, bool $writing): array
    {
        $data = $request->validate([
            'repo' => ['required', 'string', 'max:250', 'regex:~^[a-zA-Z0-9][a-zA-Z0-9_-]*/(?!\.{1,2}$)[a-zA-Z0-9_.-]+$~D'],
            'number' => 'sometimes|integer|min:1',
            'page' => 'sometimes|integer|between:1,10000',
            'ref' => 'sometimes|nullable|string|max:255',
            'path' => 'sometimes|nullable|string|max:2000',
            'state' => ['sometimes', Rule::in(['open', 'closed'])],
        ]);
        $base = 'repos/'.$data['repo'];
        $number = $data['number'] ?? null;
        if (in_array($op, ['pr', 'issue', 'comments', 'files', 'checks', 'comment', 'approve', 'merge', 'close', 'reopen', 'rerun'], true)) {
            $request->validate(['number' => 'required|integer|min:1']);
        }
        if ($writing) {
            return $this->write($gh, $request, $base, $op, $number);
        }

        $paging = ['page' => $data['page'] ?? 1, 'per_page' => 50];
        $ref = $data['ref'] ?? null;

        return match ($op) {
            'branches' => $gh->call("$base/branches", 'GET', $paging),
            'commits' => $gh->call("$base/commits", 'GET', array_filter($paging + ['sha' => $ref])),
            'runs' => $gh->call("$base/actions/runs", 'GET', $paging)['workflow_runs'],
            'prs' => $gh->call("$base/pulls", 'GET', $paging + ['state' => $data['state'] ?? 'open', 'sort' => 'updated', 'direction' => 'desc']),
            'issues' => $gh->call('search/issues', 'GET', $paging + ['q' => 'repo:'.$data['repo'].' is:issue is:'.($data['state'] ?? 'open').' sort:updated-desc'])['items'],
            'pr' => $gh->call("$base/pulls/$number"),
            'issue' => $gh->call("$base/issues/$number"),
            'comments' => $gh->call("$base/issues/$number/comments", 'GET', $paging),
            'files' => $gh->call("$base/pulls/$number/files", 'GET', $paging),
            'checks' => $gh->call("$base/commits/".$request->validate(['sha' => ['required', 'regex:/^[a-f0-9]{40}$/D']])['sha'].'/check-runs', 'GET', $paging)['check_runs'],
            'contents' => $this->contents($gh, $base, $data['path'] ?? '', $ref),
            default => abort(404),
        };
    }

    /** @return array<mixed> */
    private function contents(GitHub $gh, string $base, string $path, ?string $ref): array
    {
        $parts = explode('/', $path);
        abort_if(array_intersect($parts, ['.', '..']) !== [] || str_contains($path, '\\'), 422);
        $url = $base.'/contents'.($path === '' ? '' : '/'.implode('/', array_map('rawurlencode', $parts)));
        $obj = $gh->call($url, 'GET', $ref !== null ? ['ref' => $ref] : []);
        if (array_is_list($obj)) {
            return ['files' => array_map(fn ($item) => [
                'name' => $item['name'], 'path' => $item['path'], 'type' => $item['type'], 'size' => $item['size'],
            ], $obj)];
        }
        $text = ($obj['encoding'] ?? '') === 'base64' && $obj['size'] < 500000 ? base64_decode($obj['content'], true) : false;

        return ['text' => is_string($text) && mb_check_encoding($text, 'UTF-8') && ! str_contains($text, "\0") ? $text : null];
    }

    /** @return array<mixed> */
    private function write(GitHub $gh, Request $request, string $base, string $op, ?int $number): array
    {
        $input = $request->validate([
            'actor' => 'required|string|max:100',
            'title' => 'sometimes|nullable|string|max:250',
            'body' => 'nullable|string|max:60000',
            'sha' => ['nullable', 'regex:/^[0-9a-f]{40}$/D'],
            'head' => 'nullable|string|max:255',
            'base' => 'nullable|string|max:255',
            'private' => 'sometimes|boolean',
        ]);
        $actor = $gh->viewer()['login'];
        if ($input['actor'] !== $actor) {
            throw new GitHubError('A conta ativa mudou. Recarregue o painel.', 409);
        }
        [$owner,$name] = explode('/', $request->string('repo')->toString());
        if (in_array($op, ['new-issue', 'new-pr'], true)) {
            $request->validate(['title' => 'required|string']);
        }
        if ($op === 'new-pr') {
            $request->validate(['head' => 'required|string', 'base' => 'required|string|different:head']);
        }
        if ($op === 'comment') {
            $request->validate(['body' => 'required|string']);
        }
        if ($op === 'merge' || $op === 'approve') {
            $request->validate(['sha' => 'required']);
            $pr = $gh->call("$base/pulls/$number");
            if ($pr['head']['sha'] !== $input['sha'] || $pr['state'] !== 'open') {
                throw new GitHubError('Este PR mudou. Atualize e confira a nova versão antes de continuar.', 422);
            }
        }
        $body = $input['body'] ?? '';
        $gh->verify($gh->stamp, true);
        $result = match ($op) {
            'new-repo' => $gh->call($owner === $actor ? 'user/repos' : "orgs/$owner/repos", 'POST', [
                'name' => $name, 'description' => $body, 'private' => $input['private'] ?? true, 'auto_init' => true,
            ]),
            'new-issue' => $gh->call("$base/issues", 'POST', ['title' => $input['title'], 'body' => $body]),
            'new-pr' => $gh->call("$base/pulls", 'POST', ['title' => $input['title'], 'body' => $body, 'head' => $input['head'], 'base' => $input['base']]),
            'comment' => $gh->call("$base/issues/$number/comments", 'POST', ['body' => $body]),
            'close','reopen' => $gh->call("$base/issues/$number", 'PATCH', ['state' => $op === 'close' ? 'closed' : 'open']),
            'approve' => $gh->call("$base/pulls/$number/reviews", 'POST', ['event' => 'APPROVE', 'commit_id' => $input['sha']]),
            'merge' => $gh->call("$base/pulls/$number/merge", 'PUT', ['sha' => $input['sha'], 'merge_method' => 'merge']),
            'rerun' => $gh->call("$base/actions/runs/$number/rerun", 'POST'),
            default => abort(404),
        };
        if ($op === 'merge' && ! ($result['merged'] ?? false)) {
            throw new GitHubError('O GitHub não confirmou o merge.', 422);
        }

        $this->cache->invalidate($gh);

        return ['ok' => true, 'number' => $result['number'] ?? null];
    }
}
