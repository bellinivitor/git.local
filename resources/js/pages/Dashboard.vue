<script setup lang="ts">
import {
    computed,
    ref,
    onMounted,
    onBeforeUnmount,
    watch,
    nextTick,
} from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    LayoutDashboard,
    BookMarked,
    GitPullRequest,
    CircleDot,
    CirclePlay,
    Package,
    Star,
    Building2,
    Plus,
    ChevronDown,
    ChevronRight,
    Menu,
    PanelLeft,
    KeyRound,
    Keyboard,
    Settings,
    ShieldCheck,
    Search,
    Command,
    Bell,
    RefreshCw,
    ArrowRight,
    Terminal,
    ArrowUpRight,
    Check,
} from '@lucide/vue';
import {
    profile,
    refresh,
    verify,
    preference,
    accounts,
    repos,
    nameOf,
    tasks,
    matches,
    gh,
    busy,
    queueBusy,
    queueError,
    profileBusy,
    failure,
    toast,
    byName,
} from '../branch';
import type { Task } from '../branch';
import { sectionArt } from '../lib/artwork';
import TokenTemplates from '../components/TokenTemplates.vue';
import { tokenSettings } from '../lib/tokenTemplates';
import Packages from '../components/Packages.vue';
import ConnectionHelp from '../components/ConnectionHelp.vue';
import Skeleton from '../components/Skeleton.vue';
import Overview from '../components/Overview.vue';
import Avatar from '../components/Avatar.vue';
import RepoList from '../components/RepoList.vue';
import TaskList from '../components/TaskList.vue';
import TaskDetail from '../components/TaskDetail.vue';
import DialogBox from '../components/DialogBox.vue';
import CreateDialog from '../components/CreateDialog.vue';
import Repository from '../components/Repository.vue';

const nav = [
    ['home', 'Visão geral', LayoutDashboard],
    ['repos', 'Repositórios', BookMarked],
    ['prs', 'Pull requests', GitPullRequest],
    ['issues', 'Issues', CircleDot],
    ['runs', 'Actions', CirclePlay],
    ['packages', 'Packages', Package],
    ['tokens', 'Tokens', KeyRound],
] as const;
const titles: Record<string, string> = {
    ...Object.fromEntries(nav.map(([id, t]) => [id, t])),
    orgs: 'Organizações',
    favorites: 'Favoritos',
};
const hash = ref(location.hash),
    view = computed(() => hash.value.slice(1).split('/')[0] || 'home'),
    name = computed(() =>
        view.value === 'repo'
            ? hash.value.slice(1).split('/').slice(1, 3).join('/')
            : '',
    );
const repoTab = computed(() => hash.value.split('/')[3] || 'code');
const title = computed(() => name.value || titles[view.value] || 'Visão geral');
const owner = ref(''),
    menu = ref(''),
    dialog = ref(''),
    item = ref<Task>(),
    newKind = ref<'pr' | 'issue' | 'repo'>(),
    version = ref(0),
    query = ref(''),
    filter = ref(''),
    alpha = ref(false),
    keyword = ref(''),
    highlight = ref(0);
const mobile = ref(false),
    collapsed = ref(true);
