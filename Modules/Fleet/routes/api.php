<?php

use Illuminate\Support\Facades\Route;
use Modules\Fleet\Http\Controllers\FleetController;

Route::prefix('fleet')->middleware('auth:sanctum')->group(function () {
    Route::get('/vehicles', [FleetController::class, 'index']);
    Route::post('/vehicles', [FleetController::class, 'store']);
    Route::post('/vehicles/{id}/checkout', [FleetController::class, 'checkout']);
});
