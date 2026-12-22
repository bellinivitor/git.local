<script setup lang="ts">
import { computed, ref } from 'vue';
import { ArrowUpRight } from '@lucide/vue';
import { profile, gh } from '../branch';
const props = defineProps<{ days?: Record<string, number> }>();
const colors = ['#e9eaf5', '#d3c9fe', '#ad95fd', '#9563fa', '#6837d7'];
const days = computed(() =>
    Object.entries(props.days ?? {})
        .sort()
        .slice(-365),
);
const total = computed(() => days.value.reduce((n, x) => n + x[1], 0));
const latest = computed(() => days.value.at(-1)?.[0]);
const date = computed(() =>
    latest.value ? new Date(latest.value + 'T12:00') : null,
);
const offset = computed(() => new Date(days.value[0][0] + 'T12:00').getDay());
const nCols = computed(() => Math.ceil((days.value.length + offset.value) / 7));
const months = computed(() =>
    days.value.flatMap(([d], i) => {
        const date = new Date(d + 'T12:00'),
            col = Math.floor((i + offset.value) / 7) + 1;
        return date.getDate() === 1 && col < nCols.value
            ? [
                  {
                      col,
                      label: date
                          .toLocaleDateString('pt-BR', { month: 'short' })
                          .slice(0, 3),
                  },
              ]
            : [];
    }),
);
const tip = ref<{ x: number; y: number; text: string }>();
const text = (day: string, n: number) =>
    n +
    (n === 1 ? ' contribuição' : ' contribuições') +
    ' em ' +
    new Date(day + 'T12:00').toLocaleDateString('pt-BR');
function hover(e: MouseEvent, s: string) {
    const rect = (e.target as HTMLElement).getBoundingClientRect();
    tip.value = {
        x: Math.max(120, Math.min(innerWidth - 120, rect.x + rect.width / 2)),
        y: rect.y - 8,
        text: s,
    };
}
</script>
<template>
    <section
        v-if="!props.days || days.length"
        class="heat"
        :class="{ 'sk-map': !props.days }"
    >
        <a
            v-if="profile"
            class="sr-only"
            :href="gh(profile.login)"
            target="_blank"
            rel="noopener noreferrer"
            >Contribuições no GitHub</a
        >
        <div class="cover">
            <a
                v-if="date && profile"
                class="calendar-link"
                :href="
                    gh(
                        profile.login +
                            '?tab=overview&from=' +
                            latest +
                            '&to=' +
                            latest,
                    )
                "
                target="_blank"
                rel="noopener noreferrer"
                title="Abrir o último dia no GitHub"
            >
                <b>{{ date.getDate().toString().padStart(2, '0') }}</b>
                <span
                    >{{
                        date
                            .toLocaleDateString('pt-BR', { month: 'short' })
                            .slice(0, 3)
                    }}<br />{{ date.getFullYear() }}</span
                >
                <ArrowUpRight :size="15" />
            </a>
        </div>
        <div class="activity">
            <div
                v-if="!props.days"
                role="status"
                aria-label="Carregando contribuições"
            >
                <i class="placeholder sk-total" />
                <div class="cells" style="--cols: 53">
                    <i v-for="n in 371" :key="n" class="cell placeholder" />
                </div>
            </div>
            <template v-else>
                <div class="between">
                    <h2>
                        <strong>{{ total.toLocaleString('pt-BR') }}</strong>
                        <span
                            >contribuições<small
                                >nos últimos 12 meses</small
                            ></span
                        >
                    </h2>
                    <div class="legend flex">
                        <span>Menos</span
                        ><i
                            v-for="c in colors"
                            :key="c"
                            :style="{ background: c }"
                        /><span>Mais</span>
                    </div>
                </div>
                <div class="heatScroll">
                    <div class="cal" :style="{ '--cols': nCols }">
                        <div />
                        <div class="months">
                            <span
                                v-for="m in months"
                                :key="m.col"
                                :style="{ gridColumn: m.col, gridRow: 1 }"
                                >{{ m.label }}</span
                            >
                        </div>
                        <div class="days">
                            <span style="grid-row: 2">Seg</span
                            ><span style="grid-row: 4">Qua</span
                            ><span style="grid-row: 6">Sex</span>
                        </div>
                        <div class="cells" @mouseleave="tip = undefined">
                            <i v-for="i in offset" :key="i" />
                            <a
                                v-for="[day, n] in days"
                                :key="day"
                                tabindex="-1"
                                class="cell"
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
                                :aria-label="text(day, n)"
                                :href="
                                    gh(
                                        profile!.login +
                                            '?tab=overview&from=' +
                                            day +
                                            '&to=' +
                                            day,
                                    )
                                "
                                target="_blank"
                                rel="noopener noreferrer"
                                @mouseenter="hover($event, text(day, n))"
                                @blur="tip = undefined"
                                @mouseleave="tip = undefined"
                            />
                        </div>
                    </div>
                </div>
            </template>
        </div>
        <div
            v-if="tip"
            id="tip"
            :style="{ display: 'block', left: tip.x + 'px', top: tip.y + 'px' }"
        >
            {{ tip.text }}
        </div>
    </section>
</template>
