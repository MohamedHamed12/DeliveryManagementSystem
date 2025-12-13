<?php

namespace Modules\Tracking\Actions;

use Modules\Tracking\Models\Geofence;
use Modules\Tracking\Events\GeofenceEntered;
use Modules\Tracking\Events\GeofenceExited;
use Modules\Common\Actions\BaseAction;
use MatanYadaev\EloquentSpatial\Objects\Point;
use Illuminate\Support\Facades\Cache;

class CheckGeofenceIntersectionAction extends BaseAction
{
    public function execute(string $vehicleId, float $lat, float $lng): void
    {
        $point = new Point($lat, $lng);

        // 1. Find Intersecting Geofences using PostGIS
        // ST_Intersects(area, point)
        $intersectingGeofences = Geofence::query()
            ->where('is_active', true)
            ->whereIntersects('area', $point)
            ->get();

        $intersectingIds = $intersectingGeofences->pluck('id')->toArray();

        // 2. State Management with Cache (Redis)
        $cacheKey = "fleet:vehicle:{$vehicleId}:geofences";
        $previousIds = Cache::get($cacheKey, []);

        // 3. Detect Entered
        $enteredIds = array_diff($intersectingIds, $previousIds);
        foreach ($enteredIds as $id) {
            $geofence = $intersectingGeofences->firstWhere('id', $id);
            event(new GeofenceEntered($vehicleId, $geofence, now()));
        }

        // 4. Detect Exited
        $exitedIds = array_diff($previousIds, $intersectingIds);
        if (!empty($exitedIds)) {
            // Need to fetch missing geofences to pass to event, or just pass ID
            $exitedGeofences = Geofence::whereIn('id', $exitedIds)->get();
            foreach ($exitedGeofences as $geofence) {
                event(new GeofenceExited($vehicleId, $geofence, now()));
            }
        }

        // 5. Update Cache
        Cache::put($cacheKey, $intersectingIds, now()->addDay());
    }
}
