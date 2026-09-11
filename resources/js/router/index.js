import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import AppLayout from '@/layouts/AppLayout.vue';

const routes = [
    {
        path: '/login',
        name: 'login',
        component: () => import('@/views/LoginView.vue'),
        meta: { guest: true, title: 'Sign in' },
    },
    {
        path: '/',
        component: AppLayout,
        meta: { auth: true },
        children: [
            { path: '', name: 'dashboard', component: () => import('@/views/DashboardView.vue'), meta: { title: 'Dashboard' } },
            { path: 'inventory', name: 'inventory', component: () => import('@/views/InventoryView.vue'), meta: { title: 'Inventory' } },
            { path: 'inventory/:id', name: 'vehicle', component: () => import('@/views/VehicleDetailView.vue'), props: true, meta: { title: 'Vehicle' } },
            { path: 'pipeline', name: 'pipeline', component: () => import('@/views/PipelineView.vue'), meta: { title: 'Sales pipeline', ability: 'view_leads' } },
            { path: 'service', name: 'service', component: () => import('@/views/ServiceView.vue'), meta: { title: 'Service lane' } },
            { path: 'finance', name: 'finance', component: () => import('@/views/FinanceView.vue'), meta: { title: 'Payment calculator' } },
        ],
    },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: (to, from, saved) => saved ?? { top: 0 },
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();

    if (!auth.checked) {
        await auth.fetchUser();
    }

    if (to.matched.some((record) => record.meta.auth) && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guest && auth.isAuthenticated) {
        return { name: 'dashboard' };
    }

    // Mirrors the server-side policy; the API would 403 anyway.
    if (to.meta.ability && !auth.can(to.meta.ability)) {
        return { name: 'dashboard' };
    }
});

router.afterEach((to) => {
    document.title = to.meta.title ? `${to.meta.title} · DriveDesk` : 'DriveDesk';
});

export default router;
