<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Customer */
class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'city' => $this->city,
            'province' => $this->province,
            'leads_count' => $this->whenCounted('leads'),
            'purchases_count' => $this->whenCounted('purchases'),
            'leads' => LeadResource::collection($this->whenLoaded('leads')),
            'purchases' => SaleResource::collection($this->whenLoaded('purchases')),
            'appointments' => ServiceAppointmentResource::collection($this->whenLoaded('appointments')),
        ];
    }
}
