<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceQuoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_quote_includes_gst_on_the_net_price_and_a_full_schedule(): void
    {
        $response = $this->actingAs(User::factory()->sales()->create())
            ->postJson('/api/finance/quote', [
                'price' => 40000,
                'trade_in' => 10000,
                'down_payment' => 3000,
                'apr' => 7.49,
                'term_months' => 72,
            ])
            ->assertOk()
            ->assertJsonPath('data.sales_tax', 1500)       // 5% of (40,000 − 10,000)
            ->assertJsonPath('data.amount_financed', 28500)
            ->assertJsonCount(72, 'data.schedule')
            ->assertJsonPath('data.schedule.71.balance', 0);

        $this->assertSame(492.63, $response->json('data.monthly_payment'));
    }

    public function test_quote_inputs_are_validated(): void
    {
        $this->actingAs(User::factory()->sales()->create())
            ->postJson('/api/finance/quote', ['price' => 0, 'apr' => 45, 'term_months' => 50])
            ->assertJsonValidationErrors(['price', 'apr', 'term_months']);
    }
}
