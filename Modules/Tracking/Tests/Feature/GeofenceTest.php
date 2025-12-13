<?php

namespace Modules\Tracking\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Tracking\Models\Geofence;
use Modules\Tracking\Actions\CheckGeofenceIntersectionAction;
use MatanYadaev\EloquentSpatial\Objects\Polygon;
use MatanYadaev\EloquentSpatial\Objects\LineString;
use MatanYadaev\EloquentSpatial\Objects\Point;
use Illuminate\Support\Facades\Event;
use Modules\Tracking\Events\GeofenceEntered;
use Modules\Tracking\Events\GeofenceExited;
use Illuminate\Support\Facades\Cache;

class GeofenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_spatial_intersection_triggers_events()
    {
        Event::fake();

        // 1. Create a Geofence (Square 0,0 to 10,10)
        // Polygon needs to be closed (first and last point same)
        $polygon = new Polygon([
            new LineString([
                new Point(0, 0),
                new Point(0, 10),
                new Point(10, 10),
                new Point(10, 0),
                new Point(0, 0)
            ])
        ]);

        $geofence = Geofence::create([
            'name' => 'Test Zone',
            'area' => $polygon,
            'is_active' => true,
            'type' => 'zone'
        ]);

        $entryAction = app(CheckGeofenceIntersectionAction::class);
        $vehicleId = 'vehicle-uuid-123';

        // 2. Test ENTRY (Point 5,5 is inside)
        $entryAction->execute($vehicleId, 5.0, 5.0);

        Event::assertDispatched(GeofenceEntered::class, function ($e) use ($geofence) {
            return $e->geofence->id === $geofence->id;
        });

        Event::assertNotDispatched(GeofenceExited::class);

        // 3. Test EXIT (Point 15,15 is outside)
        // We simulate a second call. The caching logic in Action handles the state.
        
        $entryAction->execute($vehicleId, 15.0, 15.0);

        Event::assertDispatched(GeofenceExited::class, function ($e) use ($geofence) {
            return $e->geofence->id === $geofence->id;
        });
    }
}
