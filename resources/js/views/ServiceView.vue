<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import StatusPill from '@/components/ui/StatusPill.vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import BookAppointmentModal from '@/components/service/BookAppointmentModal.vue';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { errorMessage, http, validationErrors } from '@/lib/http';
import { addDays, isoDate, startOfWeek } from '@/lib/dates';
import { money, time } from '@/lib/format';

const auth = useAuthStore();
const toast = useToast();

const weekStart = ref(startOfWeek(new Date()));
const selected = ref(isoDate(new Date()));
const appointments = ref([]);
const technicians = ref([]);
const loading = ref(false);
const showBook = ref(false);
const completing = ref(null);
const completion = reactive({ labor_hours: 1, parts_cost: 0 });

const localDay = (iso) => isoDate(new Date(iso));

const days = computed(() =>
    Array.from({ length: 6 }, (_, i) => {
        const day = addDays(weekStart.value, i);
        const iso = isoDate(day);
        return {
            iso,
            weekday: day.toLocaleDateString('en-CA', { weekday: 'short' }),
            date: day.getDate(),
            isToday: iso === isoDate(new Date()),
            count: appointments.value.filter((a) => localDay(a.scheduled_at) === iso && a.status !== 'cancelled').length,
        };
    }),
);

const dayItems = computed(() => appointments.value.filter((a) => localDay(a.scheduled_at) === selected.value));

const lanes = computed(() => {
    const lanes = technicians.value.map((tech) => ({
        key: tech.id,
        title: tech.name,
        items: dayItems.value.filter((a) => a.technician?.id === tech.id),
    }));
    const unassigned = dayItems.value.filter((a) => !a.technician);
    if (unassigned.length) lanes.push({ key: 'none', title: 'Unassigned', items: unassigned });
    return lanes;
});

const totals = computed(() => {
    const active = dayItems.value.filter((a) => a.status !== 'cancelled');
    return {
        booked: active.length,
        hours: active.reduce((sum, a) => sum + a.duration_minutes / 60, 0),
        invoiced: active.filter((a) => a.status === 'completed').reduce((sum, a) => sum + a.invoice_total, 0),
    };
});

const weekLabel = computed(() => {
    const end = addDays(weekStart.value, 5);
    const fmt = { month: 'short', day: 'numeric' };
    return `${weekStart.value.toLocaleDateString('en-CA', fmt)} – ${end.toLocaleDateString('en-CA', fmt)}`;
});

async function load() {
    loading.value = true;
    try {
        const params = { from: isoDate(weekStart.value), to: isoDate(addDays(weekStart.value, 6)) };
        const [list, staff] = await Promise.all([
            http.get('/appointments', { params }),
            technicians.value.length ? null : http.get('/staff', { params: { role: 'service' } }),
        ]);
        appointments.value = list.data.data;
        if (staff) technicians.value = staff.data.data;
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        loading.value = false;
    }
}

function shiftWeek(weeks) {
    weekStart.value = addDays(weekStart.value, weeks * 7);
    selected.value = isoDate(weekStart.value);
}

watch(weekStart, load);

onMounted(async () => {
    if (!days.value.some((d) => d.iso === selected.value)) selected.value = days.value[0].iso; // Sunday
    await load();
});

async function update(appointment, payload, message) {
    try {
        const { data } = await http.patch(`/appointments/${appointment.id}`, payload);
        appointments.value.splice(appointments.value.findIndex((a) => a.id === appointment.id), 1, data.data);
        toast.success(message);
        return true;
    } catch (error) {
        toast.error(Object.values(validationErrors(error))[0]?.[0] ?? errorMessage(error));
        return false;
    }
}

function startCompleting(appointment) {
    completing.value = appointment;
    completion.labor_hours = Math.round((appointment.duration_minutes / 60) * 10) / 10;
    completion.parts_cost = 0;
}

async function complete() {
    const appointment = completing.value;
    const ok = await update(appointment, { status: 'completed', ...completion }, `${appointment.customer.full_name}'s ${appointment.service_label.toLowerCase()} is done`);
    if (ok) completing.value = null;
}

function onBooked(appointment) {
    if (localDay(appointment.scheduled_at) >= isoDate(weekStart.value) && localDay(appointment.scheduled_at) <= isoDate(addDays(weekStart.value, 6))) {
        appointments.value.push(appointment);
        appointments.value.sort((a, b) => a.scheduled_at.localeCompare(b.scheduled_at));
    }
}
</script>

