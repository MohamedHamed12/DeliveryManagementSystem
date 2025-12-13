<?php

namespace Modules\Driver\Actions;

use Modules\Driver\Models\DriverShift;
use Modules\Common\Actions\BaseAction;
use Exception;

class StartShiftAction extends BaseAction
{
    public function execute(string $driverId, string $vehicleId, int $odometer): DriverShift
    {
        // 1. Check if driver has active shift
        $activeShift = DriverShift::where('driver_id', $driverId)
            ->whereNull('end_at')
            ->exists();

        if ($activeShift) {
            throw new Exception("Driver already has an active shift.");
        }

        // 2. TODO: Check if Vehicle is available via Fleet Module Public API (ignored for now per instructions)

        // 3. Create Shift
        return DriverShift::create([
            'driver_id' => $driverId,
            'vehicle_id' => $vehicleId, // In real app, uuid validation needed
            'start_odometer' => $odometer,
            'start_at' => now(),
        ]);
    }
}
