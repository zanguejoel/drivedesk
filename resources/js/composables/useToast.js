import { useStore } from 'vuex';

/**
 * Composition API facade over the legacy Vuex notifications module, so new
 * components never touch Vuex directly — swapping the backing store for Pinia
 * later only changes this file.
 */
export function useToast() {
    const store = useStore();
    const notify = (message, type, timeout) => store.dispatch('notifications/notify', { message, type, timeout });

    return {
        success: (message) => notify(message, 'success'),
        info: (message) => notify(message, 'info'),
        error: (message) => notify(message, 'error', 6000),
    };
}
