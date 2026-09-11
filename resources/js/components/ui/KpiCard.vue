<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: String, required: true },
    hint: { type: String, default: '' },
    delta: { type: Number, default: null },
});
</script>

<template>
    <div class="card">
        <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">{{ label }}</p>
        <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ value }}</p>
        <p class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
            <span v-if="delta !== null" class="font-semibold" :class="delta >= 0 ? 'text-emerald-600' : 'text-rose-600'">
                {{ delta >= 0 ? '▲' : '▼' }} {{ Math.abs(delta) }}%
            </span>
            <span>{{ hint }}</span>
        </p>
    </div>
</template>
