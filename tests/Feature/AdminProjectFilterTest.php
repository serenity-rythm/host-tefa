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

    public function test_status_dropdown_lists_every_status_with_counts_and_filters_the_list(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->makeProject('kel1-ditolak', 'Proyek Ditolak', ProjectStatus::Rejected);
        $this->makeProject('kel2-jalan', 'Proyek Berjalan', ProjectStatus::Running);

        $response = $this->actingAs($admin)->get(route('admin.projects.index', ['status' => 'rejected']));

        $response->assertOk()
            ->assertSee('<select id="status-filter"', false)
            ->assertSee('Semua status (2)')
            ->assertSee('<option value="rejected" selected>', false)
            ->assertSee('Proyek Ditolak')
            ->assertDontSee('Proyek Berjalan');

        foreach (ProjectStatus::cases() as $status) {
            $response->assertSee('value="'.$status->value.'"', false);
        }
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

    private function makeProject(string $subdomain, string $title, ProjectStatus $status): Project
    {
        return Project::create([
            'user_id' => User::factory()->create(['role' => 'student'])->id,
            'group_name' => 'Kelompok 1',
            'project_title' => $title,
            'subdomain' => $subdomain,
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo.git',
            'git_branch' => 'main',
            'status' => $status,
        ]);
    }
}
