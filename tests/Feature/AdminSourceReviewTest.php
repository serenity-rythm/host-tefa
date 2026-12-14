<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectUpdateRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AdminSourceReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_clickable_git_link_on_the_right_branch(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->makeProject(['source_type' => 'git', 'git_url' => 'https://github.com/acme/demo.git', 'git_branch' => 'develop']);

        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('href="https://github.com/acme/demo/tree/develop"', false)
            ->assertSee('rel="noopener noreferrer nofollow"', false);
    }

    public function test_git_url_with_credentials_is_not_turned_into_a_link(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->makeProject(['source_type' => 'git', 'git_url' => 'https://user:pass@github.com/acme/demo.git', 'git_branch' => 'main']);

        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertDontSee('href="https://github.com/acme/demo/tree/main"', false)
            ->assertSee('Tautan tidak dapat dibuat otomatis');
    }

    public function test_admin_page_lists_zip_contents_and_flags_risky_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->makeProject(['source_type' => 'zip', 'zip_path' => $this->storeZip('project-uploads/a.zip', [
            'index.php' => 'ok',
            '.env' => 'SECRET=1',
            'uploads/shell.php' => '<?php',
            'deploy.sh' => '#!/bin/sh',
        ])]);

        $this->actingAs($admin)
            ->get(route('admin.projects.show', $project))
            ->assertOk()
            ->assertSee('Unduh ZIP')
            ->assertSee('index.php')
            ->assertSee('2 berkas berbahaya')
            ->assertSee('1 perlu diperiksa')
            ->assertSee('uploads/shell.php');
    }

    public function test_admin_can_download_project_zip_and_download_is_logged(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->makeProject(['source_type' => 'zip', 'zip_path' => $this->storeZip('project-uploads/b.zip', ['index.php' => 'ok'])]);

        $this->actingAs($admin)
            ->get(route('admin.projects.zip', $project))
            ->assertOk()
            ->assertDownload('kel9-demo.zip');

        $this->assertDatabaseHas('deployment_logs', ['project_id' => $project->id, 'action' => 'zip_download', 'triggered_by' => $admin->id]);
    }

    public function test_students_and_guests_cannot_download_zip(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeProject(['user_id' => $student->id, 'source_type' => 'zip', 'zip_path' => $this->storeZip('project-uploads/c.zip', ['a.txt' => 'x'])]);
        $update = $this->makeUpdateRequest($project, $this->storeZip('project-uploads/c2.zip', ['a.txt' => 'x']));

        $this->get(route('admin.projects.zip', $project))->assertRedirect(route('login'));

        foreach ([route('admin.projects.zip', $project), route('admin.projects.update-request.zip', [$project, $update])] as $url) {
            $this->actingAs($student)->get($url)->assertForbidden();
        }
    }

    public function test_download_returns_404_when_file_is_missing_or_path_is_outside_uploads(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $missing = $this->makeProject(['source_type' => 'zip', 'zip_path' => 'project-uploads/gone.zip']);
        $this->actingAs($admin)->get(route('admin.projects.zip', $missing))->assertNotFound();

        Storage::disk('local')->put('secrets/other.txt', 'nope');
        $outside = $this->makeProject(['subdomain' => 'kel9-other', 'source_type' => 'zip', 'zip_path' => 'secrets/other.txt']);
        $this->actingAs($admin)->get(route('admin.projects.zip', $outside))->assertNotFound();

        $gitProject = $this->makeProject(['subdomain' => 'kel9-git', 'source_type' => 'git', 'zip_path' => null]);
        $this->actingAs($admin)->get(route('admin.projects.zip', $gitProject))->assertNotFound();
    }

    public function test_admin_can_download_pending_update_zip_only_for_its_own_project(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $project = $this->makeProject();
        $other = $this->makeProject(['subdomain' => 'kel9-other']);
        $update = $this->makeUpdateRequest($project, $this->storeZip('project-uploads/u.zip', ['index.php' => 'ok']));

        $this->actingAs($admin)
            ->get(route('admin.projects.update-request.zip', [$project, $update]))
            ->assertOk()
            ->assertDownload("kel9-demo-upload-ulang-{$update->id}.zip");

        $this->actingAs($admin)
            ->get(route('admin.projects.update-request.zip', [$other, $update]))
            ->assertNotFound();
    }

    public function test_student_never_sees_zip_download_log_entries(): void
    {
        Storage::fake('local');
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeProject(['user_id' => $student->id, 'source_type' => 'zip', 'zip_path' => $this->storeZip('project-uploads/d.zip', ['a.txt' => 'x'])]);
        $project->recordLog('zip_download', 'info', 'Admin mengunduh arsip .zip proyek untuk ditinjau.');

        $this->actingAs($student)
            ->get(route('projects.show', $project))
            ->assertOk()
            ->assertDontSee('mengunduh arsip');
    }

    private function makeProject(array $overrides = []): Project
    {
        $owner = $overrides['user_id'] ?? User::factory()->create(['role' => 'student'])->id;

        return Project::create(array_merge([
            'user_id' => $owner,
            'group_name' => 'Kelompok 9',
            'project_title' => 'Proyek Demo',
            'subdomain' => 'kel9-demo',
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo.git',
            'git_branch' => 'main',
            'status' => ProjectStatus::PendingApproval,
        ], $overrides));
    }

    private function makeUpdateRequest(Project $project, string $zipPath): ProjectUpdateRequest
    {
        return ProjectUpdateRequest::create([
            'project_id' => $project->id,
            'user_id' => $project->user_id,
            'source_type' => 'zip',
            'zip_path' => $zipPath,
            'status' => ProjectUpdateRequest::PENDING,
        ]);
    }

    /** @param  array<string, string>  $files */
    private function storeZip(string $path, array $files): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();

        Storage::disk('local')->put($path, file_get_contents($tmp));
        unlink($tmp);

        return $path;
    }
}
