import '../scss/app.scss';

import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import legacyStore from './store/legacy';
import { setUnauthorizedHandler } from './lib/http';
import { useAuthStore } from './stores/auth';

const app = createApp(App);
const pinia = createPinia();

// Pinia must be installed before the router so navigation guards can use stores.
app.use(pinia);
app.use(legacyStore);
app.use(router);

// A 401 mid-session means the cookie expired: drop local state and bounce to login.
setUnauthorizedHandler(() => {
    const auth = useAuthStore(pinia);
    if (!auth.checked) return; // the initial /me probe handles its own 401

    auth.clear();
    const current = router.currentRoute.value;
    if (current.name !== 'login') {
        router.push({ name: 'login', query: { redirect: current.fullPath } });
    }
});

app.mount('#app');
