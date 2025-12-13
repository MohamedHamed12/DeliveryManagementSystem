<?php

namespace Modules\Tracking\Models;

use Modules\Common\Models\BaseModel;
use MatanYadaev\EloquentSpatial\Objects\Polygon;
use MatanYadaev\EloquentSpatial\Traits\HasSpatial;

class Geofence extends BaseModel
{
    use HasSpatial;

    protected $fillable = [
        'name',
        'area', // Polygon
        'is_active',
        'type', // 'warehouse', 'client'
    ];

    protected $casts = [
        'area' => Polygon::class,
        'is_active' => 'boolean',
    ];
}
