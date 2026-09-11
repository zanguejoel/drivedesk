<?php

namespace App\Http\Resources;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Vehicle */
class VehicleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Acquisition cost and margin are manager-only.
        $financials = (bool) $request->user()?->can('view-financials');

        return [
            'id' => $this->id,
            'vin' => $this->vin,
            'stock_number' => $this->stock_number,
            'title' => $this->title,
            'year' => $this->year,
            'make' => $this->make,
            'model' => $this->model,
            'trim' => $this->trim,
            'body_type' => $this->body_type,
            'fuel_type' => $this->fuel_type,
            'condition' => $this->condition->value,
            'condition_label' => $this->condition->label(),
            'exterior_color' => $this->exterior_color,
            'mileage' => $this->mileage,
            'list_price' => (float) $this->list_price,
            'cost' => $this->when($financials, fn () => (float) $this->cost),
            'projected_gross' => $this->when($financials, fn () => $this->projected_gross),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'stocked_at' => $this->stocked_at->toDateString(),
            'days_in_stock' => $this->days_in_stock,
            'sale' => $this->whenLoaded('sale', fn () => SaleResource::make($this->sale)),
            'leads_count' => $this->whenCounted('leads'),
        ];
    }
}
