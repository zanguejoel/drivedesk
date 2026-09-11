<?php

namespace Database\Factories;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceType;
use App\Models\Customer;
use App\Models\ServiceAppointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceAppointment>
 */
class ServiceAppointmentFactory extends Factory
{
    public function definition(): array
    {
        $type = fake()->randomElement(ServiceType::cases());
        [$make, $model] = fake()->randomElement(VehicleFactory::CATALOG);

        return [
            'customer_id' => Customer::factory(),
            'technician_id' => User::factory()->service(),
            'vehicle_description' => fake()->numberBetween(2012, now()->year)." {$make} {$model}",
            'vin' => VehicleFactory::vin(),
            'service_type' => $type,
            'scheduled_at' => now()->addDays(fake()->numberBetween(1, 10))->setTime(fake()->numberBetween(8, 15), 0),
            'duration_minutes' => $type->defaultDurationMinutes(),
            'status' => AppointmentStatus::Scheduled,
            'labor_rate' => 165,
        ];
    }

    public function completed(float $laborHours = 1.5, float $partsCost = 120): static
    {
        return $this->state([
            'status' => AppointmentStatus::Completed,
            'labor_hours' => $laborHours,
            'parts_cost' => $partsCost,
        ]);
    }
}
