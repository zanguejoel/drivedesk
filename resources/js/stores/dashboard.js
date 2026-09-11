import { defineStore } from 'pinia';
import { http } from '@/lib/http';

/**
 * Written as an options-style store on purpose: it's the shape most Vuex code
 * migrates into (state / getters / actions), next to the setup-style stores.
 */
export const useDashboardStore = defineStore('dashboard', {
    state: () => ({
        data: null,
        loading: false,
        loadedAt: null,
    }),

    getters: {
        kpis: (state) => state.data?.kpis ?? null,
        salesTrend: (state) => state.data?.monthly_sales ?? [],
        unitsDelta(state) {
            const sales = state.data?.kpis?.sales;
            if (!sales?.units_prior) return null;
            return Math.round(((sales.units_mtd - sales.units_prior) / sales.units_prior) * 100);
        },
        isStale: (state) => !state.loadedAt || Date.now() - state.loadedAt > 60_000,
    },

    actions: {
        async load({ force = false } = {}) {
            if (!force && !this.isStale) return;

            this.loading = true;
            try {
                this.data = (await http.get('/reports/dashboard')).data;
                this.loadedAt = Date.now();
            } finally {
                this.loading = false;
            }
        },
    },
});