const favoriteRepos = computed(() =>
    repos.value.filter((r) => profile.value?.favorites.includes(r.id)),
);
const scoped = computed(() =>
    repos.value.filter(
        (r) =>
            (!owner.value || owner.value === r.owner.login) &&
            (view.value !== 'favorites' || favoriteRepos.value.includes(r)),
    ),
);
const prs = computed(() =>
    tasks.value.filter(
        (t) =>
            t.kind === 'pr' &&
            (!owner.value || t.repo.startsWith(owner.value + '/')),
    ),
);
const issues = computed(() =>
    tasks.value.filter(
        (t) =>
            t.kind === 'issue' &&
            (!owner.value || t.repo.startsWith(owner.value + '/')),
    ),
);
const alerts = computed(() =>
    tasks.value.filter(
        (t) =>
            t.groups.includes('review') ||
            t.groups.includes('assigned') ||
            t.ci === 'FAILURE',
    ),
);
const unread = computed(() =>
    alerts.value.some(
        (t) =>
            !profile.value?.seen ||
            Date.parse(t.updated) > Date.parse(profile.value.seen),
    ),
);
const counts = computed<Record<string, number | string>>(() => ({
    repos: !profile.value || profileBusy.value ? '…' : scoped.value.length,
    prs: queueBusy.value || !profile.value ? '…' : prs.value.length,
    issues: queueBusy.value || !profile.value ? '…' : issues.value.length,
}));
const results = computed(() => {
    const actions = [
        ...repos.value.map((r) => ({
            text: nameOf(r),
            label: 'Repositório',
            icon: BookMarked,
            run: () => go('repo/' + nameOf(r)),
        })),
        ...(profile.value?.orgs ?? []).map((o) => ({
            text: o,
            label: 'Organização',
            icon: Building2,
            run: () => organization(o),
        })),
        ...tasks.value.map((t) => ({
            text: t.repo + ' #' + t.number + ' ' + t.title,
            label: t.kind === 'pr' ? 'PR' : 'Issue',
            icon: t.kind === 'pr' ? GitPullRequest : CircleDot,
            run: () => open(t),
        })),
        ...nav.map(([id, label, icon]) => ({
            text: label,
            label: 'Página',
            icon,
            run: () => go(id),
        })),
        ...creations.map(([kind, label, icon]) => ({
            text: label,
            label: 'Criar',
            icon,
            run: () => create(kind),
        })),
    ];
    return actions
        .filter((x) => matches(x.text + ' ' + x.label, keyword.value))
        .slice(0, 100);
});
const creations = [
    ['repo', 'Novo repositório', BookMarked],
    ['pr', 'Novo pull request', GitPullRequest],
    ['issue', 'Nova issue', CircleDot],
] as const;
function dismiss() {
    menu.value = '';
    dialog.value = '';
    item.value = undefined;
    mobile.value = false;
    newKind.value = undefined;
}
function toggle(id: string) {
    menu.value = menu.value === id ? '' : id;
}
function modal(id: string) {
    dismiss();
    keyword.value = '';
    highlight.value = 0;
    dialog.value = id;
}
function open(t: Task) {
    dismiss();
    item.value = t;
}
function create(kind: 'pr' | 'issue' | 'repo') {
    dismiss();
    newKind.value = kind;
}
function resetFilters() {
    query.value = '';
    filter.value = '';
    alpha.value = false;
}
function go(id: string, keep = false) {
    if (!keep) resetFilters();
    location.hash = id;
    // A repeated click on the current hash does not fire hashchange.
    navigate();
}
const packageOrg = computed(
    () =>
        profile.value?.orgs.find((o) => o === owner.value) ||
        profile.value?.orgs[0] ||
        '',
);
function organization(o: string) {
    owner.value = o;
    go('repos');
}
function selectOwner(o: string) {
    owner.value = o;
    resetFilters();
    menu.value = '';
}
function goAll(q: string, f: string, a: boolean) {
    query.value = q;
    filter.value = f;
    alpha.value = a;
    go('repos', true);
}
function navigate() {
    hash.value = location.hash;
    if (view.value === 'home') {
        owner.value = '';
        resetFilters();
    }
    dismiss();
    window.scrollTo(0, 0);
}
function side() {
    if (innerWidth <= 960) mobile.value = !mobile.value;
    else collapsed.value = !collapsed.value;
}
function back() {
    if (history.state?.branchPrev) history.back();
    else go('repos');
}
function click(e: MouseEvent) {
    if (!(e.target as HTMLElement).closest('.anchor')) menu.value = '';
}
function keyboard(e: KeyboardEvent) {
    const k = e.key.toLowerCase();
    if (!profile.value) return;
    if (
        dialog.value === 'search' &&
        ['arrowup', 'arrowdown', 'enter'].includes(k)
    ) {
        e.preventDefault();
        if (!results.value.length) return;
        if (k === 'enter') return results.value[highlight.value]?.run();
        highlight.value =
            (highlight.value +
                (k === 'arrowup' ? -1 : 1) +
                results.value.length) %
            results.value.length;
        void nextTick(() =>
            document
                .querySelector('#results .current')
                ?.scrollIntoView({ block: 'nearest' }),
        );
        return;
    }
    if ((e.metaKey || e.ctrlKey) && k === 'k') {
        e.preventDefault();
        if (dialog.value === 'search') dismiss();
        else if (!document.querySelector('dialog[open]')) modal('search');
        return;
    }
    if (
        e.metaKey ||
        e.ctrlKey ||
        e.altKey ||
        document.querySelector('dialog[open]')
    )
        return;
    if (k === 'escape') {
        if (mobile.value || menu.value) dismiss();
        else if (name.value) back();
        return;
    }
    if ((e.target as HTMLElement).matches('input,textarea,select')) return;
    if (k === '/') {
        e.preventDefault();
        const input = document.querySelector<HTMLInputElement>(
            'main input[type=search]',
        );
        if (input) input.focus();
        else modal('search');
    }
    if (k === '?') modal('keys');
    if (Date.now() - lastG < 1000) {
        const page = (
            {
                h: 'home',
                r: 'repos',
                p: 'prs',
                i: 'issues',
                a: 'runs',
            } as Record<string, string>
        )[k];
        if (page) go(page);
        lastG = 0;
    }
    if (k === 'g') lastG = Date.now();
}
let lastG = 0,
    timer = 0;
