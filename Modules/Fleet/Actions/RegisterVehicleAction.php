<?php

namespace Modules\Fleet\Actions;

use Modules\Fleet\Models\Vehicle;
use Modules\Common\Actions\BaseAction;

class RegisterVehicleAction extends BaseAction
{
    public function execute(array $data): Vehicle
    {
        return Vehicle::create($data);
    }
}
