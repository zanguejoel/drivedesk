<?php

namespace Tests\Feature;

use App\Enums\LeadStage;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_consultant_can_open_a_lead_for_a_new_walk_in_customer(): void
    {
        $rep = User::factory()->sales()->create();

        $this->actingAs($rep)->postJson('/api/leads', [
            'customer' => ['first_name' => 'Jordan', 'last_name' => 'Tremblay', 'phone' => '780-555-0199', 'province' => 'AB'],
            'source' => 'walk_in',
        ])
            ->assertCreated()
            ->assertJsonPath('data.stage', 'new')
            ->assertJsonPath('data.customer.full_name', 'Jordan Tremblay')
            ->assertJsonPath('data.assignee.id', $rep->id)
            ->assertJsonPath('data.allowed_next', ['contacted', 'lost']);

        $this->assertDatabaseHas('lead_stage_changes', ['from_stage' => null, 'to_stage' => 'new', 'changed_by' => $rep->id]);
    }

    public function test_only_managers_can_assign_leads(): void
    {
        $other = User::factory()->sales()->create();

        $this->actingAs(User::factory()->sales()->create())
            ->postJson('/api/leads', ['customer_id' => Customer::factory()->create()->id, 'source' => 'phone', 'assigned_to' => $other->id])
            ->assertJsonValidationErrors('assigned_to');

        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/leads', ['customer_id' => Customer::factory()->create()->id, 'source' => 'phone', 'assigned_to' => $other->id])
            ->assertCreated()
            ->assertJsonPath('data.assignee.id', $other->id);
    }

    public function test_leads_move_through_the_pipeline_and_leave_an_audit_trail(): void
    {
        $rep = User::factory()->sales()->create();
        $lead = Lead::factory()->for($rep, 'assignee')->create();
        $this->actingAs($rep);

        $this->patchJson("/api/leads/{$lead->id}/stage", ['stage' => 'contacted'])->assertOk();
        $this->travel(2)->days();
        $this->patchJson("/api/leads/{$lead->id}/stage", ['stage' => 'test_drive'])
            ->assertOk()
            ->assertJsonPath('data.stage', 'test_drive')
            ->assertJsonPath('data.allowed_next', ['negotiation', 'won', 'lost']);

        $this->getJson("/api/leads/{$lead->id}")
            ->assertJsonCount(3, 'data.history')
            ->assertJsonPath('data.history.0.to', 'test_drive')
            ->assertJsonPath('data.history.0.by', $rep->name);
    }

    public function test_illegal_transitions_are_rejected(): void
    {
        $rep = User::factory()->sales()->create();
        $lead = Lead::factory()->for($rep, 'assignee')->create();
        $this->actingAs($rep);

        $this->patchJson("/api/leads/{$lead->id}/stage", ['stage' => 'negotiation'])
            ->assertJsonValidationErrors(['stage' => 'cannot move from New to Negotiation']);

        // Won is reserved for SaleRecorder.
        $this->patchJson("/api/leads/{$lead->id}/stage", ['stage' => 'won'])
            ->assertJsonValidationErrors(['stage' => 'Record a sale']);

        $this->assertSame(LeadStage::New, $lead->fresh()->stage);
    }

    public function test_losing_a_lead_requires_a_reason_and_closes_it(): void
    {
        $rep = User::factory()->sales()->create();
        $lead = Lead::factory()->for($rep, 'assignee')->stage(LeadStage::Contacted)->create();
        $this->actingAs($rep);

        $this->patchJson("/api/leads/{$lead->id}/stage", ['stage' => 'lost'])->assertJsonValidationErrors('lost_reason');

        $this->patchJson("/api/leads/{$lead->id}/stage", ['stage' => 'lost', 'lost_reason' => 'Financing declined'])
            ->assertOk()
            ->assertJsonPath('data.lost_reason', 'Financing declined');

        $this->assertNotNull($lead->fresh()->closed_at);
    }

    public function test_consultants_only_see_and_touch_their_own_leads(): void
    {
        $me = User::factory()->sales()->create();
        $colleague = User::factory()->sales()->create();
        $mine = Lead::factory()->for($me, 'assignee')->create();
        $theirs = Lead::factory()->for($colleague, 'assignee')->create();

        $this->actingAs($me);

        $this->getJson('/api/leads')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $mine->id);
        $this->getJson("/api/leads/{$theirs->id}")->assertForbidden();
        $this->patchJson("/api/leads/{$theirs->id}/stage", ['stage' => 'contacted'])->assertForbidden();

        $board = $this->getJson('/api/leads/board')->assertOk()->json('columns');
        $this->assertSame(['new', 'contacted', 'test_drive', 'negotiation', 'won', 'lost'], array_column($board, 'stage'));
        $this->assertSame([$mine->id], array_column($board[0]['leads'], 'id'));

        $this->actingAs(User::factory()->admin()->create())->getJson('/api/leads')->assertJsonCount(2, 'data');
    }

    public function test_service_staff_have_no_access_to_the_sales_pipeline(): void
    {
        $this->actingAs(User::factory()->service()->create())->getJson('/api/leads/board')->assertForbidden();
    }
}
