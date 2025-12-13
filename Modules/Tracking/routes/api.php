<?php

use Illuminate\Support\Facades\Route;
use Modules\Tracking\Http\Controllers\TelematicsController;

Route::prefix('telematics')->middleware('auth:sanctum')->group(function () {
    Route::post('/batch', [TelematicsController::class, 'ingest']);
});
