<?php

namespace Modules\Fleet\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Common\Models\BaseModel;
use Modules\Fleet\Enums\VehicleStatus;

class Vehicle extends BaseModel
{
    protected $fillable = [
        'vehicle_type_id',
        'vin',
        'license_plate',
        'status',
        'current_odometer',
        'fuel_level',
        'purchase_date',
        'meta_data'
    ];

    protected $casts = [
        'status' => VehicleStatus::class,
        'purchase_date' => 'date',
        'meta_data' => 'array',
        'current_odometer' => 'integer',
        'fuel_level' => 'integer',
    ];

    public function type(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class, 'vehicle_type_id');
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    public function fuelLogs(): HasMany
    {
        return $this->hasMany(FuelLog::class);
    }
}
