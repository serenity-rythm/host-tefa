<?php

namespace App\Jobs;

use App\Models\Service;
use App\Services\ProvisioningService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProvisionServiceJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public function __construct(
        public int $serviceId,
        public string $action = 'provision',
    ) {}

    public function handle(ProvisioningService $p): void
    {
        $service = Service::find($this->serviceId);

        if (! $service) {
            return;
        }

        match ($this->action) {
            'provision' => $p->provision($service),
            'suspend' => $p->suspend($service),
            'unsuspend' => $p->unsuspend($service),
            'terminate' => $p->terminate($service),
        };
    }
}
