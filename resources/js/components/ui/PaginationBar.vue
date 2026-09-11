<script setup>
import { number } from '@/lib/format';

defineProps({
    meta: { type: Object, required: true },
    noun: { type: String, default: 'results' },
});

const emit = defineEmits(['change']);
</script>

<template>
    <div class="flex items-center justify-between gap-4 text-sm text-slate-500">
        <p v-if="meta.total">
            Showing <span class="font-medium text-slate-900">{{ meta.from }}–{{ meta.to }}</span>
            of <span class="font-medium text-slate-900">{{ number(meta.total) }}</span> {{ noun }}
        </p>
        <p v-else>No {{ noun }}</p>

        <div class="flex gap-2">
            <button class="btn btn-secondary btn-sm" :disabled="meta.current_page <= 1" @click="emit('change', meta.current_page - 1)">
                ← Previous
            </button>
            <button class="btn btn-secondary btn-sm" :disabled="meta.current_page >= meta.last_page" @click="emit('change', meta.current_page + 1)">
                Next →
            </button>
        </div>
    </div>
</template>
