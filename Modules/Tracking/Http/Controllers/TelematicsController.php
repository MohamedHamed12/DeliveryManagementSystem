<?php

namespace Modules\Tracking\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Tracking\Jobs\ProcessLocationBatchJob;
use Illuminate\Support\Facades\Auth;

class TelematicsController extends Controller
{
    public function ingest(Request $request)
    {
        $request->validate([
            // 'vehicle_id' => 'required|uuid', // Inferred from Auth
            'points' => 'required|array',
            'points.*.lat' => 'required|numeric',
            'points.*.lng' => 'required|numeric',
            'points.*.ts' => 'required|date',
        ]);
        
        // Real world implementation
        $user = Auth::user();
        if (!$user || !$user->driverProfile) {
            return response()->json(['message' => 'Driver profile not found'], 403);
        }

        $vehicleId = $user->driverProfile->current_vehicle_id;

        if (!$vehicleId) {
             return response()->json(['message' => 'No active vehicle assignment found'], 403);
        }
        
        ProcessLocationBatchJob::dispatch(
            $vehicleId, 
            $request->points
        );

        return response()->json(['success' => true], 202);
    }
}
