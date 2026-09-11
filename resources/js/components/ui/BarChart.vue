<script setup>
import { computed } from 'vue';

/**
 * Dependency-free SVG column chart. Scales to its container via viewBox.
 * Each datum: { label, value, detail?, muted? }.
 */
const props = defineProps({
    data: { type: Array, required: true },
    format: { type: Function, default: (value) => String(value) },
    height: { type: Number, default: 200 },
    label: { type: String, default: 'Chart' },
});

const WIDTH = 640;
const PAD = { top: 12, bottom: 28, x: 4 };

const inner = computed(() => props.height - PAD.top - PAD.bottom);
const max = computed(() => Math.max(...props.data.map((d) => d.value), 1));

const bars = computed(() => {
    const slot = (WIDTH - PAD.x * 2) / Math.max(props.data.length, 1);
    const width = Math.min(slot * 0.62, 40);

    return props.data.map((d, i) => {
        const height = d.value > 0 ? Math.max((d.value / max.value) * inner.value, 2) : 0;
        return {
            ...d,
            x: PAD.x + slot * i + (slot - width) / 2,
            y: PAD.top + inner.value - height,
            width,
            height,
            center: PAD.x + slot * i + slot / 2,
        };
    });
});

const gridlines = computed(() => [0.25, 0.5, 0.75, 1].map((f) => PAD.top + inner.value * (1 - f)));
</script>

<template>
    <svg :viewBox="`0 0 ${WIDTH} ${height}`" class="block w-full" role="img" :aria-label="label">
        <line v-for="y in gridlines" :key="y" x1="0" :x2="WIDTH" :y1="y" :y2="y" class="gridline" />
        <line x1="0" :x2="WIDTH" :y1="PAD.top + inner" :y2="PAD.top + inner" class="baseline" />

        <g v-for="bar in bars" :key="bar.label" class="bar-group">
            <rect :x="bar.x" :y="bar.y" :width="bar.width" :height="bar.height" rx="4" class="bar" :class="{ 'bar--muted': bar.muted }">
                <title>{{ bar.label }}: {{ format(bar.value) }}{{ bar.detail ? ` · ${bar.detail}` : '' }}</title>
            </rect>
            <text :x="bar.center" :y="bar.y - 6" text-anchor="middle" class="value">{{ format(bar.value) }}</text>
            <text :x="bar.center" :y="height - 9" text-anchor="middle" class="axis">{{ bar.label }}</text>
        </g>
    </svg>
</template>

<style lang="scss" scoped>
@use '@scss/tokens' as *;

.gridline {
    stroke: $slate-200;
    stroke-dasharray: 3 5;
}

.baseline {
    stroke: $slate-300;
}

.bar {
    fill: $brand-500;
    transition: fill 120ms $ease-out;

    &--muted {
        fill: $brand-200;
    }
}

.axis {
    fill: $slate-500;
    font-size: 11px;
}

.value {
    fill: $slate-700;
    font-size: 10px;
    font-weight: 600;
    opacity: 0;
    transition: opacity 120ms $ease-out;
}

.bar-group:hover {
    .bar {
        fill: $brand-700;
    }

    .value {
        opacity: 1;
    }
}
</style>
