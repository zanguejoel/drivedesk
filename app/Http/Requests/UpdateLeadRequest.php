<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('lead'));
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => ['sometimes', 'nullable', 'integer', Rule::exists('vehicles', 'id')->whereNull('deleted_at')],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'assigned_to' => [
                Rule::prohibitedIf(! $this->user()->isAdmin()),
                'sometimes',
                'nullable',
                Rule::exists('users', 'id')->where('role', UserRole::Sales->value),
            ],
        ];
    }
}
