<script setup lang="ts">
import Skeleton from './Skeleton.vue';
import { computed, ref, watch } from 'vue';
import {
    ArrowLeft,
    ArrowUpRight,
    Star,
    Copy,
    Plus,
    Code,
    GitPullRequest,
    CircleDot,
    CirclePlay,
    GitBranch,
    GitCommitHorizontal,
    Folder,
    File,
    ChevronRight,
    BookOpen,
} from '@lucide/vue';
import {
    ago,
    byName,
    request,
    preference,
    profile,
    message,
    notify,
    gh,
    saving,
} from '../branch';
import type { Task, Action } from '../branch';
import RepoLinks from './RepoLinks.vue';
import { repositoryArt } from '../lib/artwork';
import Avatar from './Avatar.vue';
import TaskList from './TaskList.vue';
import Status from './Status.vue';
import DialogBox from './DialogBox.vue';
import Changes from './Changes.vue';
const props = defineProps<{ name: string; initial: string; version: number }>();
const emit = defineEmits<{
    open: [Task];
    create: ['pr' | 'issue'];
    back: [];
}>();
type Content = { name: string; type: string; path: string; size: number };
type Commit = {
    sha: string;
    commit: { message: string; author: { date: string } };
    html_url: string;
};
type Issue = {
    number: number;
    title: string;
    updated_at: string;
    state: string;
    user: { login: string };
};
const tabs = [
    ['code', Code, 'Código'],
    ['prs', GitPullRequest, 'Pull requests'],
    ['issues', CircleDot, 'Issues'],
    ['runs', CirclePlay, 'Actions'],
] as const;
const repo = computed(() => byName(props.name)),
    fav = computed(() =>
        profile.value!.favorites.includes(repo.value?.id || ''),
    );
const tab = ref(props.initial || 'code'),
    branch = ref(repo.value?.defaultBranchRef?.name || ''),
    path = ref(''),
    commits = ref(false),
    state = ref('open');
const branches = ref<string[]>([]),
    branchPage = ref(1),
    hasBranches = ref(true),
    files = ref<Content[]>([]),
    text = ref<string | null>(),
    readme = ref(''),
    loadingReadme = ref(false),
    loadingBranches = ref(false),
    historyList = ref<Commit[]>([]),
    tasks = ref<Task[]>([]),
    runs = ref<Action[]>([]),
    run = ref<Action>(),
    locked = ref(false);
const error = ref(''),
    busy = ref(false),
    page = ref(1),
    more = ref(false);
