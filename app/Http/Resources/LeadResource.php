<?php

namespace App\Http\Resources;

use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\LeadStageChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Lead */
class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'stage' => $this->stage->value,
            'stage_label' => $this->stage->label(),
            // Lets the UI grey out illegal drop targets on the board without duplicating the rules.
            'allowed_next' => array_map(fn (LeadStage $stage) => $stage->value, $this->stage->allowedNext()),
            'source' => $this->source->value,
            'source_label' => $this->source->label(),
            'notes' => $this->notes,
            'lost_reason' => $this->lost_reason,
            'days_in_stage' => $this->stage_changed_at ? (int) $this->stage_changed_at->diffInDays(now()) : 0,
            'stage_changed_at' => $this->stage_changed_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'customer' => $this->whenLoaded('customer', fn () => CustomerResource::make($this->customer)),
            'vehicle' => $this->whenLoaded('vehicle', fn () => VehicleResource::make($this->vehicle)),
            'assignee' => $this->whenLoaded('assignee', fn () => UserResource::make($this->assignee)),
            'history' => $this->whenLoaded('stageChanges', fn () => $this->stageChanges->map(fn (LeadStageChange $change) => [
                'from' => $change->from_stage?->value,
                'to' => $change->to_stage->value,
                'to_label' => $change->to_stage->label(),
                'by' => $change->relationLoaded('author') ? $change->author?->name : null,
                'at' => $change->changed_at->toIso8601String(),
            ])),
        ];
    }
}
