<?php

namespace Modules\Driver\Services;

use Modules\Driver\Actions\RegisterDriverAction;
use Modules\Driver\DTOs\DriverData;
use Modules\Driver\Models\Driver;
use Modules\Driver\Repositories\DriverRepository;
use Exception;

class DriverService
{
    public function __construct(
        protected RegisterDriverAction $registerDriverAction,
        protected DriverRepository $repository
    ) {}

    public function register(array $data): Driver
    {
        $driverData = DriverData::from($data);
        return $this->registerDriverAction->execute($driverData);
    }

    public function startShift(int $driverId, array $data)
    {
        $driver = $this->repository->find($driverId);
        if (!$driver) {
            throw new Exception("Driver not found");
        }
        
        if ($this->repository->findActiveShift($driverId)) {
            throw new Exception("Driver already has an active shift");
        }

        $data['started_at'] = now();
        $driver->update(['status' => 'on_duty']);
        
        return $this->repository->startShift($driver, $data);
    }

    public function endShift(int $driverId, array $data)
    {
        $shift = $this->repository->findActiveShift($driverId);
        if (!$shift) {
            throw new Exception("No active shift found for driver");
        }

        $data['ended_at'] = now();
        $this->repository->find($driverId)->update(['status' => 'off_duty']);

        return $this->repository->endShift($shift, $data);
    }
}
