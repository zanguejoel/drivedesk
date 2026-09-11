<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceType;
use Carbon\CarbonInterface;
use Database\Factories\ServiceAppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'technician_id', 'vehicle_description', 'vin', 'service_type', 'scheduled_at',
    'duration_minutes', 'status', 'labor_hours', 'labor_rate', 'parts_cost', 'notes',
])]
class ServiceAppointment extends Model
{
    /** @use HasFactory<ServiceAppointmentFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (self $appointment) {
            $appointment->ends_at = $appointment->scheduled_at->copy()->addMinutes($appointment->duration_minutes);
        });
    }

    protected function casts(): array
    {
        return [
            'service_type' => ServiceType::class,
            'status' => AppointmentStatus::class,
            'scheduled_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
            'labor_hours' => 'decimal:2',
            'labor_rate' => 'decimal:2',
            'parts_cost' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * Appointments whose [scheduled_at, ends_at) window intersects [$start, $end).
     */
    #[Scope]
    protected function overlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where('scheduled_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->where('status', '!=', AppointmentStatus::Cancelled);
    }

    protected function invoiceTotal(): Attribute
    {
        return Attribute::get(fn () => round(
            (float) $this->labor_hours * (float) $this->labor_rate + (float) $this->parts_cost,
            2,
        ));
    }
}
