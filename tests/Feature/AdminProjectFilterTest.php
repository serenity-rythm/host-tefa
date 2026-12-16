<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProjectFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_tabs_show_counts_and_filter_the_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeProject('kel1-ditolak', 'Proyek Ditolak', ProjectStatus::Rejected);
        $this->makeProject('kel2-jalan', 'Proyek Berjalan', ProjectStatus::Running);

        $response = $this->actingAs($admin)->get(route('admin.projects.index', ['status' => 'rejected']));

        $response->assertOk()
            ->assertSee('Semua (2)')
            ->assertSee('Aktif (1)')
            ->assertSee('Ditolak (1)')
            ->assertSee('Proyek Ditolak')
            ->assertDontSee('Proyek Berjalan');
    }

    public function test_failed_and_processing_tabs_only_appear_when_they_have_projects(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeProject('kel1-jalan', 'Proyek Berjalan', ProjectStatus::Running);

        $this->actingAs($admin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertDontSee('Gagal (')
            ->assertDontSee('Diproses (');

        $this->makeProject('kel2-gagal', 'Proyek Gagal', ProjectStatus::Failed);
        $this->makeProject('kel3-antre', 'Proyek Antre', ProjectStatus::Queued);

        $this->actingAs($admin)->get(route('admin.projects.index', ['status' => 'processing']))
            ->assertOk()
            ->assertSee('Gagal (1)')
            ->assertSee('Diproses (1)')
            ->assertSee('Proyek Antre')
            ->assertDontSee('Proyek Berjalan')
            ->assertDontSee('Proyek Gagal');
    }

    public function test_unknown_status_value_falls_back_to_all_projects(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeProject('kel1-ditolak', 'Proyek Ditolak', ProjectStatus::Rejected);
        $this->makeProject('kel2-jalan', 'Proyek Berjalan', ProjectStatus::Running);

        $this->actingAs($admin)
            ->get(route('admin.projects.index', ['status' => 'bukan-status']))
            ->assertOk()
            ->assertSee('Proyek Ditolak')
            ->assertSee('Proyek Berjalan');
    }

    public function test_semester_filter_defaults_to_current_semester_and_can_show_all(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeProject('kel1-baru', 'Proyek Semester Ini', ProjectStatus::Running);
        $this->makeProject('kel2-lama', 'Proyek Semester Lama', ProjectStatus::Running, ['semester' => 'Genap 2020']);

        $this->actingAs($admin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Proyek Semester Ini')
            ->assertDontSee('Proyek Semester Lama');

        $this->actingAs($admin)->get(route('admin.projects.index', ['semester' => 'all']))
            ->assertOk()
            ->assertSee('Proyek Semester Ini')
            ->assertSee('Proyek Semester Lama');

        $this->actingAs($admin)->get(route('admin.projects.index', ['semester' => 'Genap 2020']))
            ->assertOk()
            ->assertDontSee('Proyek Semester Ini')
            ->assertSee('Proyek Semester Lama');
    }

    public function test_stack_filter_limits_the_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeProject('kel1-laravel', 'Proyek Laravel Satu', ProjectStatus::Running, ['stack' => ProjectStack::Laravel]);
        $this->makeProject('kel2-static', 'Proyek Static Dua', ProjectStatus::Running);

        $this->actingAs($admin)->get(route('admin.projects.index', ['stack' => 'laravel']))
            ->assertOk()
            ->assertSee('Proyek Laravel Satu')
            ->assertDontSee('Proyek Static Dua');
    }

    public function test_summary_cards_count_pending_running_and_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeProject('a-1', 'A1', ProjectStatus::PendingApproval);
        $this->makeProject('a-2', 'A2', ProjectStatus::PendingApproval);
        $this->makeProject('a-3', 'A3', ProjectStatus::Running);
        $this->makeProject('a-4', 'A4', ProjectStatus::Rejected);

        $this->actingAs($admin)->get(route('admin.projects.index'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Hosting Aktif')
            ->assertSee('Ditolak / Revisi')
            ->assertSee('Menunggu (2)')
            ->assertSee('Aktif (1)')
            ->assertSee('Ditolak (1)');
    }

    private function makeProject(string $subdomain, string $title, ProjectStatus $status, array $overrides = []): Project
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
            'status' => $status,
        ], $overrides));
    }
}
