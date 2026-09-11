<?php

namespace App\Http\Requests;

use App\Enums\LeadSource;
use App\Enums\UserRole;
use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Lead::class);
    }

    public function rules(): array
    {
        return [
            // Either pick an existing customer or create one inline.
            'customer_id' => ['required_without:customer', 'nullable', 'integer', Rule::exists('customers', 'id')],
            'customer' => ['required_without:customer_id', 'nullable', 'array'],
            ...StoreCustomerRequest::customerRules('customer.', required: false),

            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->whereNull('deleted_at')],
            'source' => ['required', Rule::enum(LeadSource::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'assigned_to' => [
                Rule::prohibitedIf(! $this->user()->isAdmin()),
                'nullable',
                Rule::exists('users', 'id')->where('role', UserRole::Sales->value),
            ],
        ];
    }
}
