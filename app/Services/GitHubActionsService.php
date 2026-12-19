<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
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

    public function dispatch(): void
    {
        $this->request()
            ->post($this->workflowEndpoint().'/dispatches', ['ref' => $this->ref()])
            ->throw();
    }

    /**
     * @return list<array{
     *     run_number: int,
     *     name: string,
     *     status: string,
     *     conclusion: ?string,
     *     branch: string,
     *     created_at: string,
     *     html_url: string
     * }>
     */
    public function recentRuns(): array
    {
        $response = $this->request()->get($this->workflowEndpoint().'/runs', [
            'branch' => $this->ref(),
            'per_page' => 10,
        ])->throw();
        $runs = $response->json('workflow_runs');

        if (! is_array($runs)) {
            throw new UnexpectedValueException('GitHub workflow runs response is missing workflow_runs.');
        }

        $result = [];
        foreach ($runs as $run) {
            if (! is_array($run)
                || ! isset($run['run_number'], $run['name'], $run['status'], $run['head_branch'], $run['created_at'], $run['html_url'])
                || ! is_numeric($run['run_number'])
                || ! is_string($run['name'])
                || ! is_string($run['status'])
                || ! is_string($run['head_branch'])
                || ! is_string($run['created_at'])
                || ! is_string($run['html_url'])) {
                throw new UnexpectedValueException('GitHub returned an invalid workflow run.');
            }

            $url = parse_url($run['html_url']);
            if (! is_array($url) || ($url['scheme'] ?? null) !== 'https' || ($url['host'] ?? null) !== 'github.com') {
                throw new UnexpectedValueException('GitHub returned an invalid workflow run URL.');
            }

            $conclusion = $run['conclusion'] ?? null;
            if ($conclusion !== null && ! is_string($conclusion)) {
                throw new UnexpectedValueException('GitHub returned an invalid workflow conclusion.');
            }

            $result[] = [
                'run_number' => (int) $run['run_number'],
                'name' => $run['name'],
                'status' => $run['status'],
                'conclusion' => $conclusion,
                'branch' => $run['head_branch'],
                'created_at' => $run['created_at'],
                'html_url' => $run['html_url'],
            ];
        }

        return $result;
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

    private function workflowEndpoint(): string
    {
        return 'https://api.github.com/repos/'.$this->repositoryName()
            .'/actions/workflows/'.rawurlencode($this->workflowName());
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
