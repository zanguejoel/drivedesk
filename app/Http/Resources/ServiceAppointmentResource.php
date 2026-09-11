<?php

namespace App\Http\Resources;

use App\Models\ServiceAppointment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ServiceAppointment */
class ServiceAppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service_type' => $this->service_type->value,
            'service_label' => $this->service_type->label(),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'vehicle_description' => $this->vehicle_description,
            'vin' => $this->vin,
            'scheduled_at' => $this->scheduled_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'duration_minutes' => $this->duration_minutes,
            'labor_hours' => (float) $this->labor_hours,
            'labor_rate' => (float) $this->labor_rate,
            'parts_cost' => (float) $this->parts_cost,
            'invoice_total' => $this->invoice_total,
            'notes' => $this->notes,
            'customer' => $this->whenLoaded('customer', fn () => CustomerResource::make($this->customer)),
            'technician' => $this->whenLoaded('technician', fn () => UserResource::make($this->technician)),
        ];
    }
}
