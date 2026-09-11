<?php

namespace App\Http\Requests;

use App\Models\Sale;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public const TERMS = [12, 24, 36, 48, 60, 72, 84, 96];

    public function authorize(): bool
    {
        return $this->user()->can('create', Sale::class);
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'id')->whereNull('deleted_at')],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'lead_id' => ['nullable', 'integer', Rule::exists('leads', 'id')],
            'sale_price' => ['required', 'numeric', 'min:1', 'max:500000'],
            'trade_in_value' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'down_payment' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'finance_term_months' => ['nullable', 'integer', Rule::in(self::TERMS)],
            'finance_apr' => ['nullable', 'required_with:finance_term_months', 'numeric', 'between:0,30'],
            'sold_at' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
