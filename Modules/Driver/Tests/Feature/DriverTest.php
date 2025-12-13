<?php

namespace Modules\Driver\Tests\Feature;

use Modules\Driver\Models\Driver;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;

class DriverTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_register_driver()
    {
        $user = User::factory()->create();
        
        $payload = [
            'user_id' => $user->id,
            'license_number' => 'DL12345678',
            'license_expiry' => '2030-01-01',
        ];

        $response = $this->postJson('/api/drivers', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.license_number', 'DL12345678');

        $this->assertDatabaseHas('drivers', [
            'license_number' => 'DL12345678',
        ]);
    }

    public function test_can_start_and_end_shift()
    {
        $user = User::factory()->create();
        $driver = Driver::create([
            'user_id' => $user->id,
            'license_number' => 'DL87654321',
            'license_expiry' => '2030-01-01',
            'status' => 'off_duty'
        ]);

        // Start Shift
        $response = $this->postJson("/api/drivers/{$driver->id}/shift/start", [
            'start_odometer' => 1000
        ]);

        $response->assertStatus(200);
        $this->assertEquals('on_duty', $driver->refresh()->status);
        $this->assertDatabaseHas('driver_shifts', [
            'driver_id' => $driver->id,
            'start_odometer' => 1000,
            'ended_at' => null
        ]);

        // End Shift
        $response = $this->postJson("/api/drivers/{$driver->id}/shift/end", [
            'end_odometer' => 1100
        ]);

        $response->assertStatus(200);
        $this->assertEquals('off_duty', $driver->refresh()->status);
        $this->assertDatabaseHas('driver_shifts', [
            'driver_id' => $driver->id,
            'end_odometer' => 1100
        ]);
    }
}
