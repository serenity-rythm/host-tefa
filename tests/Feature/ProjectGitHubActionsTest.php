<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProjectGitHubActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_owner_can_dispatch_build_for_a_public_github_source(): void
    {
        $this->configureActions();
        Http::fake([
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/dispatches' => Http::response([], 204),
        ]);
        $project = $this->makeProject();

        $this->actingAs($project->user)
            ->post(route('projects.actions.dispatch', $project))
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/dispatches'
            && $request->data() === [
                'ref' => 'main',
                'inputs' => [
                    'project_id' => (string) $project->id,
                    'repository' => 'example/demo',
                    'source_ref' => 'main',
                ],
            ]
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_project_owner_sees_only_their_latest_build(): void
    {
        $this->configureActions();
        $project = $this->makeProject();
        Http::fake([
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/runs*' => Http::response([
                'workflow_runs' => [
                    [
                        'id' => 12345,
                        'display_title' => 'Build hosting project 999',
                        'status' => 'completed',
                        'conclusion' => 'success',
                        'created_at' => '2026-12-19T10:00:00Z',
                    ],
                    [
                        'id' => 67890,
                        'display_title' => 'Build hosting project '.$project->id,
                        'status' => 'in_progress',
                        'conclusion' => null,
                        'created_at' => '2026-12-19T11:00:00Z',
                    ],
                ],
            ]),
        ]);

        $this->actingAs($project->user)
            ->get(route('projects.actions.index', $project))
            ->assertOk()
            ->assertSee('in_progress')
            ->assertSee('Build terakhir')
            ->assertDontSee('Unduh artifact build');
    }

    public function test_only_project_owner_can_dispatch_or_download_artifacts(): void
    {
        $this->configureActions();
        Http::fake();
        $project = $this->makeProject();
        $otherUser = User::factory()->create(['role' => 'student']);

        $this->actingAs($otherUser)
            ->get(route('projects.actions.index', $project))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->post(route('projects.actions.dispatch', $project))
            ->assertForbidden();
        $this->actingAs($otherUser)
            ->get(route('projects.actions.artifact', $project))
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_non_github_sources_are_rejected_without_dispatching(): void
    {
        $this->configureActions();
        Http::fake();
        $project = $this->makeProject(['git_url' => 'https://gitlab.com/example/demo.git']);

        $this->actingAs($project->user)
            ->post(route('projects.actions.dispatch', $project))
            ->assertRedirect()
            ->assertSessionHas('error', 'Konfigurasi workflow atau repository/branch proyek tidak valid. Gunakan repository GitHub publik dan branch yang valid.');

        Http::assertNothingSent();
    }

    public function test_successful_build_artifact_is_redirected_from_github_without_proxying_its_contents(): void
    {
        $this->configureActions();
        $project = $this->makeProject();
        $signedUrl = 'https://productionresultssa0.blob.core.windows.net/build/artifact.zip?sig=temporary';
        Http::fake([
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/runs*' => Http::response([
                'workflow_runs' => [[
                    'id' => 24680,
                    'display_title' => 'Build hosting project '.$project->id,
                    'status' => 'completed',
                    'conclusion' => 'success',
                    'created_at' => '2026-12-19T10:00:00Z',
                ]],
            ]),
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/runs/24680/artifacts*' => Http::response([
                'artifacts' => [[
                    'id' => 86420,
                    'name' => 'hosting-project-'.$project->id,
                    'expired' => false,
                ]],
            ]),
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/artifacts/86420/zip' => Http::response('', 302, ['Location' => $signedUrl]),
        ]);

        $this->actingAs($project->user)
            ->get(route('projects.actions.artifact', $project))
            ->assertRedirect($signedUrl);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://api.github.com/'));
    }

    public function test_artifact_redirect_is_rejected_when_github_returns_an_untrusted_host(): void
    {
        $this->configureActions();
        $project = $this->makeProject();
        Http::fake([
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/runs*' => Http::response([
                'workflow_runs' => [[
                    'id' => 13579,
                    'display_title' => 'Build hosting project '.$project->id,
                    'status' => 'completed',
                    'conclusion' => 'success',
                    'created_at' => '2026-12-19T10:00:00Z',
                ]],
            ]),
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/runs/13579/artifacts*' => Http::response([
                'artifacts' => [[
                    'id' => 97531,
                    'name' => 'hosting-project-'.$project->id,
                    'expired' => false,
                ]],
            ]),
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/artifacts/97531/zip' => Http::response('', 302, [
                'Location' => 'https://attacker.example/artifact.zip',
            ]),
        ]);

        $this->actingAs($project->user)
            ->get(route('projects.actions.artifact', $project))
            ->assertRedirect(route('projects.actions.index', $project))
            ->assertSessionHas('error', 'Respons GitHub Actions tidak sesuai format yang diharapkan.');
    }

    private function configureActions(): void
    {
        config([
            'services.github_actions.token' => 'test-token',
            'services.github_actions.owner' => 'serenity-rythm',
            'services.github_actions.repository' => 'host-tefa',
            'services.github_actions.workflow' => 'build-frontend.yml',
            'services.github_actions.ref' => 'main',
        ]);
    }

    private function makeProject(array $overrides = []): Project
    {
        $user = User::factory()->create(['role' => 'student']);

        return Project::create(array_merge([
            'user_id' => $user->id,
            'group_name' => 'Kelompok 1',
            'project_title' => 'Proyek Git Actions',
            'subdomain' => 'git-actions-'.$user->id,
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo.git',
            'git_branch' => 'main',
            'status' => ProjectStatus::PendingApproval,
        ], $overrides));
    }
}
