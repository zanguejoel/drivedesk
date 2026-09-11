let nextId = 1;

export const PUSH = 'PUSH';
export const DISMISS = 'DISMISS';

export default {
    namespaced: true,

    state: () => ({
        items: [],
    }),

    getters: {
        // Never stack more than three toasts on screen.
        visible: (state) => state.items.slice(-3),
        count: (state) => state.items.length,
    },

    mutations: {
        [PUSH](state, toast) {
            state.items.push(toast);
        },
        [DISMISS](state, id) {
            state.items = state.items.filter((toast) => toast.id !== id);
        },
    },

    actions: {
        notify({ commit }, { message, type = 'success', timeout = 4000 }) {
            const id = nextId++;
            commit(PUSH, { id, message, type });

            if (timeout) {
                setTimeout(() => commit(DISMISS, id), timeout);
            }

            return id;
        },

        dismiss({ commit }, id) {
            commit(DISMISS, id);
        },
    },
};
