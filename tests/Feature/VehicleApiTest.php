<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_can_be_filtered_searched_and_sorted(): void
    {
        $this->actingAs(User::factory()->sales()->create());

        Vehicle::factory()->create(['make' => 'Ford', 'model' => 'F-150', 'trim' => 'Lariat', 'list_price' => 65999]);
        Vehicle::factory()->create(['make' => 'Ford', 'model' => 'Escape', 'trim' => 'Active', 'list_price' => 35999]);
        Vehicle::factory()->create(['make' => 'Toyota', 'model' => 'RAV4', 'trim' => 'XLE', 'list_price' => 41999]);
        Vehicle::factory()->sold()->create(['make' => 'Ford', 'model' => 'Bronco Sport', 'trim' => 'Badlands']);

        $this->getJson('/api/vehicles?make=Ford&status=available&sort=-list_price')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.model', 'F-150')
            ->assertJsonPath('data.1.model', 'Escape')
            ->assertJsonPath('meta.total', 2);

        // Multi-word search: every word has to match some column.
        $this->getJson('/api/vehicles?search=ford lariat')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.trim', 'Lariat');

        $this->getJson('/api/vehicles?status=available&price_max=40000')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.model', 'Escape');

        $this->getJson('/api/vehicles?make=Ford,Toyota&status=available,sold')
            ->assertJsonCount(4, 'data');
    }

    public function test_sorting_is_restricted_to_whitelisted_columns(): void
    {
        $this->actingAs(User::factory()->sales()->create());
        Vehicle::factory()->count(3)->create();

        // Sorting by cost would leak margin ordering to consultants; it silently falls back.
        $this->getJson('/api/vehicles?sort=-cost')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_cost_and_margin_are_only_visible_to_managers(): void
    {
        $vehicle = Vehicle::factory()->create(['cost' => 30000, 'list_price' => 34999]);

        $this->actingAs(User::factory()->sales()->create())
            ->getJson("/api/vehicles/{$vehicle->id}")
            ->assertOk()
            ->assertJsonMissingPath('data.cost')
            ->assertJsonMissingPath('data.projected_gross');

        $this->actingAs(User::factory()->admin()->create())
            ->getJson("/api/vehicles/{$vehicle->id}")
            ->assertJsonPath('data.cost', 30000)
            ->assertJsonPath('data.projected_gross', 4999);
    }

    public function test_creating_a_vehicle_validates_and_normalises_input(): void
    {
        $this->actingAs(User::factory()->sales()->create());

        $payload = [
            'vin' => '1ftfw1e85pfa12345',
            'stock_number' => 'n24001',
            'year' => now()->year,
            'make' => 'Ford',
            'model' => 'F-150',
            'trim' => 'XLT',
            'body_type' => 'truck',
            'fuel_type' => 'gasoline',
            'condition' => 'new',
            'mileage' => 12,
            'cost' => 52000,
            'list_price' => 58999,
        ];

        $this->postJson('/api/vehicles', $payload)
            ->assertCreated()
            ->assertJsonPath('data.vin', '1FTFW1E85PFA12345')
            ->assertJsonPath('data.stock_number', 'N24001')
            ->assertJsonPath('data.status', 'available');

        // Duplicate VIN, and a VIN containing the letter O (never valid).
        $this->postJson('/api/vehicles', $payload)->assertJsonValidationErrors(['vin', 'stock_number']);
        $this->postJson('/api/vehicles', [...$payload, 'vin' => '1FTFW1E85PFA1234O', 'stock_number' => 'N24002'])
            ->assertJsonValidationErrors(['vin' => 'never I, O or Q']);

        // "Sold" can only happen through a sale.
        $this->postJson('/api/vehicles', [...$payload, 'vin' => '1FTFW1E85PFA99999', 'stock_number' => 'N24003', 'status' => 'sold'])
            ->assertJsonValidationErrors('status');
    }

    public function test_partial_updates_only_validate_the_fields_sent(): void
    {
        $vehicle = Vehicle::factory()->create(['list_price' => 40999]);

        $this->actingAs(User::factory()->sales()->create())
            ->patchJson("/api/vehicles/{$vehicle->id}", ['list_price' => 38999])
            ->assertOk()
            ->assertJsonPath('data.list_price', 38999);
    }

    public function test_role_rules_for_inventory_changes(): void
    {
        $available = Vehicle::factory()->create();
        $sold = Vehicle::factory()->sold()->create();

        $this->actingAs(User::factory()->service()->create())
            ->postJson('/api/vehicles', [])
            ->assertForbidden();

        $this->actingAs(User::factory()->sales()->create())
            ->deleteJson("/api/vehicles/{$available->id}")
            ->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->deleteJson("/api/vehicles/{$sold->id}")->assertForbidden();
        $this->actingAs($admin)->deleteJson("/api/vehicles/{$available->id}")->assertNoContent();

        $this->assertSoftDeleted($available);
    }

    public function test_facets_summarise_in_stock_units_only(): void
    {
        $this->actingAs(User::factory()->sales()->create());

        Vehicle::factory()->count(2)->create(['make' => 'Honda', 'list_price' => 30000, 'year' => 2024]);
        Vehicle::factory()->create(['make' => 'Kia', 'list_price' => 55000, 'year' => 2026]);
        Vehicle::factory()->sold()->create(['make' => 'Tesla', 'list_price' => 90000]);

        $this->getJson('/api/vehicles/facets')
            ->assertOk()
            ->assertJsonPath('makes', [['value' => 'Honda', 'count' => 2], ['value' => 'Kia', 'count' => 1]])
            ->assertJsonPath('price.max', 55000)
            ->assertJsonPath('year.min', 2024);
    }
}
