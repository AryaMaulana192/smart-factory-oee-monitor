<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::post('/downtime/{downtime}/reason', [DashboardController::class, 'updateDowntimeReason'])
    ->name('downtime.reason');

Route::get('/export/csv', [DashboardController::class, 'exportCsv'])
    ->name('export.csv');
