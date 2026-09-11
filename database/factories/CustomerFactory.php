<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    private const CITIES = [
        'Edmonton', 'Edmonton', 'Edmonton', 'Edmonton', 'Edmonton', 'Edmonton',
        'St. Albert', 'Sherwood Park', 'Spruce Grove', 'Leduc', 'Fort Saskatchewan', 'Beaumont',
    ];

    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->randomElement(['780', '587', '825']).fake()->numerify('-###-####'),
            'city' => fake()->randomElement(self::CITIES),
            'province' => 'AB',
        ];
    }
}
