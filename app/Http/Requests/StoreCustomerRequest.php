<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public const PROVINCES = ['AB', 'BC', 'MB', 'NB', 'NL', 'NS', 'NT', 'NU', 'ON', 'PE', 'QC', 'SK', 'YT'];

    public function rules(): array
    {
        return self::customerRules();
    }

    /**
     * Shared with StoreLeadRequest, which can create a customer inline.
     *
     * @return array<string, list<mixed>>
     */
    public static function customerRules(string $prefix = '', bool $required = true): array
    {
        $presence = $required ? 'required' : 'required_without:customer_id';

        return [
            "{$prefix}first_name" => [$presence, 'string', 'max:60'],
            "{$prefix}last_name" => [$presence, 'string', 'max:60'],
            "{$prefix}email" => ['nullable', 'email', 'max:255', Rule::unique('customers', 'email')],
            "{$prefix}phone" => ['nullable', 'string', 'max:20'],
            "{$prefix}city" => ['nullable', 'string', 'max:60'],
            "{$prefix}province" => ['nullable', Rule::in(self::PROVINCES)],
        ];
    }
}
