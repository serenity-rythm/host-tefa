<?php

namespace Tests\Feature;

use App\Enums\ProjectStack;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_profile_page(): void
    {
        $this->get(route('profile.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_profile_with_project_stats(): void
    {
        $student = User::factory()->create([
            'name' => 'Siti Aminah',
            'role' => 'student',
            'nim_or_nidn' => '230101099',
            'phone' => '081234567890',
            'group_default' => 'Kelompok 3 - TRKJ',
        ]);

        Project::create([
            'user_id' => $student->id,
            'group_name' => 'Kelompok 3 - TRKJ',
            'project_title' => 'Web Monitoring',
            'subdomain' => 'kel3-mon',
            'stack' => ProjectStack::Laravel,
            'source_type' => 'git',
            'git_url' => 'https://github.com/example/mon.git',
            'status' => ProjectStatus::Running,
        ]);

        $this->actingAs($student)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('230101099')
            ->assertSee('081234567890')
            ->assertSee('Kelompok 3 - TRKJ');
    }

    public function test_admin_profile_displays_nim_label_instead_of_nidn(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'nim_or_nidn' => '198801012015041001',
        ]);

        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('NIM')
            ->assertDontSee('NIDN/NIP')
            ->assertDontSee('NIDN / NIP');
    }

    public function test_user_can_update_profile_information_without_changing_role(): void
    {
        $student = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@pbl.local',
            'role' => 'student',
        ]);

        $this->actingAs($student)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'baru@pbl.local',
                'nim_or_nidn' => '240101012',
                'phone' => '+62 812-3456-7890',
                'group_default' => 'Kelompok 7 - TI',
                'role' => 'admin',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $student->refresh();
        $this->assertSame('Nama Baru', $student->name);
        $this->assertSame('baru@pbl.local', $student->email);
        $this->assertSame('240101012', $student->nim_or_nidn);
        $this->assertSame('+62 812-3456-7890', $student->phone);
        $this->assertSame('Kelompok 7 - TI', $student->group_default);
        $this->assertSame('student', $student->role);
    }

    public function test_email_must_be_unique_when_updating_profile(): void
    {
        User::factory()->create(['email' => 'taken@pbl.local']);
        $user = User::factory()->create(['email' => 'mine@pbl.local']);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'taken@pbl.local',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_user_can_update_password_when_current_password_matches(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('old-password-123'),
        ]);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-456',
                'password_confirmation' => 'new-password-456',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'old-password-123',
                'password' => 'new-password-456',
                'password_confirmation' => 'new-password-456',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password-456', $user->fresh()->password));
    }
}
