import { createStore } from 'vuex';
import notifications from './modules/notifications';

/**
 * Vuex 4 store kept alongside Pinia to mirror a real codebase mid-migration:
 * app-wide notifications still live here and are consumed by an Options API
 * component (ToastStack) and by Composition API code via useToast().
 * See docs/vuex-to-pinia.md for the migration notes.
 */
export function createLegacyStore() {
    return createStore({
        strict: import.meta.env.DEV,
        modules: { notifications },
    });
}

export default createLegacyStore();
