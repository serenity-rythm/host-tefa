<?php

namespace Tests\Feature;

use App\Mail\RegistrationOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('hosting.public_registration', true);
        foreach (['registration-start', 'registration-otp-verify', 'registration-otp-resend'] as $prefix) {
            RateLimiter::clear($prefix.sha1('localhost|127.0.0.1'));
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Andi Saputra',
            'email' => 'andi@mhs.politala.ac.id',
            'nim_or_nidn' => '230101001',
            'group_default' => 'Kelompok 1 - TRKJ',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $overrides);
    }

    private function startRegistration(array $overrides = []): string
    {
        Mail::fake();

        $this->post(route('register'), $this->payload($overrides))
            ->assertRedirect(route('register.verify'));

        $code = null;
        Mail::assertSent(RegistrationOtpMail::class, function (RegistrationOtpMail $mail) use (&$code) {
            $code = $mail->code;
            $this->assertStringContainsString($code, $mail->render());

            return true;
        });

        $this->assertIsString($code);

        return $code;
    }

    public function test_login_page_offers_sign_up_and_register_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Belum punya akun?')
            ->assertSee(route('register'), false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar Akun')
            ->assertSee('@mhs.politala.ac.id')
            ->assertSee('Kode OTP akan dikirim');
    }

    public function test_student_is_created_and_logged_in_only_after_email_otp_verification(): void
    {
        $code = $this->startRegistration(['email' => '  Andi@Mhs.Politala.Ac.Id ']);

        $this->assertDatabaseMissing('users', ['email' => 'andi@mhs.politala.ac.id']);
        $this->assertGuest();

        $this->post(route('register.verify.store'), ['code' => $code])
            ->assertRedirect(route('projects.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'andi@mhs.politala.ac.id')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertSame('230101001', $user->nim_or_nidn);
        $this->assertSame('Kelompok 1 - TRKJ', $user->group_default);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_can_never_create_an_admin(): void
    {
        $code = $this->startRegistration(['role' => 'admin']);
        $this->post(route('register.verify.store'), ['code' => $code])->assertRedirect(route('projects.index'));

        $this->assertSame('student', User::where('email', 'andi@mhs.politala.ac.id')->firstOrFail()->role);
    }

    public function test_registration_accepts_only_the_exact_mhs_email_domain(): void
    {
        Mail::fake();

        foreach (['andi@gmail.com', 'andi@student.politala.ac.id', 'andi@dept.mhs.politala.ac.id'] as $email) {
            $this->from(route('register'))
                ->post(route('register'), $this->payload(['email' => $email]))
                ->assertRedirect(route('register'))
                ->assertSessionHasErrors('email');
        }

        Mail::assertNothingSent();
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_wrong_otp_does_not_create_an_account_and_exhausts_attempts(): void
    {
        $code = $this->startRegistration();
        $wrongCode = $code === '000000' ? '000001' : '000000';

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->post(route('register.verify.store'), ['code' => $wrongCode])
                ->assertSessionHasErrors('code');
        }

        $this->post(route('register.verify.store'), ['code' => $wrongCode])
            ->assertRedirect(route('register'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_expired_otp_cannot_complete_registration(): void
    {
        $code = $this->startRegistration();
        $this->travel(11)->minutes();

        $this->post(route('register.verify.store'), ['code' => $code])
            ->assertRedirect(route('register'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_registration_otp_can_be_resent_after_sixty_seconds(): void
    {
        $oldCode = $this->startRegistration();
        $this->get(route('register.verify'))->assertOk();

        $this->from(route('register.verify'))->post(route('register.verify.resend'))
            ->assertSessionHasErrors('code');

        $this->travel(61)->seconds();
        $this->from(route('register.verify'))->post(route('register.verify.resend'))
            ->assertRedirect(route('register.verify'))
            ->assertSessionHas('success');

        Mail::assertSent(RegistrationOtpMail::class, 2);

        $codes = Mail::sent(RegistrationOtpMail::class)->pluck('code');
        $this->post(route('register.verify.store'), ['code' => $oldCode])
            ->assertSessionHasErrors('code');
        $this->post(route('register.verify.store'), ['code' => $codes->last()])
            ->assertRedirect(route('projects.index'));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'andi@mhs.politala.ac.id']);

        $this->post(route('register'), $this->payload(['email' => 'ANDI@MHS.POLITALA.AC.ID']))
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
        $this->assertSame(1, User::where('email', 'andi@mhs.politala.ac.id')->count());
    }

    public function test_password_must_be_confirmed_and_long_enough(): void
    {
        $this->post(route('register'), $this->payload(['password_confirmation' => 'beda12345']))
            ->assertSessionHasErrors('password');

        $this->post(route('register'), $this->payload(['password' => 'pendek', 'password_confirmation' => 'pendek']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_name_nim_group_and_password_are_required(): void
    {
        foreach (['name', 'nim_or_nidn', 'group_default', 'password'] as $field) {
            $this->post(route('register'), $this->payload([$field => '']))
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_logged_in_users_cannot_open_register_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'student']))
            ->get(route('register'))
            ->assertRedirect();
    }

    public function test_register_route_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register'), [])->assertSessionHasErrors('name');
        }

        $this->post(route('register'), [])->assertStatus(429);
    }

    public function test_switching_registration_off_hides_the_option_and_returns_404(): void
    {
        $this->travel(61)->seconds();
        config()->set('hosting.public_registration', false);

        $this->get(route('register'))->assertNotFound();
        $this->post(route('register'), $this->payload())->assertNotFound();
        $this->get(route('register.verify'))->assertNotFound();
        $this->post(route('register.verify.store'), [])->assertNotFound();
        $this->post(route('register.verify.resend'))->assertNotFound();
        $this->assertDatabaseCount('users', 0);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Daftar Akun Mahasiswa')
            ->assertSee('Hubungi admin');
    }

    public function test_newly_registered_student_can_use_the_panel_but_not_admin_area(): void
    {
        $code = $this->startRegistration();
        $this->post(route('register.verify.store'), ['code' => $code]);

        $this->get(route('projects.index'))->assertOk();
        $this->get(route('projects.create'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
    }
}
