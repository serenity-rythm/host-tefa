<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('hosting.campus_email_domains', ['politala.ac.id']);
    }

    private function projectPayload(string $sub): array
    {
        return [
            'group_name' => 'Kelompok 1',
            'project_title' => 'Proyek '.$sub,
            'subdomain' => $sub,
            'stack' => ProjectStack::StaticHtml->value,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/'.$sub.'.git',
        ];
    }

    public function test_public_registration_is_gone_and_only_admin_can_create_users(): void
    {
        $this->get('/register')->assertNotFound();

        $student = User::factory()->create(['role' => 'student']);
        $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_admin_creates_student_with_campus_email_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Andi', 'email' => 'andi@gmail.com', 'role' => 'student',
        ])->assertSessionHasErrors('email');

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Andi', 'email' => 'Andi@student.politala.ac.id', 'role' => 'student',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('created_accounts');

        $this->assertDatabaseHas('users', ['email' => 'andi@student.politala.ac.id', 'role' => 'student']);
    }

    public function test_admin_bulk_import_skips_bad_lines(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post(route('admin.users.import'), [
            'bulk_text' => "Budi; budi@politala.ac.id; 2301; Kel 1\nCici; cici@gmail.com\nBudi Dua; budi@politala.ac.id",
        ])->assertSessionHas('import_problems');

        $this->assertDatabaseHas('users', ['email' => 'budi@politala.ac.id']);
        $this->assertDatabaseMissing('users', ['email' => 'cici@gmail.com']);
        $this->assertSame(1, User::where('email', 'budi@politala.ac.id')->count());
    }

    public function test_admin_user_search_and_bulk_delete_protects_admins_and_users_with_projects(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $free = User::factory()->create(['role' => 'student', 'name' => 'Zed Unik']);
        $busy = User::factory()->create(['role' => 'student']);
        Project::create(['user_id' => $busy->id, 'group_name' => 'G', 'project_title' => 'P', 'subdomain' => 'busy-one',
            'stack' => ProjectStack::StaticHtml, 'source_type' => 'git', 'git_url' => 'https://github.com/e/a.git',
            'status' => ProjectStatus::PendingApproval]);

        $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'Zed Unik']))
            ->assertOk()->assertSee('Zed Unik')->assertDontSee($busy->email);

        $this->actingAs($admin)->post(route('admin.users.bulk'), [
            'action' => 'delete', 'ids' => [$free->id, $busy->id, $admin->id],
        ]);

        $this->assertDatabaseMissing('users', ['id' => $free->id]);
        $this->assertDatabaseHas('users', ['id' => $busy->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_password_reset_flow_by_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'mhs@student.politala.ac.id']);

        $this->post(route('password.email'), ['email' => 'mhs@student.politala.ac.id'])->assertSessionHas('success');
        // Email tidak terdaftar tetap mendapat jawaban yang sama.
        $this->post(route('password.email'), ['email' => 'nobody@politala.ac.id'])->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->post(route('password.store'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect(route('login'));

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('passwordbaru1', $user->fresh()->password));
        $this->post(route('password.store'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'lainlagi123', 'password_confirmation' => 'lainlagi123',
        ])->assertSessionHasErrors('email');
    }

    public function test_student_can_only_have_one_request_but_regains_quota_when_admin_deletes(): void
    {
        config()->set('queue.default', 'sync');
        config()->set('hosting.driver', 'mock');
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)->post(route('projects.store'), $this->projectPayload('satu-ok'))->assertSessionHasNoErrors();

        $this->actingAs($student)->post(route('projects.store'), $this->projectPayload('dua-no'))
            ->assertSessionHasErrors('project_limit');
        $this->actingAs($student)->get(route('projects.create'))->assertRedirect(route('projects.index'));
        $this->assertSame(1, Project::count());

        // Admin tidak dibatasi.
        $this->actingAs($admin)->post(route('projects.store'), $this->projectPayload('adm-a'));
        $this->actingAs($admin)->post(route('projects.store'), $this->projectPayload('adm-b'));
        $this->assertSame(2, Project::where('user_id', $admin->id)->count());

        Project::where('user_id', $student->id)->first()->delete();
        $this->actingAs($student)->post(route('projects.store'), $this->projectPayload('tiga-ok'))->assertSessionHasNoErrors();
    }

    public function test_admin_project_search_and_bulk_actions(): void
    {
        Queue::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $a = User::factory()->create(['role' => 'student']);
        $b = User::factory()->create(['role' => 'student']);
        $mk = fn ($u, $sub) => Project::create(['user_id' => $u->id, 'group_name' => 'G', 'project_title' => 'T '.$sub, 'subdomain' => $sub,
            'stack' => ProjectStack::StaticHtml, 'source_type' => 'git', 'git_url' => 'https://github.com/e/a.git',
            'status' => ProjectStatus::PendingApproval]);
        $p1 = $mk($a, 'alpha-site');
        $p2 = $mk($b, 'beta-site');

        $this->actingAs($admin)->get(route('admin.projects.index', ['q' => 'alpha']))
            ->assertOk()->assertSee('alpha-site')->assertDontSee('beta-site');

        $this->actingAs($admin)->post(route('admin.projects.bulk'), ['action' => 'reject', 'ids' => [$p1->id, $p2->id]])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($admin)->post(route('admin.projects.bulk'), [
            'action' => 'reject', 'ids' => [$p1->id, $p2->id], 'rejection_reason' => 'Data belum lengkap.',
        ]);
        $this->assertSame(ProjectStatus::Rejected, $p1->fresh()->status);
        $this->assertSame(ProjectStatus::Rejected, $p2->fresh()->status);

        $this->actingAs($admin)->post(route('admin.projects.bulk'), ['action' => 'approve', 'ids' => [$p1->id, $p2->id]]);
        $this->assertSame(ProjectStatus::Queued, $p1->fresh()->status);
    }

    public function test_admin_can_set_user_password_directly(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($admin)->put(route('admin.users.password', $student), ['password' => 'barupass123'])
            ->assertSessionHas('created_accounts');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('barupass123', $student->fresh()->password));

        $this->actingAs($admin)->put(route('admin.users.password', $student), ['password' => 'short'])
            ->assertSessionHasErrors('password');

        $this->actingAs($student)->put(route('admin.users.password', $admin), ['password' => 'barupass123'])->assertForbidden();
    }
}
