<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\FinanceQuoteController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\ServiceAppointmentController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\VehicleController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/staff', StaffController::class);

    Route::get('/vehicles/facets', [VehicleController::class, 'facets']);
    Route::apiResource('vehicles', VehicleController::class);

    Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'show']);

    Route::get('/leads/board', [LeadController::class, 'board']);
    Route::patch('/leads/{lead}/stage', [LeadController::class, 'transition']);
    Route::apiResource('leads', LeadController::class)->except(['destroy']);

    Route::apiResource('sales', SaleController::class)->only(['index', 'store']);

    Route::apiResource('appointments', ServiceAppointmentController::class)->only(['index', 'store', 'update']);

    Route::post('/finance/quote', FinanceQuoteController::class)->middleware('throttle:60,1');

    Route::prefix('reports')->controller(ReportController::class)->group(function () {
        Route::get('/dashboard', 'dashboard');
        Route::get('/sales-monthly', 'monthlySales');
        Route::get('/leaderboard', 'leaderboard');
        Route::get('/inventory-aging', 'inventoryAging');
        Route::get('/lead-funnel', 'leadFunnel');
        Route::get('/days-to-sell', 'daysToSell');
    });
});
