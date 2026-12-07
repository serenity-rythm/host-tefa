<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\Hosting\ProjectProvisioningService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RedeployProjectJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(
        public int $projectId,
        public ?int $triggeredBy = null,
    ) {}

    public function handle(ProjectProvisioningService $service): void
    {
        $project = Project::find($this->projectId);
        if (! $project) {
            return;
        }

        $service->redeploy($project, $this->triggeredBy);
    }
}
