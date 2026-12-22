<script setup lang="ts">
import Skeleton from './Skeleton.vue';
import { ref, computed, watch } from 'vue';
import { profile, byName, repos, nameOf, request, message } from '../branch';
import type { Task } from '../branch';
import DialogBox from './DialogBox.vue';
import Changes from './Changes.vue';
const props = defineProps<{
    kind: 'repo' | 'pr' | 'issue';
    owner: string;
    current: string;
}>();
const emit = defineEmits<{ close: []; created: [Task] }>();
const org = ref(props.owner || profile.value!.login);
const list = computed(() =>
    repos.value.filter((r) => !r.isArchived).map(nameOf),
);
const repository = ref(
    props.current ||
        list.value.find((n) => n.startsWith(org.value + '/')) ||
        list.value[0] ||
        '',
);
const title = ref(''),
    body = ref(''),
    hidden = ref(true),
    head = ref(''),
    base = ref(''),
    branches = ref<string[]>([]),
    locked = ref(false),
    loadingBranches = ref(false),
    warning = ref('');
const repo = props.kind === 'repo',
    pr = props.kind === 'pr';
const noun = repo ? 'repositório' : pr ? 'pull request' : 'issue';
const data = computed(() => ({
    repo: repo ? org.value + '/' + title.value.trim() : repository.value,
    title: title.value.trim(),
    body: body.value,
    ...(repo ? { private: hidden.value } : {}),
    ...(pr ? { base: base.value, head: head.value } : {}),
}));
const invalid = computed(
    () =>
        !title.value.trim() ||
        (repo
            ? !/^(?!\.{1,2}$)[a-zA-Z0-9._-]+$/.test(title.value)
            : !repository.value) ||
        (pr && (!head.value || !base.value || head.value === base.value)),
);
function done(number?: number) {
    if (repo) {
        location.hash = 'repo/' + data.value.repo;
        emit('close');
        return;
    }
    emit('created', {
        repo: repository.value,
        kind: pr ? 'pr' : 'issue',
        number: number!,
        title: title.value,
        updated: new Date().toISOString(),
        author: profile.value!.login,
        groups: [pr ? 'mine' : 'created'],
    });
}
watch(
    repository,
    async (name) => {
        if (!name || !pr) return;
        head.value = '';
        base.value = byName(name)?.defaultBranchRef?.name || '';
        branches.value = [];
        warning.value = '';
        loadingBranches.value = true;
        try {
            const names = await request<{ name: string }[]>('branches', {
                repo: name,
            });
            if (name === repository.value)
                branches.value = names.map((b) => b.name);
        } catch (e) {
            if (name === repository.value) warning.value = message(e);
        } finally {
            if (name === repository.value) loadingBranches.value = false;
        }
    },
    { immediate: true },
);
</script>
<template>
    <DialogBox
        :title="(kind === 'issue' ? 'Nova ' : 'Novo ') + noun"
        :locked="locked"
        @close="emit('close')"
    >
        <form class="stack" @submit.prevent>
            <label v-if="repo"
                >Conta<select v-model="org">
                    <option
                        v-for="o in [profile!.login, ...profile!.orgs]"
                        :key="o"
                    >
                        {{ o }}
                    </option>
                </select></label
            >
            <label v-else
                >Repositório<select v-model="repository">
                    <option v-for="name in list" :key="name">{{ name }}</option>
                </select></label
            >
            <label
                >{{ repo ? 'Nome do repositório' : 'Título'
                }}<input
                    autofocus
                    v-model="title"
                    :maxlength="repo ? 100 : 250"
                    required
            /></label>
            <label v-if="repo"
                >Visibilidade<select v-model="hidden">
                    <option :value="true">Privado</option>
                    <option :value="false">Público</option>
                </select></label
            >
            <template v-if="pr">
                <Skeleton
                    v-if="loadingBranches"
                    :rows="2"
                    compact
                    label="Carregando branches"
                /><template v-else>
                    <datalist id="branches">
                        <option v-for="b in branches" :key="b" :value="b" />
                    </datalist>
                    <label
                        >Branch de origem<input
                            v-model="head"
                            list="branches"
                            placeholder="feat/minha-alteracao" /></label
                    ><label
                        >Destino<input v-model="base" list="branches"
                    /></label>
                </template>
                <p v-if="warning" class="info">{{ warning }}</p></template
            >
            <label
                >Descrição<textarea
                    v-model="body"
                    :maxlength="repo ? 350 : 60000"
                />
            </label>
            <div class="end">
                <button type="button" class="btn" @click="emit('close')">
                    Cancelar
                </button>
                <Changes
                    :label="'Criar ' + noun"
                    :operation="'new-' + kind"
                    :data="data"
                    :disabled="invalid"
                    @lock="locked = $event"
                    @completed="done"
                />
            </div></form
    ></DialogBox>
</template>
