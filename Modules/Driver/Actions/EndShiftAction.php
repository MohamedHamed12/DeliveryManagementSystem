<?php

namespace Modules\Driver\Actions;

use Modules\Driver\Models\DriverShift;
use Modules\Common\Actions\BaseAction;
use Modules\Fleet\Actions\CheckInVehicleAction;
use Exception;

class EndShiftAction extends BaseAction
{
    public function __construct(
        protected CheckInVehicleAction $checkInVehicleAction
    ) {}

    /**
     * @throws Exception
     */
    public function execute(string $driverId, int $endOdometer): DriverShift
    {
        // 1. Find active shift
        $activeShift = DriverShift::where('driver_id', $driverId)
            ->whereNull('end_at')
            ->latest('start_at')
            ->first();

        if (!$activeShift) {
            throw new Exception("No active shift found for this driver.");
        }

        if ($endOdometer < $activeShift->start_odometer) {
            throw new Exception("End odometer cannot be less than start odometer.");
        }

        // 2. Update Shift
        $activeShift->update([
            'end_at' => now(),
            'end_odometer' => $endOdometer,
        ]);

        // 3. Unlock Vehicle via Fleet Module
        $this->checkInVehicleAction->execute($activeShift->vehicle_id, $endOdometer);

        // 4. Clear Cache
        \Modules\Driver\Models\DriverProfile::where('user_id', $driverId)->update(['current_vehicle_id' => null]);

        return $activeShift;
    }
}
