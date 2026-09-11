<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import StatusPill from '@/components/ui/StatusPill.vue';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { errorMessage, http, validationErrors } from '@/lib/http';
import { date, km, money } from '@/lib/format';

const props = defineProps({ id: { type: String, required: true } });

const auth = useAuthStore();
const router = useRouter();
const toast = useToast();

const vehicle = ref(null);
const notFound = ref(false);
const newPrice = ref(null);
const priceError = ref('');
const saving = ref(false);

const canEdit = computed(() => auth.can('manage_inventory') && vehicle.value?.status !== 'sold');
const margin = computed(() =>
    vehicle.value?.cost !== undefined ? ((vehicle.value.projected_gross / vehicle.value.list_price) * 100).toFixed(1) : null,
);

onMounted(async () => {
    try {
        vehicle.value = (await http.get(`/vehicles/${props.id}`)).data.data;
        newPrice.value = vehicle.value.list_price;
    } catch (error) {
        if (error.response?.status === 404) notFound.value = true;
        else toast.error(errorMessage(error));
    }
});

async function savePrice() {
    saving.value = true;
    priceError.value = '';
    try {
        vehicle.value = (await http.patch(`/vehicles/${props.id}`, { list_price: newPrice.value })).data.data;
        toast.success(`Price updated to ${money(vehicle.value.list_price)}`);
    } catch (error) {
        priceError.value = validationErrors(error).list_price?.[0] ?? errorMessage(error);
    } finally {
        saving.value = false;
    }
}

function buildPayment() {
    router.push({ name: 'finance', query: { price: vehicle.value.list_price, vehicle: vehicle.value.title } });
}
</script>

<template>
    <div class="mx-auto max-w-5xl">
        <RouterLink :to="{ name: 'inventory' }" class="text-sm font-medium text-slate-500 hover:text-slate-900">← Back to inventory</RouterLink>

        <div v-if="notFound" class="card mt-6 py-16 text-center text-slate-500">That unit doesn't exist (or was removed).</div>

        <div v-else-if="!vehicle" class="mt-6 space-y-4">
            <div class="skeleton h-10 w-2/3" />
            <div class="skeleton h-64" />
        </div>

        <template v-else>
            <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="page-title">{{ vehicle.year }} {{ vehicle.make }} {{ vehicle.model }}</h1>
                        <StatusPill :status="vehicle.status" :label="vehicle.status_label" />
                    </div>
                    <p class="mt-1 text-sm text-slate-500">{{ vehicle.trim }} · {{ vehicle.condition_label }} · Stock #{{ vehicle.stock_number }}</p>
                </div>
                <button v-if="vehicle.status !== 'sold'" class="btn btn-primary" @click="buildPayment">Build a payment →</button>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-3">
                <section class="card lg:col-span-2">
                    <h2 class="card-title">Specifications</h2>
                    <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-4 text-sm sm:grid-cols-3">
                        <div v-for="[label, value] in [
                            ['VIN', vehicle.vin],
                            ['Body', vehicle.body_type === 'suv' ? 'SUV' : vehicle.body_type],
                            ['Fuel', vehicle.fuel_type],
                            ['Colour', vehicle.exterior_color],
                            ['Odometer', km(vehicle.mileage)],
                            ['Stocked', `${date(vehicle.stocked_at)} (${vehicle.days_in_stock} days)`],
                        ]" :key="label">
                            <dt class="text-xs text-slate-400">{{ label }}</dt>
                            <dd class="mt-0.5 font-medium text-slate-800 capitalize">{{ value }}</dd>
                        </div>
                    </dl>

                    <div v-if="vehicle.sale" class="mt-6 rounded-lg bg-slate-50 p-4 text-sm">
                        <p class="font-semibold text-slate-900">Sold {{ date(vehicle.sale.sold_at) }}</p>
                        <p class="mt-1 text-slate-600">
                            To {{ vehicle.sale.customer.full_name }} by {{ vehicle.sale.salesperson.name }} for
                            <strong>{{ money(vehicle.sale.sale_price) }}</strong>
                            <span v-if="vehicle.sale.finance_term_months"> · financed {{ vehicle.sale.finance_term_months }} mo @ {{ vehicle.sale.finance_apr }}%</span>
                        </p>
                    </div>
                </section>

                <section class="card space-y-4">
                    <h2 class="card-title">Pricing</h2>
                    <div>
                        <p class="text-xs text-slate-400">List price</p>
                        <p class="text-3xl font-semibold tracking-tight tabular-nums">{{ money(vehicle.list_price) }}</p>
                    </div>

                    <div v-if="vehicle.cost !== undefined" class="grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-3 text-sm">
                        <div>
                            <p class="text-xs text-slate-400">Cost</p>
                            <p class="font-medium tabular-nums">{{ money(vehicle.cost) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Projected gross</p>
                            <p class="font-medium tabular-nums" :class="vehicle.projected_gross < 0 ? 'text-rose-600' : 'text-emerald-700'">
                                {{ money(vehicle.projected_gross) }} <span class="text-xs text-slate-400">({{ margin }}%)</span>
                            </p>
                        </div>
                    </div>

                    <form v-if="canEdit" class="border-t border-slate-100 pt-4" @submit.prevent="savePrice">
                        <label class="label" for="new-price">Adjust price</label>
                        <div class="flex gap-2">
                            <input id="new-price" v-model.number="newPrice" type="number" step="100" min="0" class="input" />
                            <button class="btn btn-secondary" :disabled="saving || newPrice === vehicle.list_price">Save</button>
                        </div>
                        <p v-if="priceError" class="field-error">{{ priceError }}</p>
                    </form>
                </section>
            </div>
        </template>
    </div>
</template>
