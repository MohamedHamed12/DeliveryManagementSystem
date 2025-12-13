<?php

namespace Modules\Fleet\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Fleet\Models\Vehicle;
use Modules\Fleet\Models\VehicleType;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\Fleet\Actions\CheckInVehicleAction;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_check_in_vehicle()
    {
        $type = VehicleType::create(['name' => 'Van', 'capacity_kg' => 1000, 'capacity_m3' => 10]);
        $vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id,
            'vin' => 'INUSE123',
            'license_plate' => 'ABC-123',
            'status' => VehicleStatus::IN_USE,
            'current_odometer' => 1000
        ]);

        $action = app(CheckInVehicleAction::class);
        $action->execute($vehicle->id, 1200);

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => VehicleStatus::AVAILABLE->value,
            'current_odometer' => 1200
        ]);
    }
}
