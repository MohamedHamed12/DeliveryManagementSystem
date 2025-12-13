<?php

namespace Modules\Tracking\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\User\Models\User;
use Modules\Driver\Models\DriverProfile;
use Modules\Fleet\Models\Vehicle;
use Modules\Fleet\Models\VehicleType;
use Modules\Fleet\Enums\VehicleStatus;
use Illuminate\Support\Facades\Queue;
use Modules\Tracking\Jobs\ProcessLocationBatchJob;

class TelematicsIngestionTest extends TestCase
{
    use RefreshDatabase;

    protected User $driver;
    protected Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        
        Queue::fake();

        // 1. Setup Vehicle & Driver
        $type = VehicleType::create(['name' => 'Van', 'capacity_kg' => 1000, 'capacity_m3' => 10]);
        
        $this->vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id,
            'vin' => 'TRACKVIN12345678',
            'license_plate' => 'TRACK-01',
            'status' => VehicleStatus::IN_USE
        ]);

        $this->driver = User::factory()->create();
        
        DriverProfile::create([
            'user_id' => $this->driver->id,
            'license_number' => 'DL-TRACK',
            'license_expiry' => now()->addYear(),
            'current_vehicle_id' => $this->vehicle->id // Important for Auth check
        ]);
    }

    public function test_driver_can_send_telematics_batch()
    {
        $payload = [
            'points' => [
                [
                    'lat' => 40.7128,
                    'lng' => -74.0060,
                    'speed' => 50.5,
                    'heading' => 100,
                    'ts' => now()->toIso8601String()
                ]
            ]
        ];

        $response = $this->actingAs($this->driver)
            ->postJson('/api/v1/telematics/batch', $payload);

        $response->assertStatus(202);

        // Assert Job Pushed
        Queue::assertPushed(ProcessLocationBatchJob::class, function ($job) {
            return $job->vehicleId === $this->vehicle->id 
                && count($job->points) === 1;
        });
    }

    public function test_driver_without_vehicle_cannot_send_telematics()
    {
        // Unassign vehicle
        $this->driver->driverProfile->update(['current_vehicle_id' => null]);

        $payload = ['points' => []];

        $response = $this->actingAs($this->driver)
            ->postJson('/api/v1/telematics/batch', $payload);

        $response->assertStatus(403);
    }
}
