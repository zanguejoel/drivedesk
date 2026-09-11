import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createLegacyStore } from '@/store/legacy';

describe('legacy Vuex notifications module', () => {
    let store;

    beforeEach(() => {
        vi.useFakeTimers();
        store = createLegacyStore();
    });

    afterEach(() => vi.useRealTimers());

    it('pushes a toast and auto-dismisses it after the timeout', async () => {
        await store.dispatch('notifications/notify', { message: 'Saved', timeout: 1000 });
        expect(store.getters['notifications/count']).toBe(1);
        expect(store.state.notifications.items[0]).toMatchObject({ message: 'Saved', type: 'success' });

        vi.advanceTimersByTime(1000);
        expect(store.getters['notifications/count']).toBe(0);
    });

    it('only exposes the three most recent toasts', async () => {
        for (const message of ['a', 'b', 'c', 'd']) {
            await store.dispatch('notifications/notify', { message, timeout: 0 });
        }

        expect(store.getters['notifications/visible'].map((t) => t.message)).toEqual(['b', 'c', 'd']);
    });

    it('can dismiss a toast manually', async () => {
        const id = await store.dispatch('notifications/notify', { message: 'Oops', type: 'error', timeout: 0 });
        await store.dispatch('notifications/dismiss', id);

        expect(store.getters['notifications/count']).toBe(0);
    });
});
