<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Common\Models\BaseModel;
use Modules\Fleet\Enums\MaintenanceType;

class MaintenanceRecord extends BaseModel
{
    protected $fillable = [
        'vehicle_id',
        'type',
        'description',
        'cost',
        'performed_at',
        'odometer_at_service'
    ];

    protected $casts = [
        'type' => MaintenanceType::class,
        'cost' => 'decimal:2',
        'performed_at' => 'datetime',
        'odometer_at_service' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
