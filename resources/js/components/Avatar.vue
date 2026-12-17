<script setup lang="ts">
import { ref, watch } from 'vue';
const props = withDefaults(
    defineProps<{ name: string; size?: number; square?: boolean }>(),
    { size: 30 },
);
const failed = ref(false);
watch(
    () => props.name,
    () => (failed.value = false),
);
</script>
<template>
    <img
        v-if="!failed"
        :class="square ? 'logo' : 'avatar'"
        :src="
            'https://github.com/' +
            encodeURIComponent(name) +
            '.png?size=' +
            size * 2
        "
        :width="size"
        :height="size"
        :title="name"
        :alt="name"
        loading="lazy"
        referrerpolicy="no-referrer"
        @error="failed = true"
    />
    <span
        v-else
        class="fallback"
        :class="square ? 'logo' : 'avatar'"
        :style="{
            width: size + 'px',
            height: size + 'px',
            fontSize: size * 0.38 + 'px',
        }"
        >{{ name.slice(0, 2).toUpperCase() }}</span
    >
</template>
