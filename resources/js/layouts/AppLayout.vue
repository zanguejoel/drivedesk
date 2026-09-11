<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useToast } from '@/composables/useToast';
import { initials } from '@/lib/format';

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const toast = useToast();

const dealership = document.getElementById('app')?.dataset.dealership ?? 'DriveDesk';
const today = new Date().toLocaleDateString('en-CA', { weekday: 'long', month: 'long', day: 'numeric' });
const mobileOpen = ref(false);

const items = [
    { name: 'dashboard', label: 'Dashboard', icon: 'M4 13h6V4H4v9Zm0 7h6v-5H4v5Zm10 0h6v-9h-6v9Zm0-16v5h6V4h-6Z' },
    { name: 'inventory', label: 'Inventory', icon: 'M5 16h14M7 16v2m10-2v2M4 12.5 6 8a2 2 0 0 1 1.8-1.2h8.4A2 2 0 0 1 18 8l2 4.5V16H4v-3.5ZM7.5 13h.01M16.5 13h.01', also: ['vehicle'] },
    { name: 'pipeline', label: 'Sales pipeline', icon: 'M4 5h4v14H4V5Zm6 0h4v9h-4V5Zm6 0h4v5h-4V5Z', ability: 'view_leads' },
    { name: 'service', label: 'Service lane', icon: 'M14.5 6.5a4 4 0 0 0-5.3 5.3L4 17l3 3 5.2-5.2a4 4 0 0 0 5.3-5.3l-2.4 2.4-2.2-.6-.6-2.2 2.2-2.6Z' },
    { name: 'finance', label: 'Payment calculator', icon: 'M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm1 4h8v3H8V7Zm0 6h.01M12 13h.01M16 13h.01M8 17h.01M12 17h.01M16 17h.01' },
];

const nav = computed(() => items.filter((item) => !item.ability || auth.can(item.ability)));
const isActive = (item) => route.name === item.name || item.also?.includes(route.name);

watch(() => route.fullPath, () => (mobileOpen.value = false));

async function signOut() {
    await auth.logout();
    toast.info('Signed out.');
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="flex min-h-full">
        <aside class="sidebar" :class="{ 'is-open': mobileOpen }">
            <div class="flex items-center gap-2.5 px-5 pt-6 pb-8">
                <span class="logo-mark">D</span>
                <div>
                    <p class="text-sm font-semibold tracking-tight text-white">DriveDesk</p>
                    <p class="text-[11px] text-slate-400">Dealer operations</p>
                </div>
            </div>

            <nav class="flex-1 space-y-1 px-3" aria-label="Main">
                <RouterLink
                    v-for="item in nav"
                    :key="item.name"
                    :to="{ name: item.name }"
                    class="nav-link"
                    :class="{ 'is-active': isActive(item) }"
                >
                    <svg viewBox="0 0 24 24" class="size-5 flex-none" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path :d="item.icon" />
                    </svg>
                    {{ item.label }}
                </RouterLink>
            </nav>

            <div class="m-3 flex items-center gap-3 rounded-xl bg-white/5 p-3">
                <span class="grid size-9 flex-none place-items-center rounded-full bg-indigo-500 text-xs font-semibold text-white">
                    {{ initials(auth.user?.name) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-white">{{ auth.user?.name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ auth.user?.role_label }}</p>
                </div>
                <button class="rounded-md p-1.5 text-slate-400 hover:bg-white/10 hover:text-white" title="Sign out" @click="signOut">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                        <path d="M15 17l5-5-5-5M20 12H9M12 20H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h7" />
                    </svg>
                    <span class="sr-only">Sign out</span>
                </button>
            </div>
        </aside>

        <div v-if="mobileOpen" class="fixed inset-0 z-30 bg-slate-900/40 md:hidden" @click="mobileOpen = false" />

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-14 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur md:px-8">
                <button class="btn btn-ghost btn-sm md:hidden" aria-label="Open menu" @click="mobileOpen = true">☰</button>
                <p class="truncate text-sm font-medium text-slate-900">{{ dealership }}</p>
                <p class="ml-auto hidden text-sm text-slate-500 sm:block">{{ today }}</p>
            </header>

            <main class="flex-1 px-4 py-6 md:px-8">
                <RouterView v-slot="{ Component }">
                    <Transition name="page" mode="out-in">
                        <component :is="Component" :key="route.name" />
                    </Transition>
                </RouterView>
            </main>
        </div>
    </div>
</template>

<style lang="scss" scoped>
@use '@scss/tokens' as *;
@use '@scss/mixins' as *;

.sidebar {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 40;
    display: flex;
    flex-direction: column;
    width: 16rem;
    background: $slate-950;
    transform: translateX(-100%);
    transition: transform 200ms $ease-out;

    &.is-open {
        transform: none;
    }

    @include up(md) {
        position: sticky;
        top: 0;
        height: 100vh;
        transform: none;
    }
}

.logo-mark {
    display: grid;
    place-items: center;
    width: 2.25rem;
    height: 2.25rem;
    border-radius: 10px;
    background: linear-gradient(135deg, $brand-500, #22d3ee);
    color: #fff;
    font-weight: 700;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.55rem 0.75rem;
    border-radius: $radius-sm;
    font-size: 0.875rem;
    font-weight: 500;
    color: $slate-400;
    transition: background-color 120ms $ease-out, color 120ms $ease-out;

    &:hover {
        background: rgb(255 255 255 / 0.05);
        color: #fff;
    }

    &.is-active {
        background: rgb(99 102 241 / 0.16);
        color: #fff;

        svg {
            color: $brand-300;
        }
    }
}

.page-enter-active,
.page-leave-active {
    transition: opacity 140ms ease, transform 140ms ease;
}

.page-enter-from {
    opacity: 0;
    transform: translateY(4px);
}

.page-leave-to {
    opacity: 0;
}
</style>
