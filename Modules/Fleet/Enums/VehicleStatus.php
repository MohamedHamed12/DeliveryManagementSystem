<?php

namespace Modules\Fleet\Enums;

enum VehicleStatus: string
{
    case AVAILABLE = 'available';
    case IN_USE = 'in_use';
    case MAINTENANCE_SCHEDULED = 'maintenance_scheduled';
    case IN_MAINTENANCE = 'in_maintenance';
    case RETIRED = 'retired';

    public function isAvailable(): bool
    {
        return $this === self::AVAILABLE;
    }
}
