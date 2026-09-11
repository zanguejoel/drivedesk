<script setup>
import { onMounted, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { useRoute, useRouter } from 'vue-router';
import StatusPill from '@/components/ui/StatusPill.vue';
import PaginationBar from '@/components/ui/PaginationBar.vue';
import { useInventoryStore } from '@/stores/inventory';
import { SORTS } from '@/lib/constants';
import { debounce } from '@/lib/debounce';
import { km, money } from '@/lib/format';

const inventory = useInventoryStore();
const { filters, vehicles, meta, facets, loading, error, activeFilterCount, page } = storeToRefs(inventory);
const route = useRoute();
const router = useRouter();

// The URL is the source of truth, so filtered views can be bookmarked and shared.
function syncUrlAndFetch() {
    router.replace({ query: inventory.toQuery() });
    inventory.fetch();
}

const refetch = debounce(() => {
    page.value = 1;
    syncUrlAndFetch();
}, 250);

onMounted(async () => {
    inventory.fromQuery(route.query);
    syncUrlAndFetch();
    await inventory.loadFacets();
    watch(filters, refetch, { deep: true });
});

function goToPage(n) {
    page.value = n;
    syncUrlAndFetch();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

const ageTone = (days) => (days > 90 ? 'text-rose-600' : days > 60 ? 'text-amber-600' : 'text-slate-500');
</script>

<template>
    <div class="mx-auto max-w-7xl">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="page-title">Inventory</h1>
                <p class="mt-1 text-sm text-slate-500">{{ meta.total }} units match your filters</p>
            </div>
            <div class="flex items-center gap-2">
                <label for="sort" class="text-sm text-slate-500">Sort</label>
                <select id="sort" v-model="filters.sort" class="select w-48">
                    <option v-for="s in SORTS" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-[16rem_1fr]">
            <!-- Filters -->
            <aside class="space-y-6">
                <div>
                    <label class="label" for="search">Search</label>
                    <input id="search" v-model="filters.search" type="search" class="input" placeholder="Make, model, VIN, stock #" />
                </div>

                <div>
                    <p class="label">Status</p>
                    <div class="flex flex-wrap gap-2">
                        <button v-for="s in facets?.statuses ?? []" :key="s.value" class="chip" :class="{ 'is-active': filters.status.includes(s.value) }" @click="inventory.toggle('status', s.value)">
                            {{ s.label }}
                        </button>
                    </div>
                </div>

                <div>
                    <p class="label">Condition</p>
                    <div class="flex flex-wrap gap-2">
                        <button v-for="c in facets?.conditions ?? []" :key="c.value" class="chip" :class="{ 'is-active': filters.condition.includes(c.value) }" @click="inventory.toggle('condition', c.value)">
                            {{ c.value === 'certified' ? 'CPO' : c.label }}
                        </button>
                    </div>
                </div>

                <div>
                    <p class="label">Body style</p>
                    <div class="flex flex-wrap gap-2">
                        <button v-for="b in facets?.body_types ?? []" :key="b" class="chip capitalize" :class="{ 'is-active': filters.body_type.includes(b) }" @click="inventory.toggle('body_type', b)">
                            {{ b === 'suv' ? 'SUV' : b }}
                        </button>
                    </div>
                </div>

                <div v-if="facets">
                    <div class="flex items-baseline justify-between">
                        <label class="label" for="price">Max price</label>
                        <span class="text-xs font-medium text-slate-700 tabular-nums">{{ filters.price_max ? money(filters.price_max) : 'Any' }}</span>
                    </div>
                    <input id="price" v-model.number="filters.price_max" type="range" class="w-full accent-indigo-600" :min="Math.floor(facets.price.min / 1000) * 1000" :max="Math.ceil(facets.price.max / 1000) * 1000" step="1000" />
                </div>

                <div>
                    <p class="label">Make</p>
                    <ul class="max-h-64 space-y-1 overflow-y-auto pr-1">
                        <li v-for="m in facets?.makes ?? []" :key="m.value">
                            <label class="flex cursor-pointer items-center justify-between rounded-md px-2 py-1 text-sm hover:bg-slate-100">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" class="size-4 rounded border-slate-300 accent-indigo-600" :checked="filters.make.includes(m.value)" @change="inventory.toggle('make', m.value)" />
                                    {{ m.value }}
                                </span>
                                <span class="text-xs text-slate-400 tabular-nums">{{ m.count }}</span>
                            </label>
                        </li>
                    </ul>
                </div>

                <button v-if="activeFilterCount" class="btn btn-ghost btn-sm w-full" @click="inventory.reset()">Clear {{ activeFilterCount }} filter{{ activeFilterCount > 1 ? 's' : '' }}</button>
            </aside>

            <!-- Results -->
            <section class="space-y-5">
                <p v-if="error" class="rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ error }}</p>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3" :class="{ 'opacity-60 transition-opacity': loading }">
                    <RouterLink v-for="v in vehicles" :key="v.id" :to="{ name: 'vehicle', params: { id: v.id } }" class="vehicle-card group">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900 group-hover:text-indigo-700">{{ v.year }} {{ v.make }} {{ v.model }}</p>
                                <p class="truncate text-sm text-slate-500">{{ v.trim }} · {{ v.exterior_color }}</p>
                            </div>
                            <StatusPill :status="v.status" :label="v.status_label" />
                        </div>

                        <p class="mt-4 text-xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ money(v.list_price) }}</p>

                        <dl class="mt-3 grid grid-cols-3 gap-2 border-t border-slate-100 pt-3 text-xs">
                            <div>
                                <dt class="text-slate-400">Odometer</dt>
                                <dd class="font-medium text-slate-700 tabular-nums">{{ km(v.mileage) }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">Stock #</dt>
                                <dd class="font-medium text-slate-700">{{ v.stock_number }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">On lot</dt>
                                <dd class="font-medium tabular-nums" :class="ageTone(v.days_in_stock)">{{ v.days_in_stock }} {{ v.days_in_stock === 1 ? 'day' : 'days' }}</dd>
                            </div>
                        </dl>
                    </RouterLink>

                    <template v-if="loading && !vehicles.length">
                        <div v-for="n in 6" :key="n" class="skeleton h-44" />
                    </template>
                </div>

                <div v-if="!loading && !vehicles.length && !error" class="card py-16 text-center">
                    <p class="font-medium text-slate-900">No units match those filters</p>
                    <button class="btn btn-secondary btn-sm mt-4" @click="inventory.reset()">Clear filters</button>
                </div>

                <PaginationBar v-if="meta.total" :meta="meta" noun="units" @change="goToPage" />
            </section>
        </div>
    </div>
</template>

<style lang="scss" scoped>
@use '@scss/mixins' as *;
@use '@scss/tokens' as *;

.vehicle-card {
    @include card(1.1rem);
    display: block;
    transition: border-color 120ms $ease-out, box-shadow 120ms $ease-out, transform 120ms $ease-out;

    &:hover {
        border-color: $brand-200;
        box-shadow: 0 8px 24px -12px rgb(79 70 229 / 0.35);
        transform: translateY(-1px);
    }

    &:focus-visible {
        @include focus-ring;
    }
}
</style>
