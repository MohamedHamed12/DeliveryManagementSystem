<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Common\Models\BaseModel;

class FuelLog extends BaseModel
{
    protected $fillable = [
        'vehicle_id',
        'liters',
        'cost',
        'odometer',
        'station_name'
    ];

    protected $casts = [
        'liters' => 'decimal:2',
        'cost' => 'decimal:2',
        'odometer' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
