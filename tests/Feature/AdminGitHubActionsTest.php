<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminGitHubActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_or_dispatch_github_actions(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.actions.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.actions.dispatch'))->assertForbidden();
    }

    public function test_admin_can_dispatch_the_configured_workflow_on_the_configured_ref(): void
    {
        config([
            'services.github_actions.token' => 'test-token',
            'services.github_actions.owner' => 'serenity-rythm',
            'services.github_actions.repository' => 'host-tefa',
            'services.github_actions.workflow' => 'build-frontend.yml',
            'services.github_actions.ref' => 'main',
        ]);
        Http::fake([
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/dispatches' => Http::response([], 204),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.actions.dispatch'))
            ->assertRedirect(route('admin.actions.index'))
            ->assertSessionHas('success');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/dispatches'
            && $request->data() === ['ref' => 'main']
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_admin_sees_recent_workflow_runs(): void
    {
        config([
            'services.github_actions.token' => 'test-token',
            'services.github_actions.owner' => 'serenity-rythm',
            'services.github_actions.repository' => 'host-tefa',
            'services.github_actions.workflow' => 'build-frontend.yml',
            'services.github_actions.ref' => 'main',
        ]);
        Http::fake([
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/runs*' => Http::response([
                'workflow_runs' => [[
                    'run_number' => 17,
                    'name' => 'Build frontend',
                    'status' => 'completed',
                    'conclusion' => 'success',
                    'head_branch' => 'main',
                    'created_at' => '2026-12-19T10:00:00Z',
                    'html_url' => 'https://github.com/serenity-rythm/host-tefa/actions/runs/17',
                ]],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.actions.index'))
            ->assertOk()
            ->assertSee('#17')
            ->assertSee('completed / success')
            ->assertSee('Build frontend')
            ->assertSee('main');
    }

    public function test_admin_sees_configuration_error_instead_of_sending_a_request_without_a_token(): void
    {
        config(['services.github_actions.token' => null]);
        Http::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.actions.dispatch'))
            ->assertRedirect(route('admin.actions.index'))
            ->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_admin_sees_a_permission_error_when_github_rejects_the_dispatch(): void
    {
        config([
            'services.github_actions.token' => 'test-token',
            'services.github_actions.owner' => 'serenity-rythm',
            'services.github_actions.repository' => 'host-tefa',
            'services.github_actions.workflow' => 'build-frontend.yml',
            'services.github_actions.ref' => 'main',
        ]);
        Http::fake([
            'https://api.github.com/repos/serenity-rythm/host-tefa/actions/workflows/build-frontend.yml/dispatches' => Http::response(['message' => 'Bad credentials'], 403),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.actions.dispatch'))
            ->assertRedirect(route('admin.actions.index'))
            ->assertSessionHas('error', 'GitHub menolak permintaan. Periksa token dan permission Actions pada repository.');
    }
}
