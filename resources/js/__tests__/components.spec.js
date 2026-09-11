import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import StatusPill from '@/components/ui/StatusPill.vue';
import BarChart from '@/components/ui/BarChart.vue';

describe('StatusPill', () => {
    it('humanises the status and picks a tone', () => {
        const wrapper = mount(StatusPill, { props: { status: 'in_progress' } });

        expect(wrapper.text()).toBe('In progress');
        expect(wrapper.classes()).toContain('bg-amber-50');
    });

    it('prefers an explicit label', () => {
        expect(mount(StatusPill, { props: { status: 'won', label: 'Sold!' } }).text()).toBe('Sold!');
    });
});

describe('BarChart', () => {
    it('scales bars relative to the largest value', () => {
        const wrapper = mount(BarChart, {
            props: {
                data: [
                    { label: 'Jan', value: 50 },
                    { label: 'Feb', value: 100 },
                    { label: 'Mar', value: 0 },
                ],
                height: 200,
            },
        });

        const heights = wrapper.findAll('rect').map((r) => Number(r.attributes('height')));
        expect(heights[1]).toBeGreaterThan(heights[0]);
        expect(heights[0]).toBeCloseTo(heights[1] / 2, 5);
        expect(heights[2]).toBe(0);
        expect(wrapper.findAll('text.axis').map((t) => t.text())).toEqual(['Jan', 'Feb', 'Mar']);
    });
});
