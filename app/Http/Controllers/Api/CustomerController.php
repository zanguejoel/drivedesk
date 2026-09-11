<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $customers = Customer::query()
            ->when($request->filled('search'), fn ($query) => $query->search($request->string('search')))
            ->withCount(['leads', 'purchases'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return CustomerResource::collection($customers);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        return CustomerResource::make(Customer::create($request->validated()))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Customer $customer): CustomerResource
    {
        return CustomerResource::make($customer->load([
            'leads.vehicle',
            'purchases.vehicle',
            // Eager-load limit: 10 most recent per customer, done in SQL.
            'appointments' => fn ($query) => $query->latest('scheduled_at')->limit(10),
        ]));
    }
}
