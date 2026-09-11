<script setup>
import { computed, reactive, ref, watch } from 'vue';
import ModalDialog from '@/components/ui/ModalDialog.vue';
import { usePipelineStore } from '@/stores/pipeline';
import { useToast } from '@/composables/useToast';
import { errorMessage, validationErrors } from '@/lib/http';
import { FINANCE_TERMS } from '@/lib/constants';
import { money } from '@/lib/format';
import { quote } from '@/lib/loan';

const open = defineModel('open', { type: Boolean, default: false });
const props = defineProps({ lead: { type: Object, default: null } });

const pipeline = usePipelineStore();
const toast = useToast();

const form = reactive({});
const errors = ref({});
const busy = ref(false);

watch(
    () => props.lead,
    (lead) => {
        if (!lead) return;
        Object.assign(form, {
            sale_price: lead.vehicle?.list_price ?? 0,
            trade_in_value: 0,
            down_payment: 2500,
            financed: true,
            finance_term_months: 72,
            finance_apr: 6.99,
        });
        errors.value = {};
    },
    { immediate: true },
);

const estimate = computed(() =>
    form.financed
        ? quote({
              price: Number(form.sale_price) || 0,
              tradeIn: Number(form.trade_in_value) || 0,
              downPayment: Number(form.down_payment) || 0,
              apr: Number(form.finance_apr) || 0,
              months: Number(form.finance_term_months),
          })
        : null,
);

async function submit() {
    busy.value = true;
    errors.value = {};

    try {
        await pipeline.closeDeal(props.lead, {
            sale_price: form.sale_price,
            trade_in_value: form.trade_in_value || 0,
            down_payment: form.down_payment || 0,
            finance_term_months: form.financed ? form.finance_term_months : null,
            finance_apr: form.financed ? form.finance_apr : null,
        });
        toast.success(`Sold! ${props.lead.vehicle.title} → ${props.lead.customer.full_name}`);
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
    <ModalDialog v-model:open="open" title="Close the deal" :description="lead ? `${lead.customer.full_name} · ${lead.vehicle?.title}` : ''">
        <form v-if="lead" id="close-deal" class="grid grid-cols-2 gap-4" @submit.prevent="submit">
            <div class="col-span-2">
                <label class="label" for="sale_price">Sale price</label>
                <input id="sale_price" v-model.number="form.sale_price" type="number" min="1" step="100" class="input" :class="{ 'has-error': errors.sale_price }" required />
                <p class="mt-1 text-xs text-slate-500">Listed at {{ money(lead.vehicle.list_price) }}</p>
                <p v-if="errors.sale_price" class="field-error">{{ errors.sale_price[0] }}</p>
            </div>
            <div>
                <label class="label" for="trade_in">Trade-in value</label>
                <input id="trade_in" v-model.number="form.trade_in_value" type="number" min="0" step="100" class="input" />
            </div>
            <div>
                <label class="label" for="down">Down payment</label>
                <input id="down" v-model.number="form.down_payment" type="number" min="0" step="100" class="input" />
            </div>

            <label class="col-span-2 flex items-center gap-2 text-sm text-slate-700">
                <input v-model="form.financed" type="checkbox" class="size-4 rounded border-slate-300" />
                Financed through the dealership
            </label>

            <template v-if="form.financed">
                <div>
                    <label class="label" for="term">Term</label>
                    <select id="term" v-model.number="form.finance_term_months" class="select">
                        <option v-for="term in FINANCE_TERMS" :key="term" :value="term">{{ term }} months</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="apr">APR %</label>
                    <input id="apr" v-model.number="form.finance_apr" type="number" min="0" max="30" step="0.01" class="input" :class="{ 'has-error': errors.finance_apr }" />
                </div>
                <div class="col-span-2 rounded-lg bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
                    Estimated <strong class="tabular-nums">{{ money(estimate.payment, { cents: true }) }}/mo</strong>
                    on {{ money(estimate.financed) }} financed (incl. {{ money(estimate.tax) }} GST).
                </div>
            </template>

            <ul v-if="errors.vehicle_id || errors.lead_id" class="col-span-2 space-y-1 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <li v-for="message in [...(errors.vehicle_id ?? []), ...(errors.lead_id ?? [])]" :key="message">{{ message }}</li>
            </ul>
        </form>

        <template #footer>
            <button type="button" class="btn btn-secondary" @click="open = false">Cancel</button>
            <button type="submit" form="close-deal" class="btn btn-primary" :disabled="busy">
                {{ busy ? 'Recording…' : 'Record sale' }}
            </button>
        </template>
    </ModalDialog>
</template>
