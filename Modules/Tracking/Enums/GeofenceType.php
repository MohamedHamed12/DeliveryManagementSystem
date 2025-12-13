<?php

namespace Modules\Tracking\Enums;

enum GeofenceType: string
{
    case ZONE = 'zone';
    case ROUTE_CORRIDOR = 'route_corridor';
    case FORBIDDEN = 'forbidden';
}
