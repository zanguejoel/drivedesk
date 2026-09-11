<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\Lead;
use App\Models\Sale;
use App\Models\ServiceAppointment;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Cookie-based SPA authentication via Sanctum: the Vue app fetches
 * /sanctum/csrf-cookie, then logs in here and rides the session cookie.
 * No token is ever exposed to JavaScript.
 */
class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return response()->json(['user' => $this->present($request->user())]);
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->present($request->user())]);
    }

    /**
     * The user plus a flat map of what they can do, so the SPA can hide
     * controls without re-implementing the policies.
     */
    private function present(User $user): array
    {
        return [
            ...UserResource::make($user)->resolve(),
            'abilities' => [
                'view_financials' => $user->can('view-financials'),
                'manage_inventory' => $user->can('create', Vehicle::class),
                'view_leads' => $user->can('viewAny', Lead::class),
                'record_sales' => $user->can('create', Sale::class),
                'book_service' => $user->can('create', ServiceAppointment::class),
            ],
        ];
    }
}
