import { defineStore } from 'pinia';
import { computed, reactive, ref } from 'vue';
import { errorMessage, http, isCancelled } from '@/lib/http';

const LIST_FILTERS = ['make', 'condition', 'body_type', 'status'];
const SCALAR_FILTERS = ['search', 'price_max', 'year_min'];

const defaults = () => ({
    search: '',
    make: [],
    condition: [],
    body_type: [],
    status: ['available', 'reserved'],
    price_max: null,
    year_min: null,
    sort: '-stocked_at',
});

export const useInventoryStore = defineStore('inventory', () => {
    const filters = reactive(defaults());
    const page = ref(1);
    const vehicles = ref([]);
    const meta = ref({ current_page: 1, last_page: 1, total: 0, from: 0, to: 0 });
    const facets = ref(null);
    const loading = ref(false);
    const error = ref(null);

    let inflight = null;

    const activeFilterCount = computed(
        () =>
            ['make', 'condition', 'body_type'].reduce((count, key) => count + filters[key].length, 0) +
            SCALAR_FILTERS.filter((key) => filters[key]).length,
    );

    /** Filters as a flat query object — shared by the API call and the URL. */
    function toQuery() {
        const query = { sort: filters.sort };
        for (const key of LIST_FILTERS) if (filters[key].length) query[key] = filters[key].join(',');
        for (const key of SCALAR_FILTERS) if (filters[key]) query[key] = String(filters[key]);
        if (page.value > 1) query.page = String(page.value);
        return query;
    }

    function fromQuery(query) {
        Object.assign(filters, defaults());
        for (const key of LIST_FILTERS) if (query[key]) filters[key] = String(query[key]).split(',');
        for (const key of SCALAR_FILTERS) if (query[key]) filters[key] = key === 'search' ? query[key] : Number(query[key]);
        if (query.sort) filters.sort = query.sort;
        page.value = Number(query.page) || 1;
    }

    async function fetch() {
        // Typing fast fires several requests; abort the stale ones so results never arrive out of order.
        inflight?.abort();
        const controller = (inflight = new AbortController());
        loading.value = true;
        error.value = null;

        try {
            const { data } = await http.get('/vehicles', {
                params: { ...toQuery(), page: page.value, per_page: 12 },
                signal: controller.signal,
            });
            vehicles.value = data.data;
            meta.value = data.meta;
        } catch (e) {
            if (!isCancelled(e)) error.value = errorMessage(e);
        } finally {
            if (inflight === controller) loading.value = false;
        }
    }

    async function loadFacets() {
        if (!facets.value) {
            facets.value = (await http.get('/vehicles/facets')).data;
        }
    }

    function toggle(key, value) {
        const list = filters[key];
        const index = list.indexOf(value);
        index === -1 ? list.push(value) : list.splice(index, 1);
    }

    function reset() {
        Object.assign(filters, defaults());
        page.value = 1;
    }

    return { filters, page, vehicles, meta, facets, loading, error, activeFilterCount, toQuery, fromQuery, fetch, loadFacets, toggle, reset };
});
