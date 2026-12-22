<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    CalendarDays,
    ArrowUpRight,
    ChevronLeft,
    ChevronRight,
} from '@lucide/vue';
import { profile, gh } from '../branch';

const props = defineProps<{ days?: Record<string, number> }>();
const options = [
    { length: 30, text: '30 dias', cols: 7 },
    { length: 90, text: '90 dias', cols: 12 },
    { length: 365, text: '1 ano', cols: 23 },
];
const selected = ref(options[0]),
    page = ref(0);
const days = computed(() =>
    Object.entries(props.days ?? {})
        .sort()
        .slice(-365),
);
const end = computed(
    () => days.value.length - page.value * selected.value.length,
);
const slice = computed(() =>
    days.value.slice(Math.max(0, end.value - selected.value.length), end.value),
);
const total = computed(() => slice.value.reduce((sum, [, n]) => sum + n, 0));
const startDate = computed(() => slice.value[0]?.[0]);
const endDate = computed(() => slice.value.at(-1)?.[0]);
const date = (iso: string) => new Date(iso + 'T12:00');
const label = (iso: string) =>
    date(iso)
        .toLocaleDateString('pt-BR', { day: 'numeric', month: 'short' })
        .replace(' de ', ' ');
const text = (day: string, n: number) =>
    n +
    (n === 1 ? ' contribuição' : ' contribuições') +
    ' em ' +
    date(day).toLocaleDateString('pt-BR');
const url = (from: string, to: string) =>
    gh(profile.value?.login + '?tab=overview&from=' + from + '&to=' + to);
const colors = ['#f0eff7', '#ded6ff', '#b69aff', '#9664f7', '#6837d7'];
const hovered = ref('');
function move(event: KeyboardEvent, index: number) {
    const cols = selected.value.cols;
    const steps: Record<string, number> = {
        ArrowLeft: -1,
        ArrowRight: 1,
        ArrowUp: -cols,
        ArrowDown: cols,
    };
    const step = steps[event.key];
    if (!step) return;
    event.preventDefault();
    const links = (
        event.currentTarget as HTMLAnchorElement
    ).parentElement?.querySelectorAll('a');
    links?.[index + step]?.focus();
}
watch([selected, days], () => {
    page.value = 0;
    hovered.value = '';
});
watch(page, () => (hovered.value = ''));
</script>
<template>
    <section class="activity-panel" aria-label="Contribuições">
        <div class="between">
            <h2>Atividade</h2>
            <div class="period-dates" v-if="startDate && endDate">
                <CalendarDays :size="14" /><span
                    >{{ label(startDate) }} –<br />{{ label(endDate) }}</span
                >
            </div>
        </div>
        <div class="period-options">
            <button
                v-for="option in options"
                :key="option.length"
                :aria-pressed="selected.length === option.length"
                @click="selected = option"
            >
                {{ option.text }}
            </button>
        </div>
        <div class="period-body">
            <button
                class="period-step"
                :disabled="end <= selected.length"
                title="Período anterior"
                @click="page++"
            >
                <ChevronLeft :size="18" />
            </button>
            <div
                v-if="!props.days"
                class="period-days"
                style="--cols: 7"
                role="status"
                aria-label="Carregando contribuições"
            >
                <i v-for="n in 35" :key="n" class="placeholder" />
            </div>
            <div
                v-else-if="slice.length"
                class="period-days"
                :style="{ '--cols': selected.cols }"
                :class="{ dense: selected.length > 30 }"
            >
                <template v-if="selected.length === 30">
                    <small
                        v-for="(day, index) in [
                            'D',
                            'S',
                            'T',
                            'Q',
                            'Q',
                            'S',
                            'S',
                        ]"
                        :key="index"
                        >{{ day }}</small
                    >
                    <i v-for="n in date(startDate).getDay()" :key="'pad' + n" />
                </template>
                <a
                    v-for="([day, n], index) in slice"
                    :tabindex="index === 0 ? 0 : -1"
                    @keydown="move($event, index)"
                    :key="day"
                    :aria-label="text(day, n)"
                    :href="url(day, day)"
                    target="_blank"
                    rel="noopener noreferrer"
                    :style="{
                        background:
                            colors[
                                n === 0
                                    ? 0
                                    : n <= 2
                                      ? 1
                                      : n <= 5
                                        ? 2
                                        : n <= 8
                                          ? 3
                                          : 4
                            ],
                    }"
                    @mouseenter="hovered = text(day, n)"
                    @focus="hovered = text(day, n)"
                    @blur="hovered = ''"
                    @mouseleave="hovered = ''"
                />
            </div>
            <p v-else class="info">Sem atividade disponível.</p>
            <button
                class="period-step"
                :disabled="!page"
                title="Próximo período"
                @click="page--"
            >
                <ChevronRight :size="18" />
            </button>
        </div>
        <div class="period-foot">
            <div v-if="!props.days" class="placeholder sk-total" />
            <div v-else aria-live="polite">
                <small>{{
                    hovered || (total === 1 ? 'Contribuição' : 'Contribuições')
                }}</small>
                <strong>{{ total.toLocaleString('pt-BR') }}</strong>
            </div>
            <a
                v-if="startDate && endDate"
                class="period-link"
                :href="url(startDate, endDate)"
                title="Abrir período no GitHub"
                target="_blank"
                rel="noopener noreferrer"
                ><ArrowUpRight
            /></a>
        </div>
    </section>
</template>
