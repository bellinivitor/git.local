import { computed, ref } from 'vue';

export type RepoLink = { label: string; url: string };
export type Repo = {
    links: RepoLink[];
    id: string;
    name: string;
    owner: { login: string };
    isPrivate: boolean;
    isArchived: boolean;
    description: string | null;
    pushedAt: string;
    updatedAt: string;
    primaryLanguage?: { name: string; color: string };
    defaultBranchRef?: { name: string };
};
export type Profile = {
    login: string;
    name: string;
    stamp: string;
    repos: Repo[];
    orgs: string[];
    favorites: string[];
    days: Record<string, number>;
    activity: boolean;
    seen: string | null;
};
type Entry = {
    number: number;
    title: string;
    updatedAt: string;
    repository: { nameWithOwner: string };
    author?: { login: string };
    commits?: {
        nodes: { commit: { statusCheckRollup?: { state: string } } }[];
    };
};
type Group = 'review' | 'mine' | 'assigned' | 'created';
type Queue = Record<Group, { issueCount: number; nodes: Entry[] }>;
export type Task = {
    kind: 'pr' | 'issue';
    repo: string;
    number: number;
    title: string;
    updated: string;
    author: string;
    ci?: string;
    groups: Group[];
    state?: string;
};
export type Action = {
    id: number;
    name: string;
    display_title: string;
    head_branch: string;
    updated_at: string;
    conclusion: string | null;
    status: string;
    run_number: number;
    html_url: string;
};
export type Write = {
    repo: string;
    number?: number;
    sha?: string;
    title?: string;
    body?: string;
    private?: boolean;
    head?: string;
    base?: string;
};
export const profile = ref<Profile>(),
    tasks = ref<Task[]>([]),
    queueError = ref(''),
    limited = ref(false),
    busy = ref(false),
    profileBusy = ref(false),
    queueBusy = ref(false),
    failure = ref(''),
    toast = ref(''),
    saving = ref(false);
export const repos = computed(() => profile.value?.repos || []);
export const nameOf = (r: Repo) => r.owner.login + '/' + r.name;
export const byName = (name: string) =>
    repos.value.find((r) => nameOf(r) === name);
export const accounts = computed(() => [
    ...new Set([
        profile.value?.login || '',
        ...(profile.value?.orgs || []),
        ...repos.value.map((r) => r.owner.login),
    ]),
]);
export const matches = (txt: string, q: string) =>
    txt
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .includes(
            q
                .trim()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase(),
        );
export const message = (e: unknown) =>
    e instanceof Error ? e.message : 'Falha inesperada. Tente atualizar.';
export const gh = (path: string) => 'https://github.com/' + path;
export const ago = (d: string) => {
    const t = Math.max(0, Math.floor((Date.now() - Date.parse(d)) / 60000));
    return t < 1
        ? 'agora'
        : t < 60
          ? t + ' min'
          : t < 1440
            ? Math.floor(t / 60) + ' h'
            : t < 43200
              ? Math.floor(t / 1440) + ' d'
              : t < 525600
                ? Math.floor(t / 43200) + (t < 86400 ? ' mês' : ' meses')
                : Math.floor(t / 525600) + (t < 1051200 ? ' ano' : ' anos');
};
let timer = 0,
    epoch = 0;
