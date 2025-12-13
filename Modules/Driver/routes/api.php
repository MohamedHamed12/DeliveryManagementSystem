<?php

use Illuminate\Support\Facades\Route;
use Modules\Driver\Http\Controllers\DriverController;

Route::prefix('drivers')->group(function () {
    Route::post('/register', [DriverController::class, 'register']); // Admin only usually
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/shift/start', [DriverController::class, 'startShift']);
        Route::post('/shift/end', [DriverController::class, 'endShift']);
    });
});
