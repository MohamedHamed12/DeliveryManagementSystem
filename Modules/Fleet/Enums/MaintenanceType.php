<?php

namespace Modules\Fleet\Enums;

enum MaintenanceType: string
{
    case ROUTINE = 'routine';
    case REPAIR = 'repair';
    case INSPECTION = 'inspection';
}
