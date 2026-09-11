<?php

namespace App\Services\Finance;

final readonly class LoanQuote
{
    /**
     * @param  list<array{month: int, payment: float, principal: float, interest: float, balance: float}>  $schedule
     */
    public function __construct(
        public float $vehiclePrice,
        public float $tradeInValue,
        public float $salesTax,
        public float $downPayment,
        public float $amountFinanced,
        public float $aprPercent,
        public int $termMonths,
        public float $monthlyPayment,
        public float $totalInterest,
        public float $totalCost,
        public array $schedule,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'vehicle_price' => $this->vehiclePrice,
            'trade_in_value' => $this->tradeInValue,
            'sales_tax' => $this->salesTax,
            'down_payment' => $this->downPayment,
            'amount_financed' => $this->amountFinanced,
            'apr' => $this->aprPercent,
            'term_months' => $this->termMonths,
            'monthly_payment' => $this->monthlyPayment,
            'total_interest' => $this->totalInterest,
            'total_cost' => $this->totalCost,
            'schedule' => $this->schedule,
        ];
    }
}
