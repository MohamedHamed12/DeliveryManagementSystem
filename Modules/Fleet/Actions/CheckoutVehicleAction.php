<?php

namespace Modules\Fleet\Actions;

use Modules\Fleet\Models\Vehicle;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\Common\Actions\BaseAction;
use Exception;
use Illuminate\Support\Facades\DB;

class CheckoutVehicleAction extends BaseAction
{
    public function execute(string $driverId, string $vehicleId): bool
    {
        return DB::transaction(function () use ($driverId, $vehicleId) {
            // Lock row for update to prevent race conditions
            $vehicle = Vehicle::lockForUpdate()->find($vehicleId);

            if (!$vehicle) {
                throw new Exception("Vehicle not found.");
            }

            if (!$vehicle->status->isAvailable()) {
                throw new Exception("Vehicle is not available for checkout. Status: " . $vehicle->status->value);
            }

            // TODO: Check Critical Maintenance (Stub)
            // if ($this->hasCriticalMaintenance($vehicle)) throw ...

            $vehicle->update([
                'status' => VehicleStatus::IN_USE
            ]);

            // Log assignment history (Stub)
            
            return true;
        });
    }
}
