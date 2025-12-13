<?php

namespace Modules\Fleet\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Fleet\Models\Vehicle;
use Modules\Fleet\Actions\RegisterVehicleAction;
use Modules\Fleet\Actions\CheckoutVehicleAction;

class FleetController extends Controller
{
    public function index()
    {
        // Simple pagination
        return response()->json(Vehicle::paginate(20));
    }

    public function store(Request $request, RegisterVehicleAction $action)
    {
        $request->validate([
            'vehicle_type_id' => 'required|uuid|exists:vehicle_types,id',
            'vin' => 'required|string|unique:vehicles,vin',
            'license_plate' => 'required|string|unique:vehicles,license_plate',
            'capacity_kg' => 'nullable|numeric',
        ]);

        $vehicle = $action->execute($request->all());
        
        return response()->json(['data' => $vehicle], 201);
    }

    public function checkout(Request $request, string $id, CheckoutVehicleAction $action)
    {
        $request->validate([
            'driver_id' => 'required|uuid|exists:users,id',
        ]);

        try {
            $action->execute($request->driver_id, $id);
            return response()->json(['message' => 'Vehicle checked out successfully.']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
