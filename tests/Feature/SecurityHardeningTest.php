<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Services\Hosting\AaPanelClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_git_url_rejects_ssrf_and_disallowed_hosts(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        foreach ([
            'https://127.0.0.1/internal/repo.git',
            'https://192.168.10.20/aapanel.git',
            'https://169.254.169.254/latest/meta-data',
            'https://evil-domain.example/repo.git',
            'git@github.com:user/repo.git',
        ] as $badUrl) {
            $this->actingAs($student)->post(route('projects.store'), [
                'group_name' => 'Kelompok 1',
                'team_members' => 'Andi, Budi',
                'project_title' => 'SSRF Test',
                'subdomain' => 'kel1-ssrf',
                'stack' => ProjectStack::StaticHtml->value,
                'source_type' => 'git',
                'git_url' => $badUrl,
                'git_branch' => 'main',
            ])->assertSessionHasErrors('git_url');
        }
    }

    public function test_zip_upload_rejects_path_traversal_entries(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $tmpZip = tempnam(sys_get_temp_dir(), 'zipslip');
        $zip = new ZipArchive;
        $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('../../evil.php', '<?php echo 1;');
        $zip->close();

        $uploaded = new UploadedFile($tmpZip, 'bad.zip', 'application/zip', null, true);

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 1',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Zip Slip Test',
            'subdomain' => 'kel1-zipslip',
            'stack' => ProjectStack::StaticHtml->value,
            'source_type' => 'zip',
            'zip_file' => $uploaded,
        ])->assertSessionHasErrors('zip_file');

        @unlink($tmpZip);
    }

    public function test_start_command_rejects_shell_metacharacters(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 1',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Cmd Test',
            'subdomain' => 'kel1-cmd',
            'stack' => ProjectStack::NodeJs->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/node-app.git',
            'start_command' => 'npm start; whoami',
        ])->assertSessionHasErrors('start_command');
    }

    public function test_soft_deleted_subdomain_can_be_reused(): void
    {
        config()->set('hosting.driver', 'mock');
        config()->set('queue.default', 'sync');

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $project = Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 2',
            'project_title' => 'Proyek Lama',
            'subdomain' => 'kel2-reuse',
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/old.git',
            'status' => ProjectStatus::Running,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.projects.destroy', $project))
            ->assertRedirect(route('admin.projects.index'));

        $this->assertSoftDeleted('projects', ['id' => $project->id]);

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 3',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Proyek Baru',
            'subdomain' => 'kel2-reuse',
            'stack' => ProjectStack::StaticHtml->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/new.git',
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    public function test_aapanel_client_throws_on_application_error_status_false(): void
    {
        config()->set('hosting.aapanel.url', 'https://panel.example.test:7800');
        config()->set('hosting.aapanel.api_key', 'test-key');

        Http::fake([
            'https://panel.example.test:7800/*' => Http::response([
                'status' => false,
                'msg' => 'Unzip failed',
            ], 200),
        ]);

        $client = new AaPanelClient;

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unzip failed');

        $client->unzipFile('/www/wwwroot/site/deploy.zip', '/www/wwwroot/site');
    }

    public function test_login_route_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', [
                'email' => 'nobody@pbl.local',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'nobody@pbl.local',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
