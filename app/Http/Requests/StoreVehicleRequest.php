<?php

namespace App\Http\Requests;

use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Vehicle::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'vin' => strtoupper((string) $this->input('vin')),
            'stock_number' => strtoupper((string) $this->input('stock_number')),
        ]);
    }

    public function rules(): array
    {
        return [
            // 17 chars, no I/O/Q (ISO 3779).
            'vin' => ['required', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/', Rule::unique('vehicles')],
            'stock_number' => ['required', 'string', 'max:12', Rule::unique('vehicles')],
            'year' => ['required', 'integer', 'between:1990,'.(now()->year + 1)],
            'make' => ['required', 'string', 'max:40'],
            'model' => ['required', 'string', 'max:60'],
            'trim' => ['nullable', 'string', 'max:60'],
            'body_type' => ['required', Rule::in(Vehicle::BODY_TYPES)],
            'fuel_type' => ['required', Rule::in(Vehicle::FUEL_TYPES)],
            'condition' => ['required', Rule::enum(VehicleCondition::class)],
            'exterior_color' => ['nullable', 'string', 'max:30'],
            'mileage' => ['required', 'integer', 'min:0', 'max:999999'],
            'cost' => ['required', 'numeric', 'min:0', 'max:500000'],
            'list_price' => ['required', 'numeric', 'min:0', 'max:500000'],
            // "Sold" is only reachable by recording a sale.
            'status' => ['sometimes', Rule::enum(VehicleStatus::class)->except([VehicleStatus::Sold])],
            'stocked_at' => ['sometimes', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return ['vin.regex' => 'A VIN is 17 letters and digits (never I, O or Q).'];
    }
}
