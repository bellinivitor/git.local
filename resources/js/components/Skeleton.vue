<script setup lang="ts">
withDefaults(
    defineProps<{ rows?: number; compact?: boolean; label?: string }>(),
    {
        rows: 3,
        label: 'Carregando itens',
    },
);
</script>
<template>
    <div class="skeleton" :class="{ compact }" role="status" aria-busy="true">
        <span class="sr-only">{{ label }}</span>
        <div v-for="n in rows" :key="n" class="row" aria-hidden="true">
            <i class="placeholder sk-avatar" />
            <div class="grow">
                <i
                    class="placeholder"
                    :style="{ width: [66, 47, 58][(n - 1) % 3] + '%' }"
                />
                <i v-if="!compact" class="placeholder sk-detail" />
            </div>
            <i v-if="!compact" class="placeholder sk-avatar" />
        </div>
    </div>
</template>
