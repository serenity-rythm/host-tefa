<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use LogicException;
use UnexpectedValueException;

class GitHubActionsService
{
    public function configured(): bool
    {
        $token = config('services.github_actions.token');

        return is_string($token) && trim($token) !== '';
    }

    public function repositoryName(): string
    {
        return $this->configValue('owner', '/\A[A-Za-z0-9_.-]+\z/')
            .'/'
            .$this->configValue('repository', '/\A[A-Za-z0-9_.-]+\z/');
    }

    public function workflowName(): string
    {
        return $this->configValue('workflow', '/\A[A-Za-z0-9_.\/-]+\.ya?ml\z/');
    }

    public function ref(): string
    {
        $ref = $this->configValue('ref', '/\A[A-Za-z0-9_.\/-]+\z/');
        if (str_contains($ref, '..') || str_starts_with($ref, '/') || str_ends_with($ref, '/')) {
            throw new InvalidArgumentException('Invalid GitHub Actions ref configuration.');
        }

        return $ref;
    }

    public function dispatchProjectBuild(Project $project): void
    {
        $repository = $this->publicRepository($project);
        $projectRef = $this->projectRef($project);

        $this->request()
            ->post($this->workflowEndpoint().'/dispatches', [
                'ref' => $this->ref(),
                'inputs' => [
                    'project_id' => (string) $project->id,
                    'repository' => $repository,
                    'source_ref' => $projectRef,
                ],
            ])
            ->throw();
    }

    /**
     * @return array{id: int, status: string, conclusion: ?string, created_at: string}|null
     */
    public function latestProjectRun(int $projectId): ?array
    {
        $response = $this->request()->get($this->workflowEndpoint().'/runs', [
            'event' => 'workflow_dispatch',
            'per_page' => 100,
        ])->throw();
        $runs = $response->json('workflow_runs');

        if (! is_array($runs)) {
            throw new UnexpectedValueException('GitHub workflow runs response is missing workflow_runs.');
        }

        foreach ($runs as $run) {
            if (! is_array($run) || ($run['display_title'] ?? null) !== $this->runTitle($projectId)) {
                continue;
            }

            if (! isset($run['id'], $run['status'], $run['created_at'])
                || ! is_numeric($run['id'])
                || ! is_string($run['status'])
                || ! is_string($run['created_at'])) {
                throw new UnexpectedValueException('GitHub returned an invalid workflow run.');
            }

            $conclusion = $run['conclusion'] ?? null;
            if ($conclusion !== null && ! is_string($conclusion)) {
                throw new UnexpectedValueException('GitHub returned an invalid workflow conclusion.');
            }

            return [
                'id' => (int) $run['id'],
                'status' => $run['status'],
                'conclusion' => $conclusion,
                'created_at' => $run['created_at'],
            ];
        }

        return null;
    }

    public function artifactDownloadUrl(int $projectId): string
    {
        $run = $this->latestProjectRun($projectId);
        if (! $run || $run['status'] !== 'completed' || $run['conclusion'] !== 'success') {
            throw new LogicException('A successful project build is not available.');
        }

        $artifacts = $this->request()
            ->get($this->repositoryEndpoint().'/actions/runs/'.$run['id'].'/artifacts', ['per_page' => 100])
            ->throw()
            ->json('artifacts');

        if (! is_array($artifacts)) {
            throw new UnexpectedValueException('GitHub artifact response is missing artifacts.');
        }

        $artifact = null;
        foreach ($artifacts as $candidate) {
            if (is_array($candidate)
                && ($candidate['name'] ?? null) === $this->artifactName($projectId)
                && ($candidate['expired'] ?? true) === false
                && isset($candidate['id'])
                && is_numeric($candidate['id'])) {
                $artifact = $candidate;
                break;
            }
        }

        if (! $artifact) {
            throw new LogicException('The project build artifact is not available.');
        }

        $response = $this->request()
            ->withOptions(['allow_redirects' => false])
            ->get($this->repositoryEndpoint().'/actions/artifacts/'.(int) $artifact['id'].'/zip');

        if ($response->status() !== 302) {
            throw new RequestException($response);
        }

        $location = $response->header('Location');
        $url = is_string($location) ? parse_url($location) : false;
        $host = is_array($url) ? strtolower((string) ($url['host'] ?? '')) : '';
        $allowedHost = $host === 'github.com'
            || str_ends_with($host, '.blob.core.windows.net')
            || str_ends_with($host, '.actions.githubusercontent.com')
            || str_ends_with($host, '.githubusercontent.com');

        if (! is_array($url)
            || ($url['scheme'] ?? null) !== 'https'
            || isset($url['user'])
            || isset($url['pass'])
            || ! $allowedHost) {
            throw new UnexpectedValueException('GitHub returned an invalid artifact download URL.');
        }

        return $location;
    }

