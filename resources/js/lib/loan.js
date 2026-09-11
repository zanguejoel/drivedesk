/**
 * Client-side mirror of App\Services\Finance\LoanCalculator, for instant previews
 * while the user types. The server quote stays the source of truth; the Vitest
 * suite pins both implementations to the same reference figures.
 */

const cents = (value) => Math.round((value + Number.EPSILON) * 100) / 100;

export function monthlyPayment(principal, aprPercent, months) {
    if (months < 1) throw new RangeError('Term must be at least one month.');
    if (principal <= 0) return 0;

    const rate = aprPercent / 100 / 12;
    if (rate === 0) return cents(principal / months);

    return cents((principal * rate) / (1 - (1 + rate) ** -months));
}

export function schedule(principal, aprPercent, months) {
    if (principal <= 0) return [];

    const payment = monthlyPayment(principal, aprPercent, months);
    const rate = aprPercent / 100 / 12;
    const rows = [];
    let balance = principal;

    for (let month = 1; month <= months; month++) {
        const interest = cents(balance * rate);
        const principalPaid = month === months ? balance : cents(payment - interest);
        balance = cents(balance - principalPaid);
        rows.push({ month, payment: cents(principalPaid + interest), principal: principalPaid, interest, balance });
    }

    return rows;
}

export function quote({ price, apr, months, downPayment = 0, tradeIn = 0, taxRate = 0.05 }) {
    const taxable = Math.max(price - tradeIn, 0);
    const tax = cents(taxable * taxRate);
    const financed = Math.max(cents(taxable + tax - downPayment), 0);
    const rows = schedule(financed, apr, months);
    const totalInterest = cents(rows.reduce((sum, row) => sum + row.interest, 0));

    return {
        tax,
        financed,
        payment: monthlyPayment(financed, apr, months),
        totalInterest,
        totalCost: cents(downPayment + tradeIn + financed + totalInterest),
    };
}