export function notify(value: string) {
    toast.value = value;
    clearTimeout(timer);
    timer = window.setTimeout(() => (toast.value = ''), 4000);
}
function forget(msg: string) {
    epoch++;
    profile.value = undefined;
    tasks.value = [];
    queueError.value = '';
    limited.value = false;
    profileBusy.value = false;
    queueVersion++;
    toast.value = '';
    busy.value = false;
    queueBusy.value = false;
    failure.value = msg;
    history.replaceState(null, '', location.pathname);
}
export async function request<T>(
    endpoint: string,
    params: Record<string, string | number | boolean | RepoLink[]> = {},
    write = false,
    initialStamp?: string,
): Promise<T> {
    const current = epoch;
    const stamp = initialStamp || profile.value?.stamp;
    if (endpoint !== 'connect' && !stamp) throw Error('Sessão indisponível');
    const qs = write
        ? undefined
        : new URLSearchParams(
              Object.entries(params).map(([k, v]) => [
                  k,
                  Array.isArray(v) ? JSON.stringify(v) : String(v),
              ]),
          );
    let response: Response;
    try {
        response = await fetch(
            '/api/' + endpoint + (qs?.size ? '?' + qs : ''),
            {
                method: write ? 'POST' : 'GET',
                mode: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Branch': 'local',
                    'X-Branch-Session': stamp || '',
                    'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>(
                        'meta[name="csrf-token"]',
                    )!.content,
                },
                body: write ? JSON.stringify(params) : undefined,
                signal: AbortSignal.timeout(50000),
            },
        );
    } catch {
        throw Error(
            'Sem resposta do git.local. Confira a conexão e o servidor local.',
        );
    }
    const data = await response.json().catch(() => null);
    if (current !== epoch) throw Error('Sessão encerrada.');
    if (!response.ok || data === null) {
        const msg =
            response.status === 419
                ? 'Sessão local expirada. Recarregue a página.'
                : data?.message || 'Não foi possível carregar os dados.';
        if ([401, 409, 419].includes(response.status)) forget(msg);
        throw Error(msg);
    }
    return data;
}
let queueVersion = 0;
export async function readQueue(initialStamp?: string, fresh = true) {
    const id = ++queueVersion;
    const current = epoch;
    queueBusy.value = true;
    queueError.value = '';
    try {
        const data = await request<Queue>(
            'queue',
            { fresh },
            false,
            initialStamp,
        );
        if (id !== queueVersion) return;
        const map = new Map<string, Task>();
        limited.value = false;
        for (const key of ['review', 'mine', 'assigned', 'created'] as const) {
            const { issueCount, nodes } = data[key];
            if (issueCount > nodes.length) limited.value = true;
            for (const x of nodes) {
                if (!x?.repository) continue;
                const repo = x.repository.nameWithOwner,
                    id = repo + '#' + x.number;
                if (map.has(id)) {
                    map.get(id)!.groups.push(key);
                    continue;
                }
                map.set(id, {
                    repo,
                    kind: ['review', 'mine'].includes(key) ? 'pr' : 'issue',
                    number: x.number,
                    title: x.title,
                    author: x.author?.login || 'GitHub',
                    updated: x.updatedAt,
                    ci: x.commits?.nodes[0]?.commit.statusCheckRollup?.state,
                    groups: [key],
                });
            }
        }
        tasks.value = [...map.values()].sort(
            (a, b) => Date.parse(b.updated) - Date.parse(a.updated),
        );
    } catch (e) {
        if (epoch === current && id === queueVersion)
            queueError.value = message(e);
    } finally {
        if (current === epoch && id === queueVersion) queueBusy.value = false;
    }
}
let refreshVersion = 0;
export async function refresh(fresh = false) {
    const version = ++refreshVersion;
    profileBusy.value = true;
    const current = epoch;
    failure.value = '';
    busy.value = true;
    try {
        const stamp =
            profile.value?.stamp ||
            (await request<{ stamp: string }>('connect')).stamp;
        const queue = readQueue(stamp, fresh);
        const data = await request<Profile>(
            'dashboard',
            { fresh },
            false,
            stamp,
        );
        if (version !== refreshVersion || epoch !== current) return;
        if (profile.value && profile.value.stamp !== data.stamp) {
            forget('A sessão do gh mudou. Conecte a conta ativa.');
            return;
        }
        profile.value = data;
        profileBusy.value = false;
        await queue;
    } catch (e) {
        if (epoch === current && version === refreshVersion) {
            if (profile.value) notify(message(e));
            else forget(message(e));
        }
    } finally {
        if (current === epoch && version === refreshVersion) {
            busy.value = false;
            profileBusy.value = false;
        }
    }
}
let checking = false;
export async function verify() {
    if (checking || !profile.value || busy.value || document.hidden) return;
    checking = true;
    const current = epoch;
    try {
        await request('session');
    } catch (e) {
        if (current === epoch) forget(message(e));
    } finally {
        checking = false;
    }
}
export async function preference(
    key: 'activity' | 'favorite' | 'seen',
    enabled: boolean,
    repo?: string,
) {
    if (saving.value || !profile.value) return;
    saving.value = true;
    try {
        await request(
            'preference',
            { key, enabled, ...(repo ? { repo } : {}) },
            true,
        );
        const p = profile.value;
        if (key === 'activity') p.activity = enabled;
        if (key === 'seen') p.seen = new Date().toISOString();
        if (repo)
            p.favorites = enabled
                ? [...new Set([...p.favorites, repo])]
                : p.favorites.filter((id) => id !== repo);
    } catch (e) {
        notify(message(e));
    } finally {
        saving.value = false;
    }
}
export function mutate(op: string, payload: Write) {
    return request<{ number?: number }>(
        op,
        { ...payload, actor: profile.value!.login },
        true,
    );
}
