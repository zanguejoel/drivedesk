<?php

namespace Database\Factories;

use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'vehicle_id' => Vehicle::factory(),
            'assigned_to' => User::factory()->sales(),
            'stage' => LeadStage::New,
            'source' => fake()->randomElement(LeadSource::cases()),
            'notes' => fake()->optional()->sentence(),
            'stage_changed_at' => now(),
        ];
    }

    public function stage(LeadStage $stage): static
    {
        return $this->state(fn () => [
            'stage' => $stage,
            'closed_at' => $stage->isClosed() ? now() : null,
            'lost_reason' => $stage === LeadStage::Lost ? 'Bought elsewhere' : null,
        ]);
    }

    /**
     * Factory-made leads skip LeadPipeline, so write a minimal audit trail to keep
     * the funnel report consistent with what the pipeline would have produced.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Lead $lead) {
            $lead->stageChanges()->create([
                'from_stage' => null,
                'to_stage' => LeadStage::New,
                'changed_at' => $lead->created_at,
            ]);

            if ($lead->stage !== LeadStage::New) {
                $lead->stageChanges()->create([
                    'from_stage' => LeadStage::New,
                    'to_stage' => $lead->stage,
                    'changed_at' => $lead->stage_changed_at,
                ]);
            }
        });
    }
}
