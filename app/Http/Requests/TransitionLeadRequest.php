<?php

namespace App\Http\Requests;

use App\Enums\LeadStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('lead'));
    }

    public function rules(): array
    {
        return [
            'stage' => ['required', Rule::enum(LeadStage::class)],
            'lost_reason' => ['required_if:stage,lost', 'nullable', 'string', 'max:255'],
        ];
    }
}
