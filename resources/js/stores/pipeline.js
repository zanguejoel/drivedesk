import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { http } from '@/lib/http';

export const usePipelineStore = defineStore('pipeline', () => {
    const columns = ref([]);
    const loading = ref(false);

    const byStage = computed(() => Object.fromEntries(columns.value.map((column) => [column.stage, column])));

    const openCount = computed(() =>
        columns.value
            .filter((column) => !['won', 'lost'].includes(column.stage))
            .reduce((count, column) => count + column.leads.length, 0),
    );

    async function load() {
        loading.value = true;
        try {
            columns.value = (await http.get('/leads/board')).data.columns;
        } finally {
            loading.value = false;
        }
    }

    function locate(id) {
        for (const column of columns.value) {
            const index = column.leads.findIndex((lead) => lead.id === id);
            if (index !== -1) return { column, index, lead: column.leads[index] };
        }
        return null;
    }

    /**
     * Optimistic move: the card jumps columns immediately, then is swapped for the
     * server's version (fresh allowed_next, timestamps). On failure it goes back
     * exactly where it was and the error is re-thrown for the caller to report.
     */
    async function moveLead(id, stage, extra = {}) {
        const found = locate(id);
        if (!found) return null;

        const { column, index, lead } = found;
        const target = byStage.value[stage];

        column.leads.splice(index, 1);
        target.leads.unshift({ ...lead, stage, days_in_stage: 0 });

        try {
            const { data } = await http.patch(`/leads/${id}/stage`, { stage, ...extra });
            const position = target.leads.findIndex((l) => l.id === id);
            target.leads.splice(position, 1, data.data);
            return data.data;
        } catch (error) {
            const position = target.leads.findIndex((l) => l.id === id);
            if (position !== -1) target.leads.splice(position, 1);
            column.leads.splice(index, 0, lead);
            throw error;
        }
    }

    async function createLead(payload) {
        const { data } = await http.post('/leads', payload);
        byStage.value.new?.leads.unshift(data.data);
        return data.data;
    }

    /** Recording the sale closes the lead server-side; reload to pick up every side effect. */
    async function closeDeal(lead, sale) {
        const { data } = await http.post('/sales', {
            ...sale,
            lead_id: lead.id,
            customer_id: lead.customer.id,
            vehicle_id: lead.vehicle.id,
        });
        await load();
        return data.data;
    }

    return { columns, loading, byStage, openCount, load, moveLead, createLead, closeDeal };
});
