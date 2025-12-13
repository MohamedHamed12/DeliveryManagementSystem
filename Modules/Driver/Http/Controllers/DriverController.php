<?php

namespace Modules\Driver\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Driver\Actions\RegisterDriverAction;
use Modules\Driver\Actions\StartShiftAction;
use Modules\Driver\Actions\EndShiftAction;

class DriverController extends Controller
{
    public function register(Request $request, RegisterDriverAction $action)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'license_number' => 'required|string|unique:driver_profiles,license_number',
            'license_expiry' => 'required|date',
        ]);

        $user = $action->execute($request->all());

        return response()->json([
             'message' => 'Driver registered successfully',
             'data' => $user
        ], 201);
    }

    public function startShift(Request $request, StartShiftAction $action)
    {
        $request->validate([
            'vehicle_id' => 'required|uuid', // In real implementation, check exists:vehicles,id
            'start_odometer' => 'required|integer',
        ]);

        try {
            // Assuming Auth middleware provides user
            $shift = $action->execute($request->user()->id, $request->vehicle_id, $request->startDriver, $request->start_odometer);
            return response()->json(['data' => $shift], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function endShift(Request $request, EndShiftAction $action)
    {
        $request->validate([
            'end_odometer' => 'required|integer',
        ]);

        try {
            $shift = $action->execute($request->user()->id, $request->end_odometer);
            return response()->json(['data' => $shift], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
