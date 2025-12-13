<?php

namespace Modules\Driver\Actions;

use Modules\Driver\Models\DriverShift;
use Modules\Common\Actions\BaseAction;
use Modules\Fleet\Actions\CheckoutVehicleAction;
use Exception;
use Illuminate\Support\Facades\DB;

class StartShiftAction extends BaseAction
{
    public function __construct(
        protected CheckoutVehicleAction $checkoutVehicleAction
    ) {}

    public function execute(string $driverId, string $vehicleId, int $odometer): DriverShift
    {
        return DB::transaction(function () use ($driverId, $vehicleId, $odometer) {
            // 1. Check if driver has active shift
            $activeShift = DriverShift::where('driver_id', $driverId)
                ->whereNull('end_at')
                ->exists();

            if ($activeShift) {
                throw new Exception("Driver already has an active shift.");
            }

            // 2. Checkout Vehicle (Validates availability and locks it)
            // This is the direct relation/integration with Fleet Module
            $this->checkoutVehicleAction->execute($driverId, $vehicleId);

            // 3. Create Shift
            $shift = DriverShift::create([
                'driver_id' => $driverId,
                'vehicle_id' => $vehicleId, 
                'start_odometer' => $odometer,
                'start_at' => now(),
            ]);

            // 4. Update Driver Profile Cache
            \Modules\Driver\Models\DriverProfile::where('user_id', $driverId)->update(['current_vehicle_id' => $vehicleId]);

            return $shift;
        });
    }
}
