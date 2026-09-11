import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import { http, web } from '@/lib/http';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const checked = ref(false);

    const isAuthenticated = computed(() => user.value !== null);

    /** Abilities come from the server (derived from the Laravel policies). */
    const can = (ability) => Boolean(user.value?.abilities?.[ability]);

    async function fetchUser() {
        try {
            const { data } = await http.get('/me');
            user.value = data.user;
        } catch {
            user.value = null;
        } finally {
            checked.value = true;
        }
    }

    async function login(credentials) {
        await web.get('/sanctum/csrf-cookie');
        const { data } = await web.post('/auth/login', credentials);
        user.value = data.user;
        checked.value = true;
    }

    async function logout() {
        try {
            await web.post('/auth/logout');
        } finally {
            user.value = null;
        }
    }

    function clear() {
        user.value = null;
    }

    return { user, checked, isAuthenticated, can, fetchUser, login, logout, clear };
});
