<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { ArrowLeft, Search } from '@lucide/vue';
import { matches } from '../branch';
import { catalog, templates } from '../lib/tokenTemplates';
import type { Level, Selection, Preset } from '../lib/tokenTemplates';

const props = defineProps<{ login: string; orgs: string[] }>();
const owner = defineModel<string>('owner', { required: true });
const selection = defineModel<Selection>({ required: true });
defineEmits<{ back: [] }>();
const filter = ref('all');
const query = ref('');
const scope = computed(() =>
    owner.value === props.login ? 'account' : 'organization',
);
const groups = computed(() => [
    ['repository', 'Repositórios'],
    [scope.value, scope.value === 'account' ? 'Conta pessoal' : 'Organização'],
]);
const list = computed(() =>
    groups.value
        .map(([id, label]) => ({
            id,
            label,
            entries: catalog.filter(
                (p) =>
                    p.scope === id &&
                    (filter.value !== 'selected' || selection.value[p.key]) &&
                    matches([p.label, p.github, p.key].join(' '), query.value),
            ),
        }))
        .filter((group) => group.entries.length),
);
const scroller = ref<HTMLElement>();
watch([owner, query, filter], () => scroller.value?.scrollTo(0, 0));
function apply(event: Event) {
    const control = event.target as HTMLSelectElement;
    const id = control.value as Preset;
    selection.value = id ? { ...templates[id].access } : {};
    control.selectedIndex = 0;
    filter.value = 'all';
    query.value = '';
}
function update(key: string, event: Event) {
    const next = { ...selection.value };
    const value = (event.target as HTMLSelectElement).value;
    if (value) next[key] = value as Level;
    else delete next[key];
    selection.value = next;
}
</script>

<template>
    <div class="between wrap">
        <h2>Personalizado</h2>
        <button class="link" @click="$emit('back')">
            <ArrowLeft :size="15" />Modelos
        </button>
    </div>
    <p class="info">
        Escolha apenas o acesso necessário. Trocar de proprietário remove as
        permissões exclusivas da conta ou organização anterior.
    </p>
    <div class="permission-fields">
        <label
            >Proprietário
            <select v-model="owner">
                <option :value="login">@{{ login }}</option>
                <option v-for="org in orgs" :key="org" :value="org">
                    {{ org }}
                </option>
            </select>
        </label>
        <label
            >Preencher com
            <select @change="apply">
                <option value="" disabled selected>Escolher modelo</option>
                <option value="">Limpar seleção</option>
                <option v-for="(item, id) in templates" :key="id" :value="id">
                    {{ item.title }}
                </option>
            </select>
        </label>
    </div>
    <div class="permission-tools flex">
        <label class="search"
            ><Search :size="16" /><input
                v-model="query"
                type="search"
                placeholder="Buscar permissão"
                aria-label="Buscar permissão"
        /></label>
        <button
            class="btn"
            :aria-pressed="filter === 'selected'"
            @click="filter = filter === 'all' ? 'selected' : 'all'"
        >
            Ativas · {{ Object.keys(selection).length }}
        </button>
    </div>
    <div ref="scroller" class="permission-scroll">
        <section v-for="group in list" :key="group.id">
            <h3>{{ group.label }}</h3>
            <label
                v-for="p in group.entries"
                :key="p.key"
                class="permission-row"
            >
                <span
                    >{{ p.label
                    }}<small v-if="p.github !== p.label">{{
                        p.github
                    }}</small></span
                >
                <select
                    v-if="p.key !== 'metadata'"
                    :value="selection[p.key] ?? ''"
                    :name="p.key"
                    :aria-label="p.label"
                    :class="{ granted: selection[p.key] }"
                    @change="update(p.key, $event)"
                >
                    <option value="">Sem acesso</option>
                    <option
                        v-for="level in p.levels"
                        :key="level"
                        :value="level"
                    >
                        {{
                            level === 'admin'
                                ? 'Administração'
                                : level === 'write'
                                  ? 'Leitura e escrita'
                                  : 'Só leitura'
                        }}
                    </option>
                </select>
                <small v-else>Só leitura · automático</small>
            </label>
        </section>
        <p v-if="!list.length" class="info empty">
            {{
                query
                    ? 'Nenhuma permissão encontrada para este proprietário.'
                    : 'Nenhuma permissão extra selecionada.'
            }}
        </p>
    </div>
</template>

<style scoped>
.permission-fields,
.permission-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    align-items: center;
}
.permission-fields,
.permission-tools {
    margin-top: 16px;
}
.permission-fields label,
.permission-row {
    font-size: 13px;
    font-weight: 570;
}
.permission-fields select {
    margin-top: 6px;
}
select {
    font-size: 13px;
    width: 100%;
    min-width: 0;
    padding: 0 10px;
    border: 1px solid var(--line);
    background: var(--fog);
    border-radius: 14px;
    height: 38px;
    color: var(--ink);
}
.permission-tools button {
    padding-inline: 12px;
    height: 36px;
}
.granted,
.permission-tools [aria-pressed='true'] {
    background: #f1ecff;
    border-color: #d8c9ff;
    color: var(--purple);
}
.permission-scroll {
    margin-top: 14px;
    max-height: clamp(295px, 45dvh, 560px);
    overflow: auto;
    scrollbar-width: thin;
    scroll-padding-top: 38px;
}
.permission-row {
    padding: 10px 3px;
    border-bottom: 1px solid var(--line);
    grid-template-columns: minmax(0, 1fr) min(48%, 165px);
    overflow-wrap: anywhere;
}
small {
    display: block;
    font-size: 12px;
    font-weight: 450;
    color: var(--muted);
    margin-top: 2px;
}
h3 {
    font-size: 13px;
    padding: 9px 3px;
    position: sticky;
    top: 0;
    background: white;
    color: var(--purple);
}
@media (max-width: 480px) {
    select {
        font-size: 12px;
        padding: 0 4px;
    }
    .permission-row {
        gap: 5px;
    }
    .permission-tools {
        gap: 4px;
    }
    .permission-tools button {
        padding-inline: 7px;
        font-size: 12px;
    }
    .search input {
        font-size: 12px;
    }
}
</style>
