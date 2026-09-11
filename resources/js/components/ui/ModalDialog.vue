<script setup>
import { onMounted, ref, watch } from 'vue';

/**
 * Thin wrapper over the native <dialog>: the browser handles focus trapping,
 * Escape-to-close and the backdrop. v-model:open controls visibility.
 */
const open = defineModel('open', { type: Boolean, default: false });

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    size: { type: String, default: 'max-w-lg' },
});

const dialog = ref(null);

function sync(visible) {
    if (!dialog.value) return;
    if (visible && !dialog.value.open) dialog.value.showModal();
    if (!visible && dialog.value.open) dialog.value.close();
}

watch(open, sync);
onMounted(() => sync(open.value));
</script>

<template>
    <dialog ref="dialog" class="modal" :class="size" @close="open = false" @click.self="open = false">
        <div class="p-6">
            <header class="mb-5 flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">{{ title }}</h2>
                    <p v-if="description" class="mt-1 text-sm text-slate-500">{{ description }}</p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm -mt-1 -mr-2" aria-label="Close" @click="open = false">✕</button>
            </header>

            <slot v-if="open" />

            <footer v-if="$slots.footer" class="mt-6 flex justify-end gap-2">
                <slot name="footer" />
            </footer>
        </div>
    </dialog>
</template>
