<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    ArrowUpRight,
    BookOpen,
    Check,
    CircleDot,
    CirclePlay,
    GitMerge,
    GitPullRequest,
    PencilLine,
    ShieldCheck,
} from '@lucide/vue';
import {
    lifetimes,
    permissions,
    templates,
    tokenLink,
} from '../lib/tokenTemplates';
import type { Preset } from '../lib/tokenTemplates';

const props = defineProps<{ login: string; orgs: string[]; owner: string }>();
const icons = {
    read: BookOpen,
    push: PencilLine,
    review: GitPullRequest,
    develop: GitMerge,
    issues: CircleDot,
    actions: CirclePlay,
};
const preset = ref<Preset>('read');
const name = ref('');
const days = ref<(typeof lifetimes)[number]>(30);
const owner = ref(props.orgs.includes(props.owner) ? props.owner : props.login);
const template = computed(() => templates[preset.value]);
const levels = computed(() =>
    Object.entries(template.value.access).map(([key, value]) => ({
        label: permissions[key as keyof typeof permissions],
        write: value === 'write',
    })),
);
const href = computed(() =>
    tokenLink(preset.value, owner.value, days.value, name.value),
);
</script>

<template>
    <div class="token-layout">
        <section class="card token-card">
            <h2>O que você quer fazer?</h2>
            <p class="info">
                Escolha uma tarefa para preencher as permissões no GitHub.
            </p>
            <div class="token-options">
                <button
                    v-for="(option, id) in templates"
                    :key="id"
                    :aria-pressed="preset === id"
                    type="button"
                    @click="preset = id"
                >
                    <span class="between">
                        <span class="fcenter token-symbol"
                            ><component :is="icons[id]" :size="20"
                        /></span>
                        <Check v-if="preset === id" :size="18" />
                    </span>
                    <b>{{ option.title }}</b>
                    <span class="info">{{ option.description }}</span>
                </button>
            </div>
        </section>
        <section class="card token-card">
            <h2>Token de acesso pessoal</h2>
            <p class="info">
                O git.local prepara o formulário. Só o GitHub gera e exibe o
                token.
            </p>
            <div class="token-fields">
                <label
                    >Proprietário
                    <select v-model="owner">
                        <option :value="login">@{{ login }}</option>
                        <option v-for="org in orgs" :key="org" :value="org">
                            {{ org }}
                        </option>
                    </select>
                </label>
                <label
                    >Validade
                    <select v-model="days">
                        <option v-for="n in lifetimes" :key="n" :value="n">
                            {{ n }} dias
                        </option>
                    </select>
                </label>
                <label
                    >Nome do token
                    <input
                        v-model="name"
                        maxlength="40"
                        autocomplete="off"
                        :placeholder="'git.local - ' + template.title"
                    />
                </label>
            </div>
            <div aria-live="polite" class="token-summary">
                <h3 class="flex">
                    <ShieldCheck :size="17" />Permissões de repositório
                </h3>
                <div v-for="level in levels" :key="level.label" class="between">
                    {{ level.label }}
                    <span :class="{ write: level.write }">{{
                        level.write ? 'Leitura e escrita' : 'Só leitura'
                    }}</span>
                </div>
                <div class="between">
                    Dados básicos (Metadata)
                    <span>Só leitura · automático</span>
                </div>
                <p class="info">{{ template.note }}</p>
            </div>
            <p class="info">
                No GitHub, escolha <b>Only select repositories</b>, marque os
                repositórios necessários e confirme em <b>Generate token</b>.
            </p>
            <p v-if="owner !== login" class="info">
                A organização pode limitar a validade ou exigir aprovação.
            </p>
            <a
                class="btn dark"
                :href="href"
                target="_blank"
                rel="noopener noreferrer"
            >
                Continuar no GitHub <ArrowUpRight :size="17" />
            </a>
        </section>
    </div>
</template>

<style scoped>
.token-layout {
    display: grid;
    gap: 18px;
    grid-template-columns: minmax(0, 1.3fr) minmax(360px, 1fr);
    align-items: start;
    max-width: 1580px;
    margin-inline: auto;
}
.token-card {
    padding: clamp(18px, 2vw, 32px);
}
.token-card h2 {
    font-size: clamp(20px, 1.65vw, 26px);
    letter-spacing: -0.045em;
    margin-bottom: 5px;
}
.token-options,
.token-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin-top: 18px;
}
.token-options button {
    flex-direction: column;
    align-items: stretch;
    padding: 16px;
    border-radius: 21px;
    border: 1px solid var(--line);
    gap: 6px;
}
.token-options button:hover {
    background: var(--fog);
}
.token-options button[aria-pressed='true'] {
    background: #f5f1ff;
    border-color: #aa86ff;
    color: var(--purple);
}
.token-symbol {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #f2eeff;
    color: var(--purple);
    margin-bottom: 5px;
}
[aria-pressed='true'] .token-symbol {
    background: var(--purple);
    color: white;
}
.token-options b {
    font-size: 15px;
    letter-spacing: -0.025em;
}
.token-options .info {
    line-height: 1.45;
}
.token-fields {
    grid-template-columns: minmax(0, 1fr) minmax(102px, 34%);
}
.token-fields label {
    display: grid;
    gap: 6px;
    font-size: 13px;
    font-weight: 580;
    min-width: 0;
}
.token-fields label:last-child {
    grid-column: 1 / -1;
}
.token-fields input,
.token-fields select {
    font: inherit;
    font-weight: 460;
    min-width: 0;
    width: 100%;
    background-color: var(--fog);
    color: var(--ink);
    padding: 0 13px;
    height: 42px;
    border-radius: 16px;
    border: 1px solid transparent;
}
.token-summary {
    margin-block: 18px;
    padding-block: 16px;
    border-block: 1px solid var(--line);
    display: grid;
    gap: 10px;
    font-size: 13px;
}
.token-summary h3 {
    font-size: 14px;
    margin-bottom: 3px;
}
.token-summary span {
    font-size: 12px;
    color: #186b58;
    background: #e8faf3;
    padding: 4px 9px;
    border-radius: 18px;
}
.token-summary .write {
    color: #924213;
    background: #fff1df;
}
.token-card .btn {
    margin-top: 16px;
    justify-content: center;
    height: 45px;
}
@media (max-width: 1100px) {
    .token-layout {
        grid-template-columns: minmax(0, 1fr);
    }
}
@media (max-width: 570px) {
    .token-options {
        grid-template-columns: 1fr;
        gap: 8px;
    }
    .token-options button {
        padding: 12px 16px 12px 58px;
        position: relative;
        gap: 3px;
    }
    .token-options .between {
        position: absolute;
        left: 12px;
        top: 14px;
    }
    .token-options .between > svg {
        display: none;
    }
    .token-options .info {
        font-size: 12px;
    }
    .token-options b {
        font-size: 14px;
    }
}
</style>
