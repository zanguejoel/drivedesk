<?php

namespace Database\Factories;

use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * [make, model, body, fuel, [MSRP low, MSRP high], trims] — the kind of mix an Alberta lot carries.
     */
    public const CATALOG = [
        ['Ford', 'F-150', 'truck', 'gasoline', [48000, 82000], ['XLT', 'Lariat', 'Platinum']],
        ['Ford', 'Escape', 'suv', 'hybrid', [33000, 45000], ['Active', 'ST-Line', 'Platinum']],
        ['Ford', 'Bronco Sport', 'suv', 'gasoline', [36000, 46000], ['Big Bend', 'Outer Banks', 'Badlands']],
        ['Chevrolet', 'Silverado 1500', 'truck', 'gasoline', [47000, 78000], ['LT', 'RST', 'High Country']],
        ['Chevrolet', 'Equinox', 'suv', 'gasoline', [31000, 42000], ['LS', 'LT', 'RS']],
        ['GMC', 'Sierra 1500', 'truck', 'diesel', [52000, 86000], ['SLE', 'AT4', 'Denali']],
        ['Ram', '1500', 'truck', 'gasoline', [49000, 82000], ['Big Horn', 'Laramie', 'Limited']],
        ['Toyota', 'RAV4', 'suv', 'hybrid', [35000, 49000], ['LE', 'XLE', 'Limited']],
        ['Toyota', 'Corolla', 'sedan', 'gasoline', [23000, 31000], ['L', 'LE', 'SE']],
        ['Toyota', 'Tacoma', 'truck', 'gasoline', [43000, 61000], ['SR5', 'TRD Sport', 'TRD Off-Road']],
        ['Honda', 'Civic', 'sedan', 'gasoline', [28000, 37000], ['LX', 'Sport', 'Touring']],
        ['Honda', 'CR-V', 'suv', 'hybrid', [37000, 49000], ['EX', 'EX-L', 'Touring']],
        ['Hyundai', 'Tucson', 'suv', 'gasoline', [32000, 44000], ['Preferred', 'Trend', 'Ultimate']],
        ['Hyundai', 'Ioniq 5', 'suv', 'electric', [49000, 63000], ['Preferred', 'Ultimate']],
        ['Kia', 'Telluride', 'suv', 'gasoline', [50000, 63000], ['EX', 'X-Line', 'SX']],
        ['Mazda', 'CX-5', 'suv', 'gasoline', [33000, 45000], ['GS', 'GT', 'Signature']],
        ['Jeep', 'Wrangler', 'suv', 'gasoline', [46000, 69000], ['Sport', 'Sahara', 'Rubicon']],
        ['Chrysler', 'Pacifica', 'van', 'hybrid', [51000, 63000], ['Touring', 'Pinnacle']],
        ['Subaru', 'Crosstrek', 'hatchback', 'gasoline', [29000, 38000], ['Convenience', 'Sport', 'Limited']],
        ['Tesla', 'Model 3', 'sedan', 'electric', [50000, 66000], ['Long Range', 'Performance']],
    ];

    private const COLORS = ['Oxford White', 'Agate Black', 'Magnetic Grey', 'Iconic Silver', 'Rapid Red', 'Atlas Blue', 'Summit White', 'Cactus Grey'];

    private const VIN_ALPHABET = 'ABCDEFGHJKLMNPRSTUVWXYZ0123456789';

    public function definition(): array
    {
        [$make, $model, $body, $fuel, [$low, $high], $trims] = fake()->randomElement(self::CATALOG);

        $condition = fake()->randomElement([
            VehicleCondition::New, VehicleCondition::New, VehicleCondition::New, VehicleCondition::New,
            VehicleCondition::Used, VehicleCondition::Used, VehicleCondition::Used,
            VehicleCondition::Certified, VehicleCondition::Certified,
        ]);

        $isNew = $condition === VehicleCondition::New;
        $year = $isNew ? now()->year + fake()->numberBetween(0, 1) : now()->year - fake()->numberBetween(1, 8);
        $age = max(now()->year - $year, 0);

        $msrp = round(fake()->numberBetween($low, $high), -2);
        // Straight-line depreciation is crude but keeps prices believable.
        $listPrice = $isNew ? $msrp : max(round($msrp * (1 - min(0.11 * $age, 0.65)), -2), 6000);
        $listPrice -= 1; // $34,999 not $35,000

        $costRatio = $isNew ? fake()->randomFloat(3, 0.87, 0.94) : fake()->randomFloat(3, 0.78, 0.9);

        return [
            'vin' => self::vin(),
            'stock_number' => ($isNew ? 'N' : 'U').fake()->unique()->numerify('2#####'),
            'year' => $year,
            'make' => $make,
            'model' => $model,
            'trim' => fake()->randomElement($trims),
            'body_type' => $body,
            'fuel_type' => $fuel,
            'condition' => $condition,
            'exterior_color' => fake()->randomElement(self::COLORS),
            'mileage' => $isNew ? fake()->numberBetween(8, 150) : max($age, 1) * fake()->numberBetween(12000, 22000),
            'cost' => round($listPrice * $costRatio, 2),
            'list_price' => $listPrice,
            'status' => VehicleStatus::Available,
            'stocked_at' => fake()->dateTimeBetween('-120 days', 'now')->format('Y-m-d'),
        ];
    }

    public function sold(): static
    {
        return $this->state(['status' => VehicleStatus::Sold]);
    }

    public function reserved(): static
    {
        return $this->state(['status' => VehicleStatus::Reserved]);
    }

    public function stockedDaysAgo(int $days): static
    {
        return $this->state(['stocked_at' => now()->subDays($days)->toDateString()]);
    }

    public static function vin(): string
    {
        $vin = '';

        for ($i = 0; $i < 17; $i++) {
            $vin .= self::VIN_ALPHABET[random_int(0, strlen(self::VIN_ALPHABET) - 1)];
        }

        return $vin;
    }
}
