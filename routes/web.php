<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Session auth lives on the web stack (cookies + CSRF); the SPA calls these directly.
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth');

// Everything else is the Vue SPA; vue-router takes it from here.
Route::view('/{any?}', 'app')->where('any', '^(?!api|auth|sanctum|up).*$');
