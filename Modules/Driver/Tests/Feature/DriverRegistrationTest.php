<?php

namespace Modules\Driver\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

class DriverRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Create role manually or run seeder
        Role::create(['name' => 'driver', 'guard_name' => 'web']); // Sanctum uses web/api configs usually
        // Adjusting to 'web' or 'api' depending on config. Assuming default for now.
    }

    public function test_can_register_new_driver()
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'driver@test.com',
            'password' => 'secret123',
            'license_number' => 'DL-999999',
            'license_expiry' => '2030-01-01',
            'years_experience' => 5
        ];

        $response = $this->postJson('/api/v1/drivers/register', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure(['data' => ['id', 'email']]);

        $this->assertDatabaseHas('users', ['email' => 'driver@test.com']);
        $this->assertDatabaseHas('driver_profiles', ['license_number' => 'DL-999999']);
    }
}
