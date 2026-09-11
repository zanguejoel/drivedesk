<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $request->validate(['role' => ['nullable', Rule::enum(UserRole::class)]]);

        return UserResource::collection(
            User::query()
                ->when($request->filled('role'), fn ($q) => $q->where('role', $request->enum('role', UserRole::class)))
                ->orderBy('name')
                ->get(),
        );
    }
}
