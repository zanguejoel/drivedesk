const cad = new Intl.NumberFormat('en-CA', { style: 'currency', currency: 'CAD', maximumFractionDigits: 0 });
const cadCents = new Intl.NumberFormat('en-CA', { style: 'currency', currency: 'CAD' });
const cadCompact = new Intl.NumberFormat('en-CA', {
    style: 'currency',
    currency: 'CAD',
    notation: 'compact',
    maximumFractionDigits: 1,
});
const plain = new Intl.NumberFormat('en-CA');

export const money = (value, { cents = false } = {}) =>
    value === null || value === undefined ? '—' : (cents ? cadCents : cad).format(value);

export const compactMoney = (value) => (value === null || value === undefined ? '—' : cadCompact.format(value));

export const number = (value) => plain.format(value ?? 0);

export const km = (value) => `${plain.format(value ?? 0)} km`;

export const percent = (value) => (value === null || value === undefined ? '—' : `${value}%`);

/**
 * "2026-09-11" is parsed as local midnight (not UTC) so it never shows as the day before.
 */
export function toDate(value) {
    if (value instanceof Date) return value;
    const dateOnly = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    return dateOnly ? new Date(+dateOnly[1], +dateOnly[2] - 1, +dateOnly[3]) : new Date(value);
}

export const date = (value) =>
    toDate(value).toLocaleDateString('en-CA', { month: 'short', day: 'numeric', year: 'numeric' });

export const time = (value) => toDate(value).toLocaleTimeString('en-CA', { hour: 'numeric', minute: '2-digit' });

export const monthLabel = (period) => {
    const [year, month] = period.split('-').map(Number);
    return new Date(year, month - 1, 1).toLocaleDateString('en-CA', { month: 'short' });
};

export const initials = (name = '') =>
    name
        .split(/\s+/)
        .filter(Boolean)
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
