import { beforeEach, describe, expect, it, vi } from 'vitest';
import { createPinia, setActivePinia } from 'pinia';

vi.mock('@/lib/http', () => ({
    http: { get: vi.fn(), patch: vi.fn(), post: vi.fn() },
}));

import { http } from '@/lib/http';
import { usePipelineStore } from '@/stores/pipeline';

const lead = (id, stage, extra = {}) => ({
    id,
    stage,
    allowed_next: [],
    customer: { id: 100 + id, full_name: `Customer ${id}` },
    ...extra,
});

function seedBoard(store) {
    store.columns = [
        { stage: 'new', label: 'New', leads: [lead(1, 'new'), lead(2, 'new')] },
        { stage: 'contacted', label: 'Contacted', leads: [lead(3, 'contacted')] },
        { stage: 'lost', label: 'Lost', leads: [] },
    ];
}

const ids = (store, stage) => store.byStage[stage].leads.map((l) => l.id);

describe('pipeline store', () => {
    beforeEach(() => {
        setActivePinia(createPinia());
        vi.resetAllMocks();
    });

    it('moves a card optimistically and swaps in the server copy', async () => {
        const store = usePipelineStore();
        seedBoard(store);

        let resolve;
        http.patch.mockReturnValue(new Promise((r) => (resolve = r)));

        const pending = store.moveLead(2, 'contacted');

        // Moved before the server has answered.
        expect(ids(store, 'new')).toEqual([1]);
        expect(ids(store, 'contacted')).toEqual([2, 3]);

        resolve({ data: { data: lead(2, 'contacted', { allowed_next: ['test_drive'] }) } });
        await pending;

        expect(http.patch).toHaveBeenCalledWith('/leads/2/stage', { stage: 'contacted' });
        expect(store.byStage.contacted.leads[0].allowed_next).toEqual(['test_drive']);
    });

    it('puts the card back exactly where it was when the server refuses', async () => {
        const store = usePipelineStore();
        seedBoard(store);
        http.patch.mockRejectedValue({ response: { status: 422, data: { message: 'Nope' } } });

        await expect(store.moveLead(1, 'lost', { lost_reason: 'Price too high' })).rejects.toBeTruthy();

        expect(ids(store, 'new')).toEqual([1, 2]);
        expect(ids(store, 'lost')).toEqual([]);
        expect(http.patch).toHaveBeenCalledWith('/leads/1/stage', { stage: 'lost', lost_reason: 'Price too high' });
    });

    it('counts only open leads', () => {
        const store = usePipelineStore();
        seedBoard(store);
        store.byStage.lost.leads.push(lead(9, 'lost'));

        expect(store.openCount).toBe(3);
    });
});
