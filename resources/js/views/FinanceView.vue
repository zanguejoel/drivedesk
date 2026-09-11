<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useToast } from '@/composables/useToast';
import { errorMessage, http } from '@/lib/http';
import { FINANCE_TERMS } from '@/lib/constants';
import { money } from '@/lib/format';
import { quote } from '@/lib/loan';

const route = useRoute();
const toast = useToast();

const form = reactive({
    price: Number(route.query.price) || 42999,
    tradeIn: 0,
    downPayment: 3000,
    apr: 6.99,
    months: 72,
});
const vehicleTitle = route.query.vehicle ?? null;

const official = ref(null);
const busy = ref(false);

// Instant, client-side — recalculated on every keystroke.
const preview = computed(() => quote(form));

const comparison = computed(() => [48, 60, 72, 84].map((months) => ({ months, ...quote({ ...form, months }) })));

const split = computed(() => {
    const total = preview.value.financed + preview.value.totalInterest || 1;
    return {
        principal: (preview.value.financed / total) * 100,
        interest: (preview.value.totalInterest / total) * 100,
    };
});

// Any edit invalidates the server quote.
watch(form, () => (official.value = null), { deep: true });

const yearly = computed(() => {
    if (!official.value) return [];
    const years = [];
    for (const row of official.value.schedule) {
        const index = Math.ceil(row.month / 12) - 1;
        years[index] ??= { year: index + 1, principal: 0, interest: 0, balance: 0 };
        years[index].principal += row.principal;
        years[index].interest += row.interest;
        years[index].balance = row.balance;
    }
    return years;
});

async function getOfficialQuote() {
    busy.value = true;
    try {
        const { data } = await http.post('/finance/quote', {
            price: form.price,
            trade_in: form.tradeIn,
            down_payment: form.downPayment,
            apr: form.apr,
            term_months: form.months,
        });
        official.value = data.data;
    } catch (error) {
        toast.error(errorMessage(error));
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-6xl">
        <h1 class="page-title">Payment calculator</h1>
        <p class="mt-1 text-sm text-slate-500">
            <template v-if="vehicleTitle">Structuring a deal on the <strong class="text-slate-700">{{ vehicleTitle }}</strong>. </template>
            Alberta: 5% GST, charged on the price after trade-in.
        </p>

        <div class="mt-6 grid gap-6 lg:grid-cols-[22rem_1fr]">
            <form class="card space-y-4" @submit.prevent="getOfficialQuote">
                <div>
                    <label class="label" for="price">Vehicle price</label>
                    <input id="price" v-model.number="form.price" type="number" min="1" step="100" class="input" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label" for="trade">Trade-in</label>
                        <input id="trade" v-model.number="form.tradeIn" type="number" min="0" step="100" class="input" />
                    </div>
                    <div>
                        <label class="label" for="down">Down payment</label>
                        <input id="down" v-model.number="form.downPayment" type="number" min="0" step="100" class="input" />
                    </div>
                </div>
                <div>
                    <div class="flex items-baseline justify-between">
                        <label class="label" for="apr">Interest rate (APR)</label>
                        <span class="text-sm font-semibold text-slate-800 tabular-nums">{{ form.apr.toFixed(2) }}%</span>
                    </div>
                    <input id="apr" v-model.number="form.apr" type="range" min="0" max="15" step="0.01" class="w-full accent-indigo-600" />
                </div>
                <div>
                    <p class="label">Term</p>
                    <div class="flex flex-wrap gap-2">
                        <button v-for="term in FINANCE_TERMS" :key="term" type="button" class="chip" :class="{ 'is-active': form.months === term }" @click="form.months = term">
                            {{ term }} mo
                        </button>
                    </div>
                </div>
                <button class="btn btn-primary w-full" :disabled="busy">{{ busy ? 'Calculating…' : 'Get full amortization schedule' }}</button>
            </form>

            <div class="space-y-6">
                <section class="card">
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Estimated payment</p>
                            <p class="mt-1 text-4xl font-semibold tracking-tight text-slate-900 tabular-nums">
                                {{ money(preview.payment, { cents: true }) }}<span class="text-lg font-medium text-slate-400">/mo</span>
                            </p>
                        </div>
                        <dl class="grid grid-cols-3 gap-6 text-sm">
                            <div>
                                <dt class="text-xs text-slate-400">GST</dt>
                                <dd class="font-medium tabular-nums">{{ money(preview.tax) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Financed</dt>
                                <dd class="font-medium tabular-nums">{{ money(preview.financed) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Total interest</dt>
                                <dd class="font-medium tabular-nums">{{ money(preview.totalInterest) }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-6">
                        <div class="flex h-3 overflow-hidden rounded-full bg-slate-100">
                            <div class="bg-indigo-500" :style="{ width: `${split.principal}%` }" />
                            <div class="bg-amber-400" :style="{ width: `${split.interest}%` }" />
                        </div>
                        <div class="mt-2 flex gap-4 text-xs text-slate-500">
                            <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-indigo-500" /> Principal</span>
                            <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-amber-400" /> Interest</span>
                        </div>
                    </div>
                </section>

                <section class="card card--flush">
                    <h2 class="card-title px-5 pt-5 pb-3">Compare terms</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Term</th>
                                <th class="num">Monthly</th>
                                <th class="num">Total interest</th>
                                <th class="num">Total cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in comparison" :key="row.months" :class="{ 'bg-indigo-50/60': row.months === form.months }">
                                <td class="font-medium">{{ row.months }} months</td>
                                <td class="num">{{ money(row.payment, { cents: true }) }}</td>
                                <td class="num">{{ money(row.totalInterest) }}</td>
                                <td class="num">{{ money(row.totalCost) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <section v-if="official" class="card card--flush">
                    <div class="flex items-baseline justify-between px-5 pt-5 pb-3">
                        <h2 class="card-title">Amortization by year</h2>
                        <p class="text-xs text-slate-500">Server quote · {{ official.term_months }} payments of {{ money(official.monthly_payment, { cents: true }) }}</p>
                    </div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Year</th>
                                <th class="num">Principal</th>
                                <th class="num">Interest</th>
                                <th class="num">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="y in yearly" :key="y.year">
                                <td>Year {{ y.year }}</td>
                                <td class="num">{{ money(y.principal, { cents: true }) }}</td>
                                <td class="num">{{ money(y.interest, { cents: true }) }}</td>
                                <td class="num">{{ money(y.balance, { cents: true }) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>
        </div>
    </div>
</template>
