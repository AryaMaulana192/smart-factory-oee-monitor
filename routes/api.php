<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TelemetryController;
use Illuminate\Support\Facades\Route;

// data sensor masuk lewat sini, wajib bawa header X-API-Key
Route::post('/telemetry', [TelemetryController::class, 'store'])
    ->middleware('sensor.key');

// data ringkasan OEE buat dashboard
Route::get('/dashboard', [DashboardController::class, 'index']);
