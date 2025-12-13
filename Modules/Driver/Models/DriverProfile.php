<?php

namespace Modules\Driver\Models;

use Modules\Common\Models\BaseModel;
use Modules\User\Models\User;
use Modules\Fleet\Models\Vehicle;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverProfile extends BaseModel
{
    protected $fillable = [
        'user_id',
        'license_number',
        'license_expiry',
        'years_experience',
        'status', // active, suspended, leave
        'current_vehicle_id',
    ];

    protected $casts = [
        'license_expiry' => 'date',
        'years_experience' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    
    public function currentVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'current_vehicle_id');
    }
}
