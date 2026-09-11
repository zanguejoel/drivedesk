<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRequest;
use App\Http\Resources\SaleResource;
use App\Models\Lead;
use App\Models\Sale;
use App\Services\Sales\SaleRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class SaleController extends Controller
{
    private const WITH = ['vehicle', 'customer', 'salesperson'];

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Sale::class);

        $user = $request->user();
        $sales = Sale::query()
            ->with(self::WITH)
            ->when(! $user->isAdmin(), fn ($q) => $q->where('salesperson_id', $user->id))
            ->latest('sold_at')
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return SaleResource::collection($sales);
    }

    public function store(StoreSaleRequest $request, SaleRecorder $recorder): JsonResponse
    {
        if ($request->filled('lead_id')) {
            Gate::authorize('update', Lead::findOrFail($request->integer('lead_id')));
        }

        $sale = $recorder->record($request->validated(), $request->user());

        return SaleResource::make($sale->load(self::WITH))->response()->setStatusCode(201);
    }
}
