<script setup lang="ts">
import { onMounted, onBeforeUnmount, ref } from 'vue';
import { X } from '@lucide/vue';
defineProps<{ title: string; wide?: boolean; locked?: boolean }>();
const emit = defineEmits<{ close: [] }>();
const dialog = ref<HTMLDialogElement>();
onMounted(() => {
    dialog.value?.showModal();
    dialog.value?.querySelector<HTMLInputElement>('[autofocus]')?.focus();
});
onBeforeUnmount(() => dialog.value?.close());
</script>
<template>
    <dialog
        ref="dialog"
        :aria-label="title"
        :class="{ wide }"
        @cancel.prevent="!locked && emit('close')"
        @click.self="!locked && emit('close')"
    >
        <div class="dhead between">
            <h2>{{ title }}</h2>
            <button
                class="icon"
                title="Fechar"
                :disabled="locked"
                @click="emit('close')"
            >
                <X :size="19" />
            </button>
        </div>
        <div class="dbody stack"><slot /></div>
    </dialog>
</template>
