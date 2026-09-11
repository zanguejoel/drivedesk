<?php

namespace App\Http\Requests;

use App\Enums\ServiceType;
use App\Enums\UserRole;
use App\Models\ServiceAppointment;
use App\Services\Scheduling\TechnicianSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ServiceAppointment::class);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')],
            'technician_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Service->value)],
            'vehicle_description' => ['required', 'string', 'max:120'],
            'vin' => ['nullable', 'string', 'size:17'],
            'service_type' => ['required', Rule::enum(ServiceType::class)],
            'scheduled_at' => ['required', 'date', 'after_or_equal:today'],
            'duration_minutes' => ['nullable', 'integer', 'between:15,480'],
            'labor_rate' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('technician_id')) {
                return;
            }

            $conflict = app(TechnicianSchedule::class)->conflictFor(
                $this->integer('technician_id'),
                Carbon::parse($this->input('scheduled_at')),
                $this->durationMinutes(),
            );

            if ($conflict) {
                $validator->errors()->add('technician_id', sprintf(
                    'That technician is already booked from %s to %s.',
                    $conflict->scheduled_at->format('g:i A'),
                    $conflict->ends_at->format('g:i A'),
                ));
            }
        }];
    }

    public function durationMinutes(): int
    {
        return $this->integer('duration_minutes')
            ?: ServiceType::from($this->input('service_type'))->defaultDurationMinutes();
    }
}
