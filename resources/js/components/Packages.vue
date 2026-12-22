<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { ArrowUpRight, Package, Search } from '@lucide/vue';
import { ago, byName, matches, message, request } from '../branch';
import Skeleton from './Skeleton.vue';

const props = defineProps<{ org: string; version: number }>();
type PackageItem = {
    id: number;
    name: string;
    url: string;
    visibility: string;
    updated: string;
    repo: string | null;
};
const registries = {
    container: 'Container (ghcr.io)',
    npm: 'npm',
    maven: 'Maven / Gradle',
    nuget: 'NuGet',
    rubygems: 'RubyGems',
    docker: 'Docker legado',
};
const visibility: Record<string, string> = {
    public: 'Público',
    private: 'Privado',
    internal: 'Interno',
};
const type = ref<keyof typeof registries>('container'),
    q = ref(''),
    items = ref<PackageItem[]>([]),
    busy = ref(false),
    error = ref(''),
    page = ref(1),
    more = ref(false);
const filtered = computed(() =>
    items.value.filter((x) => matches(x.name + ' ' + (x.repo || ''), q.value)),
);
let version = 0;
async function load(append = false, fresh = false) {
    const id = ++version;
    error.value = '';
    busy.value = true;
    if (!append) {
        page.value = 1;
        items.value = [];
        more.value = false;
    }
    try {
        const rows = await request<PackageItem[]>('packages', {
            org: props.org,
            type: type.value,
            page: page.value,
            fresh,
        });
        if (id !== version) return;
        items.value.push(...rows);
        more.value = rows.length === 50;
        page.value++;
    } catch (e) {
        if (id === version) error.value = message(e);
    } finally {
        if (id === version) busy.value = false;
    }
}
watch(
    [() => props.org, type, () => props.version],
    ([, , v], old) => {
        q.value = '';
        void load(false, old?.[2] !== undefined && v !== old[2]);
    },
    { immediate: true },
);
</script>
<template>
    <section class="card packages">
        <div class="head wrap">
            <h2 class="flex"><Package :size="18" />{{ org }}</h2>
            <select v-model="type" aria-label="Registro de pacotes">
                <option
                    v-for="(label, key) in registries"
                    :key="key"
                    :value="key"
                >
                    {{ label }}
                </option>
            </select>
        </div>
        <div class="filters">
            <label class="search"
                ><Search :size="16" /><input
                    type="search"
                    placeholder="Buscar nos pacotes carregados..."
                    v-model="q"
            /></label>
        </div>
        <div class="row" v-for="item in filtered" :key="item.id">
            <div class="grow">
                <a
                    :href="item.url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="itemname"
                    ><span class="cut">{{ item.name }}</span
                    ><ArrowUpRight :size="15"
                /></a>
                <div class="meta">
                    <a
                        class="link"
                        v-if="item.repo && byName(item.repo)"
                        :href="'#repo/' + item.repo"
                        >{{ item.repo }}</a
                    ><span v-else-if="item.repo" class="cut">{{
                        item.repo
                    }}</span>
                    {{ ago(item.updated) }}
                </div>
            </div>
            <span class="pill">{{
                visibility[item.visibility] || item.visibility
            }}</span>
        </div>
        <Skeleton v-if="busy" label="Carregando pacotes" />
        <div v-else-if="error" class="panel stack">
            <p role="alert">{{ error }}</p>
            <p>
                Confira o acesso à organização e a permissão de leitura de
                pacotes no terminal.
            </p>
            <pre>gh auth refresh -h github.com -s read:packages</pre>
            <button class="btn" @click="load(!!items.length, true)">
                Tentar novamente
            </button>
        </div>
        <template v-else>
            <p v-if="!filtered.length" class="empty">
                {{
                    q
                        ? 'Nenhum resultado nesta lista.'
                        : 'Nenhum pacote visível em ' +
                          registries[type] +
                          '. Experimente outro registro.'
                }}
            </p>
            <button v-if="more" class="btn section" @click="load(true)">
                Carregar mais
            </button>
        </template>
    </section>
</template>
