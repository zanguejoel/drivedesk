<?php

namespace App\Http\Requests;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\ServiceAppointment;
use App\Services\Scheduling\TechnicianSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->appointment());
    }

    public function rules(): array
    {
        return [
            'technician_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::Service->value)],
            'scheduled_at' => ['sometimes', 'date'],
            'duration_minutes' => ['sometimes', 'integer', 'between:15,480'],
            'status' => ['sometimes', Rule::enum(AppointmentStatus::class)],
            'labor_hours' => ['required_if:status,completed', 'numeric', 'min:0', 'max:24'],
            'parts_cost' => ['sometimes', 'numeric', 'min:0', 'max:100000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Re-check for double-booking using the *effective* slot: whatever the request
     * changes, merged over what's already saved.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $appointment = $this->appointment();
            $reschedules = $this->hasAny(['technician_id', 'scheduled_at', 'duration_minutes']);
            $technicianId = $this->has('technician_id') ? $this->input('technician_id') : $appointment->technician_id;

            if ($validator->errors()->isNotEmpty() || ! $reschedules || ! $technicianId
                || $this->input('status') === AppointmentStatus::Cancelled->value) {
                return;
            }

            $conflict = app(TechnicianSchedule::class)->conflictFor(
                (int) $technicianId,
                $this->has('scheduled_at') ? Carbon::parse($this->input('scheduled_at')) : $appointment->scheduled_at,
                $this->has('duration_minutes') ? $this->integer('duration_minutes') : $appointment->duration_minutes,
                ignoreAppointmentId: $appointment->id,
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

    private function appointment(): ServiceAppointment
    {
        return $this->route('appointment');
    }
}
