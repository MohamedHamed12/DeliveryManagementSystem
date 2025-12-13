<?php

namespace Modules\Fleet\Models;

use Modules\Common\Models\BaseModel;

class VehicleType extends BaseModel
{
    protected $fillable = [
        'name',
        'capacity_kg',
        'capacity_m3',
        'required_license_type',
        'meta_data'
    ];

    protected $casts = [
        'capacity_kg' => 'decimal:2',
        'capacity_m3' => 'decimal:2',
        'meta_data' => 'array',
    ];
}