<template>
    <div class="mx-auto max-w-7xl">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="page-title">Service lane</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ totals.booked }} jobs · {{ totals.hours.toFixed(1) }} shop hours booked · {{ money(totals.invoiced) }} invoiced
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button class="btn btn-secondary btn-sm" aria-label="Previous week" @click="shiftWeek(-1)">←</button>
                <span class="w-36 text-center text-sm font-medium text-slate-700">{{ weekLabel }}</span>
                <button class="btn btn-secondary btn-sm" aria-label="Next week" @click="shiftWeek(1)">→</button>
                <button v-if="auth.can('book_service')" class="btn btn-primary ml-2" @click="showBook = true">+ Book service</button>
            </div>
        </div>

        <nav class="mb-6 grid grid-cols-6 gap-2" aria-label="Day">
            <button v-for="d in days" :key="d.iso" class="day" :class="{ 'is-active': d.iso === selected, 'is-today': d.isToday }" @click="selected = d.iso">
                <span class="text-xs tracking-wide uppercase">{{ d.weekday }}</span>
                <span class="text-lg font-semibold tabular-nums">{{ d.date }}</span>
                <span class="text-[11px]">{{ d.count }} jobs</span>
            </button>
        </nav>

        <div class="grid gap-5" :class="lanes.length > 2 ? 'lg:grid-cols-3' : 'md:grid-cols-2'">
            <section v-for="lane in lanes" :key="lane.key" class="space-y-3">
                <h2 class="flex items-center justify-between text-sm font-semibold text-slate-800">
                    {{ lane.title }}
                    <span class="text-xs font-normal text-slate-500">{{ lane.items.length }} jobs</span>
                </h2>

                <p v-if="!lane.items.length" class="rounded-xl border border-dashed border-slate-300 py-10 text-center text-sm text-slate-400">
                    {{ loading ? 'Loading…' : 'Nothing booked' }}
                </p>

                <article v-for="a in lane.items" :key="a.id" class="job" :class="`job--${a.status}`">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 tabular-nums">{{ time(a.scheduled_at) }} – {{ time(a.ends_at) }}</p>
                            <p class="mt-0.5 font-semibold text-slate-900">{{ a.service_label }}</p>
                            <p class="text-sm text-slate-600">{{ a.customer.full_name }} · {{ a.vehicle_description }}</p>
                        </div>
                        <StatusPill :status="a.status" :label="a.status_label" />
                    </div>

                    <p v-if="a.status === 'completed'" class="mt-2 text-xs text-slate-500 tabular-nums">
                        {{ a.labor_hours }} h labour + {{ money(a.parts_cost, { cents: true }) }} parts = <strong class="text-slate-800">{{ money(a.invoice_total, { cents: true }) }}</strong>
                    </p>

                    <div v-if="auth.can('book_service') && ['scheduled', 'in_progress'].includes(a.status)" class="mt-3 flex gap-2">
                        <button v-if="a.status === 'scheduled'" class="btn btn-secondary btn-sm" @click="update(a, { status: 'in_progress' }, 'Job started')">Start job</button>
                        <button class="btn btn-secondary btn-sm" @click="startCompleting(a)">Complete…</button>
                        <button v-if="a.status === 'scheduled'" class="btn btn-ghost btn-sm ml-auto text-rose-600" @click="update(a, { status: 'cancelled' }, 'Appointment cancelled')">Cancel</button>
                    </div>
                </article>
            </section>
        </div>

        <BookAppointmentModal v-model:open="showBook" :technicians="technicians" :default-date="selected" @booked="onBooked" />

        <ModalDialog :open="completing !== null" title="Complete job" :description="completing ? `${completing.service_label} · ${completing.customer.full_name}` : ''" size="max-w-sm" @update:open="(v) => !v && (completing = null)">
            <form id="complete-job" class="grid grid-cols-2 gap-4" @submit.prevent="complete">
                <div>
                    <label class="label" for="labor">Labour hours</label>
                    <input id="labor" v-model.number="completion.labor_hours" type="number" min="0" max="24" step="0.1" class="input" required />
                </div>
                <div>
                    <label class="label" for="parts">Parts ($)</label>
                    <input id="parts" v-model.number="completion.parts_cost" type="number" min="0" step="0.01" class="input" />
                </div>
                <p v-if="completing" class="col-span-2 text-sm text-slate-600">
                    Invoice total:
                    <strong class="tabular-nums">{{ money(completion.labor_hours * completing.labor_rate + (completion.parts_cost || 0), { cents: true }) }}</strong>
                    <span class="text-slate-400"> at {{ money(completing.labor_rate) }}/h</span>
                </p>
            </form>
            <template #footer>
                <button class="btn btn-secondary" @click="completing = null">Cancel</button>
                <button type="submit" form="complete-job" class="btn btn-primary">Mark complete</button>
            </template>
        </ModalDialog>
    </div>
</template>

<style lang="scss" scoped>
@use '@scss/tokens' as *;
@use '@scss/mixins' as *;

.day {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.1rem;
    padding: 0.6rem 0.25rem;
    border: 1px solid $slate-200;
    border-radius: $radius;
    background: #fff;
    color: $slate-500;
    transition: all 120ms $ease-out;

    &:hover {
        border-color: $slate-300;
    }

    &.is-today {
        border-color: $brand-300;
    }

    &.is-active {
        border-color: $brand-600;
        background: $brand-600;
        color: #fff;
    }
}

.job {
    @include card(0.9rem 1rem);
    border-left: 3px solid $slate-300;

    &--scheduled {
        border-left-color: #0ea5e9;
    }

    &--in_progress {
        border-left-color: $warning;
    }

    &--completed {
        border-left-color: $success;
    }

    &--cancelled {
        opacity: 0.55;
    }
}
</style>
