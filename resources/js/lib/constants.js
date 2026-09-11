export const STAGES = {
    new: { label: 'New' },
    contacted: { label: 'Contacted' },
    test_drive: { label: 'Test Drive' },
    negotiation: { label: 'Negotiation' },
    won: { label: 'Won' },
    lost: { label: 'Lost' },
};

export const LEAD_SOURCES = [
    { value: 'walk_in', label: 'Walk-in' },
    { value: 'website', label: 'Website' },
    { value: 'phone', label: 'Phone' },
    { value: 'referral', label: 'Referral' },
    { value: 'marketplace', label: 'Marketplace' },
];

export const LOST_REASONS = [
    'Bought elsewhere',
    'Financing declined',
    'Price too high',
    'Stopped responding',
    'Decided to lease',
    'Kept current vehicle',
];

export const SERVICE_TYPES = [
    { value: 'oil_change', label: 'Oil Change', minutes: 45 },
    { value: 'tire_swap', label: 'Seasonal Tire Swap', minutes: 45 },
    { value: 'inspection', label: 'Multi-point Inspection', minutes: 60 },
    { value: 'recall', label: 'Recall Campaign', minutes: 60 },
    { value: 'diagnostics', label: 'Diagnostics', minutes: 90 },
    { value: 'brake_service', label: 'Brake Service', minutes: 120 },
];

export const FINANCE_TERMS = [24, 36, 48, 60, 72, 84, 96];

export const SORTS = [
    { value: '-stocked_at', label: 'Newest arrivals' },
    { value: 'stocked_at', label: 'Oldest stock first' },
    { value: 'list_price', label: 'Price: low to high' },
    { value: '-list_price', label: 'Price: high to low' },
    { value: 'mileage', label: 'Lowest mileage' },
    { value: '-year', label: 'Newest model year' },
];
