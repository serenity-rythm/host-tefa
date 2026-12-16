<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\Auth\EmailOtp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, EmailOtp $otp): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Akun yang belum verifikasi OTP tidak boleh masuk; arahkan ke halaman verifikasi.
        $pending = User::where('email', strtolower($credentials['email']))->first();
        if ($pending && ! $pending->isVerified() && Hash::check($credentials['password'], $pending->password)) {
            $request->session()->put('otp_email', $pending->email);

            if ($otp->cooldown($pending) === 0) {
                try {
                    $otp->send($pending);
                } catch (Throwable $e) {
                    Log::error('Gagal mengirim OTP saat login: '.$e->getMessage());
                }
            }

            return redirect()->route('register.verify')->with('error', 'Email Anda belum diverifikasi. Masukkan kode OTP yang dikirim ke email.');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau password salah.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return Auth::user()->isAdmin()
            ? redirect()->intended(route('admin.projects.index'))
            : redirect()->intended(route('projects.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
