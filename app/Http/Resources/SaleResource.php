<?php

namespace App\Http\Resources;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sale */
class SaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $financials = (bool) $request->user()?->can('view-financials');

        return [
            'id' => $this->id,
            'sale_price' => (float) $this->sale_price,
            'trade_in_value' => (float) $this->trade_in_value,
            'down_payment' => (float) $this->down_payment,
            'finance_term_months' => $this->finance_term_months,
            'finance_apr' => $this->finance_apr === null ? null : (float) $this->finance_apr,
            'sold_at' => $this->sold_at->toDateString(),
            'gross' => $this->when(
                $financials && $this->relationLoaded('vehicle'),
                fn () => round((float) $this->sale_price - (float) $this->vehicle->cost, 2),
            ),
            'vehicle' => $this->whenLoaded('vehicle', fn () => VehicleResource::make($this->vehicle)),
            'customer' => $this->whenLoaded('customer', fn () => CustomerResource::make($this->customer)),
            'salesperson' => $this->whenLoaded('salesperson', fn () => UserResource::make($this->salesperson)),
            'lead_id' => $this->lead_id,
        ];
    }
}
