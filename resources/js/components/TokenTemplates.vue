<script setup lang="ts">
import { computed, ref, watch } from 'vue';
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
    SlidersHorizontal,
} from '@lucide/vue';
import {
    lifetimes,
    selectedPermissions,
    customTokenLink,
    templates,
    tokenLink,
} from '../lib/tokenTemplates';
import TokenPermissions from './TokenPermissions.vue';
import type { Preset, Selection } from '../lib/tokenTemplates';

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
const custom = ref(false);
const selection = ref<Selection>({});
const description = ref('');
const validity = ref<number | 'none'>(30);
const expires = ref(true);
watch(owner, () => {
    selection.value = Object.fromEntries(
        selectedPermissions(selection.value, owner.value === props.login)
            .filter((p) => p.scope === 'repository')
            .map((p) => [p.key, p.level]),
    );
});
const levels = computed(() =>
    selectedPermissions(
        custom.value ? selection.value : template.value.access,
        owner.value === props.login,
    ),
);
const href = computed(() =>
    custom.value
        ? customTokenLink(
              owner.value,
              props.login,
              expires.value ? validity.value : 'none',
              name.value,
              description.value,
              selection.value,
          )
        : tokenLink(preset.value, owner.value, days.value, name.value),
);
</script>

<template>
    <div class="token-layout">
        <section class="card token-card">
            <TokenPermissions
                v-if="custom"
                v-model="selection"
                v-model:owner="owner"
                :login="login"
                :orgs="orgs"
                @back="custom = false"
            />
            <template v-else>
                <div class="between wrap">
                    <h2>O que você quer fazer?</h2>
                    <button class="btn customize" @click="custom = true">
                        <SlidersHorizontal :size="16" />Personalizado
                    </button>
                </div>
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
            </template>
        </section>
        <section class="card token-card">
            <h2>Token de acesso pessoal</h2>
            <p class="info">
                O git.local prepara o formulário. Só o GitHub gera e exibe o
                token.
            </p>
            <div class="token-fields">
                <template v-if="!custom">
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
                </template>
                <template v-else>
                    <label
                        >Validade
                        <select v-model="expires">
                            <option :value="true">Em dias</option>
                            <option :value="false">Sem expiração</option>
                        </select>
                    </label>
                    <label v-if="expires"
                        >Dias (1 a 366)<input
                            type="number"
                            v-model.number="validity"
                            min="1"
                            max="366"
                            required
                    /></label>
                    <p v-else class="info">
                        Prefira uma validade curta para limitar o risco de
                        exposição.
                    </p>
                </template>
                <label class="full-field"
                    >Nome do token
                    <input
                        v-model="name"
                        maxlength="40"
                        autocomplete="off"
                        :placeholder="
                            'git.local - ' +
                            (custom ? 'Personalizado' : template.title)
                        "
                    />
                </label>
                <label v-if="custom" class="full-field"
                    >Descrição opcional
                    <input
                        v-model="description"
                        maxlength="1024"
                        placeholder="Para que o token será usado"
                        autocomplete="off"
                    />
                </label>
            </div>
            <div aria-live="polite" class="token-summary">
                <h3 class="flex">
                    <ShieldCheck :size="17" />{{
                        custom
                            ? 'Acesso para ' + owner
                            : 'Permissões de repositório'
                    }}
                </h3>
                <div class="level-list">
                    <div v-for="item in levels" :key="item.key" class="between">
                        {{ item.label }}
                        <span :class="{ write: item.level !== 'read' }">{{
                            item.level === 'admin'
                                ? 'Administração'
                                : item.level === 'write'
                                  ? 'Leitura e escrita'
                                  : 'Só leitura'
                        }}</span>
                    </div>
                </div>
                <div class="between">
                    Dados básicos (Metadata)
                    <span>Só leitura · automático</span>
                </div>
                <p v-if="!custom" class="info">{{ template.note }}</p>
                <p v-else-if="!levels.length" class="info">
                    Sem permissões extras. Escolha o que liberar na lista ou
                    comece com um modelo.
                </p>
                <p v-if="custom && selection.copilot_requests" class="info">
                    As solicitações ao Copilot podem gerar cobranças adicionais.
                </p>
            </div>
            <p class="info">
                No GitHub, escolha <b>Only select repositories</b>, marque os
                repositórios necessários e confirme em <b>Generate token</b>.
            </p>
            <p v-if="owner !== login" class="info">
                A organização pode limitar a validade ou exigir aprovação.
            </p>
            <p v-if="!href" class="info" role="alert">
                Informe uma validade de 1 a 366 dias inteiros.
            </p>
            <a
                v-else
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
.token-fields .full-field {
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
.token-card .customize {
    color: var(--purple);
    background: #f3efff;
    border: 0;
    height: 37px;
    padding-inline: 14px;
}
.token-card .customize:hover {
    background: #e9e2ff;
}
.token-summary {
    overflow-wrap: anywhere;
}
.level-list {
    display: grid;
    gap: 10px;
    max-height: 230px;
    overflow: auto;
    scrollbar-width: thin;
}
.level-list:empty {
    display: none;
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
.token-card a.btn {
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
