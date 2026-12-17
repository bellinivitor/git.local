<script setup lang="ts">
import { computed } from 'vue';
import { CircleCheck, CircleX, Clock3, CircleMinus } from '@lucide/vue';
const props = defineProps<{ state?: string | null; label?: boolean }>();
const info = computed(() => {
    const s = props.state?.toLowerCase();
    if (s === 'success')
        return { icon: CircleCheck, color: 'green', name: 'Sucesso' };
    if (
        [
            'failure',
            'error',
            'timed_out',
            'action_required',
            'startup_failure',
        ].includes(s || '')
    )
        return { icon: CircleX, color: 'red', name: 'Falhou' };
    if (
        [
            'pending',
            'queued',
            'waiting',
            'in_progress',
            'requested',
            'expected',
        ].includes(s || '')
    )
        return {
            icon: Clock3,
            color: 'gold',
            name: s === 'in_progress' ? 'Em execução' : 'Pendente',
        };
    return {
        icon: CircleMinus,
        color: 'muted',
        name:
            s === 'cancelled'
                ? 'Cancelado'
                : s === 'skipped'
                  ? 'Ignorado'
                  : 'Sem resultado',
    };
});
</script>
<template>
    <span :class="[label ? 'pill' : 'status', info.color]" :title="info.name"
        ><component :is="info.icon" :size="16" />{{
            label ? info.name : ''
        }}</span
    >
</template>
