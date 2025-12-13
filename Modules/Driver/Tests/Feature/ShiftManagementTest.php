<?php

namespace Modules\Driver\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\User\Models\User;
use Modules\Driver\Models\DriverShift;
use Spatie\Permission\Models\Role;
use Modules\Fleet\Models\Vehicle;
use Modules\Fleet\Models\VehicleType;
use Modules\Fleet\Enums\VehicleStatus;

class ShiftManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->driver = User::factory()->create();
        // Mock Roles if needed (or rely on bypass if permission middleware not active in test env, but likely need it)
        Role::create(['name' => 'driver', 'guard_name' => 'web']);
        $this->driver->assignRole('driver');

        // Create Vehicle Type
        $this->type = VehicleType::create(['name' => 'Van', 'capacity_kg' => 1000, 'capacity_m3' => 10]);
    }

    public function test_driver_can_start_shift()
    {
        $vehicle = Vehicle::create([
            'vehicle_type_id' => $this->type->id,
            'vin' => 'SHIFT12345678901',
            'license_plate' => 'SHIFT-01',
            'status' => VehicleStatus::AVAILABLE
        ]);

        $response = $this->actingAs($this->driver)
            ->postJson('/api/v1/drivers/shift/start', [
                'vehicle_id' => $vehicle->id,
                'start_odometer' => 1000
            ]);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('driver_shifts', [
            'driver_id' => $this->driver->id,
            'start_odometer' => 1000,
            'end_at' => null
        ]);

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => VehicleStatus::IN_USE->value
        ]);
    }

    public function test_driver_cannot_start_double_shift()
    {
        // 1. Start first shift
        DriverShift::create([
            'driver_id' => $this->driver->id,
            'vehicle_id' => 'valid-uuid',
            'start_odometer' => 1000,
            'start_at' => now(),
        ]);

        // 2. Try start second
        $response = $this->actingAs($this->driver)
            ->postJson('/api/v1/drivers/shift/start', [
                'vehicle_id' => 'other-uuid',
                'start_odometer' => 1000
            ]);

        $response->assertStatus(400); // Expect Error
    }

    public function test_driver_can_end_shift()
    {
        // 1. Create active shift
        DriverShift::create([
            'driver_id' => $this->driver->id,
            'vehicle_id' => 'valid-uuid',
            'start_odometer' => 1000,
            'start_at' => now(),
        ]);

        // 2. End it
        $response = $this->actingAs($this->driver)
            ->postJson('/api/v1/drivers/shift/end', [
                'end_odometer' => 1200
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('driver_shifts', [
            'driver_id' => $this->driver->id,
            'end_odometer' => 1200
        ]);
    }
}
