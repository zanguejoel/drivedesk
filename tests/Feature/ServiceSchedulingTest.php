<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Customer;
use App\Models\ServiceAppointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ServiceSchedulingTest extends TestCase
{
    use RefreshDatabase;

    private User $tech;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-15 07:30'));
        $this->tech = User::factory()->service()->create();
        $this->actingAs($this->tech);
    }

    private function book(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/appointments', [
            'customer_id' => Customer::factory()->create()->id,
            'technician_id' => $this->tech->id,
            'vehicle_description' => '2021 Honda CR-V',
            'service_type' => 'brake_service',
            'scheduled_at' => '2026-06-16 09:00',
            ...$overrides,
        ]);
    }

    public function test_duration_and_labour_rate_default_sensibly(): void
    {
        $this->book()
            ->assertCreated()
            ->assertJsonPath('data.duration_minutes', 120)
            ->assertJsonPath('data.labor_rate', 165)
            ->assertJsonPath('data.status', 'scheduled');

        $this->assertDatabaseHas('service_appointments', ['ends_at' => '2026-06-16 11:00:00']);
    }

    public function test_a_technician_cannot_be_double_booked(): void
    {
        $this->book()->assertCreated(); // 09:00–11:00

        $this->book(['scheduled_at' => '2026-06-16 10:30', 'service_type' => 'oil_change'])
            ->assertJsonValidationErrors(['technician_id' => 'already booked from 9:00 AM to 11:00 AM']);

        // Back-to-back is fine: [09:00, 11:00) and [11:00, 11:45) don't overlap.
        $this->book(['scheduled_at' => '2026-06-16 11:00', 'service_type' => 'oil_change'])->assertCreated();

        // A different technician can take the slot.
        $this->book(['scheduled_at' => '2026-06-16 10:30', 'technician_id' => User::factory()->service()->create()->id])->assertCreated();
    }

    public function test_cancelled_bookings_free_up_the_slot(): void
    {
        ServiceAppointment::factory()->for($this->tech, 'technician')->create([
            'scheduled_at' => '2026-06-16 09:00',
            'duration_minutes' => 120,
            'status' => AppointmentStatus::Cancelled,
        ]);

        $this->book()->assertCreated();
    }

    public function test_rescheduling_is_checked_against_other_bookings_but_not_itself(): void
    {
        $morning = ServiceAppointment::factory()->for($this->tech, 'technician')->create(['scheduled_at' => '2026-06-16 09:00', 'duration_minutes' => 60]);
        $afternoon = ServiceAppointment::factory()->for($this->tech, 'technician')->create(['scheduled_at' => '2026-06-16 13:00', 'duration_minutes' => 60]);

        $this->patchJson("/api/appointments/{$afternoon->id}", ['scheduled_at' => '2026-06-16 09:30'])
            ->assertJsonValidationErrors('technician_id');

        // Stretching its own slot doesn't clash with itself.
        $this->patchJson("/api/appointments/{$morning->id}", ['duration_minutes' => 90])->assertOk();
    }

    public function test_completing_a_job_requires_labour_and_produces_an_invoice_total(): void
    {
        $job = ServiceAppointment::factory()->for($this->tech, 'technician')->create(['labor_rate' => 165]);

        $this->patchJson("/api/appointments/{$job->id}", ['status' => 'completed'])
            ->assertJsonValidationErrors('labor_hours');

        $this->patchJson("/api/appointments/{$job->id}", ['status' => 'completed', 'labor_hours' => 1.5, 'parts_cost' => 212.40])
            ->assertOk()
            ->assertJsonPath('data.invoice_total', 459.9);
    }

    public function test_the_board_defaults_to_the_current_week(): void
    {
        ServiceAppointment::factory()->create(['scheduled_at' => '2026-06-17 10:00']);
        ServiceAppointment::factory()->create(['scheduled_at' => '2026-06-24 10:00']);

        $this->getJson('/api/appointments')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/appointments?from=2026-06-15&to=2026-06-30')->assertJsonCount(2, 'data');
    }

    public function test_sales_staff_cannot_book_service(): void
    {
        $this->actingAs(User::factory()->sales()->create());

        $this->book()->assertForbidden();
    }
}
