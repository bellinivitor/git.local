<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    ArrowDown,
    ArrowUpRight,
    Bell,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CircleDot,
    Command,
    GitPullRequest,
    Menu,
    Plus,
    RefreshCw,
    Search,
    Star,
    Building2,
    LockKeyhole,
    Globe,
    Package,
} from '@lucide/vue';
import {
    busy,
    profile,
    queueBusy,
    queueError,
    nameOf,
    ago,
    saving,
    preference,
} from '../branch';
import type { Repo } from '../branch';
import { repositoryArt } from '../lib/artwork';
import Avatar from './Avatar.vue';
import HeatMap from './HeatMap.vue';
import Skeleton from './Skeleton.vue';

const props = defineProps<{
    items: Repo[];
    owner: string;
    prs: number;
    issues: number;
    unread: boolean;
}>();
const emit = defineEmits<{
    modal: [string];
    refresh: [];
    menu: [];
    go: [string];
    filter: [string];
}>();
const selectedId = ref<string>();
const recent = computed(
    () =>
        props.items.find((repo) => repo.id === selectedId.value) ??
        props.items[0],
);
const starred = computed(() =>
    props.items.filter((repo) => profile.value?.favorites.includes(repo.id)),
);
const languages = computed(() => {
    const distribution = new Map<
        string,
        { name: string; color: string; count: number }
    >();
    for (const repo of props.items) {
        const language = repo.primaryLanguage;
        if (!language) continue;
        const entry = distribution.get(language.name) ?? {
            name: language.name,
            color: language.color || '#9271ed',
            count: 0,
        };
        entry.count++;
        distribution.set(language.name, entry);
    }
    return [...distribution.values()]
        .sort((a, b) => b.count - a.count)
        .slice(0, 5);
});
const privateCount = computed(
    () => props.items.filter((repo) => repo.isPrivate).length,
);
watch(
    () => props.owner,
    () => {
        selectedId.value = undefined;
    },
);
function cycle(step: number) {
    if (!recent.value) return;
    const index = props.items.indexOf(recent.value);
    const count = props.items.length;
    selectedId.value = props.items[(index + step + count) % count].id;
}
const date = computed(() => {
    const iso = Object.keys(profile.value?.days ?? {})
        .sort()
        .at(-1);
    return iso ? new Date(iso + 'T12:00') : new Date();
});
const pending = computed(() => !profile.value || queueBusy.value);
const shortcuts = computed(() => [
    {
        label: 'Pull requests',
        key: 'prs',
        icon: GitPullRequest,
        count: pending.value ? '…' : queueError.value ? '—' : props.prs,
    },
    {
        label: 'Favoritos',
        key: 'favorites',
        icon: Star,
        count: profile.value ? starred.value.length : '…',
    },
    {
        label: 'Issues',
        key: 'issues',
        icon: CircleDot,
        count: pending.value ? '…' : queueError.value ? '—' : props.issues,
    },
]);
function scrollToLists() {
    document.getElementById('project-lists')?.scrollIntoView({
        behavior: matchMedia('(prefers-reduced-motion: reduce)').matches
            ? 'instant'
            : 'smooth',
    });
}
</script>
<template>
    <div class="overview">
        <section class="poster" aria-label="Visão geral">
            <div class="poster-tools">
                <button
                    class="mobile poster-pill"
                    title="Abrir menu"
                    @click="emit('menu')"
                >
                    <Menu :size="18" />
                </button>
                <button
                    class="poster-pill finder"
                    :disabled="!profile"
                    title="Busca rápida"
                    @click="emit('modal', 'search')"
                >
                    <Search :size="17" /><span>Buscar</span
                    ><kbd><Command :size="12" /> K</kbd>
                </button>
            </div>
            <div class="notch">
                <svg
                    class="notch-edge"
                    viewBox="0 0 360 80"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path
                        d="M0 0 H360 C300 0 307 80 233 80 H127 C53 80 60 0 0 0Z"
                        fill="currentColor"
                    />
                </svg>
                <div class="notch-controls">
                    <button
                        :disabled="busy || !profile"
                        title="Atualizar GitHub"
                        @click="emit('refresh')"
                    >
                        <RefreshCw :class="{ spin: busy }" :size="17" />
                    </button>
                    <button
                        class="bell"
                        :class="{ unread }"
                        :disabled="!profile"
                        title="Notificações"
                        @click="emit('modal', 'alerts')"
                    >
                        <Bell :size="18" />
                    </button>
                    <button
                        class="inbox"
                        :disabled="!profile"
                        title="Pull requests"
                        @click="emit('go', 'prs')"
                    >
                        <GitPullRequest :size="16" /><span>{{
                            pending ? '…' : queueError ? '—' : prs
                        }}</span>
                    </button>
                </div>
            </div>
            <button
                class="poster-pill scope"
                :disabled="!profile"
                title="Filtrar por conta"
                @click="emit('modal', 'accounts')"
            >
                <Building2 :size="16" /><span class="cut">{{
                    owner || 'Todas as contas'
                }}</span
                ><ChevronDown :size="15" />
            </button>
            <div class="repo-cutout">
                <div class="overview-repos">
                    <div v-if="profile" class="repo-tags">
                        <button @click="emit('filter', 'private')">
                            <LockKeyhole :size="13" />
                            {{ privateCount }}
                            {{ privateCount === 1 ? 'privado' : 'privados' }}
                        </button>
                        <button @click="emit('filter', 'public')">
                            <Globe :size="13" />
                            {{ items.length - privateCount }}
                            {{
                                items.length - privateCount === 1
                                    ? 'público'
                                    : 'públicos'
                            }}
                        </button>
                    </div>
                    <Skeleton v-else :rows="1" compact />
                    <button
                        class="open-collection"
                        title="Ver todos os repositórios"
                        @click="emit('go', 'repos')"
                    >
                        <ArrowUpRight />
                    </button>
                    <button
                        class="collection-label"
                        @click="emit('go', 'repos')"
                    >
                        Repositórios
                        <strong v-if="profile">{{
                            items.length.toLocaleString('pt-BR')
                        }}</strong>
                        <i v-else class="placeholder" />
                    </button>
                </div>
            </div>
            <button
                class="jump"
                title="Ir para as listas"
                @click="scrollToLists"
            >
                <ArrowDown :size="22" />
            </button>
            <div class="glass-dock">
                <svg
                    class="dock-shape"
                    viewBox="0 0 480 216"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path
                        d="M54 0H420Q480 0 480 60V156Q480 216 420 216H185C89 216 163 117 53 113C-17 111 -18 0 54 0Z"
                        fill="url(#glass-tone)"
                    />
                    <defs>
                        <linearGradient
                            id="glass-tone"
                            x1="0"
                            x2="1"
                            y1="1"
                            y2="0"
                        >
                            <stop stop-color="#fff" stop-opacity=".84" />
                            <stop
                                offset="1"
                                stop-color="#fff"
                                stop-opacity=".96"
                            />
                        </linearGradient>
                    </defs>
                </svg>
                <time class="poster-date">
                    <span>{{
                        date
                            .toLocaleDateString('pt-BR', {
                                month: 'short',
                                year: 'numeric',
                            })
                            .replace(' de ', ' ')
                    }}</span>
                    <b>{{ String(date.getDate()).padStart(2, '0') }}</b>
                </time>
                <h1 class="poster-name" aria-label="git.local — Visão geral">
                    git<span>.</span>local
                </h1>
                <div class="poster-stats">
                    <button
                        v-for="stat in shortcuts"
                        :key="stat.key"
                        :title="stat.label"
                        :aria-label="stat.label + ' · ' + stat.count"
                        @click="emit('go', stat.key)"
                    >
                        <component :is="stat.icon" /><b>{{ stat.count }}</b>
                    </button>
                </div>
                <button
                    title="Novo"
                    aria-label="Novo"
                    class="poster-create"
                    :disabled="!profile"
                    @click="emit('modal', 'create')"
                >
                    <Plus :stroke-width="2.5" />
                </button>
            </div>
        </section>
        <div class="overview-side">
            <HeatMap
                v-if="!owner && (!profile || profile.activity)"
                :days="profile?.days"
            />
            <section v-else class="language-panel">
                <div v-if="owner" class="flex">
                    <Avatar :name="owner" :size="36" square />
                    <b class="cut">{{ owner }}</b>
                    <button
                        class="icon"
                        title="Todas as contas"
                        @click="emit('modal', 'accounts')"
                    >
                        <ChevronDown :size="17" />
                    </button>
                </div>
                <h2>Linguagens</h2>
                <div class="language-rows">
                    <button
                        v-for="language in languages"
                        :key="language.name"
                        @click="emit('filter', language.name)"
                    >
                        <span class="between"
                            >{{ language.name }}
                            <b>{{ language.count }}</b></span
                        >
                        <span class="language-track"
                            ><i
                                :style="{
                                    background: language.color,
                                    width:
                                        (language.count * 100) / items.length +
                                        '%',
                                }"
                        /></span>
                    </button>
                    <p class="info" v-if="!languages.length">
                        Sem linguagem principal nos repositórios desta seleção.
                    </p>
                </div>
                <button
                    v-if="profile?.orgs.includes(owner)"
                    class="btn"
                    @click="emit('go', 'packages')"
                >
                    <Package :size="16" />Packages<ArrowUpRight :size="16" />
                </button>
            </section>
            <section class="recent-panel">
                <div class="between">
                    <h2>Recentes</h2>
                    <div class="flex">
                        <button
                            title="Repositório anterior"
                            :disabled="items.length < 2"
                            @click="cycle(-1)"
                        >
                            <ChevronLeft />
                        </button>
                        <button
                            title="Próximo repositório"
                            :disabled="items.length < 2"
                            @click="cycle(1)"
                        >
                            <ChevronRight />
                        </button>
                    </div>
                </div>
                <div v-if="!profile" class="placeholder loading-recent" />
                <div
                    v-else-if="recent"
                    :key="recent.id"
                    class="recent-cover"
                    :class="repositoryArt(recent.id)"
                >
                    <button
                        class="recent-fav"
                        :class="{ on: starred.includes(recent) }"
                        :disabled="saving"
                        :title="
                            starred.includes(recent)
                                ? 'Remover dos favoritos'
                                : 'Adicionar aos favoritos'
                        "
                        @click="
                            preference(
                                'favorite',
                                !starred.includes(recent),
                                recent.id,
                            )
                        "
                    >
                        <Star :size="17" />
                    </button>
                    <a
                        class="recent-project"
                        :href="'#repo/' + nameOf(recent)"
                        :title="nameOf(recent)"
                    >
                        <Avatar :name="recent.owner.login" :size="28" square />
                        <span class="grow"
                            ><b class="cut">{{ recent.name }}</b
                            ><small class="cut"
                                >{{ recent.owner.login }} ·
                                {{
                                    ago(recent.pushedAt || recent.updatedAt)
                                }}</small
                            ></span
                        >
                        <ArrowUpRight :size="16" />
                    </a>
                </div>
                <p v-else class="info">Nenhum repositório para esta conta.</p>
            </section>
        </div>
    </div>
</template>
