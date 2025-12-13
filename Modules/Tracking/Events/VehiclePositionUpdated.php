<?php

namespace Modules\Tracking\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VehiclePositionUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $vehicleId,
        public float $lat,
        public float $lng,
        public float $speed,
        public float $heading,
        public string $status
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('fleet'),
        ];
    }
    
    public function broadcastAs(): string
    {
        return 'vehicle.moved';
    }
}
