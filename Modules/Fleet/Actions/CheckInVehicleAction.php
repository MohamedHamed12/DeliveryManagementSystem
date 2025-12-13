<?php

namespace Modules\Fleet\Actions;

use Modules\Fleet\Models\Vehicle;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\Common\Actions\BaseAction;
use Exception;

class CheckInVehicleAction extends BaseAction
{
    public function execute(string $vehicleId, int $currentOdometer): void
    {
        $vehicle = Vehicle::find($vehicleId);
        
        if (!$vehicle) {
            throw new Exception("Vehicle not found");
        }

        $vehicle->update([
            'status' => VehicleStatus::AVAILABLE,
            'current_odometer' => $currentOdometer
        ]);
        
        // Trigger Maintenance Check Event here
    }
}
