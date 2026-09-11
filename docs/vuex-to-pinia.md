# Vuex and Pinia side by side

DriveDesk deliberately runs **both** state libraries, the way a real Vue 2 → Vue 3
codebase looks halfway through a migration:

| Store | Library | Style | Used by |
| --- | --- | --- | --- |
| `store/legacy/modules/notifications.js` | Vuex 4 | namespaced module (state / getters / mutations / actions) | `ToastStack.vue` (Options API + `mapGetters` / `mapActions`), `useToast()` |
| `stores/dashboard.js` | Pinia | options store | `DashboardView.vue` |
| `stores/auth.js`, `inventory.js`, `pipeline.js` | Pinia | setup store (Composition API) | router guards, views, modals |

New code never imports Vuex directly. It calls `useToast()`, a small facade that
dispatches to the Vuex module today, so migrating notifications later only
changes that one file.

## Concept map

| Vuex 4 | Pinia |
| --- | --- |
| `state: () => ({ items: [] })` | `state: () => ({ items: [] })` or `const items = ref([])` |
| `getters: { visible: (state) => … }` | `getters: { visible: (state) => … }` or `computed(() => …)` |
| `mutations` + `commit('PUSH', toast)` | *gone* — actions (or the component) mutate state directly |
| `actions` + `dispatch('notifications/notify', …)` | plain functions: `toasts.notify(…)` |
| `modules: { notifications }` + `namespaced: true` | one store per file: `defineStore('notifications', …)` |
| `mapState` / `mapGetters` in `computed` | `storeToRefs(store)` (keeps reactivity when destructuring) |
| `strict: true` to catch out-of-mutation writes | Devtools timeline; `store.$subscribe` for auditing |

## What the notifications module becomes

```js
// stores/notifications.js
export const useNotificationsStore = defineStore('notifications', () => {
    const items = ref([]);
    const visible = computed(() => items.value.slice(-3));
    let nextId = 1;

    function dismiss(id) {
        items.value = items.value.filter((t) => t.id !== id);
    }

    function notify({ message, type = 'success', timeout = 4000 }) {
        const id = nextId++;
        items.value.push({ id, message, type });
        if (timeout) setTimeout(() => dismiss(id), timeout);
        return id;
    }

    return { items, visible, notify, dismiss };
});
```

Migration steps:

1. Add the Pinia store above and point `useToast()` at it. Every Composition API caller moves over at once.
2. Rewrite `ToastStack.vue` to use `<script setup>` and `storeToRefs(useNotificationsStore())`,
   or keep it on the Options API and use Pinia's `mapState` / `mapActions` helpers.
3. Remove the module from `createLegacyStore()`. Once it has no modules left, drop Vuex from `app.js` and `package.json`.

`notifications.vuex.spec.js` pins the behaviour: auto-dismiss, at most three visible, manual dismiss.
Point the same assertions at the Pinia store to catch regressions during the move.