const currentUrl = computed(() =>
    gh(
        props.name +
            (path.value
                ? '/' +
                  (text.value === undefined ? 'tree' : 'blob') +
                  '/' +
                  encodeURIComponent(branch.value) +
                  '/' +
                  path.value.split('/').map(encodeURIComponent).join('/')
                : ''),
    ),
);
async function copy() {
    const value = gh(props.name + '.git');
    try {
        await navigator.clipboard.writeText(value);
        notify('URL de clonagem copiada');
    } catch {
        window.prompt('URL de clonagem', value);
    }
}
async function getBranches() {
    if (!hasBranches.value || loadingBranches.value) return;
    loadingBranches.value = true;
    const repo = props.name;
    try {
        const data = await request<{ name: string }[]>('branches', {
            repo,
            page: branchPage.value,
        });
        branches.value = [
            ...new Set([
                branch.value,
                ...branches.value,
                ...data.map((b) => b.name),
            ]),
        ].filter(Boolean);
        hasBranches.value = data.length === 50;
        branchPage.value++;
    } catch (e) {
        notify(message(e));
    } finally {
        loadingBranches.value = false;
    }
}
let loadId = 0;
async function load(append = false) {
    const id = ++loadId;
    busy.value = true;
    error.value = '';
    if (!append) {
        page.value = 1;
        more.value = false;
        files.value = [];
        historyList.value = [];
        tasks.value = [];
        runs.value = [];
        text.value = undefined;
        readme.value = '';
        loadingReadme.value = false;
    }
    const params = { repo: props.name, page: page.value };
    try {
        if (tab.value === 'code' && !commits.value) {
            if (!branches.value.length) void getBranches();
            const data = await request<{
                files?: Content[];
                text?: string | null;
            }>('contents', { ...params, path: path.value, ref: branch.value });
            if (id !== loadId) return;
            if (data.files) {
                files.value = data.files.sort(
                    (a, b) =>
                        Number(b.type === 'dir') - Number(a.type === 'dir') ||
                        a.name.localeCompare(b.name),
                );
                const md = data.files.find((f) =>
                    /^readme(\.md)?$/i.test(f.name),
                );
                if (md) {
                    loadingReadme.value = true;
                    void request<{ text?: string }>('contents', {
                        ...params,
                        path: md.path,
                        ref: branch.value,
                    })
                        .then((r) => {
                            if (id === loadId) readme.value = r.text || '';
                        })
                        .catch(() => {})
                        .finally(() => {
                            if (id === loadId) loadingReadme.value = false;
                        });
                }
            } else text.value = data.text;
            return;
        }
        if (tab.value === 'code') {
            const data = await request<Commit[]>('commits', {
                ...params,
                ref: branch.value,
            });
            if (id !== loadId) return;
            historyList.value.push(...data);
            more.value = data.length === 50;
        } else if (tab.value === 'runs') {
            const data = await request<Action[]>('runs', params);
            if (id !== loadId) return;
            runs.value.push(...data);
            more.value = data.length === 50;
        } else {
            const data = await request<Issue[]>(tab.value, {
                ...params,
                state: state.value,
            });
            if (id !== loadId) return;
            tasks.value.push(
                ...data.map((x): Task => ({
                    repo: props.name,
                    number: x.number,
                    title: x.title,
                    state: x.state,
                    updated: x.updated_at,
                    author: x.user?.login || 'GitHub',
                    kind: tab.value === 'prs' ? 'pr' : 'issue',
                    groups: [],
                })),
            );
            more.value = data.length === 50;
        }
        page.value++;
    } catch (e) {
        if (id === loadId) error.value = message(e);
    } finally {
        if (id === loadId) busy.value = false;
    }
}
function choose(id: string) {
    tab.value = id;
    state.value = 'open';
    history.replaceState(history.state, '', '#repo/' + props.name + '/' + id);
}
function changeBranch() {
    path.value = '';
    commits.value = false;
}
watch([tab, branch, path, commits, state, () => props.version], () => load(), {
    immediate: true,
});
</script>
<template>
    <div class="repohead scene" :class="repositoryArt(repo?.id ?? name)">
        <button class="link back" @click="emit('back')">
            <ArrowLeft :size="15" />Voltar
        </button>
        <div class="scene-caption flex">
            <Avatar :name="name.split('/')[0]" :size="44" square />
            <div class="grow">
                <p class="cut">{{ name.split('/')[0] }}</p>
                <h1 class="cut">{{ name.split('/')[1] }}</h1>
            </div>
        </div>
        <div class="scene-actions flex">
            <button
                v-if="repo"
                :disabled="saving"
                class="icon fav"
                :class="{ on: fav }"
                title="Favorito"
                @click="preference('favorite', !fav, repo.id)"
            >
                <Star :size="17" />
            </button>
            <button class="btn" title="Copiar URL de clonagem" @click="copy">
                <Copy :size="16" /><span class="desktop">Clonar</span>
            </button>
            <a
                class="btn"
                :href="currentUrl"
                target="_blank"
                rel="noopener noreferrer"
                title="Abrir no GitHub"
                ><span class="desktop">GitHub</span><ArrowUpRight :size="16"
            /></a>
        </div>
    </div>
    <p v-if="repo?.description" class="info section">{{ repo.description }}</p>
    <RepoLinks v-if="repo" :repo="repo" />
    <div class="tabs repoTabs">
        <button
            v-for="[id, icon, label] in tabs"
            :key="id"
            class="tab"
            :class="{ chosen: tab === id }"
            @click="choose(id)"
        >
            <component :is="icon" :size="16" />{{ label }}
        </button>
    </div>
    <div v-if="tab === 'code'" class="stack">
        <div class="between wrap">
            <div class="flex grow">
                <GitBranch :size="16" /><select
                    v-model="branch"
                    class="branchselect"
                    aria-label="Branch"
                    @change="changeBranch"
                >
                    <option
                        v-for="b in branches.length ? branches : [branch]"
                        :key="b"
                    >
                        {{ b }}
                    </option></select
                ><button
                    v-if="hasBranches && branches.length && !loadingBranches"
                    class="link"
                    @click="getBranches"
                >
                    Mais branches</button
                ><i
                    v-if="loadingBranches"
                    class="placeholder sk-branch"
                    aria-label="Carregando branches"
                />
            </div>
            <button class="btn" @click="commits = !commits">
                <GitCommitHorizontal :size="17" />{{
                    commits ? 'Arquivos' : 'Commits'
                }}
            </button>
        </div>
        <section v-if="commits" class="card tree">
            <a
                v-for="c in historyList"
                :key="c.sha"
                class="row"
                :href="c.html_url"
                target="_blank"
                rel="noopener noreferrer"
                ><code>{{ c.sha.slice(0, 7) }}</code
                ><span class="cut grow">{{
                    c.commit.message.split('\n')[0]
                }}</span
                ><small>{{ ago(c.commit.author.date) }}</small></a
            >
            <Skeleton v-if="busy" compact :rows="5" />
        </section>
        <template v-else>
            <button
                v-if="path"
                class="link"
                @click="path = path.split('/').slice(0, -1).join('/')"
            >
                <ArrowLeft :size="16" /> {{ path }}
            </button>
            <Skeleton
                v-if="busy"
                class="card"
                compact
                :rows="6"
                label="Carregando arquivos"
            />
            <pre v-else-if="text !== undefined">{{
                text ?? 'Sem prévia para este arquivo. Abra no GitHub.'
            }}</pre>
            <section v-else-if="files.length" class="card tree">
                <button
                    v-for="f in files"
                    :key="f.path"
                    class="row full"
                    @click="path = f.path"
                >
                    <Folder
                        v-if="f.type === 'dir'"
                        class="folder"
                        :size="17"
                    /><File v-else :size="17" /><span class="cut grow">{{
                        f.name
                    }}</span
                    ><ChevronRight v-if="f.type === 'dir'" :size="15" /><small
                        v-else
                        >{{ f.size.toLocaleString('pt-BR') }} B</small
                    >
                </button>
            </section>
            <section v-if="readme || loadingReadme" class="card panel stack">
                <h3 class="flex"><BookOpen :size="17" />README</h3>
                <Skeleton compact v-if="loadingReadme" />
                <pre v-else class="prose">{{ readme }}</pre>
            </section>
        </template>
    </div>
    <template v-else-if="tab === 'runs'">
        <section class="card actions">
            <button
                v-for="r in runs"
                :key="r.id"
                class="row full"
                @click="run = r"
            >
                <div class="grow">
                    <div class="itemname">
                        <span class="cut">{{ r.display_title || r.name }}</span>
                    </div>
                    <div class="meta">
                        <span class="cut"
                            >{{ r.name }} #{{ r.run_number }} ·
                            {{ r.head_branch }}</span
                        >
                        · {{ ago(r.updated_at) }}
                    </div>
                </div>
                <Status :state="r.conclusion || r.status" label />
            </button>
            <Skeleton v-if="busy" label="Carregando execuções" />
            <div v-if="!busy && !runs.length && !error" class="empty">
                Nenhuma execução encontrada.
            </div>
        </section>
        <DialogBox
            v-if="run"
            :title="'Actions · #' + run.run_number"
            :locked="locked"
            @close="run = undefined"
            ><h2>{{ run.display_title }}</h2>
            <p>{{ run.name }} · {{ run.head_branch }}</p>
            <Status :state="run.conclusion || run.status" label />
            <a
                class="btn"
                :href="run.html_url"
                target="_blank"
                rel="noopener noreferrer"
                >Ver logs no GitHub <ArrowUpRight :size="15"
            /></a>
            <Changes
                v-if="run.status === 'completed'"
                label="Executar novamente"
                operation="rerun"
                :data="{ repo: name, number: run.id }"
                @lock="locked = $event"
                @completed="
                    run = undefined;
                    load();
                "
            />
        </DialogBox>
    </template>
    <template v-else>
        <div class="between wrap" style="margin-bottom: 16px">
            <select v-model="state" aria-label="Estado">
                <option value="open">Em aberto</option>
                <option value="closed">Encerrados</option></select
            ><button
                v-if="!repo?.isArchived"
                class="btn dark"
                @click="emit('create', tab === 'prs' ? 'pr' : 'issue')"
            >
                <Plus :size="15" />{{
                    tab === 'prs' ? 'Novo pull request' : 'Nova issue'
                }}
            </button>
        </div>
        <TaskList
            v-if="tasks.length || !error"
            :loading="busy"
            :key="tab + state"
            :items="tasks"
            :issue="tab === 'issues'"
            repository
            @open="emit('open', $event)"
        />
    </template>
    <div v-if="error" class="empty">
        {{ error }}<button class="btn" @click="load()">Tentar novamente</button>
    </div>
    <button v-else-if="more && !busy" class="btn section" @click="load(true)">
        Carregar mais
    </button>
</template>
