<?php

namespace Modules\Tracking\Actions;

use Modules\Tracking\Models\Location;
use Modules\Tracking\Events\VehiclePositionUpdated;
use Modules\Common\Actions\BaseAction;
use MatanYadaev\EloquentSpatial\Objects\Point;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class IngestLocationAction extends BaseAction
{
    public function execute(string $vehicleId, array $points): void
    {
        // 1. Bulk Insert
        $insertData = [];
        $lastPoint = null;

        foreach ($points as $point) {
            $insertData[] = [
                'id' => \Illuminate\Support\Str::uuid(),
                'vehicle_id' => $vehicleId,
                'location' => new Point($point['lat'], $point['lng']), // Will be cast by Eloquent
                'speed' => $point['speed'],
                'heading' => $point['heading'],
                'captured_at' => Carbon::parse($point['ts']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $lastPoint = $point;
        }

        // Note: Bulk insert with Spatial objects might need valid SQL grammar handling or looping.
        // For standard Eloquent with Spatial, create() is safer but slower. 
        // For optimization, we loop.
        
        DB::transaction(function () use ($insertData, $vehicleId, $lastPoint) {
            foreach ($insertData as $data) {
                // Using model create mainly to ensure spatial casting works out of box without raw SQL for now
                Location::create($data);
            }

            // 2. Broadcast Last Known Position
            if ($lastPoint) {
                 event(new VehiclePositionUpdated(
                     $vehicleId,
                     $lastPoint['lat'], 
                     $lastPoint['lng'], 
                     $lastPoint['speed'],
                     $lastPoint['heading'],
                     'moving' // simplified status
                 ));
            }
        });
    }
}
