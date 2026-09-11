<?php

namespace App\Http\Controllers\Api;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Http\Resources\ServiceAppointmentResource;
use App\Models\ServiceAppointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ServiceAppointmentController extends Controller
{
    private const WITH = ['customer', 'technician'];

    /**
     * The service board: one week (by default) of bookings, in time order.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ServiceAppointment::class);

        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'technician_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
        ]);

        $from = $request->date('from') ?? Carbon::today()->startOfWeek();
        $to = $request->date('to') ?? $from->copy()->endOfWeek();

        $appointments = ServiceAppointment::query()
            ->with(self::WITH)
            ->where('scheduled_at', '>=', $from->copy()->startOfDay())
            ->where('scheduled_at', '<', $to->copy()->addDay()->startOfDay())
            ->when($request->filled('technician_id'), fn ($q) => $q->where('technician_id', $request->integer('technician_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->enum('status', AppointmentStatus::class)))
            ->orderBy('scheduled_at')
            ->limit(500)
            ->get();

        return ServiceAppointmentResource::collection($appointments);
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        $appointment = ServiceAppointment::create([
            ...$request->validated(),
            'status' => AppointmentStatus::Scheduled,
            'duration_minutes' => $request->durationMinutes(),
            'labor_rate' => $request->input('labor_rate', config('drivedesk.labor_rate')),
        ]);

        return ServiceAppointmentResource::make($appointment->load(self::WITH))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateAppointmentRequest $request, ServiceAppointment $appointment): ServiceAppointmentResource
    {
        $appointment->update($request->validated());

        return ServiceAppointmentResource::make($appointment->load(self::WITH));
    }
}
