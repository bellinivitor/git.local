<script setup lang="ts">
import Skeleton from './Skeleton.vue';
import { computed, ref } from 'vue';
import {
    GitPullRequest,
    CircleDot,
    ArrowRight,
    Search,
    CircleCheck,
} from '@lucide/vue';
import {
    ago,
    matches,
    queueBusy,
    profile,
    queueError,
    limited,
    readQueue,
} from '../branch';
import type { Task } from '../branch';
import Avatar from './Avatar.vue';
import Status from './Status.vue';
const props = defineProps<{
    items: Task[];
    short?: boolean;
    issue?: boolean;
    repository?: boolean;
    loading?: boolean;
}>();
defineEmits<{ open: [Task] }>();
const pending = computed(() =>
    props.repository ? props.loading : queueBusy.value || !profile.value,
);
const selected = ref(props.short && !props.issue ? 'review' : 'all'),
    q = ref('');
const lists = computed(() => {
    const first = props.issue ? 'assigned' : 'review',
        second = props.issue ? 'created' : 'mine';
    return [
        {
            id: first,
            label: props.issue ? 'Para mim' : 'Para revisar',
            rows: props.items.filter((t) => t.groups.includes(first)),
        },
        {
            id: second,
            label: props.issue ? 'Criadas por mim' : 'Meus PRs',
            rows: props.items.filter((t) => t.groups.includes(second)),
        },
        {
            id: 'all',
            label: props.issue ? 'Todas' : 'Todos',
            rows: props.items,
        },
    ];
});
const rows = computed(() => {
    const list = (
        props.repository
            ? props.items
            : lists.value.find((l) => l.id === selected.value)!.rows
    ).filter((t) =>
        matches(
            t.title + ' ' + t.repo + ' #' + t.number + ' ' + t.author,
            q.value,
        ),
    );
    return props.short ? list.slice(0, 5) : list;
});
</script>
<template>
    <section class="card">
        <div v-if="short" class="head">
            <div class="flex">
                <h2>{{ issue ? 'Issues' : 'Pull requests' }}</h2>
                <span class="count">{{ pending ? '…' : items.length }}</span>
            </div>
            <a class="link" :href="issue ? '#issues' : '#prs'"
                >Ver {{ issue ? 'todas' : 'todos' }} <ArrowRight :size="15"
            /></a>
        </div>
        <div v-else class="filters" style="padding-top: 18px">
            <label class="search"
                ><Search :size="16" /><input
                    v-model="q"
                    type="search"
                    placeholder="Buscar por título, número, autor ou repositório..."
            /></label>
        </div>
        <div v-if="!repository" class="tabs">
            <button
                v-for="l in lists"
                :key="l.id"
                class="tab"
                :class="{ chosen: selected === l.id }"
                @click="selected = l.id"
            >
                {{ l.label }}
                <span class="count">{{ pending ? '…' : l.rows.length }}</span>
            </button>
        </div>
        <div v-if="!repository && queueError" class="empty">
            {{ queueError
            }}<button class="btn" @click="readQueue()">Tentar novamente</button>
        </div>
        <Skeleton
            v-else-if="pending && (!repository || !items.length)"
            :rows="short ? 2 : 5"
            label="Carregando pendências"
        />
        <template v-else>
            <div
                v-for="t in rows"
                :key="t.repo + t.number"
                class="row pr actionable"
            >
                <button
                    class="rowmain"
                    :title="t.title"
                    @click="$emit('open', t)"
                >
                    <component
                        :is="
                            t.state === 'closed'
                                ? CircleCheck
                                : issue
                                  ? CircleDot
                                  : GitPullRequest
                        "
                        :size="18"
                        :class="t.state === 'closed' ? 'purple' : 'green'"
                    />
                    <div class="grow">
                        <div class="itemname">
                            <span class="cut">{{ t.title }}</span>
                        </div>
                        <div class="meta">
                            <span class="cut"
                                >{{ t.repo.split('/')[1] }} #{{
                                    t.number
                                }}</span
                            ><i class="sep" />{{ ago(t.updated)
                            }}<template v-if="!short"
                                ><i class="sep" /><span class="cut">{{
                                    t.author
                                }}</span></template
                            >
                        </div>
                    </div></button
                ><Status v-if="t.ci" :state="t.ci" /><Avatar
                    :name="t.author"
                    :size="28"
                />
            </div>
            <Skeleton v-if="pending" :rows="2" />
            <div v-else-if="!rows.length" class="empty">
                {{
                    selected === 'review'
                        ? 'Nenhuma revisão pendente.'
                        : 'Nenhum item nesta lista.'
                }}<button
                    v-if="short && items.length"
                    class="btn"
                    @click="selected = 'all'"
                >
                    Ver todos
                </button>
            </div>
            <div v-if="limited && !short && !repository" class="panel info">
                Até 50 itens recentes por filtro pessoal. Abra o repositório
                para ver a lista completa.
            </div>
        </template>
    </section>
</template>
