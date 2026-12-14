<?php

namespace App\Jobs;

use App\Models\Project;
use App\Services\Hosting\ProjectProvisioningService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProvisionProjectJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public int $uniqueFor = 600;

    public function __construct(
        public int $projectId,
        public ?int $triggeredBy = null,
    ) {}

    public function uniqueId(): string
    {
        return (string) $this->projectId;
    }

    public function handle(ProjectProvisioningService $service): void
    {
        $project = Project::find($this->projectId);
        if (! $project) {
            return;
        }

        $service->provision($project, $this->triggeredBy);
    }
}
