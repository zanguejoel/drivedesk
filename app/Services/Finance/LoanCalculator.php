<?php

namespace App\Services\Finance;

use InvalidArgumentException;

/**
 * Standard fixed-rate amortisation, rounded to the cent each period.
 * The final instalment absorbs any rounding drift so the balance lands on exactly 0.
 */
final class LoanCalculator
{
    public function quote(
        float $price,
        float $aprPercent,
        int $termMonths,
        float $downPayment = 0.0,
        float $tradeIn = 0.0,
        float $taxRate = 0.05,
    ): LoanQuote {
        // Tax is charged on the price net of trade-in (how GST works on Alberta vehicle sales).
        $taxable = max($price - $tradeIn, 0.0);
        $tax = self::money($taxable * $taxRate);
        $financed = max(self::money($taxable + $tax - $downPayment), 0.0);

        $schedule = $this->schedule($financed, $aprPercent, $termMonths);
        $totalInterest = self::money(array_sum(array_column($schedule, 'interest')));

        return new LoanQuote(
            vehiclePrice: $price,
            tradeInValue: $tradeIn,
            salesTax: $tax,
            downPayment: $downPayment,
            amountFinanced: $financed,
            aprPercent: $aprPercent,
            termMonths: $termMonths,
            monthlyPayment: $this->monthlyPayment($financed, $aprPercent, $termMonths),
            totalInterest: $totalInterest,
            totalCost: self::money($downPayment + $tradeIn + $financed + $totalInterest),
            schedule: $schedule,
        );
    }

    public function monthlyPayment(float $principal, float $aprPercent, int $termMonths): float
    {
        if ($termMonths < 1) {
            throw new InvalidArgumentException('Term must be at least one month.');
        }

        if ($principal <= 0) {
            return 0.0;
        }

        $rate = $aprPercent / 100 / 12;

        if ($rate == 0.0) {
            return self::money($principal / $termMonths);
        }

        return self::money($principal * $rate / (1 - (1 + $rate) ** -$termMonths));
    }

    /**
     * @return list<array{month: int, payment: float, principal: float, interest: float, balance: float}>
     */
    public function schedule(float $principal, float $aprPercent, int $termMonths): array
    {
        if ($principal <= 0) {
            return [];
        }

        $payment = $this->monthlyPayment($principal, $aprPercent, $termMonths);
        $rate = $aprPercent / 100 / 12;
        $balance = $principal;
        $rows = [];

        for ($month = 1; $month <= $termMonths; $month++) {
            $interest = self::money($balance * $rate);
            $principalPaid = $month === $termMonths ? $balance : self::money($payment - $interest);
            $balance = self::money($balance - $principalPaid);

            $rows[] = [
                'month' => $month,
                'payment' => self::money($principalPaid + $interest),
                'principal' => $principalPaid,
                'interest' => $interest,
                'balance' => $balance,
            ];
        }

        return $rows;
    }

    private static function money(float $value): float
    {
        return round($value, 2);
    }
}
