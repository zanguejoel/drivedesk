<?php

namespace App\Http\Controllers\Api;

use App\Enums\LeadStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Http\Requests\TransitionLeadRequest;
use App\Http\Requests\UpdateLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Customer;
use App\Models\Lead;
use App\Services\Leads\LeadPipeline;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LeadController extends Controller
{
    private const WITH = ['customer', 'vehicle', 'assignee'];

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Lead::class);

        $leads = Lead::query()
            ->visibleTo($request->user())
            ->with(self::WITH)
            ->when($request->filled('stage'), fn (Builder $q) => $q->where('stage', $request->enum('stage', LeadStage::class)))
            ->when($request->filled('search'), fn (Builder $q) => $q->whereHas(
                'customer', fn (Builder $c) => $c->search($request->string('search')),
            ))
            ->latest('stage_changed_at')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return LeadResource::collection($leads);
    }

    /**
     * Kanban payload: every open lead plus anything closed in the last 30 days, grouped by stage.
     */
    public function board(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Lead::class);

        $leads = Lead::query()
            ->visibleTo($request->user())
            ->with(self::WITH)
            ->where(fn (Builder $q) => $q->open()->orWhere('closed_at', '>=', now()->subDays(30)))
            ->latest('stage_changed_at')
            ->get();

        $columns = array_map(fn (LeadStage $stage) => [
            'stage' => $stage->value,
            'label' => $stage->label(),
            'leads' => LeadResource::collection($leads->where('stage', $stage)->values())->resolve($request),
        ], LeadStage::cases());

        return response()->json(['columns' => $columns]);
    }

    public function store(StoreLeadRequest $request, LeadPipeline $pipeline): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $lead = DB::transaction(fn () => $pipeline->open([
            'customer_id' => $data['customer_id'] ?? Customer::create($data['customer'])->id,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            // Consultants own the leads they create; managers can assign.
            'assigned_to' => $user->isAdmin() ? ($data['assigned_to'] ?? null) : $user->id,
            'source' => $data['source'],
            'notes' => $data['notes'] ?? null,
        ], $user));

        return LeadResource::make($lead->load(self::WITH))->response()->setStatusCode(201);
    }

    public function show(Lead $lead): LeadResource
    {
        Gate::authorize('view', $lead);

        return LeadResource::make($lead->load([...self::WITH, 'stageChanges.author']));
    }

    public function update(UpdateLeadRequest $request, Lead $lead): LeadResource
    {
        $lead->update($request->validated());

        return LeadResource::make($lead->load(self::WITH));
    }

    public function transition(TransitionLeadRequest $request, Lead $lead, LeadPipeline $pipeline): LeadResource
    {
        $pipeline->transition(
            $lead,
            $request->enum('stage', LeadStage::class),
            $request->user(),
            $request->input('lost_reason'),
        );

        return LeadResource::make($lead->load(self::WITH));
    }
}
