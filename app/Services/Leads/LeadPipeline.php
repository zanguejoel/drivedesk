<?php

namespace App\Services\Leads;

use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place lead stages change, so every move is validated against the
 * LeadStage state machine and written to the audit trail.
 */
final class LeadPipeline
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function open(array $attributes, User $by): Lead
    {
        return DB::transaction(function () use ($attributes, $by) {
            $lead = Lead::create([
                ...$attributes,
                'stage' => LeadStage::New,
                'stage_changed_at' => now(),
            ]);

            $this->log($lead, null, LeadStage::New, $by);

            return $lead;
        });
    }

    public function transition(Lead $lead, LeadStage $to, User $by, ?string $lostReason = null): Lead
    {
        if ($to === LeadStage::Won) {
            throw ValidationException::withMessages([
                'stage' => 'Record a sale to close a lead as won.',
            ]);
        }

        return $this->move($lead, $to, $by, $lostReason);
    }

    /**
     * Called by SaleRecorder from inside its transaction.
     */
    public function markWon(Lead $lead, User $by): Lead
    {
        return $this->move($lead, LeadStage::Won, $by);
    }

    private function move(Lead $lead, LeadStage $to, User $by, ?string $lostReason = null): Lead
    {
        $from = $lead->stage;

        if (! $from->canMoveTo($to)) {
            throw ValidationException::withMessages([
                'stage' => "A lead cannot move from {$from->label()} to {$to->label()}.",
            ]);
        }

        return DB::transaction(function () use ($lead, $from, $to, $by, $lostReason) {
            $lead->forceFill([
                'stage' => $to,
                'stage_changed_at' => now(),
                'closed_at' => $to->isClosed() ? now() : null,
                'lost_reason' => $to === LeadStage::Lost ? $lostReason : null,
            ])->save();

            $this->log($lead, $from, $to, $by);

            return $lead;
        });
    }

    private function log(Lead $lead, ?LeadStage $from, LeadStage $to, User $by): void
    {
        $lead->stageChanges()->create([
            'from_stage' => $from,
            'to_stage' => $to,
            'changed_by' => $by->id,
            'changed_at' => now(),
        ]);
    }
}
