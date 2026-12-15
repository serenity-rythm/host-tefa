<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Jobs\DeleteProjectJob;
use App\Models\Project;
use App\Models\User;
use App\Services\Hosting\ServerStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminPanelRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_semester_label_follows_the_academic_calendar(): void
    {
        $this->assertSame('Ganjil 2026', Project::semesterFor(Carbon::parse('2026-08-01')));
        $this->assertSame('Ganjil 2026', Project::semesterFor(Carbon::parse('2026-12-15')));
        $this->assertSame('Ganjil 2026', Project::semesterFor(Carbon::parse('2027-01-20')));
        $this->assertSame('Genap 2026', Project::semesterFor(Carbon::parse('2026-02-01')));
        $this->assertSame('Genap 2026', Project::semesterFor(Carbon::parse('2026-07-31')));
    }

    public function test_new_projects_get_the_current_semester_automatically(): void
    {
        $project = $this->makeProject('auto-sem', 'Auto');

        $this->assertSame(Project::semesterFor(), $project->fresh()->semester);
    }

    public function test_sync_in_mock_mode_reports_simulation_and_needs_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->post(route('admin.aapanel.sync'))->assertForbidden();

        $this->actingAs($admin)->post(route('admin.aapanel.sync'))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_server_status_reads_ram_and_disk_from_aapanel(): void
    {
        config([
            'hosting.driver' => 'live',
            'hosting.aapanel.url' => 'https://aapanel.test:8888',
            'hosting.aapanel.api_key' => 'secret',
        ]);

        Http::fake(function ($request) {
            return str_contains($request->url(), 'GetNetWork')
                ? Http::response(['mem' => ['memTotal' => 1000, 'memRealUsed' => 440]])
                : Http::response([['path' => '/', 'size' => ['50G', '19G', '31G', '38%']]]);
        });

        $status = app(ServerStatus::class)->refresh();

        $this->assertSame('online', $status['state']);
        $this->assertSame(44, $status['ram']);
        $this->assertSame(38, $status['disk']);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Online')
            ->assertSee('RAM 44%')
            ->assertSee('Disk 38%');
    }

    public function test_server_status_reports_offline_when_aapanel_fails(): void
    {
        config([
            'hosting.driver' => 'live',
            'hosting.aapanel.url' => 'https://aapanel.test:8888',
            'hosting.aapanel.api_key' => 'secret',
        ]);
        Http::fake(['*' => Http::response('error', 500)]);

        $this->assertSame('offline', app(ServerStatus::class)->refresh()['state']);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.aapanel.sync'))
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_cleanup_semester_deletes_only_that_semester_after_confirmation(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $old1 = $this->makeProject('lama-1', 'Lama 1', ['semester' => 'Genap 2020']);
        $old2 = $this->makeProject('lama-2', 'Lama 2', ['semester' => 'Genap 2020']);
        $current = $this->makeProject('baru-1', 'Baru 1');

        $this->actingAs($admin)->post(route('admin.projects.cleanup'), ['semester' => 'Genap 2020', 'confirm' => 'HAPUS'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(ProjectStatus::Deleting, $old1->fresh()->status);
        $this->assertSame(ProjectStatus::Deleting, $old2->fresh()->status);
        $this->assertSame(ProjectStatus::Running, $current->fresh()->status);
        Queue::assertPushed(DeleteProjectJob::class, 2);
    }

    public function test_cleanup_semester_requires_typed_confirmation(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $old = $this->makeProject('lama-1', 'Lama 1', ['semester' => 'Genap 2020']);

        $this->actingAs($admin)->post(route('admin.projects.cleanup'), ['semester' => 'Genap 2020', 'confirm' => 'hapus'])
            ->assertSessionHasErrors('confirm');

        $this->assertSame(ProjectStatus::Running, $old->fresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_cleanup_semester_is_admin_only(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->post(route('admin.projects.cleanup'), ['semester' => 'Genap 2020', 'confirm' => 'HAPUS'])
            ->assertForbidden();
    }

    private function makeProject(string $subdomain, string $title, array $overrides = []): Project
    {
        return Project::create(array_merge([
            'user_id' => User::factory()->create(['role' => 'student'])->id,
            'group_name' => 'Kelompok 1',
            'project_title' => $title,
            'subdomain' => $subdomain,
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo.git',
            'git_branch' => 'main',
            'status' => ProjectStatus::Running,
        ], $overrides));
    }
}