function onHash(e: HashChangeEvent) {
    if (hash.value !== location.hash) navigate();
    if (name.value && new URL(e.oldURL).pathname === location.pathname)
        history.replaceState({ ...history.state, branchPrev: true }, '');
}
function session() {
    void verify();
}
watch(profile, (p) => {
    if (!p) {
        dismiss();
        owner.value = '';
        hash.value = '';
        resetFilters();
        keyword.value = '';
    }
});
onMounted(() => {
    window.addEventListener('hashchange', onHash);
    window.addEventListener('keydown', keyboard);
    document.addEventListener('click', click);
    window.addEventListener('focus', session);
    window.addEventListener('pageshow', session);
    document.addEventListener('visibilitychange', session);
    timer = window.setInterval(session, 20000);
    void refresh();
});
onBeforeUnmount(() => {
    clearInterval(timer);
    window.removeEventListener('hashchange', onHash);
    window.removeEventListener('keydown', keyboard);
    document.removeEventListener('click', click);
    window.removeEventListener('focus', session);
    window.removeEventListener('pageshow', session);
    document.removeEventListener('visibilitychange', session);
});
</script>
<template>
    <Head :title="title" />
    <div v-if="!profile && failure" class="startup">
        <section class="card panel stack">
            <div class="brand">
                <button>
                    <img src="/favicon.svg" alt="" width="32" />git.local
                </button>
            </div>
            <h2>Conexão com o GitHub</h2>
            <p role="alert">{{ failure }}</p>
            <ConnectionHelp />
            <button class="btn dark" @click="refresh(true)">
                Conectar conta ativa
            </button>
        </section>
    </div>
    <div
        v-else
        class="app-shell"
        :class="{ show: mobile, collapsed, 'on-home': view === 'home' }"
    >
        <div class="mask" @click="side" />
        <aside>
            <div class="brand">
                <button @click="go('home')" aria-label="git.local · Início">
                    <img src="/favicon.svg" width="32" alt="" /><span
                        >git.local</span
                    ></button
                ><button class="icon" title="Alternar menu" @click="side">
                    <PanelLeft :size="18" />
                </button>
            </div>
            <div class="scroll grow">
                <button
                    v-for="[id, label, icon] in nav"
                    :key="id"
                    :title="label"
                    class="nav"
                    :class="{ active: view === id }"
                    @click="go(id)"
                >
                    <component :is="icon" :size="18" /><span>{{ label }}</span
                    ><span v-if="counts[id] !== undefined" class="count">{{
                        counts[id]
                    }}</span>
                </button>
                <button
                    v-if="profile && view === 'home'"
                    class="rail-user"
                    :title="'Minha conta · @' + profile.login"
                    @click="modal('profile')"
                >
                    <Avatar :name="profile.login" :size="40" /><span
                        class="cut"
                        >{{ profile.name }}</span
                    >
                </button>
                <button
                    class="nav rail-only"
                    title="Organizações"
                    :class="{ active: view === 'orgs' }"
                    @click="go('orgs')"
                >
                    <Building2 :size="18" />
                </button>
                <button
                    class="nav rail-only"
                    title="Favoritos"
                    :class="{ active: view === 'favorites' }"
                    @click="go('favorites')"
                >
                    <Star :size="18" />
                </button>
                <div class="sidegroup">
                    <button class="cap" @click="go('orgs')">
                        Organizações <ChevronRight :size="14" />
                    </button>
                    <button
                        v-for="o in profile?.orgs"
                        :key="o"
                        class="nav"
                        :title="o"
                        :class="{ active: owner === o }"
                        @click="organization(o)"
                    >
                        <Avatar :name="o" :size="21" square /><span
                            class="cut"
                            >{{ o }}</span
                        >
                    </button>
                    <Skeleton v-if="!profile" :rows="2" compact />
                    <p v-else-if="!profile.orgs.length" class="info">
                        Sem organizações visíveis
                    </p>
                </div>
                <div class="sidegroup favs">
                    <button class="cap" @click="go('favorites')">
                        Favoritos <ChevronRight :size="14" />
                    </button>
                    <button
                        v-for="r in favoriteRepos"
                        :key="r.id"
                        class="nav"
                        :class="{ active: name === nameOf(r) }"
                        :title="nameOf(r)"
                        @click="go('repo/' + nameOf(r))"
                    >
                        <BookMarked :size="16" /><span class="cut">{{
                            r.name
                        }}</span>
                    </button>
                    <Skeleton v-if="!profile" :rows="2" compact />
                    <p v-else-if="!favoriteRepos.length" class="info small">
                        Use a estrela de um repositório para fixá-lo aqui.
                    </p>
                </div>
            </div>
            <div class="sidefoot">
                <button class="nav" title="Atalhos" @click="modal('keys')">
                    <Keyboard :size="17" /><span>Atalhos</span>
                </button>
                <button
                    class="nav"
                    :disabled="!profile"
                    title="Configurações"
                    @click="modal('settings')"
                >
                    <Settings :size="17" /><span>Configurações</span>
                </button>
                <button
                    v-if="profile"
                    class="connect"
                    title="Conexão com o GitHub"
                    @click="modal('connection')"
                >
                    <ShieldCheck :size="20" class="green" /><span class="grow"
                        ><b>GitHub conectado</b
                        ><small class="cut">@{{ profile.login }}</small></span
                    ><ChevronRight :size="15" /></button
                ><Skeleton v-else compact :rows="1" />
            </div>
        </aside>
        <main>
            <header v-if="view !== 'home'">
                <button
                    class="wordmark"
                    @click="go('home')"
                    aria-label="git.local · Visão geral"
                >
                    git<span>.</span>local
                </button>
                <button class="mobile icon" title="Abrir menu" @click="side">
                    <Menu :size="20" />
                </button>
                <button
                    class="global"
                    :disabled="!profile"
                    @click="modal('search')"
                >
                    <Search :size="17" /><span class="cut grow"
                        >Buscar em tudo...</span
                    ><span class="key"><Command :size="12" /> K</span>
                </button>
                <div class="grow" />
                <button
                    class="icon"
                    :disabled="busy || !profile"
                    title="Atualizar GitHub"
                    @click="
                        version++;
                        refresh(true);
                    "
                >
                    <RefreshCw :class="{ spin: busy }" :size="17" />
                </button>
                <button
                    class="icon bell"
                    :disabled="!profile"
                    :class="{ unread }"
                    title="Notificações"
                    @click="modal('alerts')"
                >
                    <Bell :size="20" /></button
                ><span class="split" />
                <i v-if="!profile" class="placeholder sk-user" />
                <div v-else class="anchor">
                    <button class="person" @click="toggle('profile')">
                        <Avatar :name="profile.login" :size="33" /><span
                            class="cut"
                            >{{ profile.name }}</span
                        ><ChevronDown :size="15" />
                    </button>
                    <div v-if="menu === 'profile'" class="pop">
                        <span class="mlabel">@{{ profile.login }}</span
                        ><button
                            class="menuitem"
                            @click="organization(profile.login)"
                        >
                            Meus repositórios</button
                        ><a
                            class="menuitem"
                            :href="gh(profile.login)"
                            target="_blank"
                            rel="noopener noreferrer"
                            >Perfil no GitHub <ArrowUpRight :size="15" /></a
                        ><button class="menuitem" @click="modal('connection')">
                            Conta ativa
                        </button>
                    </div>
                </div>
            </header>
            <div class="content">
                <Skeleton v-if="name && !profile" class="card" :rows="6" />
                <Repository
                    v-else-if="name && /^[\w.-]+\/[\w.-]+$/.test(name)"
                    :key="name"
                    :name="name"
                    :initial="repoTab"
                    :version="version"
                    @open="open"
                    @create="create"
                    @back="back"
                />
                <template v-else>
                    <div
                        class="title scene"
                        v-if="view !== 'home'"
                        :class="sectionArt[view]"
                    >
                        <h1 class="scene-caption">
                            {{ title
                            }}<span class="title-dot" aria-hidden="true"
                                >.</span
                            >
                        </h1>
                        <a
                            v-if="view === 'tokens'"
                            class="btn"
                            :href="tokenSettings"
                            target="_blank"
                            rel="noopener noreferrer"
                            >Gerenciar tokens <ArrowUpRight :size="16"
                        /></a>
                        <div v-else class="scene-actions flex">
                            <div
                                v-if="view !== 'orgs' && view !== 'packages'"
                                class="anchor"
                            >
                                <button
                                    class="btn"
                                    :disabled="!profile"
                                    title="Filtrar por conta"
                                    @click="toggle('accounts')"
                                >
                                    <Avatar
                                        v-if="owner"
                                        :name="owner"
                                        :size="18"
                                        square
                                    /><Building2 v-else :size="16" /><span
                                        class="desktop cut"
                                        >{{ owner || 'Todas as contas' }}</span
                                    ><span class="mobile cut">{{
                                        owner || 'Contas'
                                    }}</span
                                    ><ChevronDown :size="14" />
                                </button>
                                <div v-if="menu === 'accounts'" class="pop">
                                    <button
                                        class="menuitem"
                                        @click="selectOwner('')"
                                    >
                                        <Building2 :size="17" />Todas as contas
                                        <Check v-if="!owner" :size="15" />
                                    </button>
                                    <button
                                        v-for="o in accounts"
                                        :key="o"
                                        class="menuitem"
                                        @click="selectOwner(o)"
                                    >
                                        <Avatar :name="o" square :size="19" />{{
                                            o
                                        }}<Check
                                            v-if="owner === o"
                                            :size="15"
                                        />
                                    </button>
                                </div>
                            </div>
                            <button
                                v-if="
                                    view === 'repos' &&
                                    profile?.orgs.includes(owner)
                                "
                                class="btn"
                                title="Packages da organização"
                                @click="go('packages')"
                            >
                                <Package :size="16" /><span class="desktop"
                                    >Packages</span
                                >
                            </button>
                            <div class="anchor">
                                <button
                                    class="btn dark"
                                    :disabled="!profile"
                                    @click="toggle('new')"
                                >
                                    <Plus :size="17" />Novo<ChevronDown
                                        :size="14"
                                    />
                                </button>
                                <div v-if="menu === 'new'" class="pop">
                                    <button
                                        v-for="[id, label, icon] in creations"
                                        :key="id"
                                        class="menuitem"
                                        @click="create(id)"
                                    >
                                        <component :is="icon" :size="16" />{{
                                            label
                                        }}
                                    </button>
                                    <button
                                        class="menuitem"
                                        @click="go('tokens')"
                                    >
                                        <KeyRound :size="16" />Novo token
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <template v-if="view === 'home'">
                        <Overview
                            :items="scoped"
                            :prs="prs.length"
                            :issues="issues.length"
                            :owner="owner"
                            :unread="unread"
                            @menu="side"
                            @modal="modal"
                            @go="go"
                            @filter="goAll('', $event, false)"
                            @refresh="
                                version++;
                                refresh(true);
                            "
                        />
                        <div class="columns" id="project-lists">
                            <RepoList :items="scoped" short @all="goAll" />
                            <div class="stack">
                                <TaskList
                                    :items="prs"
                                    short
                                    @open="open"
                                /><TaskList
                                    v-if="
                                        prs.filter((p) =>
                                            p.groups.includes('review'),
                                        ).length < 3
                                    "
                                    :items="issues"
                                    issue
                                    short
                                    @open="open"
                                />
                            </div>
                        </div>
                        <TaskList
                            v-if="
                                prs.filter((p) => p.groups.includes('review'))
                                    .length >= 3
                            "
                            :items="issues"
                            issue
                            short
                            @open="open"
                        />
                    </template>
                    <RepoList
                        v-if="view === 'repos' || view === 'favorites'"
                        v-model:query="query"
                        v-model:filter="filter"
                        v-model:alphabetical="alpha"
                        :items="scoped"
                    />
                    <TaskList
                        v-if="view === 'prs' || view === 'issues'"
                        :key="view"
                        :issue="view === 'issues'"
                        :items="view === 'prs' ? prs : issues"
                        @open="open"
                    />
                    <div v-if="view === 'orgs'" class="orggrid">
                        <button
                            v-for="o in profile?.orgs"
                            :key="o"
                            class="card"
                            @click="organization(o)"
                        >
                            <Avatar :name="o" :size="42" square />
                            <div class="grow">
                                <h2 class="cut">{{ o }}</h2>
                                <div class="meta">
                                    {{
                                        repos.filter((r) => r.owner.login === o)
                                            .length
                                    }}
                                    repositórios
                                </div>
                            </div>
                            <ArrowRight :size="17" />
                        </button>
                        <Skeleton v-if="!profile" :rows="2" compact />
                        <p v-else-if="!profile.orgs.length" class="info">
                            Nenhuma organização disponível.
                        </p>
                    </div>
                    <template v-if="view === 'tokens'">
                        <TokenTemplates
                            v-if="profile"
                            :key="profile.login"
                            :login="profile.login"
                            :orgs="profile.orgs"
                            :owner="owner"
                        />
                        <Skeleton v-else class="card" :rows="5" />
                    </template>
                    <template v-if="view === 'packages'">
                        <Skeleton v-if="!profile" class="card" />
                        <template v-else-if="packageOrg">
                            <label class="package-org"
                                >Organização<select
                                    :value="packageOrg"
                                    @change="
                                        selectOwner(
                                            ($event.target as HTMLSelectElement)
                                                .value,
                                        )
                                    "
                                >
                                    <option
                                        v-for="org in profile.orgs"
                                        :key="org"
                                    >
                                        {{ org }}
                                    </option>
                                </select></label
                            >
                            <Packages :org="packageOrg" :version="version" />
                        </template>
                        <div v-else class="card panel stack">
                            Nenhuma organização visível para esta conta.<button
                                class="btn"
                                @click="modal('connection')"
                            >
                                Como conectar o GitHub
                            </button>
                        </div>
                    </template>
                    <section v-if="view === 'runs'" class="card">
                        <div class="head">
                            <h2>Execuções por repositório</h2>
                        </div>
                        <div class="filters">
                            <label class="search"
                                ><Search :size="16" /><input
                                    type="search"
                                    placeholder="Buscar repositório..."
                                    v-model="query"
                            /></label>
                        </div>
                        <Skeleton v-if="!profile || profileBusy" /><template
                            v-else
                            ><button
                                v-for="r in scoped.filter((x) =>
                                    matches(nameOf(x), query),
                                )"
                                :key="r.id"
                                class="row liveRow"
                                @click="go('repo/' + nameOf(r) + '/runs')"
                            >
                                <Avatar
                                    :name="r.owner.login"
                                    :size="24"
                                    square
                                /><span class="cut grow">{{ nameOf(r) }}</span
                                ><ChevronRight :size="16" />
                            </button>
                        </template>
                    </section>
                </template>
            </div>
        </main>
        <DialogBox
            v-if="dialog === 'accounts'"
            title="Filtrar por conta"
            @close="dismiss"
        >
            <button
                class="menuitem"
                @click="
                    selectOwner('');
                    dismiss();
                "
            >
                <Building2 :size="18" />Todas as contas<Check
                    v-if="!owner"
                    :size="16"
                />
            </button>
            <button
                v-for="account in accounts"
                :key="account"
                class="menuitem"
                @click="
                    selectOwner(account);
                    dismiss();
                "
            >
                <Avatar :name="account" :size="24" square />{{ account
                }}<Check v-if="owner === account" :size="16" />
            </button>
        </DialogBox>
        <DialogBox v-if="dialog === 'create'" title="Novo" @close="dismiss">
            <button
                v-for="[id, label, icon] in creations"
                :key="id"
                class="menuitem"
                @click="create(id)"
            >
                <component :is="icon" :size="18" />{{ label }}
            </button>
            <button class="menuitem" @click="go('tokens')">
                <KeyRound :size="18" />Novo token
            </button>
        </DialogBox>
        <DialogBox
            v-if="dialog === 'profile' && profile"
            :title="profile.name"
            @close="dismiss"
        >
            <button class="menuitem" @click="organization(profile.login)">
                <Avatar :name="profile.login" :size="24" />Meus repositórios
            </button>
            <a
                class="menuitem"
                :href="gh(profile.login)"
                target="_blank"
                rel="noopener noreferrer"
                ><ArrowUpRight :size="18" />Perfil no GitHub</a
            >
            <button class="menuitem" @click="modal('connection')">
                <Terminal :size="18" />Conta ativa
            </button>
        </DialogBox>
        <DialogBox
            v-if="dialog === 'search'"
            title="Busca rápida"
            @close="dismiss"
        >
            <label class="search"
                ><Search :size="17" /><input
                    v-model="keyword"
                    autofocus
                    @input="highlight = 0"
                    placeholder="Repositório, organização, PR, issue ou ação"
            /></label>
            <div id="results">
                <button
                    v-for="(r, i) in results"
                    :key="i"
                    class="menuitem"
                    :class="{ current: highlight === i }"
                    @click="r.run"
                >
                    <component :is="r.icon" :size="16" /><span
                        class="cut grow"
                        >{{ r.text }}</span
                    ><small>{{ r.label }}</small>
                </button>
                <p v-if="!results.length" class="empty">Nenhum resultado.</p>
            </div>
            <div class="info">
                Use as setas para navegar e Enter para abrir.
            </div>
        </DialogBox>
        <DialogBox
            v-if="dialog === 'alerts'"
            title="Notificações"
            @close="dismiss"
            ><p class="info">
                Revisões solicitadas, issues atribuídas e PRs com falhas.
            </p>
            <Skeleton v-if="queueBusy" compact /><button
                v-for="t in alerts"
                :key="t.repo + t.number"
                class="menuitem"
                @click="open(t)"
            >
                <span class="grow"
                    >{{ t.title
                    }}<small class="cut"
                        >{{ t.repo }} #{{ t.number }}</small
                    ></span
                ><ChevronRight :size="15" />
            </button>
            <p v-if="!queueBusy && !alerts.length">
                {{ queueError || 'Tudo em dia.' }}
            </p>
            <button
                v-if="unread"
                class="btn"
                @click="
                    preference('seen', true);
                    dismiss();
                "
            >
                Marcar como lidas no git.local
            </button></DialogBox
        >
        <DialogBox
            v-if="dialog === 'connection' && profile"
            title="Conta ativa"
            @close="dismiss"
            ><p class="flex">
                <Avatar :name="profile.login" />@{{ profile.login }} ·
                github.com
            </p>
            <ConnectionHelp />
            <button class="btn" @click="go('tokens')">
                <KeyRound :size="16" />Criar token de acesso
            </button>
            <button
                class="btn"
                @click="
                    dismiss();
                    session();
                "
            >
                <Terminal :size="16" />Verificar sessão
            </button></DialogBox
        >
        <DialogBox
            v-if="dialog === 'settings' && profile"
            title="Configurações"
            @close="dismiss"
            ><button
                class="btn"
                @click="preference('activity', !profile.activity)"
            >
                {{ profile.activity ? 'Ocultar' : 'Exibir' }} mapa de
                contribuições</button
            ><button class="btn" @click="modal('connection')">
                Integração com GitHub</button
            ><button class="btn" @click="go('tokens')">Tokens de acesso</button
            ><button class="btn" @click="modal('keys')">
                Atalhos de teclado
            </button>
            <p class="info">
                Links, favoritos e preferências ficam neste computador,
                separados por conta.
            </p></DialogBox
        >
        <DialogBox
            v-if="dialog === 'keys'"
            title="Atalhos de teclado"
            @close="dismiss"
            ><div
                v-for="(key, label) in {
                    'Busca rápida': '⌘ K / Ctrl K',
                    'Focar busca': '/',
                    'Visão geral': 'G H',
                    Repositórios: 'G R',
                    'Pull requests': 'G P',
                    Issues: 'G I',
                    Actions: 'G A',
                    'Fechar ou voltar': 'Esc',
                }"
                :key="label"
                class="between"
            >
                {{ label }}<kbd>{{ key }}</kbd>
            </div></DialogBox
        >
        <TaskDetail
            v-if="item"
            :item="item"
            @close="dismiss"
            @updated="
                dismiss();
                version++;
            "
        />
        <CreateDialog
            v-if="newKind"
            :kind="newKind"
            :owner="byName(name)?.owner.login || owner"
            :current="name"
            @close="dismiss"
            @created="open"
        />
        <div v-if="toast" id="toast" style="display: block" role="status">
            {{ toast }}
        </div>
    </div>
</template>
<style src="../../css/aurora.css"></style>
<style src="../../css/overview.css"></style>
<style src="../../css/scenes.css"></style>
