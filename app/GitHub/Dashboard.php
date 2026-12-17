<?php

namespace App\GitHub;

use Illuminate\Support\Facades\DB;

final class Dashboard
{
    private const PROFILE = <<<'GQL'
    query($cursor:String, $first:Boolean!) {
        viewer {
            databaseId login name
            organizations(first:100) @include(if:$first) { nodes {login} pageInfo {endCursor hasNextPage} }
            contributionsCollection @include(if:$first) {
                contributionCalendar { weeks { contributionDays {date contributionCount} } }
            }
            repositories(first:100, after:$cursor, affiliations:[OWNER,COLLABORATOR,ORGANIZATION_MEMBER], orderBy:{field:PUSHED_AT,direction:DESC}) {
                nodes { id name owner {login} isPrivate isArchived description pushedAt updatedAt primaryLanguage {name color} defaultBranchRef {name} }
                pageInfo {endCursor hasNextPage}
            }
        }
    }
    GQL;

    private const QUEUE = <<<'GQL'
    query {
        review: search(type:ISSUE,query:"is:pr is:open review-requested:@me sort:updated-desc",first:50) { ...Pulls }
        mine: search(type:ISSUE,query:"is:pr is:open author:@me sort:updated-desc",first:50) { ...Pulls }
        assigned: search(type:ISSUE,query:"is:issue is:open assignee:@me sort:updated-desc",first:50) { ...Issues }
        created: search(type:ISSUE,query:"is:issue is:open author:@me sort:updated-desc",first:50) { ...Issues }
    }
    fragment Pulls on SearchResultItemConnection {
        issueCount nodes { ... on PullRequest {number title updatedAt repository {nameWithOwner} author {login}
            commits(last:1) {nodes {commit {statusCheckRollup {state}}}}
        } }
    }
    fragment Issues on SearchResultItemConnection {
        issueCount nodes { ... on Issue {number title updatedAt repository {nameWithOwner} author {login}} }
    }
    GQL;

    /** @return array<string,mixed> */
    public function profile(GitHub $gh): array
    {
        $repos = [];
        $cursor = null;
        $viewer = [];
        do {
            $page = $gh->call('graphql', 'POST', [
                'query' => self::PROFILE, 'variables' => ['cursor' => $cursor, 'first' => $cursor === null],
            ])['data']['viewer'];
            $viewer = $viewer ?: $page;
            foreach ($page['repositories']['nodes'] as $repo) {
                if ($repo) {
                    $repos[$repo['id']] = $repo;
                }
            }
            $info = $page['repositories']['pageInfo'];
            $cursor = $info['endCursor'];
        } while ($info['hasNextPage']);

        $orgs = $viewer['organizations'];
        $names = array_column($orgs['nodes'], 'login');
        while ($orgs['pageInfo']['hasNextPage']) {
            $orgs = $gh->call('graphql', 'POST', [
                'query' => 'query($cursor:String!){viewer{organizations(first:100,after:$cursor){nodes{login} pageInfo{endCursor hasNextPage}}}}',
                'variables' => ['cursor' => $orgs['pageInfo']['endCursor']],
            ])['data']['viewer']['organizations'];
            $names = array_merge($names, array_column($orgs['nodes'], 'login'));
        }
        $days = [];
        foreach ($viewer['contributionsCollection']['contributionCalendar']['weeks'] as $week) {
            foreach ($week['contributionDays'] as $day) {
                $days[$day['date']] = $day['contributionCount'];
            }
        }
        $id = $viewer['databaseId'];
        $pref = DB::table('github_preferences')->where('github_id', $id)->first();

        return [
            'stamp' => $gh->stamp, 'login' => $viewer['login'], 'name' => $viewer['name'] ?: $viewer['login'],
            'repos' => array_values($repos), 'orgs' => $names, 'days' => $days,
            'favorites' => DB::table('github_favorites')->where('github_id', $id)->pluck('repository_id'),
            'activity' => (bool) ($pref->show_activity ?? true), 'seen' => $pref->seen_at ?? null,
        ];
    }

    /** @return array<mixed> */
    public function queue(GitHub $gh): array
    {
        return $gh->call('graphql', 'POST', ['query' => self::QUEUE])['data'];
    }
}
