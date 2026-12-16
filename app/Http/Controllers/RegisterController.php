<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Auth\EmailOtp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    public function show(): View
    {
        return view('auth.register', ['mahasiswaDomains' => (array) config('hosting.mahasiswa_email_domains', [])]);
    }

    public function store(Request $request, EmailOtp $otp): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user?->isVerified()) {
            return back()->withInput($request->only('name', 'email'))
                ->withErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);
        }

        // Akun yang belum terverifikasi belum pernah dipakai, jadi boleh didaftarkan ulang.
        $user ??= new User(['email' => $data['email']]);
        $user->forceFill([
            'name' => $data['name'],
            'password' => $data['password'],
            'role' => User::roleForEmail($data['email']),
            'account_type' => User::accountTypeForEmail($data['email']),
            // TODO: Real verification is required before granting free mahasiswa access.
            'mock_verified_email' => false,
        ])->save();

        return $this->sendCode($request, $user, $otp, 'Kode OTP telah dikirim ke '.$user->email.'.');
    }

    public function showVerify(Request $request, EmailOtp $otp): View|RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register')->with('error', 'Sesi verifikasi tidak ditemukan. Daftar atau masuk kembali.');
        }

        return view('auth.verify-otp', [
            'email' => $user->email,
            'cooldown' => $otp->cooldown($user),
            'ttl' => (int) config('hosting.otp_ttl_minutes', 10),
        ]);
    }

    public function verify(Request $request, EmailOtp $otp): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register')->with('error', 'Sesi verifikasi tidak ditemukan. Daftar atau masuk kembali.');
        }

        $request->merge(['code' => preg_replace('/\D/', '', (string) $request->input('code'))]);
        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Masukkan 6 digit kode OTP.',
            'code.digits' => 'Kode OTP terdiri dari 6 digit angka.',
        ]);

        $result = $otp->verify($user, $request->input('code'));

        if ($result !== EmailOtp::OK) {
            $message = match ($result) {
                EmailOtp::EXPIRED => 'Kode OTP kedaluwarsa. Kirim ulang kode baru.',
                EmailOtp::LOCKED => 'Terlalu banyak salah input. Kirim ulang kode baru.',
                default => 'Kode OTP salah.',
            };

            return back()->withErrors(['code' => $message]);
        }

        $request->session()->forget('otp_email');
        // TODO: Replace mock verification flag with the real email-verification provider before production.
        $user->forceFill(['mock_verified_email' => true])->save();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('projects.index')->with('success', 'Email terverifikasi. Selamat datang, '.$user->name.'!');
    }

    public function resend(Request $request, EmailOtp $otp): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('register')->with('error', 'Sesi verifikasi tidak ditemukan. Daftar atau masuk kembali.');
        }

        if (($wait = $otp->cooldown($user)) > 0) {
            return back()->with('error', "Tunggu {$wait} detik sebelum meminta kode baru.");
        }

        return $this->sendCode($request, $user, $otp, 'Kode OTP baru telah dikirim.');
    }

    private function sendCode(Request $request, User $user, EmailOtp $otp, string $success): RedirectResponse
    {
        $request->session()->put('otp_email', $user->email);

        try {
            $otp->send($user);
        } catch (Throwable $e) {
            Log::error('Gagal mengirim OTP: '.$e->getMessage());

            return redirect()->route('register.verify')
                ->with('error', 'Email OTP gagal dikirim. Coba kirim ulang beberapa saat lagi.');
        }

        return redirect()->route('register.verify')->with('success', $success);
    }

    private function pendingUser(Request $request): ?User
    {
        $email = $request->session()->get('otp_email');
        if (! is_string($email)) {
            return null;
        }

        $user = User::where('email', $email)->first();

        return $user && ! $user->isVerified() ? $user : null;
    }
}
