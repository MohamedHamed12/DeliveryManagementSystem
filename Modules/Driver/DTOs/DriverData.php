<?php

namespace Modules\Driver\DTOs;

use Spatie\LaravelData\Data;

class DriverData extends Data
{
    public function __construct(
        public int $user_id,
        public string $license_number,
        public string $license_expiry,
        public string $status = 'off_duty',
        public ?int $current_vehicle_id = null
    ) {}
}
