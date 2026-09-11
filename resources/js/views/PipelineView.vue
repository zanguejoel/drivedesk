<script setup>
import { onMounted, ref } from 'vue';
import { storeToRefs } from 'pinia';
import LeadCard from '@/components/pipeline/LeadCard.vue';
import CloseDealModal from '@/components/pipeline/CloseDealModal.vue';
import NewLeadModal from '@/components/pipeline/NewLeadModal.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import { usePipelineStore } from '@/stores/pipeline';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { errorMessage } from '@/lib/http';
import { LOST_REASONS, STAGES } from '@/lib/constants';

const pipeline = usePipelineStore();
const auth = useAuthStore();
const toast = useToast();
const { columns, loading, openCount } = storeToRefs(pipeline);

const dragging = ref(null);
const hoverStage = ref(null);
const closing = ref(null);
const showClose = ref(false);
const showNewLead = ref(false);
const losing = ref(null);
const lostReason = ref(LOST_REASONS[0]);

onMounted(() => pipeline.load());

const canDrop = (stage) => dragging.value && dragging.value.allowed_next.includes(stage);

function onDragStart(lead, event) {
    dragging.value = lead;
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', String(lead.id));
}

function onDragEnd() {
    dragging.value = null;
    hoverStage.value = null;
}

function onDrop(stage) {
    const lead = dragging.value;
    onDragEnd();
    if (lead && lead.allowed_next.includes(stage)) requestMove(lead, stage);
}

async function requestMove(lead, stage) {
    if (stage === 'won') {
        if (!lead.vehicle) return toast.error('Attach a vehicle to this lead before closing the deal.');
        closing.value = lead;
        showClose.value = true;
        return;
    }

    if (stage === 'lost') {
        losing.value = lead;
        lostReason.value = LOST_REASONS[0];
        return;
    }

    try {
        await pipeline.moveLead(lead.id, stage);
        toast.success(`${lead.customer.full_name} → ${STAGES[stage].label}`);
    } catch (error) {
        toast.error(errorMessage(error)); // the store has already rolled the card back
    }
}

async function confirmLost() {
    const lead = losing.value;
    losing.value = null;
    try {
        await pipeline.moveLead(lead.id, 'lost', { lost_reason: lostReason.value });
        toast.info(`${lead.customer.full_name} marked as lost`);
    } catch (error) {
        toast.error(errorMessage(error));
    }
}
</script>

<template>
    <div class="flex h-full flex-col">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="page-title">Sales pipeline</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ openCount }} open leads<span v-if="!auth.can('view_financials')"> assigned to you</span> · drag a card to move it
                </p>
            </div>
            <button class="btn btn-primary" @click="showNewLead = true">+ New lead</button>
        </div>

        <div v-if="loading && !columns.length" class="grid grid-cols-6 gap-4">
            <div v-for="n in 6" :key="n" class="skeleton h-96" />
        </div>

        <div v-else class="board">
            <section
                v-for="column in columns"
                :key="column.stage"
                class="column"
                :class="{
                    'is-target': canDrop(column.stage),
                    'is-hover': hoverStage === column.stage && canDrop(column.stage),
                    'is-disabled': dragging && !canDrop(column.stage) && dragging.stage !== column.stage,
                    'is-closed': ['won', 'lost'].includes(column.stage),
                }"
                @dragover="canDrop(column.stage) && ($event.preventDefault(), (hoverStage = column.stage))"
                @dragleave="hoverStage === column.stage && (hoverStage = null)"
                @drop.prevent="onDrop(column.stage)"
            >
                <header class="column__header">
                    <span class="dot" :class="`dot--${column.stage}`" />
                    <h2 class="text-sm font-semibold text-slate-800">{{ column.label }}</h2>
                    <span class="ml-auto rounded-full bg-white px-2 text-xs font-medium text-slate-500 tabular-nums">{{ column.leads.length }}</span>
                </header>
                <p v-if="['won', 'lost'].includes(column.stage)" class="-mt-1 mb-2 px-1 text-[11px] text-slate-400">Last 30 days</p>

                <TransitionGroup tag="div" name="card" class="flex min-h-24 flex-col gap-2.5">
                    <LeadCard
                        v-for="lead in column.leads"
                        :key="lead.id"
                        :lead="lead"
                        :dragging="dragging?.id === lead.id"
                        @dragstart="onDragStart(lead, $event)"
                        @dragend="onDragEnd"
                        @move="(stage) => requestMove(lead, stage)"
                    />
                </TransitionGroup>
            </section>
        </div>

        <CloseDealModal v-model:open="showClose" :lead="closing" />
        <NewLeadModal v-model:open="showNewLead" />

        <ModalDialog :open="losing !== null" title="Mark lead as lost" :description="losing?.customer.full_name" @update:open="(v) => !v && (losing = null)">
            <label class="label" for="lost-reason">Reason</label>
            <select id="lost-reason" v-model="lostReason" class="select">
                <option v-for="reason in LOST_REASONS" :key="reason">{{ reason }}</option>
            </select>
            <template #footer>
                <button class="btn btn-secondary" @click="losing = null">Cancel</button>
                <button class="btn btn-danger" @click="confirmLost">Mark lost</button>
            </template>
        </ModalDialog>
    </div>
</template>

<style lang="scss" scoped>
@use '@scss/tokens' as *;

.board {
    display: grid;
    grid-template-columns: repeat(6, minmax(15rem, 1fr));
    gap: 1rem;
    overflow-x: auto;
    padding-bottom: 1rem;
}

.column {
    padding: 0.75rem;
    border: 1px dashed transparent;
    border-radius: $radius;
    background: $slate-100;
    transition: background-color 120ms $ease-out, border-color 120ms $ease-out, opacity 120ms;

    &.is-closed {
        background: color-mix(in srgb, $slate-100 60%, #fff);
    }

    &.is-target {
        border-color: $brand-300;
        background: $brand-50;
    }

    &.is-hover {
        border-style: solid;
        border-color: $brand-500;
    }

    &.is-disabled {
        opacity: 0.45;
    }

    &__header {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 0.75rem;
        padding: 0 0.25rem;
    }
}

.dot {
    width: 0.5rem;
    height: 0.5rem;
    border-radius: 999px;

    $stage-colors: (
        new: #0ea5e9,
        contacted: $brand-500,
        test_drive: #8b5cf6,
        negotiation: $warning,
        won: $success,
        lost: $danger,
    );

    @each $stage, $color in $stage-colors {
        &--#{$stage} {
            background: $color;
        }
    }
}

.card-move,
.card-enter-active,
.card-leave-active {
    transition: all 220ms $ease-out;
}

.card-enter-from,
.card-leave-to {
    opacity: 0;
    transform: scale(0.96);
}

.card-leave-active {
    position: absolute;
}
</style>
