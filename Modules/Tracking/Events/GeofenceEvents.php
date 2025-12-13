<?php

namespace Modules\Tracking\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Tracking\Models\Geofence;

class GeofenceEntered
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $vehicleId,
        public Geofence $geofence,
        public \DateTime $timestamp
    ) {}
}

class GeofenceExited
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public string $vehicleId,
        public Geofence $geofence,
        public \DateTime $timestamp
    ) {}
}
