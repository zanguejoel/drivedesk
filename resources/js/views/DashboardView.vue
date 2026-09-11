<script setup>
import { computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import KpiCard from '@/components/ui/KpiCard.vue';
import BarChart from '@/components/ui/BarChart.vue';
import { useDashboardStore } from '@/stores/dashboard';
import { useAuthStore } from '@/stores/auth';
import { compactMoney, date, money, monthLabel, number, percent } from '@/lib/format';

const dashboard = useDashboardStore();
const auth = useAuthStore();
const { data, kpis, salesTrend, unitsDelta, loading } = storeToRefs(dashboard);

onMounted(() => dashboard.load());

const financials = computed(() => auth.can('view_financials'));

const chart = computed(() =>
    salesTrend.value.map((month, index) => ({
        label: monthLabel(month.period),
        value: month.revenue,
        detail: `${month.units} units`,
        muted: index === salesTrend.value.length - 1, // current month is partial
    })),
);

const yearRevenue = computed(() => salesTrend.value.at(-1)?.running_revenue ?? 0);

const aging = computed(() => {
    const rows = data.value?.inventory_aging ?? [];
    const max = Math.max(...rows.map((r) => r.units), 1);
    return rows.map((row) => ({ ...row, width: `${(row.units / max) * 100}%` }));
});

const funnel = computed(() => data.value?.lead_funnel?.stages ?? []);
</script>

<template>
    <div class="mx-auto max-w-7xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="page-title">Good day, {{ auth.user?.name.split(' ')[0] }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    Month-to-date performance<span v-if="data"> · as of {{ date(data.as_of) }}</span>
                </p>
            </div>
            <button class="btn btn-secondary btn-sm" :disabled="loading" @click="dashboard.load({ force: true })">
                {{ loading ? 'Refreshing…' : '↻ Refresh' }}
            </button>
        </div>

        <!-- KPI row -->
        <div v-if="kpis" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <KpiCard label="Units sold" :value="number(kpis.sales.units_mtd)" :delta="unitsDelta" hint="vs same point last month" />
            <KpiCard label="Sales revenue" :value="compactMoney(kpis.sales.revenue_mtd)" :hint="`${compactMoney(kpis.sales.revenue_prior)} last month`" />
            <KpiCard v-if="financials" label="Front-end gross" :value="compactMoney(kpis.sales.gross_mtd)" :hint="kpis.sales.units_mtd ? `${money(kpis.sales.gross_mtd / kpis.sales.units_mtd)} per unit` : ''" />
            <KpiCard v-else label="Open leads" :value="number(kpis.leads.open)" :hint="`${kpis.leads.new_this_week} new this week`" />
            <KpiCard label="Units in stock" :value="number(kpis.inventory.units)" :hint="`${compactMoney(kpis.inventory.retail_value)} retail · ${kpis.inventory.avg_days_in_stock}d avg age`" />
        </div>
        <div v-else class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div v-for="n in 4" :key="n" class="skeleton h-28" />
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Sales trend -->
            <section class="card lg:col-span-2">
                <div class="mb-4 flex items-baseline justify-between">
                    <h2 class="card-title">Sales revenue · last 12 months</h2>
                    <p class="text-sm text-slate-500">{{ compactMoney(yearRevenue) }} total</p>
                </div>
                <BarChart v-if="chart.length" :data="chart" :format="compactMoney" label="Monthly sales revenue" />
                <div v-else class="skeleton h-48" />
            </section>

            <!-- Inventory aging -->
            <section class="card">
                <h2 class="card-title">Inventory aging</h2>
                <p class="mt-0.5 text-xs text-slate-500">Days since each unit was stocked</p>
                <ul class="mt-5 space-y-4">
                    <li v-for="row in aging" :key="row.bucket">
                        <div class="mb-1.5 flex justify-between text-sm">
                            <span class="font-medium text-slate-700">{{ row.bucket }} days</span>
                            <span class="text-slate-500 tabular-nums">
                                {{ row.units }} units<span v-if="financials && row.capital !== undefined"> · {{ compactMoney(row.capital) }}</span>
                            </span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full" :class="row.bucket === '90+' ? 'bg-rose-500' : row.bucket === '61-90' ? 'bg-amber-500' : 'bg-indigo-500'" :style="{ width: row.width }" />
                        </div>
                    </li>
                </ul>
                <p v-if="aging.at(-1)?.units" class="mt-5 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">
                    {{ aging.at(-1).units }} units are past 90 days — consider a wholesale or price review.
                </p>
            </section>
        </div>

        <div class="grid gap-6 lg:grid-cols-5">
            <!-- Leaderboard -->
            <section class="card card--flush lg:col-span-3">
                <div class="px-5 pt-5 pb-3">
                    <h2 class="card-title">Consultant leaderboard · this month</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Consultant</th>
                                <th class="num">Units</th>
                                <th class="num">Revenue</th>
                                <th v-if="financials" class="num">Gross</th>
                                <th class="num">Close rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in data?.leaderboard ?? []" :key="row.user_id">
                                <td class="w-10 font-semibold text-slate-400">{{ row.rank }}</td>
                                <td class="font-medium text-slate-900">{{ row.name }}</td>
                                <td class="num">{{ row.units }}</td>
                                <td class="num">{{ money(row.revenue) }}</td>
                                <td v-if="financials" class="num">{{ money(row.gross) }}</td>
                                <td class="num">{{ percent(row.close_rate) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Funnel -->
            <section class="card lg:col-span-2">
                <h2 class="card-title">Lead funnel · last 90 days</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Share of new leads that reached each stage<span v-if="data?.lead_funnel?.avg_days_to_close">
                        · {{ data.lead_funnel.avg_days_to_close }} days to close on average</span
                    >
                </p>
                <ul class="mt-5 space-y-3">
                    <li v-for="stage in funnel" :key="stage.stage" class="grid grid-cols-[6.5rem_1fr_3rem] items-center gap-3 text-sm">
                        <span class="text-slate-600">{{ stage.label }}</span>
                        <div class="h-6 overflow-hidden rounded bg-slate-100">
                            <div class="flex h-full items-center rounded bg-gradient-to-r from-indigo-500 to-cyan-400 px-2 text-[11px] font-semibold text-white" :style="{ width: `${Math.max(stage.conversion, 6)}%` }">
                                {{ stage.leads }}
                            </div>
                        </div>
                        <span class="text-right text-slate-500 tabular-nums">{{ stage.conversion }}%</span>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
