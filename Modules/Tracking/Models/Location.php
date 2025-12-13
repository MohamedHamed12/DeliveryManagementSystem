<?php

namespace Modules\Tracking\Models;

use Modules\Common\Models\BaseModel;
use MatanYadaev\EloquentSpatial\Objects\Point;
use MatanYadaev\EloquentSpatial\Traits\HasSpatial;

class Location extends BaseModel
{
    use HasSpatial;

    protected $fillable = [
        'vehicle_id',
        'location',
        'speed',
        'heading',
        'captured_at',
    ];

    protected $casts = [
        'location' => Point::class,
        'speed' => 'float',
        'heading' => 'float',
        'captured_at' => 'datetime',
    ];
}
