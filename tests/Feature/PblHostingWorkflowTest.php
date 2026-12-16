<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Jobs\DeleteProjectJob;
use App\Jobs\ProvisionProjectJob;
use App\Jobs\RedeployProjectJob;
use App\Models\Project;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PblHostingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_type_is_derived_from_student_email_domain(): void
    {
        config(['hosting.mahasiswa_email_domains' => ['politala.ac.id', 'student.politala.ac.id']]);

        $this->assertSame('mahasiswa', User::accountTypeForEmail('member@student.politala.ac.id'));
        $this->assertSame('umum', User::accountTypeForEmail('member@gmail.com'));
    }

    public function test_general_user_requires_active_plan_and_mock_payment(): void
    {
        Storage::fake('local');
        $general = User::factory()->create([
            'role' => 'user',
            'account_type' => 'umum',
        ]);
        $plan = Plan::create([
            'type' => 'shared',
            'name' => 'Hosting Umum',
            'disk_gb' => 10,
            'price_monthly' => 125000,
            'websites_count' => 1,
            'databases_count' => 1,
            'billing_period' => 'monthly',
            'php_version' => '83',
            'is_active' => true,
            'allowed_stacks' => ['static', 'php', 'laravel'],
            'allowed_php_versions' => ['81', '82', '83'],
            'allow_database' => true,
            'max_databases' => 1,
        ]);

        $payload = [
            'group_name' => 'Kelompok Umum',
            'project_title' => 'Website Umum',
            'subdomain' => 'umum-test',
            'stack' => ProjectStack::PhpNative->value,
            'php_version' => '83',
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/umum-test.git',
            'git_branch' => 'main',
            'price' => 1,
        ];

        $this->actingAs($general)
            ->post(route('projects.store'), $payload)
            ->assertSessionHasErrors('plan_id');

        $response = $this->actingAs($general)
            ->post(route('projects.store'), [
                'group_name' => 'Kelompok Umum',
                'project_title' => 'Website Umum',
                'subdomain' => 'umum-test',
                'stack' => ProjectStack::PhpNative->value,
                'php_version' => '83',
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/umum-test.git',
                'git_branch' => 'main',
                'plan_id' => $plan->id,
            ]);

        $project = Project::where('subdomain', 'umum-test')->firstOrFail();
        $response->assertRedirect(route('projects.show', $project));
        $this->assertSame(ProjectStatus::PendingPayment, $project->status);
        $this->assertSame('menunggu_pembayaran', $project->payment_status);
        $this->assertSame(125000, $project->price);

        $this->actingAs($general)
            ->post(route('projects.mock-payment', $project))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('success');

        $project->refresh();
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertSame('lunas', $project->payment_status);
    }

    public function test_hidden_plan_is_not_selectable_and_student_cannot_send_plan(): void
    {
        Storage::fake('local');
        $hidden = Plan::create([
            'type' => 'shared',
            'name' => 'Tersembunyi',
            'disk_gb' => 5,
            'price_monthly' => 50000,
            'billing_period' => 'monthly',
            'php_version' => '83',
            'is_active' => false,
            'allowed_stacks' => ['static', 'php'],
            'allowed_php_versions' => ['82', '83'],
        ]);
        $general = User::factory()->create(['role' => 'user', 'account_type' => 'umum']);

        $this->actingAs($general)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertDontSee('Tersembunyi');

        $payload = [
            'group_name' => 'Kelompok',
            'project_title' => 'Proyek Umum',
            'subdomain' => 'umum-hidden',
            'stack' => ProjectStack::PhpNative->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/hidden.git',
            'plan_id' => $hidden->id,
        ];
        $this->actingAs($general)
            ->post(route('projects.store'), $payload)
            ->assertSessionHasErrors('plan_id');

        $student = User::factory()->create(['role' => 'student', 'account_type' => 'mahasiswa']);
        $this->actingAs($student)
            ->post(route('projects.store'), [
                ...$payload,
                'subdomain' => 'student-no-plan',
            ])
            ->assertSessionHasErrors('plan_id');
    }

    public function test_student_submission_saves_as_pending_approval_without_dispatching_job(): void
    {
        Queue::fake();
        Storage::fake('local');

        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 1 - TI 3A',
            'team_members' => 'Andi, Budi',
            'project_title' => 'Sistem Booking Lab',
            'subdomain' => 'kel1-lab',
            'stack' => ProjectStack::Laravel->value,
            'php_version' => '83',
            'needs_database' => '1',
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/kel1-lab.git',
            'git_branch' => 'main',
        ]);

        $project = Project::firstOrFail();
        $response->assertRedirect(route('projects.show', $project));
        $response->assertSessionHas('success');

        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertTrue($project->needs_database);
        Queue::assertNothingPushed();
    }

    public function test_subdomain_must_be_unique_and_not_reserved(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 1',
            'project_title' => 'Proyek A',
            'subdomain' => 'simlab',
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/a.git',
            'status' => ProjectStatus::PendingApproval,
        ]);

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 2',
            'project_title' => 'Proyek B',
            'subdomain' => 'simlab',
            'stack' => ProjectStack::StaticHtml->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/b.git',
        ])->assertSessionHasErrors('subdomain');

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 2',
            'project_title' => 'Proyek C',
            'subdomain' => 'admin',
            'stack' => ProjectStack::StaticHtml->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/c.git',
        ])->assertSessionHasErrors('subdomain');
    }

    public function test_admin_can_reject_and_student_can_edit_and_resubmit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $project = Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 2',
            'project_title' => 'Aplikasi Kasir',
            'subdomain' => 'kasir-asal',
            'stack' => ProjectStack::PhpNative,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/kasir.git',
            'status' => ProjectStatus::PendingApproval,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.projects.reject', $project), [
                'rejection_reason' => 'Nama subdomain tidak sesuai format kelompok.',
            ])
            ->assertRedirect(route('admin.projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectStatus::Rejected, $project->status);
        $this->assertSame('Nama subdomain tidak sesuai format kelompok.', $project->rejection_reason);

        $this->actingAs($student)
            ->put(route('projects.update', $project), [
                'group_name' => 'Kelompok 2',
                'project_title' => 'Aplikasi Kasir',
                'subdomain' => 'kel2-kasir',
                'stack' => ProjectStack::PhpNative->value,
                'php_version' => '83',
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/kasir.git',
                'git_branch' => 'main',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame('kel2-kasir', $project->subdomain);
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertNull($project->rejection_reason);
    }

    public function test_admin_approve_provisions_zip_project_and_database_then_student_can_redeploy_and_admin_deletes(): void
    {
        Storage::fake('local');
        config()->set('hosting.driver', 'mock');
        config()->set('queue.default', 'sync');

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        // Create a real valid .zip file wrapped inside a single top directory
        $tmpZip = tempnam(sys_get_temp_dir(), 'pblzip');
        $zip = new ZipArchive;
        $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('my-node-app/package.json', '{"name":"demo","scripts":{"start":"node index.js"}}');
        $zip->addFromString('my-node-app/index.js', 'console.log("ok");');
        $zip->close();

        $uploadedZip = new UploadedFile($tmpZip, 'app.zip', 'application/zip', null, true);

        $this->actingAs($student)->post(route('projects.store'), [
            'group_name' => 'Kelompok 4',
            'project_title' => 'Realtime IoT Dashboard',
            'subdomain' => 'kel4-iot',
            'stack' => ProjectStack::NodeJs->value,
            'needs_database' => '1',
            'source_type' => 'zip',
            'zip_file' => $uploadedZip,
            'start_command' => 'node index.js',
        ])->assertRedirect();

        @unlink($tmpZip);

        $project = Project::firstOrFail();
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);

        // Approve triggers ProvisionProjectJob synchronously in test env
        $this->actingAs($admin)
            ->post(route('admin.projects.approve', $project))
            ->assertRedirect(route('admin.projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectStatus::Running, $project->status);
        $this->assertNotNull($project->approved_at);
        $this->assertNotNull($project->deployed_at);
        $this->assertNotNull($project->db_name);
        $this->assertNotNull($project->db_password);
        $this->assertSame(3100, $project->app_port);

        // Student cannot access admin routes
        $this->actingAs($student)
            ->get(route('admin.projects.index'))
            ->assertForbidden();

        // Admin deletes project -> deprovisions VM 2 resources & soft-deletes record
        $this->actingAs($admin)
            ->delete(route('admin.projects.destroy', $project))
            ->assertRedirect(route('admin.projects.index'));

        $deletedProject = Project::withTrashed()->findOrFail($project->id);
        $this->assertSoftDeleted($deletedProject);
        $this->assertNull($deletedProject->app_port);

        // Upload ulang oleh mahasiswa TIDAK lagi berjalan otomatis: wajib persetujuan admin
        $project2 = $this->makeRunningProject($student, 'kel4-portal2');

        Queue::fake();
        $this->actingAs($student)
            ->post(route('projects.update-request', $project2), [
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/kel4-portal2.git',
                'git_branch' => 'main',
            ])
            ->assertRedirect(route('projects.show', $project2));

        Queue::assertNotPushed(RedeployProjectJob::class);
        $this->assertSame(ProjectStatus::Running, $project2->fresh()->status);
    }

    private function makeRunningProject(User $student, string $subdomain = 'kel9-demo'): Project
    {
        return Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 9',
            'project_title' => 'Proyek Demo',
            'subdomain' => $subdomain,
            'stack' => ProjectStack::StaticHtml,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo.git',
            'git_branch' => 'main',
            'status' => ProjectStatus::Running,
            'approved_at' => now(),
            'deployed_at' => now(),
        ]);
    }

    public function test_reupload_creates_pending_request_and_site_keeps_running(): void
    {
        Queue::fake();
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $this->actingAs($student)
            ->post(route('projects.update-request', $project), [
                'source_type' => 'git',
                'git_url' => 'https://github.com/example/demo-v2.git',
                'git_branch' => 'main',
                'note' => 'Perbaikan bug login',
            ])
            ->assertRedirect(route('projects.show', $project));

        Queue::assertNothingPushed();
        $this->assertSame(ProjectStatus::Running, $project->fresh()->status);
        $this->assertSame('https://github.com/example/demo.git', $project->fresh()->git_url);
        $this->assertDatabaseHas('project_update_requests', [
            'project_id' => $project->id,
            'status' => 'pending',
            'git_url' => 'https://github.com/example/demo-v2.git',
        ]);
    }

    public function test_only_one_pending_update_request_and_only_the_owner_can_submit(): void
    {
        Queue::fake();
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $payload = [
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo-v2.git',
            'git_branch' => 'main',
        ];

        $this->actingAs($other)->post(route('projects.update-request', $project), $payload)->assertForbidden();
        $this->actingAs($student)->post(route('projects.update-request', $project), $payload)->assertRedirect();
        $this->actingAs($student)->post(route('projects.update-request', $project), $payload)->assertForbidden();

        $this->assertSame(1, $project->updateRequests()->count());
    }

    public function test_admin_approving_update_request_swaps_source_and_queues_redeploy(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $this->actingAs($student)->post(route('projects.update-request', $project), [
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo-v2.git',
            'git_branch' => 'release',
        ]);
        $updateRequest = $project->updateRequests()->firstOrFail();

        $this->actingAs($student)
            ->post(route('admin.projects.update-request.approve', [$project, $updateRequest]))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.projects.update-request.approve', [$project, $updateRequest]))
            ->assertRedirect(route('admin.projects.show', $project));

        Queue::assertPushed(RedeployProjectJob::class);

        $project->refresh();
        $this->assertSame(ProjectStatus::Queued, $project->status);
        $this->assertSame('https://github.com/example/demo-v2.git', $project->git_url);
        $this->assertSame('release', $project->git_branch);
        $this->assertSame('approved', $updateRequest->fresh()->status);
    }

    public function test_admin_rejecting_update_request_keeps_site_running_and_stores_reason(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);

        $this->actingAs($student)->post(route('projects.update-request', $project), [
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/demo-v2.git',
        ]);
        $updateRequest = $project->updateRequests()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.projects.update-request.reject', [$project, $updateRequest]), [
                'rejection_reason' => 'File .env ikut terunggah.',
            ])
            ->assertRedirect(route('admin.projects.show', $project));

        Queue::assertNothingPushed();
        $this->assertSame(ProjectStatus::Running, $project->fresh()->status);
        $this->assertSame('rejected', $updateRequest->fresh()->status);
        $this->assertSame('File .env ikut terunggah.', $updateRequest->fresh()->rejection_reason);
    }

    public function test_student_view_hides_server_logs_and_database_credentials(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $project = $this->makeRunningProject($student);
        $project->update([
            'needs_database' => true,
            'db_name' => 'pbl_rahasia_db',
            'db_username' => 'pbl_rahasia_user',
            'db_password' => 'SuperSecret123',
            'last_error' => 'SQLSTATE rahasia di /www/wwwroot/internal',
        ]);
        $project->recordLog('provision', 'error', 'Provisioning gagal: /www/wwwroot/internal', null, null);

        $response = $this->actingAs($student)->get(route('projects.show', $project));

        $response->assertOk()
            ->assertDontSee('pbl_rahasia_db')
            ->assertDontSee('SuperSecret123')
            ->assertDontSee('/www/wwwroot/internal')
            ->assertDontSee('phpMyAdmin')
            ->assertSee('Wajib persetujuan admin');

        $this->actingAs($student)
            ->post('/projects/'.$project->id.'/fetch-logs')
            ->assertStatus(404);
    }

    public function test_apply_form_shows_reupload_approval_note(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('projects.create'))
            ->assertOk()
            ->assertSee('wajib mendapat persetujuan admin', false);
    }

    public function test_student_requesting_service_change_requires_admin_reapproval(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $project = Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 5',
            'project_title' => 'Portal Berita',
            'subdomain' => 'kel5-berita',
            'stack' => ProjectStack::StaticHtml,
            'needs_database' => false,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/berita.git',
            'status' => ProjectStatus::Running,
            'approved_at' => now(),
            'deployed_at' => now(),
        ]);

        $this->actingAs($student)
            ->post(route('projects.service-change', $project), [
                'subdomain' => 'kel5-portal',
                'stack' => ProjectStack::Laravel->value,
                'needs_database' => '1',
            ])
            ->assertRedirect(route('projects.show', $project));

        $project->refresh();
        $this->assertSame(ProjectStatus::PendingApproval, $project->status);
        $this->assertSame('kel5-portal', $project->subdomain);
        $this->assertTrue($project->needs_database);
    }
}
