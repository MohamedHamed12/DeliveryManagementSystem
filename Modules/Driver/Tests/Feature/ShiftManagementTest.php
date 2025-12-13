<?php

namespace Modules\Driver\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\User\Models\User;
use Modules\Driver\Models\DriverShift;
use Spatie\Permission\Models\Role;

class ShiftManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->driver = User::factory()->create();
        // Mock Roles usually needed
    }

    public function test_driver_can_start_shift()
    {
        $response = $this->actingAs($this->driver)
            ->postJson('/api/v1/drivers/shift/start', [
                'vehicle_id' => '00000000-0000-0000-0000-000000000000', // Mock UUID
                'start_odometer' => 1000
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('driver_shifts', [
            'driver_id' => $this->driver->id,
            'start_odometer' => 1000,
            'end_at' => null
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
