<script setup>
import { reactive, ref, watch } from 'vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import { usePipelineStore } from '@/stores/pipeline';
import { useToast } from '@/composables/useToast';
import { errorMessage, http, validationErrors } from '@/lib/http';
import { LEAD_SOURCES } from '@/lib/constants';
import { debounce } from '@/lib/debounce';
import { money } from '@/lib/format';

const open = defineModel('open', { type: Boolean, default: false });

const pipeline = usePipelineStore();
const toast = useToast();

const blank = () => ({ first_name: '', last_name: '', phone: '', email: '', source: 'walk_in', notes: '' });
const form = reactive(blank());
const vehicle = ref(null);
const vehicleQuery = ref('');
const matches = ref([]);
const errors = ref({});
const busy = ref(false);

watch(open, (visible) => {
    if (!visible) return;
    Object.assign(form, blank());
    vehicle.value = null;
    vehicleQuery.value = '';
    matches.value = [];
    errors.value = {};
});

const searchVehicles = debounce(async (term) => {
    if (term.trim().length < 2) {
        matches.value = [];
        return;
    }
    const { data } = await http.get('/vehicles', { params: { search: term, status: 'available', per_page: 5 } });
    matches.value = data.data;
}, 250);

watch(vehicleQuery, searchVehicles);

function pick(v) {
    vehicle.value = v;
    matches.value = [];
    vehicleQuery.value = '';
}

async function submit() {
    busy.value = true;
    errors.value = {};

    try {
        const lead = await pipeline.createLead({
            customer: { first_name: form.first_name, last_name: form.last_name, phone: form.phone || null, email: form.email || null, province: 'AB' },
            vehicle_id: vehicle.value?.id ?? null,
            source: form.source,
            notes: form.notes || null,
        });
        toast.success(`Lead created for ${lead.customer.full_name}`);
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
    <ModalDialog v-model:open="open" title="New lead" description="Capture a walk-in, call or web enquiry.">
        <form id="new-lead" class="grid grid-cols-2 gap-4" @submit.prevent="submit">
            <div>
                <label class="label" for="first_name">First name</label>
                <input id="first_name" v-model="form.first_name" class="input" :class="{ 'has-error': errors['customer.first_name'] }" required autofocus />
                <p v-if="errors['customer.first_name']" class="field-error">{{ errors['customer.first_name'][0] }}</p>
            </div>
            <div>
                <label class="label" for="last_name">Last name</label>
                <input id="last_name" v-model="form.last_name" class="input" :class="{ 'has-error': errors['customer.last_name'] }" required />
            </div>
            <div>
                <label class="label" for="phone">Phone</label>
                <input id="phone" v-model="form.phone" type="tel" class="input" placeholder="780-555-0100" />
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input id="email" v-model="form.email" type="email" class="input" :class="{ 'has-error': errors['customer.email'] }" />
                <p v-if="errors['customer.email']" class="field-error">{{ errors['customer.email'][0] }}</p>
            </div>

            <div class="col-span-2">
                <label class="label" for="source">Source</label>
                <div id="source" class="flex flex-wrap gap-2">
                    <button v-for="s in LEAD_SOURCES" :key="s.value" type="button" class="chip" :class="{ 'is-active': form.source === s.value }" @click="form.source = s.value">
                        {{ s.label }}
                    </button>
                </div>
            </div>

            <div class="relative col-span-2">
                <label class="label" for="vehicle">Vehicle of interest</label>
                <div v-if="vehicle" class="flex items-center justify-between rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm">
                    <span>
                        <strong>{{ vehicle.title }}</strong>
                        <span class="text-slate-500"> · #{{ vehicle.stock_number }} · {{ money(vehicle.list_price) }}</span>
                    </span>
                    <button type="button" class="text-xs font-semibold text-indigo-700" @click="vehicle = null">Change</button>
                </div>
                <template v-else>
                    <input id="vehicle" v-model="vehicleQuery" class="input" placeholder="Search stock — e.g. “rav4 hybrid”" autocomplete="off" />
                    <ul v-if="matches.length" class="absolute inset-x-0 z-10 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
                        <li v-for="m in matches" :key="m.id">
                            <button type="button" class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-slate-50" @click="pick(m)">
                                <span>{{ m.title }}</span>
                                <span class="text-slate-500 tabular-nums">{{ money(m.list_price) }}</span>
                            </button>
                        </li>
                    </ul>
                </template>
            </div>

            <div class="col-span-2">
                <label class="label" for="notes">Notes</label>
                <textarea id="notes" v-model="form.notes" rows="2" class="input" placeholder="Trade-in, budget, timeline…" />
            </div>
        </form>

        <template #footer>
            <button type="button" class="btn btn-secondary" @click="open = false">Cancel</button>
            <button type="submit" form="new-lead" class="btn btn-primary" :disabled="busy">{{ busy ? 'Saving…' : 'Create lead' }}</button>
        </template>
    </ModalDialog>
</template>
