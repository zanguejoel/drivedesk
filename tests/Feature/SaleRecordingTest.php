<?php

namespace Tests\Feature;

use App\Enums\LeadStage;
use App\Enums\VehicleStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleRecordingTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_a_sale_sells_the_unit_and_wins_the_lead(): void
    {
        $owner = User::factory()->sales()->create();
        $manager = User::factory()->admin()->create();
        $vehicle = Vehicle::factory()->create(['cost' => 40000, 'list_price' => 45999]);
        $lead = Lead::factory()->for($owner, 'assignee')->for($vehicle)->stage(LeadStage::Negotiation)->create();

        // The manager keys the deal in, but credit goes to the lead's owner.
        $this->actingAs($manager)->postJson('/api/sales', [
            'vehicle_id' => $vehicle->id,
            'customer_id' => $lead->customer_id,
            'lead_id' => $lead->id,
            'sale_price' => 44500,
            'down_payment' => 5000,
            'finance_term_months' => 72,
            'finance_apr' => 6.49,
        ])
            ->assertCreated()
            ->assertJsonPath('data.salesperson.id', $owner->id)
            ->assertJsonPath('data.gross', 4500);

        $this->assertSame(VehicleStatus::Sold, $vehicle->fresh()->status);
        $this->assertSame(LeadStage::Won, $lead->fresh()->stage);
        $this->assertDatabaseHas('lead_stage_changes', ['lead_id' => $lead->id, 'from_stage' => 'negotiation', 'to_stage' => 'won']);
    }

    public function test_a_unit_cannot_be_sold_twice(): void
    {
        $this->actingAs(User::factory()->sales()->create());
        $vehicle = Vehicle::factory()->create();

        $sale = fn () => $this->postJson('/api/sales', [
            'vehicle_id' => $vehicle->id,
            'customer_id' => Customer::factory()->create()->id,
            'sale_price' => 30000,
        ]);

        $sale()->assertCreated();
        $sale()->assertJsonValidationErrors(['vehicle_id' => 'already been sold']);

        $this->assertSame(1, Sale::count());
    }

    public function test_a_failed_sale_rolls_everything_back(): void
    {
        $rep = User::factory()->sales()->create();
        $vehicle = Vehicle::factory()->create();
        $lead = Lead::factory()->for($rep, 'assignee')->stage(LeadStage::Contacted)->create();

        $this->actingAs($rep)->postJson('/api/sales', [
            'vehicle_id' => $vehicle->id,
            'customer_id' => Customer::factory()->create()->id, // not the lead's customer
            'lead_id' => $lead->id,
            'sale_price' => 30000,
        ])->assertJsonValidationErrors(['lead_id' => 'different customer']);

        $this->assertSame(VehicleStatus::Available, $vehicle->fresh()->status);
        $this->assertSame(LeadStage::Contacted, $lead->fresh()->stage);
        $this->assertSame(0, Sale::count());
    }

    public function test_consultants_cannot_close_someone_elses_lead(): void
    {
        $lead = Lead::factory()->stage(LeadStage::Negotiation)->create();

        $this->actingAs(User::factory()->sales()->create())->postJson('/api/sales', [
            'vehicle_id' => $lead->vehicle_id,
            'customer_id' => $lead->customer_id,
            'lead_id' => $lead->id,
            'sale_price' => 30000,
        ])->assertForbidden();
    }

    public function test_financing_terms_are_validated(): void
    {
        $this->actingAs(User::factory()->sales()->create())->postJson('/api/sales', [
            'vehicle_id' => Vehicle::factory()->create()->id,
            'customer_id' => Customer::factory()->create()->id,
            'sale_price' => 30000,
            'finance_term_months' => 66,
        ])->assertJsonValidationErrors(['finance_term_months', 'finance_apr']);
    }

    public function test_consultants_see_only_their_own_deals(): void
    {
        $me = User::factory()->sales()->create();
        Sale::factory()->for($me, 'salesperson')->create();
        Sale::factory()->create();

        $this->actingAs($me)->getJson('/api/sales')->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.gross');
        $this->actingAs(User::factory()->admin()->create())->getJson('/api/sales')->assertJsonCount(2, 'data');
    }
}
