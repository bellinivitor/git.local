<script setup lang="ts">
import { computed, ref } from 'vue';
import { ArrowUpRight, Link2, Plus, Trash2 } from '@lucide/vue';
import { byName, message, nameOf, notify, request } from '../branch';
import type { Repo, RepoLink } from '../branch';
import DialogBox from './DialogBox.vue';

const props = defineProps<{ repo: Repo; compact?: boolean }>();
const editing = ref(false),
    saving = ref(false),
    error = ref(''),
    draft = ref<RepoLink[]>([]);
const links = computed(() => props.repo.links ?? []);
function add() {
    draft.value.push({ label: '', url: '' });
}
function edit() {
    draft.value = links.value.map((link) => ({ ...link }));
    if (!draft.value.length) add();
    error.value = '';
    editing.value = true;
}
async function save() {
    if (saving.value) return;
    const { id } = props.repo,
        name = nameOf(props.repo);
    const updated = draft.value.map(({ label, url }) => ({
        label: label.trim(),
        url: url.trim(),
    }));
    saving.value = true;
    error.value = '';
    try {
        await request('links', { repo: id, links: updated }, true);
        const repo = byName(name);
        if (repo?.id === id) repo.links = updated;
        editing.value = false;
        notify('Links salvos neste computador.');
    } catch (e) {
        error.value = message(e);
    } finally {
        saving.value = false;
    }
}
</script>
<template>
    <div class="repo-links above flex" :class="{ compact, wrap: !compact }">
        <a
            v-for="link in compact ? links.slice(0, 1) : links"
            :key="link.url"
            class="btn saved-link"
            :href="link.url"
            :title="link.label + ' · ' + link.url"
            target="_blank"
            rel="noopener noreferrer"
        >
            <span class="cut">{{ link.label }}</span><ArrowUpRight :size="14" />
        </a>
        <button
            :class="compact ? 'icon' : 'btn'"
            :title="'Links de ' + nameOf(repo)"
            @click="edit"
        >
            <Link2 :size="16" /><span v-if="!compact">{{
                links.length ? 'Editar links' : 'Adicionar link'
            }}</span
            ><small v-else-if="links.length > 1">+{{ links.length - 1 }}</small>
        </button>
    </div>
    <DialogBox
        v-if="editing"
        title="Links personalizados"
        :locked="saving"
        @close="editing = false"
    >
        <p class="info">
            Atalhos de <b>{{ nameOf(repo) }}</b> para esta conta neste
            computador. Só você vê esses links no painel.
        </p>
        <form class="stack" @submit.prevent="save">
            <div class="link-editor" v-for="(link, i) in draft" :key="i">
                <label
                    >Nome<input
                        v-model.trim="link.label"
                        required
                        maxlength="60"
                        placeholder="Campanha de verão"
                /></label>
                <label
                    >Endereço<input
                        v-model.trim="link.url"
                        required
                        type="url"
                        maxlength="2048"
                        placeholder="https://exemplo.com/campanha"
                /></label>
                <div class="between">
                    <a
                        v-if="/^https?:\/\//i.test(link.url)"
                        :href="link.url"
                        class="link"
                        target="_blank"
                        rel="noopener noreferrer"
                        >Abrir link <ArrowUpRight :size="14"
                    /></a>
                    <button
                        type="button"
                        class="link"
                        :disabled="saving"
                        @click="draft.splice(i, 1)"
                    >
                        <Trash2 :size="14" />Remover
                    </button>
                </div>
            </div>
            <p v-if="!draft.length">
                Ao salvar, todos os links deste repositório serão removidos.
            </p>
            <button
                v-if="draft.length < 12"
                class="btn"
                type="button"
                @click="add"
                :disabled="saving"
            >
                <Plus :size="16" />Adicionar link
            </button>
            <p v-if="error" role="alert" class="notice">{{ error }}</p>
            <div class="end">
                <button
                    type="button"
                    class="btn"
                    :disabled="saving"
                    @click="editing = false"
                >
                    Cancelar
                </button>
                <button class="btn dark" :disabled="saving">
                    {{ saving ? 'Salvando…' : 'Salvar links' }}
                </button>
            </div>
        </form>
    </DialogBox>
</template>
