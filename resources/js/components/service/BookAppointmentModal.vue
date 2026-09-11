<script setup>
import { computed, reactive, ref, watch } from 'vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import { useToast } from '@/composables/useToast';
import { errorMessage, http, validationErrors } from '@/lib/http';
import { SERVICE_TYPES } from '@/lib/constants';
import { debounce } from '@/lib/debounce';

const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({
    technicians: { type: Array, required: true },
    defaultDate: { type: String, required: true },
});
const emit = defineEmits(['booked']);

const toast = useToast();

const SLOTS = Array.from({ length: 18 }, (_, i) => {
    const minutes = 8 * 60 + i * 30;
    return `${String(Math.floor(minutes / 60)).padStart(2, '0')}:${String(minutes % 60).padStart(2, '0')}`;
});

const form = reactive({});
const customer = ref(null);
const customerQuery = ref('');
const matches = ref([]);
const errors = ref({});
const busy = ref(false);

watch(open, (visible) => {
    if (!visible) return;
    Object.assign(form, {
        vehicle_description: '',
        vin: '',
        service_type: 'oil_change',
        date: props.defaultDate,
        time: '09:00',
        technician_id: props.technicians[0]?.id ?? null,
        notes: '',
    });
    customer.value = null;
    customerQuery.value = '';
    errors.value = {};
});

const duration = computed(() => SERVICE_TYPES.find((t) => t.value === form.service_type)?.minutes ?? 60);

const searchCustomers = debounce(async (term) => {
    if (term.trim().length < 2) {
        matches.value = [];
        return;
    }
    matches.value = (await http.get('/customers', { params: { search: term, per_page: 6 } })).data.data;
}, 250);

watch(customerQuery, searchCustomers);

async function submit() {
    busy.value = true;
    errors.value = {};

    try {
        const { data } = await http.post('/appointments', {
            customer_id: customer.value?.id,
            technician_id: form.technician_id,
            vehicle_description: form.vehicle_description,
            vin: form.vin || null,
            service_type: form.service_type,
            scheduled_at: `${form.date} ${form.time}`,
            notes: form.notes || null,
        });
        toast.success(`Booked ${data.data.service_label} for ${data.data.customer.full_name}`);
        emit('booked', data.data);
        open.value = false;
    } catch (error) {
        errors.value = validationErrors(error);
        if (!Object.keys(errors.value).length) toast.error(errorMessage(error));
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <ModalDialog v-model:open="open" title="Book service" description="Technician availability is checked when you save.">
        <form id="book-service" class="grid grid-cols-2 gap-4" @submit.prevent="submit">
            <div class="relative col-span-2">
                <label class="label" for="customer">Customer</label>
                <div v-if="customer" class="flex items-center justify-between rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm">
                    <span><strong>{{ customer.full_name }}</strong> <span class="text-slate-500">· {{ customer.phone }}</span></span>
                    <button type="button" class="text-xs font-semibold text-indigo-700" @click="customer = null">Change</button>
                </div>
                <template v-else>
                    <input id="customer" v-model="customerQuery" class="input" :class="{ 'has-error': errors.customer_id }" placeholder="Search by name, phone or email" autocomplete="off" />
                    <ul v-if="matches.length" class="absolute inset-x-0 z-10 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
                        <li v-for="m in matches" :key="m.id">
                            <button type="button" class="flex w-full justify-between px-3 py-2 text-left text-sm hover:bg-slate-50" @click="customer = m; matches = []">
                                <span>{{ m.full_name }}</span><span class="text-slate-500">{{ m.phone }}</span>
                            </button>
                        </li>
                    </ul>
                </template>
                <p v-if="errors.customer_id" class="field-error">Choose a customer.</p>
            </div>

            <div class="col-span-2">
                <label class="label" for="vehicle_description">Vehicle</label>
                <input id="vehicle_description" v-model="form.vehicle_description" class="input" :class="{ 'has-error': errors.vehicle_description }" placeholder="2021 Honda CR-V" required />
            </div>

            <div class="col-span-2">
                <label class="label" for="service_type">Service</label>
                <select id="service_type" v-model="form.service_type" class="select">
                    <option v-for="t in SERVICE_TYPES" :key="t.value" :value="t.value">{{ t.label }} ({{ t.minutes }} min)</option>
                </select>
            </div>

            <div>
                <label class="label" for="date">Date</label>
                <input id="date" v-model="form.date" type="date" class="input" :class="{ 'has-error': errors.scheduled_at }" required />
            </div>
            <div>
                <label class="label" for="time">Start</label>
                <select id="time" v-model="form.time" class="select">
                    <option v-for="slot in SLOTS" :key="slot" :value="slot">{{ slot }}</option>
                </select>
            </div>
            <p v-if="errors.scheduled_at" class="field-error col-span-2 -mt-2">{{ errors.scheduled_at[0] }}</p>

            <div class="col-span-2">
                <label class="label" for="technician">Technician</label>
                <select id="technician" v-model="form.technician_id" class="select" :class="{ 'has-error': errors.technician_id }">
                    <option :value="null">Unassigned</option>
                    <option v-for="t in technicians" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
                <p v-if="errors.technician_id" class="field-error">{{ errors.technician_id[0] }}</p>
                <p v-else class="mt-1 text-xs text-slate-500">Blocks {{ duration }} minutes on their schedule.</p>
            </div>
        </form>

        <template #footer>
            <button type="button" class="btn btn-secondary" @click="open = false">Cancel</button>
            <button type="submit" form="book-service" class="btn btn-primary" :disabled="busy">{{ busy ? 'Booking…' : 'Book appointment' }}</button>
        </template>
    </ModalDialog>
</template>
