<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_log_in_and_receive_their_abilities(): void
    {
        $manager = User::factory()->admin()->create(['email' => 'gm@example.com']);

        $this->postJson('/auth/login', ['email' => 'gm@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('user.abilities.view_financials', true)
            ->assertJsonPath('user.abilities.manage_inventory', true);

        $this->assertAuthenticatedAs($manager);
    }

    public function test_abilities_reflect_the_role(): void
    {
        $tech = User::factory()->service()->create();

        $this->actingAs($tech)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.abilities.view_financials', false)
            ->assertJsonPath('user.abilities.view_leads', false)
            ->assertJsonPath('user.abilities.book_service', true);
    }

    public function test_bad_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'rep@example.com']);

        $this->postJson('/auth/login', ['email' => 'rep@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_per_email_and_ip(): void
    {
        User::factory()->create(['email' => 'rep@example.com']);

        foreach (range(1, 5) as $_) {
            $this->postJson('/auth/login', ['email' => 'rep@example.com', 'password' => 'wrong']);
        }

        $this->postJson('/auth/login', ['email' => 'rep@example.com', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', fn (string $message) => str_contains($message, 'Too many login attempts'));
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/vehicles')->assertUnauthorized();
    }
}
