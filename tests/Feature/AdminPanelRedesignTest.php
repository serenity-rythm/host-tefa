<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Jobs\DeleteProjectJob;
use App\Models\Project;
use App\Models\Plan;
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

    public function test_admin_plan_crud_validates_and_stores_package_specifications(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.plans.store'), [
                'type' => 'shared',
                'name' => 'Hosting Bisnis',
                'description' => 'Paket untuk website bisnis',
                'disk_gb' => 20,
                'bandwidth_gb' => 200,
                'websites_count' => 3,
                'databases_count' => 3,
                'price_monthly' => 0,
                'billing_period' => 'monthly',
                'php_version' => '83',
                'allowed_stacks' => ['static', 'php', 'laravel'],
                'allowed_php_versions' => ['81', '82', '83'],
                'allow_database' => 1,
                'max_databases' => 3,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('price_monthly');

        $this->actingAs($admin)
            ->post(route('admin.plans.store'), [
                'type' => 'shared',
                'name' => 'Hosting Bisnis',
                'description' => 'Paket untuk website bisnis',
                'disk_gb' => 20,
                'bandwidth_gb' => 200,
                'websites_count' => 3,
                'databases_count' => 3,
                'price_monthly' => 75000,
                'billing_period' => 'monthly',
                'php_version' => '83',
                'allowed_stacks' => ['static', 'php', 'laravel'],
                'allowed_php_versions' => ['81', '82', '83'],
                'allow_database' => 1,
                'max_databases' => 3,
                'internal_note' => 'Paket khusus demo',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.plans.index'))
            ->assertSessionHas('success');

        $plan = Plan::where('name', 'Hosting Bisnis')->firstOrFail();
        $this->assertSame(20, $plan->disk_gb);
        $this->assertSame(3, $plan->websites_count);
        $this->assertSame('Paket khusus demo', $plan->internal_note);

        $this->actingAs($admin)
            ->put(route('admin.plans.update', $plan), [
                'type' => 'shared',
                'name' => 'Hosting Bisnis Plus',
                'description' => $plan->description,
                'disk_gb' => 30,
                'bandwidth_gb' => 300,
                'websites_count' => 5,
                'databases_count' => 5,
                'price_monthly' => 90000,
                'billing_period' => 'quarterly',
                'php_version' => '84',
                'allowed_stacks' => ['static', 'php', 'laravel'],
                'allowed_php_versions' => ['81', '82', '83', '84'],
                'allow_database' => 1,
                'max_databases' => 5,
                'internal_note' => 'Paket diperbarui',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.plans.index'))
            ->assertSessionHas('success');

        $this->assertSame('Hosting Bisnis Plus', $plan->fresh()->name);

        $this->actingAs($admin)
            ->delete(route('admin.plans.destroy', $plan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('plans', ['id' => $plan->id]);
    }

    public function test_admin_can_add_plan_and_student_can_select_it_from_catalog(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.plans.store'), [
                'type' => 'shared',
                'name' => 'Hosting Mahasiswa',
                'description' => 'Paket hosting untuk project mahasiswa',
                'cpu_cores' => 1,
                'ram_mb' => 512,
                'disk_gb' => 10,
                'php_version' => '83',
                'websites_count' => 1,
                'databases_count' => 1,
                'billing_period' => 'monthly',
                'price_monthly' => 50000,
                'allowed_stacks' => ['static', 'php', 'laravel'],
                'allowed_php_versions' => ['81', '82', '83'],
                'allow_database' => 1,
                'max_databases' => 1,
                'sort' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.plans.index'));

        $plan = Plan::where('name', 'Hosting Mahasiswa')->firstOrFail();
        $this->assertTrue((bool) $plan->is_active);
        $this->assertTrue(Plan::active()->whereKey($plan->id)->exists());
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('catalog'))
            ->assertOk()
            ->assertSee('Hosting Mahasiswa');

        $this->actingAs($student)
            ->get(route('orders.create', $plan))
            ->assertOk()
            ->assertSee($plan->name)
            ->assertSee('Buat pesanan');
    }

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
