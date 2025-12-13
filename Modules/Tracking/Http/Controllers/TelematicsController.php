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
            'vehicle_id' => 'required|uuid',
            'points' => 'required|array',
            'points.*.lat' => 'required|numeric',
            'points.*.lng' => 'required|numeric',
            'points.*.ts' => 'required|date',
        ]);
        
        // In real world, we identify vehicle via Auth token (Driver)
        // $vehicleId = Auth::user()->driverProfile->current_vehicle_id;
        
        ProcessLocationBatchJob::dispatch(
            $request->vehicle_id, 
            $request->points
        );

        return response()->json(['success' => true], 202);
    }
}
