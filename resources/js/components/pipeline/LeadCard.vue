<script setup>
import { computed } from 'vue';
import { STAGES } from '@/lib/constants';
import { initials, money } from '@/lib/format';

const props = defineProps({
    lead: { type: Object, required: true },
    dragging: { type: Boolean, default: false },
});

const emit = defineEmits(['move']);

const isOpen = computed(() => !['won', 'lost'].includes(props.lead.stage));
const isStale = computed(() => isOpen.value && props.lead.days_in_stage >= 7);

// Keyboard/touch alternative to drag-and-drop.
function onSelect(event) {
    const stage = event.target.value;
    event.target.value = '';
    if (stage) emit('move', stage);
}
</script>

<template>
    <article class="lead-card" :class="{ 'is-dragging': dragging }" :draggable="isOpen">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900">{{ lead.customer.full_name }}</p>
                <p class="truncate text-xs text-slate-500">
                    {{ lead.vehicle ? lead.vehicle.title : 'No vehicle selected' }}
                </p>
            </div>
            <span v-if="lead.assignee" class="avatar" :title="lead.assignee.name">{{ initials(lead.assignee.name) }}</span>
            <span v-else class="avatar avatar--empty" title="Unassigned">?</span>
        </div>

        <p v-if="lead.vehicle && isOpen" class="mt-2 text-xs font-medium text-slate-700 tabular-nums">
            {{ money(lead.vehicle.list_price) }}
        </p>
        <p v-if="lead.stage === 'lost' && lead.lost_reason" class="mt-2 text-xs text-rose-600">{{ lead.lost_reason }}</p>

        <div class="mt-3 flex items-center justify-between gap-2 text-[11px] text-slate-500">
            <span class="rounded bg-slate-100 px-1.5 py-0.5">{{ lead.source_label }}</span>
            <span :class="{ 'font-semibold text-amber-600': isStale }" :title="isStale ? 'No movement in a week' : ''">
                {{ lead.days_in_stage }}d in stage
            </span>
        </div>

        <select v-if="lead.allowed_next.length" class="move-select" :aria-label="`Move ${lead.customer.full_name}`" @change="onSelect">
            <option value="">Move to…</option>
            <option v-for="stage in lead.allowed_next" :key="stage" :value="stage">{{ STAGES[stage].label }}</option>
        </select>
    </article>
</template>

<style lang="scss" scoped>
@use '@scss/tokens' as *;
@use '@scss/mixins' as *;

.lead-card {
    @include card(0.8rem);
    cursor: grab;
    transition: box-shadow 120ms $ease-out, transform 120ms $ease-out, opacity 120ms;

    &:hover {
        box-shadow: 0 4px 14px -6px rgb(15 23 42 / 0.25);
    }

    &[draggable='false'] {
        cursor: default;
    }

    &.is-dragging {
        opacity: 0.4;
        transform: rotate(1.5deg);
    }
}

.avatar {
    display: grid;
    flex: none;
    place-items: center;
    width: 1.6rem;
    height: 1.6rem;
    border-radius: 999px;
    background: $brand-100;
    color: $brand-700;
    font-size: 0.625rem;
    font-weight: 700;

    &--empty {
        background: $slate-100;
        color: $slate-400;
    }
}

.move-select {
    margin-top: 0.6rem;
    width: 100%;
    padding: 0.2rem 0.4rem;
    border: 1px dashed $slate-300;
    border-radius: 6px;
    background: transparent;
    font-size: 0.72rem;
    color: $slate-500;

    &:focus {
        @include focus-ring;
    }
}
</style>
