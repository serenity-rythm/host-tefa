<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RegistrationOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function register(string $email, string $name = 'Budi'): string
    {
        Notification::fake();
        $this->post(route('register'), [
            'name' => $name, 'email' => $email,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('register.verify'));

        $code = null;
        Notification::assertSentTo(User::where('email', $email)->first(), RegistrationOtpNotification::class,
            function ($n) use (&$code) { $code = $n->code; return true; });

        return $code;
    }

    public function test_mhs_email_becomes_mahasiswa_and_other_email_becomes_user(): void
    {
        $this->register('budi@mhs.politala.ac.id');
        $this->register('sari@gmail.com', 'Sari');

        $this->assertSame('student', User::where('email', 'budi@mhs.politala.ac.id')->value('role'));
        $this->assertSame('user', User::where('email', 'sari@gmail.com')->value('role'));
        $this->assertSame('student', User::roleForEmail('x@kelas.mhs.politala.ac.id'));
        $this->assertSame('user', User::roleForEmail('x@politala.ac.id'));
        $this->assertSame('user', User::roleForEmail('x@evilmhs.politala.ac.id.example.com'));
    }

    public function test_correct_code_verifies_and_logs_in(): void
    {
        $code = $this->register('budi@mhs.politala.ac.id');
        $user = User::where('email', 'budi@mhs.politala.ac.id')->first();
        $this->assertFalse($user->isVerified());

        $this->post(route('register.verify.submit'), ['code' => $code])->assertRedirect(route('projects.index'));

        $this->assertTrue($user->fresh()->isVerified());
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->fresh()->otp_code);
    }

    public function test_wrong_code_is_rejected_and_locks_after_max_attempts(): void
    {
        $code = $this->register('budi@mhs.politala.ac.id');
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register.verify.submit'), ['code' => $wrong])->assertSessionHasErrors('code');
        }
        // Kode benar pun ditolak setelah terkunci.
        $this->post(route('register.verify.submit'), ['code' => $code])->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertFalse(User::where('email', 'budi@mhs.politala.ac.id')->first()->isVerified());
    }

    public function test_expired_code_is_rejected(): void
    {
        $code = $this->register('budi@mhs.politala.ac.id');
        $this->travel(11)->minutes();

        $this->post(route('register.verify.submit'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_resend_respects_cooldown(): void
    {
        $this->register('budi@mhs.politala.ac.id');

        $this->post(route('register.resend'))->assertSessionHas('error');

        $this->travel(61)->seconds();
        Notification::fake();
        $this->post(route('register.resend'))->assertSessionHas('success');
        Notification::assertSentTo(User::where('email', 'budi@mhs.politala.ac.id')->first(), RegistrationOtpNotification::class);
    }

    public function test_unverified_account_cannot_login_and_is_sent_to_verification(): void
    {
        $this->register('budi@mhs.politala.ac.id');
        $this->travel(61)->seconds();
        Notification::fake();

        $this->post(route('login'), ['email' => 'budi@mhs.politala.ac.id', 'password' => 'rahasia123'])
            ->assertRedirect(route('register.verify'));

        $this->assertGuest();
        Notification::assertSentTo(User::where('email', 'budi@mhs.politala.ac.id')->first(), RegistrationOtpNotification::class);
    }

    public function test_verified_email_cannot_be_registered_again(): void
    {
        User::factory()->create(['email' => 'ada@mhs.politala.ac.id']);

        $this->post(route('register'), [
            'name' => 'Lain', 'email' => 'ada@mhs.politala.ac.id',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
    }

    public function test_unverified_email_can_be_reclaimed(): void
    {
        $this->register('budi@mhs.politala.ac.id', 'Pertama');
        $this->register('budi@mhs.politala.ac.id', 'Kedua');

        $this->assertSame(1, User::where('email', 'budi@mhs.politala.ac.id')->count());
        $this->assertSame('Kedua', User::where('email', 'budi@mhs.politala.ac.id')->value('name'));
    }

    public function test_verify_page_shows_the_pending_email(): void
    {
        $this->register('budi@mhs.politala.ac.id');

        $this->get(route('register.verify'))->assertOk()->assertSee('budi@mhs.politala.ac.id')->assertSee('Kode OTP');
    }

    public function test_verify_page_without_session_redirects_to_register(): void
    {
        $this->get(route('register.verify'))->assertRedirect(route('register'));
    }

    public function test_user_role_cannot_submit_hosting_but_mahasiswa_can_open_form(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $mhs = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)->get(route('projects.index'))->assertOk()->assertSee('hanya untuk mahasiswa');
        $this->actingAs($user)->get(route('projects.create'))->assertRedirect(route('projects.index'));
        $this->actingAs($user)->post(route('projects.store'), [])->assertForbidden();
        $this->actingAs($mhs)->get(route('projects.create'))->assertOk();
    }

    public function test_admin_can_change_roles_but_not_own_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->put(route('admin.users.role', $target), ['role' => 'student'])->assertSessionHas('success');
        $this->assertSame('student', $target->fresh()->role);

        $this->actingAs($admin)->put(route('admin.users.role', $admin), ['role' => 'user'])->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($admin)->put(route('admin.users.role', $target), ['role' => 'superuser'])->assertSessionHasErrors('role');
        $this->assertSame('student', $target->fresh()->role);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Simpan');
    }

    public function test_non_admin_cannot_change_roles(): void
    {
        $student = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'user']);

        $this->actingAs($student)->put(route('admin.users.role', $other), ['role' => 'admin'])->assertForbidden();
        $this->assertSame('user', $other->fresh()->role);
    }
}
