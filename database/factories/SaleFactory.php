<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory()->sold(),
            'customer_id' => Customer::factory(),
            'salesperson_id' => User::factory()->sales(),
            'sale_price' => fn (array $attributes) => round(
                (float) Vehicle::query()->whereKey($attributes['vehicle_id'])->value('list_price') * fake()->randomFloat(3, 0.95, 1.0),
                -1,
            ),
            'trade_in_value' => 0,
            'down_payment' => fake()->randomElement([0, 2000, 5000]),
            'finance_term_months' => 72,
            'finance_apr' => 6.99,
            'sold_at' => now()->toDateString(),
        ];
    }
}