    private function request(): PendingRequest
    {
        $token = config('services.github_actions.token');
        if (! is_string($token) || trim($token) === '') {
            throw new LogicException('GitHub Actions token is not configured.');
        }

        return Http::withToken($token)
            ->acceptJson()
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28'])
            ->timeout(10);
    }

    private function repositoryEndpoint(): string
    {
        return 'https://api.github.com/repos/'.$this->repositoryName();
    }

    private function workflowEndpoint(): string
    {
        return $this->repositoryEndpoint().'/actions/workflows/'.rawurlencode($this->workflowName());
    }

    private function runTitle(int $projectId): string
    {
        return 'Build hosting project '.$projectId;
    }

    private function artifactName(int $projectId): string
    {
        return 'hosting-project-'.$projectId;
    }

    private function publicRepository(Project $project): string
    {
        if ($project->source_type !== 'git' || ! is_string($project->git_url)) {
            throw new InvalidArgumentException('A GitHub project source is required.');
        }

        $url = parse_url($project->git_url);
        if (! is_array($url)
            || ($url['scheme'] ?? null) !== 'https'
            || strtolower((string) ($url['host'] ?? '')) !== 'github.com'
            || isset($url['user'])
            || isset($url['pass'])
            || isset($url['query'])
            || isset($url['fragment'])) {
            throw new InvalidArgumentException('Only public HTTPS GitHub repositories are supported.');
        }

        $path = trim((string) ($url['path'] ?? ''), '/');
        if (str_ends_with($path, '.git')) {
            $path = substr($path, 0, -4);
        }

        if (! preg_match('/\A([A-Za-z0-9_.-]+)\/([A-Za-z0-9_.-]+)\z/', $path, $matches)
            || str_contains($path, '..')
            || in_array($matches[1], ['.', '..'], true)
            || in_array($matches[2], ['.', '..'], true)) {
            throw new InvalidArgumentException('The GitHub repository URL is invalid.');
        }

        return $matches[1].'/'.$matches[2];
    }

    private function projectRef(Project $project): string
    {
        $ref = $project->git_branch;
        if (! is_string($ref)
            || ! preg_match('/\A[A-Za-z0-9][A-Za-z0-9._\/-]{0,79}\z/', $ref)
            || str_contains($ref, '..')
            || str_contains($ref, '//')
            || str_ends_with($ref, '.')
            || str_ends_with($ref, '/')
            || str_contains($ref, '@{')) {
            throw new InvalidArgumentException('The project Git branch is invalid.');
        }

        foreach (explode('/', $ref) as $component) {
            if (str_starts_with($component, '.') || str_ends_with(strtolower($component), '.lock')) {
                throw new InvalidArgumentException('The project Git branch is invalid.');
            }
        }

        return $ref;
    }

    private function configValue(string $key, string $pattern): string
    {
        $value = config("services.github_actions.{$key}");

        if (! is_string($value) || $value === '' || ! preg_match($pattern, $value)) {
            throw new InvalidArgumentException("Invalid GitHub Actions {$key} configuration.");
        }

        return $value;
    }
}
