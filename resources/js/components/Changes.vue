<script setup lang="ts">
import DialogBox from './DialogBox.vue';
import { computed, ref } from 'vue';
import { profile, message, mutate, notify, refresh } from '../branch';
import type { Write } from '../branch';
const props = defineProps<{
    label: string;
    operation: string;
    data: Write;
    disabled?: boolean;
}>();
const emit = defineEmits<{ completed: [number?]; lock: [boolean] }>();
const confirming = ref(false),
    running = ref(false),
    err = ref('');
const target = computed(
    () => props.data.repo + (props.data.number ? ' #' + props.data.number : ''),
);
async function send() {
    if (running.value) return;
    running.value = true;
    err.value = '';
    emit('lock', true);
    try {
        const answer = await mutate(props.operation, props.data);
        notify('Operação confirmada pelo GitHub.');
        emit('completed', answer.number);
        void refresh();
    } catch (e) {
        err.value = message(e);
    } finally {
        running.value = false;
        confirming.value = false;
        emit('lock', false);
    }
}
</script>
<template>
    <button
        type="button"
        class="btn"
        :class="{ dark: !['close', 'reopen', 'rerun'].includes(operation) }"
        :disabled="disabled || running"
        @click="
            confirming = true;
            err = '';
        "
    >
        {{ label }}
    </button>
    <DialogBox
        v-if="confirming"
        :title="label + '?'"
        :locked="running"
        @close="confirming = false"
    >
        <div class="stack">
            <p>
                Esta operação será feita no GitHub como
                <b>@{{ profile?.login }}</b> em <b>{{ target }}</b>.
            </p>
            <p v-if="data.title" class="prose">{{ data.title }}</p>
            <p v-if="operation === 'new-repo'" class="notice">
                {{
                    data.private
                        ? 'Repositório privado'
                        : 'Repositório público, visível para qualquer pessoa'
                }}
            </p>
            <p v-if="operation === 'new-pr'">
                {{ data.head }} → {{ data.base }}
            </p>
            <p v-if="data.sha" class="info">
                Commit revisado · {{ data.sha.slice(0, 10) }}
            </p>
            <div class="end">
                <button
                    type="button"
                    class="btn"
                    :disabled="running"
                    @click="confirming = false"
                >
                    Cancelar</button
                ><button
                    type="button"
                    class="btn dark"
                    :disabled="running"
                    @click="send"
                >
                    {{ running ? 'Enviando…' : 'Confirmar no GitHub' }}
                </button>
            </div>
        </div>
    </DialogBox>
    <div v-if="err" class="notice">{{ err }}</div>
</template>
