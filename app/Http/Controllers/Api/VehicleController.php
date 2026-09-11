<?php

namespace App\Http\Controllers\Api;

use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Http\Filters\VehicleFilter;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Http\Resources\VehicleResource;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class VehicleController extends Controller
{
    public function index(Request $request, VehicleFilter $filter): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Vehicle::class);

        $vehicles = $filter->apply(Vehicle::query())
            ->paginate($this->perPage($request))
            ->withQueryString();

        return VehicleResource::collection($vehicles);
    }

    /**
     * Everything the inventory filter sidebar needs, in one request.
     */
    public function facets(): JsonResponse
    {
        Gate::authorize('viewAny', Vehicle::class);

        $makes = Vehicle::query()->inStock()
            ->select('make')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('make')
            ->orderBy('make')
            ->get();

        $ranges = Vehicle::query()->inStock()
            ->selectRaw('MIN(list_price) AS min_price, MAX(list_price) AS max_price, MIN(year) AS min_year, MAX(year) AS max_year')
            ->toBase()
            ->first();

        return response()->json([
            'makes' => $makes->map(fn (Vehicle $v) => ['value' => $v->make, 'count' => (int) $v->getAttribute('total')]),
            'price' => ['min' => (float) $ranges->min_price, 'max' => (float) $ranges->max_price],
            'year' => ['min' => (int) $ranges->min_year, 'max' => (int) $ranges->max_year],
            'body_types' => Vehicle::BODY_TYPES,
            'fuel_types' => Vehicle::FUEL_TYPES,
            'conditions' => array_map(fn (VehicleCondition $c) => ['value' => $c->value, 'label' => $c->label()], VehicleCondition::cases()),
            'statuses' => array_map(fn (VehicleStatus $s) => ['value' => $s->value, 'label' => $s->label()], VehicleStatus::cases()),
        ]);
    }

    public function store(StoreVehicleRequest $request): JsonResponse
    {
        $vehicle = Vehicle::create([
            'status' => VehicleStatus::Available,
            'stocked_at' => today(),
            ...$request->validated(),
        ]);

        return VehicleResource::make($vehicle)->response()->setStatusCode(201);
    }

    public function show(Vehicle $vehicle): VehicleResource
    {
        Gate::authorize('view', $vehicle);

        return VehicleResource::make($vehicle->load('sale.customer', 'sale.salesperson')->loadCount('leads'));
    }

    public function update(UpdateVehicleRequest $request, Vehicle $vehicle): VehicleResource
    {
        $vehicle->update($request->validated());

        return VehicleResource::make($vehicle);
    }

    public function destroy(Vehicle $vehicle): Response
    {
        Gate::authorize('delete', $vehicle);

        $vehicle->delete();

        return response()->noContent();
    }
}
