<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    label: { type: String, default: '' },
});

// Full class strings (not concatenated) so Tailwind can see them at build time.
const TONES = {
    emerald: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    amber: 'bg-amber-50 text-amber-700 ring-amber-600/20',
    slate: 'bg-slate-100 text-slate-600 ring-slate-500/20',
    sky: 'bg-sky-50 text-sky-700 ring-sky-600/20',
    indigo: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
    violet: 'bg-violet-50 text-violet-700 ring-violet-600/20',
    rose: 'bg-rose-50 text-rose-700 ring-rose-600/20',
};

const STATUS_TONE = {
    available: 'emerald',
    reserved: 'amber',
    sold: 'slate',
    new: 'sky',
    contacted: 'indigo',
    test_drive: 'violet',
    negotiation: 'amber',
    won: 'emerald',
    lost: 'rose',
    scheduled: 'sky',
    in_progress: 'amber',
    completed: 'emerald',
    cancelled: 'slate',
};

const classes = computed(() => TONES[STATUS_TONE[props.status] ?? 'slate']);
const text = computed(() => props.label || props.status.replace('_', ' ').replace(/^\w/, (c) => c.toUpperCase()));
</script>

<template>
    <span class="inline-flex flex-none items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset" :class="classes">
        {{ text }}
    </span>
</template>
