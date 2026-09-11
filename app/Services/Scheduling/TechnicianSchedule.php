<?php

namespace App\Services\Scheduling;

use App\Models\ServiceAppointment;
use Carbon\CarbonInterface;

final class TechnicianSchedule
{
    /**
     * The first booking that would clash with the proposed slot, if any.
     */
    public function conflictFor(
        int $technicianId,
        CarbonInterface $start,
        int $durationMinutes,
        ?int $ignoreAppointmentId = null,
    ): ?ServiceAppointment {
        return ServiceAppointment::query()
            ->where('technician_id', $technicianId)
            ->overlapping($start, $start->copy()->addMinutes($durationMinutes))
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->orderBy('scheduled_at')
            ->first();
    }
}
