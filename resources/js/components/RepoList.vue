<script setup lang="ts">
import Skeleton from './Skeleton.vue';
import { computed, ref } from 'vue';
import {
    ArrowRight,
    LockKeyhole,
    Search,
    SlidersHorizontal,
    Star,
} from '@lucide/vue';
import {
    ago,
    profile,
    profileBusy,
    matches,
    nameOf,
    preference,
    saving,
} from '../branch';
import type { Repo } from '../branch';
import RepoLinks from './RepoLinks.vue';
import Avatar from './Avatar.vue';
const props = defineProps<{ items: Repo[]; short?: boolean }>();
const emit = defineEmits<{ all: [string, string, boolean] }>();
const q = defineModel<string>('query', { default: '' }),
    filter = defineModel<string>('filter', { default: '' }),
    alphabetical = defineModel<boolean>('alphabetical', { default: false });
const show = ref(false);
const favorite = (r: Repo) => profile.value!.favorites.includes(r.id);
const langs = computed(() =>
    [
        ...new Set(
            props.items.map((r) => r.primaryLanguage?.name).filter(Boolean),
        ),
    ].sort(),
);
const rows = computed(() => {
    const list = props.items.filter(
        (r) =>
            matches(
                nameOf(r) + ' ' + (r.primaryLanguage?.name || ''),
                q.value,
            ) &&
            (!filter.value ||
                (
                    {
                        private: r.isPrivate,
                        public: !r.isPrivate,
                        archived: r.isArchived,
                        fav: favorite(r),
                    } as Record<string, boolean>
                )[filter.value] ||
                r.primaryLanguage?.name === filter.value),
    );
    if (alphabetical.value) list.sort((a, b) => a.name.localeCompare(b.name));
    return props.short ? list.slice(0, 5) : list;
});
</script>
<template>
    <section class="card">
        <div v-if="short" class="head">
            <div class="flex">
                <h2>Repositórios</h2>
                <span class="count">{{
                    profileBusy ? '…' : items.length
                }}</span>
            </div>
            <button class="link" @click="emit('all', q, filter, alphabetical)">
                Ver todos <ArrowRight :size="15" />
            </button>
        </div>
        <div v-else style="height: 18px" />
        <div class="filters">
            <label class="search"
                ><Search :size="16" /><input
                    type="search"
                    v-model="q"
                    aria-label="Buscar repositório"
                    placeholder="Buscar repositório..."
            /></label>
            <button
                class="btn filterbtn"
                title="Filtrar e ordenar"
                :class="{ selected: filter || alphabetical || show }"
                @click="show = !show"
            >
                <SlidersHorizontal :size="16" />
            </button>
        </div>
        <div v-if="show || filter || alphabetical" class="filters wrap">
            <select v-model="filter" class="grow" aria-label="Filtrar">
                <option value="">Todos</option>
                <option value="fav">Favoritos</option>
                <option value="private">Privados</option>
                <option value="public">Públicos</option>
                <option value="archived">Arquivados</option>
                <option v-for="l in langs" :key="l">{{ l }}</option>
            </select>
            <button class="btn" @click="alphabetical = !alphabetical">
                {{ alphabetical ? 'Nome A–Z' : 'Recentes' }}
            </button>
        </div>
        <Skeleton
            v-if="profileBusy || !profile"
            :rows="5"
            label="Carregando repositórios"
        />
        <template v-else>
            <div v-for="r in rows" :key="r.id" class="row actionable">
                <a
                    :href="'#repo/' + nameOf(r)"
                    class="rowmain"
                    :title="nameOf(r)"
                    ><Avatar :name="r.owner.login" :size="35" square />
                    <div class="grow">
                        <div class="itemname">
                            <span class="cut">{{ r.name }}</span
                            ><LockKeyhole v-if="r.isPrivate" :size="13" /><small
                                v-if="r.isArchived"
                                >Arquivado</small
                            >
                        </div>
                        <div class="meta">
                            <span class="cut">{{ r.owner.login }}</span
                            ><i class="sep" />
                            <template v-if="r.primaryLanguage"
                                ><span class="lang"
                                    ><i
                                        class="dot"
                                        :style="{
                                            background:
                                                r.primaryLanguage.color ||
                                                '#888',
                                        }"
                                    />{{ r.primaryLanguage.name }}</span
                                ><i class="sep" /></template
                            >{{ ago(r.pushedAt || r.updatedAt) }}
                        </div>
                    </div></a
                >
                <RepoLinks :repo="r" compact />
                <button
                    :disabled="saving"
                    class="icon fav"
                    :class="{ on: favorite(r) }"
                    :title="
                        favorite(r)
                            ? 'Remover dos favoritos'
                            : 'Adicionar aos favoritos'
                    "
                    @click="preference('favorite', !favorite(r), r.id)"
                >
                    <Star :size="17" />
                </button>
            </div>
            <div v-if="!rows.length" class="empty">
                Nenhum repositório encontrado.<button
                    v-if="q || filter"
                    class="btn"
                    @click="
                        q = '';
                        filter = '';
                    "
                >
                    Limpar filtros
                </button>
            </div>
        </template>
    </section>
</template>
