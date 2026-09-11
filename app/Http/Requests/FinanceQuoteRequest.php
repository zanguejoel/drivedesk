<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceQuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'price' => ['required', 'numeric', 'min:1', 'max:500000'],
            'apr' => ['required', 'numeric', 'between:0,30'],
            'term_months' => ['required', 'integer', Rule::in(StoreSaleRequest::TERMS)],
            'down_payment' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'trade_in' => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'tax_rate' => ['nullable', 'numeric', 'between:0,0.15'],
        ];
    }
}
