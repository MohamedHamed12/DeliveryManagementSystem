<?php

namespace Modules\Tracking\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Tracking\Actions\IngestLocationAction;

class ProcessLocationBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $vehicleId,
        public array $points
    ) {}

    public function handle(IngestLocationAction $action): void
    {
        // This runs in queue worker
        $action->execute($this->vehicleId, $this->points);
    }
}
