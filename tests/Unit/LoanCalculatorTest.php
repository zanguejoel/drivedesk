<?php

namespace Tests\Unit;

use App\Services\Finance\LoanCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LoanCalculatorTest extends TestCase
{
    private LoanCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new LoanCalculator;
    }

    #[DataProvider('payments')]
    public function test_monthly_payment_matches_the_amortisation_formula(float $principal, float $apr, int $months, float $expected): void
    {
        $this->assertSame($expected, $this->calculator->monthlyPayment($principal, $apr, $months));
    }

    public static function payments(): array
    {
        return [
            '$30k at 6.99% over 60 months' => [30000, 6.99, 60, 593.89],
            '0% promotional financing' => [25000, 0, 48, 520.83],
            'nothing left to finance' => [0, 7.5, 72, 0.0],
        ];
    }

    public function test_the_schedule_pays_the_loan_off_to_the_cent(): void
    {
        $schedule = $this->calculator->schedule(30000, 6.99, 60);

        $this->assertCount(60, $schedule);
        $this->assertSame(0.0, $schedule[59]['balance']);
        $this->assertEqualsWithDelta(30000, array_sum(array_column($schedule, 'principal')), 0.001);

        // Interest is front-loaded...
        $this->assertGreaterThan($schedule[59]['interest'], $schedule[0]['interest']);

        // ...and every instalment but the last is exactly the quoted payment.
        foreach (array_slice($schedule, 0, 59) as $row) {
            $this->assertEqualsWithDelta(593.89, $row['payment'], 0.001);
        }
    }

    public function test_a_quote_taxes_the_price_net_of_trade_in(): void
    {
        $quote = $this->calculator->quote(price: 40000, aprPercent: 7.49, termMonths: 72, downPayment: 3000, tradeIn: 10000);

        $this->assertSame(1500.0, $quote->salesTax);
        $this->assertSame(28500.0, $quote->amountFinanced);
        $this->assertSame(492.63, $quote->monthlyPayment);
        $this->assertEqualsWithDelta(40000 + 1500 + $quote->totalInterest, $quote->totalCost, 0.01);
    }

    public function test_a_large_down_payment_never_produces_a_negative_loan(): void
    {
        $quote = $this->calculator->quote(price: 20000, aprPercent: 6, termMonths: 36, downPayment: 25000);

        $this->assertSame(0.0, $quote->amountFinanced);
        $this->assertSame(0.0, $quote->monthlyPayment);
        $this->assertSame([], $quote->schedule);
    }

    public function test_the_term_must_be_at_least_one_month(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->monthlyPayment(1000, 5, 0);
    }
}
