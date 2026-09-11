<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends StoreVehicleRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('vehicle'));
    }

    protected function prepareForValidation(): void
    {
        foreach (['vin', 'stock_number'] as $key) {
            if ($this->has($key)) {
                $this->merge([$key => strtoupper((string) $this->input($key))]);
            }
        }
    }

    /**
     * Same rules as create, but every field is optional (PATCH semantics) and
     * uniqueness ignores the vehicle being edited.
     */
    public function rules(): array
    {
        $vehicleId = $this->route('vehicle')->id;

        return collect(parent::rules())
            ->map(fn (array $rules) => ['sometimes', ...array_diff($rules, ['required', 'sometimes'])])
            ->merge([
                'vin' => ['sometimes', 'string', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/', Rule::unique('vehicles')->ignore($vehicleId)],
                'stock_number' => ['sometimes', 'string', 'max:12', Rule::unique('vehicles')->ignore($vehicleId)],
            ])
            ->all();
    }
}
