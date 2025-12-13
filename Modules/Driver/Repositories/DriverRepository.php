<?php

namespace Modules\Driver\Repositories;

use Modules\Driver\Models\Driver;
use Modules\Driver\Models\DriverShift;

class DriverRepository
{
    public function create(array $data): Driver
    {
        return Driver::create($data);
    }

    public function find(int $id): ?Driver
    {
        return Driver::find($id);
    }

    public function startShift(Driver $driver, array $data): DriverShift
    {
        return $driver->shifts()->create($data);
    }

    public function endShift(DriverShift $shift, array $data): bool
    {
        return $shift->update($data);
    }

    public function findActiveShift(int $driverId): ?DriverShift
    {
        return DriverShift::where('driver_id', $driverId)
            ->whereNull('ended_at')
            ->first();
    }
}
