<script setup lang="ts">
import Skeleton from './Skeleton.vue';
import { ref, computed, onMounted } from 'vue';
import { ArrowUpRight, ArrowRight } from '@lucide/vue';
import { profile, ago, request, gh, message, byName } from '../branch';
import type { Task } from '../branch';
import Avatar from './Avatar.vue';
import DialogBox from './DialogBox.vue';
import Changes from './Changes.vue';
import Status from './Status.vue';
interface Detail {
    body: string;
    state: string;
    merged?: boolean;
    draft?: boolean;
    head?: { sha: string; ref: string };
    base?: { ref: string };
    title: string;
    html_url: string;
    user: { login: string };
    updated_at: string;
}
interface RecordItem {
    filename?: string;
    patch?: string;
    user?: { login: string };
    body?: string;
    name?: string;
    status?: string;
    conclusion?: string;
}
const props = defineProps<{ item: Task }>();
const emit = defineEmits<{ close: []; updated: [] }>();
const item = props.item,
    pr = item.kind === 'pr',
    base = { repo: item.repo, number: item.number };
const detail = ref<Detail>(),
    records = ref<RecordItem[]>([]),
    part = ref('comments'),
    busy = ref(false),
    err = ref(''),
    text = ref(''),
    locked = ref(false),
    page = ref(1),
    more = ref(false);
const open = computed(() => detail.value?.state === 'open'),
    review = computed(() => ({ ...base, sha: detail.value?.head?.sha }));
let version = 0;
async function load(section: string, append = false) {
    const mine = ++version;
    busy.value = true;
    err.value = '';
    part.value = section;
    if (!append) {
        records.value = [];
        page.value = 1;
        more.value = false;
    }
    try {
        if (!detail.value)
            detail.value = await request<Detail>(item.kind, base);
        const result = await request<RecordItem[]>(section, {
            ...base,
            page: page.value,
            ...(section === 'checks' ? { sha: detail.value.head!.sha } : {}),
        });
        if (version !== mine) return;
        records.value.push(...result);
        more.value = result.length === 50;
        page.value++;
    } catch (e) {
        if (version === mine) err.value = message(e);
    } finally {
        if (version === mine) busy.value = false;
    }
}
function updated() {
    emit('updated');
}
onMounted(() => load('comments'));
</script>
<template>
    <DialogBox
        :title="(pr ? 'Pull request' : 'Issue') + ' #' + item.number"
        wide
        :locked="locked"
        @close="emit('close')"
    >
        <div class="between wrap">
            <a
                v-if="byName(item.repo)"
                :href="'#repo/' + item.repo"
                class="link"
                @click="emit('close')"
                >{{ item.repo }}</a
            ><span v-else>{{ item.repo }}</span>
            <a
                :href="
                    gh(
                        item.repo +
                            '/' +
                            (pr ? 'pull' : 'issues') +
                            '/' +
                            item.number,
                    )
                "
                target="_blank"
                rel="noopener noreferrer"
                class="link"
                >GitHub <ArrowUpRight :size="15"
            /></a>
        </div>
        <h2>{{ detail?.title || item.title }}</h2>
        <div v-if="detail" class="wrap small muted flex">
            <Avatar :name="item.author" :size="25" />{{ item.author }} ·
            {{ ago(detail.updated_at)
            }}<span :class="['pill', open ? 'green' : 'purple']">{{
                detail.merged
                    ? 'Merge concluído'
                    : open
                      ? detail.draft
                          ? 'Rascunho'
                          : 'Em aberto'
                      : 'Encerrado'
            }}</span>
            <template v-if="detail.head"
                ><span class="pill cut">{{ detail.head.ref }}</span
                ><ArrowRight :size="14" />{{ detail.base?.ref }}</template
            >
        </div>
        <div v-if="pr && detail" class="tabs">
            <button
                v-for="(label, id) in {
                    comments: 'Conversa',
                    files: 'Arquivos',
                    checks: 'Checks',
                }"
                :key="id"
                class="tab"
                :class="{ chosen: part === id }"
                @click="load(id)"
            >
                {{ label }}
            </button>
        </div>
        <template v-if="part === 'comments' && detail"
            ><p class="prose">
                {{ detail.body || 'Sem descrição.' }}
            </p></template
        >
        <template v-for="(rec, index) in records" :key="index">
            <div v-if="part === 'comments'" class="comment">
                <div class="flex">
                    <Avatar :name="rec.user?.login || 'GitHub'" :size="22" /><b
                        >{{ rec.user?.login }}</b
                    >
                </div>
                <p class="prose">{{ rec.body }}</p>
            </div>
            <div v-else-if="part === 'files'" class="stack">
                <b>{{ rec.filename }}</b>
                <pre
                    class="patch"
                ><span v-for="(line,i) in (rec.patch||'Sem prévia. Abra no GitHub.').split('\n')" :key="i" :class="{add:line.startsWith('+'),del:line.startsWith('-')}">{{line}}</span></pre>
            </div>
            <div v-else class="between">
                {{ rec.name
                }}<Status :state="rec.conclusion || rec.status" label />
            </div>
        </template>
        <Skeleton
            v-if="busy"
            :rows="2"
            :compact="part === 'checks'"
            label="Carregando detalhes"
        />
        <div v-else-if="err" class="notice">
            {{ err
            }}<button class="btn" @click="load(part)">Tentar novamente</button>
        </div>
        <button v-else-if="more" class="btn" @click="load(part, true)">
            Carregar mais
        </button>
        <p v-else-if="part !== 'comments' && !records.length" class="info">
            Nenhum item disponível.
        </p>
        <template v-if="detail">
            <template v-if="part === 'comments'">
                <textarea
                    v-model="text"
                    placeholder="Escreva um comentário..."
                    maxlength="60000" />
                <div class="end">
                    <Changes
                        label="Comentar"
                        :disabled="!text.trim()"
                        operation="comment"
                        :data="{ ...base, body: text }"
                        @lock="locked = $event"
                        @completed="updated"
                    /></div
            ></template>
            <div v-if="!detail.merged" class="end">
                <Changes
                    :operation="open ? 'close' : 'reopen'"
                    :label="
                        open ? (pr ? 'Fechar PR' : 'Fechar issue') : 'Reabrir'
                    "
                    :data="base"
                    @lock="locked = $event"
                    @completed="updated"
                />
                <template v-if="open && pr && !detail.draft && detail.head"
                    ><Changes
                        v-if="detail.user.login !== profile?.login"
                        operation="approve"
                        label="Aprovar"
                        :data="review"
                        @lock="locked = $event"
                        @completed="updated" /><Changes
                        operation="merge"
                        label="Fazer merge"
                        :data="review"
                        @lock="locked = $event"
                        @completed="updated"
                /></template></div
        ></template>
    </DialogBox>
</template>
