<?php

namespace Modules\Driver\Models;

use Modules\Common\Models\BaseModel;
use Modules\User\Models\User;
use Modules\Fleet\Models\Vehicle;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverShift extends BaseModel
{
    protected $fillable = [
        'driver_id',
        'vehicle_id',
        'start_at',
        'end_at',
        'start_odometer',
        'end_odometer',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'start_odometer' => 'integer',
        'end_odometer' => 'integer',
    ];

    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
