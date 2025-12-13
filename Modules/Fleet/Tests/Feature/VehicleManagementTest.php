<?php

namespace Modules\Fleet\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Fleet\Models\Vehicle;
use Modules\Fleet\Models\VehicleType;
use Modules\Fleet\Enums\VehicleStatus;
use Modules\User\Models\User;
use Spatie\Permission\Models\Role;

class VehicleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $driver;
    protected VehicleType $type;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Setup Roles
        Role::create(['name' => 'admin', 'guard_name' => 'web']); // Adjust guard as needed
        Role::create(['name' => 'driver', 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');

        $this->driver = User::factory()->create();
        $this->driver->assignRole('driver');

        $this->type = VehicleType::create([
            'name' => 'Van',
            'capacity_kg' => 1000,
            'capacity_m3' => 10,
        ]);
    }

    public function test_admin_can_register_vehicle()
    {
        $response = $this->actingAs($this->admin)
            ->postJson('/api/v1/fleet/vehicles', [
                'vehicle_type_id' => $this->type->id,
                'vin' => '1234567890ABCDEFG',
                'license_plate' => 'XYZ-1234',
                'capacity_kg' => 1200
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('vehicles', [
            'vin' => '1234567890ABCDEFG',
            'status' => VehicleStatus::AVAILABLE->value
        ]);
    }

    public function test_driver_can_checkout_vehicle()
    {
        $vehicle = Vehicle::create([
            'vehicle_type_id' => $this->type->id,
            'vin' => 'VALIDVIN12345678',
            'license_plate' => 'PLATE-99',
            'status' => VehicleStatus::AVAILABLE
        ]);

        $response = $this->actingAs($this->driver)
            ->postJson("/api/v1/fleet/vehicles/{$vehicle->id}/checkout", [
                'driver_id' => $this->driver->id
            ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'status' => VehicleStatus::IN_USE->value
        ]);
    }

    public function test_cannot_checkout_unavailable_vehicle()
    {
        $vehicle = Vehicle::create([
            'vehicle_type_id' => $this->type->id,
            'vin' => 'BUSYVIN123456789',
            'license_plate' => 'BUSY-88',
            'status' => VehicleStatus::IN_USE
        ]);

        $response = $this->actingAs($this->driver)
            ->postJson("/api/v1/fleet/vehicles/{$vehicle->id}/checkout", [
                'driver_id' => $this->driver->id
            ]);

        $response->assertStatus(422);
    }
}
