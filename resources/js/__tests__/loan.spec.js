import { describe, expect, it } from 'vitest';
import { monthlyPayment, quote, schedule } from '@/lib/loan';

// Same reference figures as tests/Unit/LoanCalculatorTest.php — keeps the
// client-side preview and the server quote in lockstep.
describe('loan maths', () => {
    it.each([
        [30000, 6.99, 60, 593.89],
        [25000, 0, 48, 520.83],
        [0, 7.5, 72, 0],
    ])('%d at %d%% over %d months is %d/mo', (principal, apr, months, expected) => {
        expect(monthlyPayment(principal, apr, months)).toBe(expected);
    });

    it('pays the balance off to the cent', () => {
        const rows = schedule(30000, 6.99, 60);

        expect(rows).toHaveLength(60);
        expect(rows.at(-1).balance).toBe(0);
        expect(rows.reduce((sum, r) => sum + r.principal, 0)).toBeCloseTo(30000, 2);
        expect(rows[0].interest).toBeGreaterThan(rows.at(-1).interest);
    });

    it('charges GST on the price net of trade-in', () => {
        const q = quote({ price: 40000, tradeIn: 10000, downPayment: 3000, apr: 7.49, months: 72 });

        expect(q.tax).toBe(1500);
        expect(q.financed).toBe(28500);
        expect(q.payment).toBe(492.63);
    });

    it('never finances a negative amount', () => {
        expect(quote({ price: 20000, downPayment: 25000, apr: 6, months: 36 })).toMatchObject({ financed: 0, payment: 0, totalInterest: 0 });
    });

    it('rejects a zero-month term', () => {
        expect(() => monthlyPayment(1000, 5, 0)).toThrow(RangeError);
    });
});
