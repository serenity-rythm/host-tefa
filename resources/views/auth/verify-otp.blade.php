@extends('layouts.app')

@section('title', 'Verifikasi Email - TEFA JOSS')

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 sm:mt-4">
    <h1 class="font-heading text-xl font-bold text-slate-900">Verifikasi Email</h1>
    <p class="mt-1 text-sm text-slate-600">Masukkan 6 digit kode yang dikirim ke <strong class="break-all">{{ $email }}</strong>. Kode berlaku {{ $ttl }} menit.</p>

    <form method="POST" action="{{ route('register.verify.submit') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="otp-code" class="block text-sm font-medium text-slate-700 mb-1">Kode OTP</label>
            <input type="text" id="otp-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus
                class="w-full rounded-lg border border-slate-300 px-3 py-3 text-center font-mono text-2xl tracking-[0.5em] focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>
        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition">Verifikasi</button>
    </form>

    <form method="POST" action="{{ route('register.resend') }}" class="mt-4 text-center">
        @csrf
        <button type="submit" id="resend-btn" class="min-h-[44px] text-sm font-semibold text-[#223e95] hover:underline disabled:text-slate-500 disabled:no-underline" @disabled($cooldown > 0)>
            <span id="resend-label">Kirim ulang kode</span>
        </button>
    </form>

    <p class="mt-2 text-center text-sm text-slate-600"><a href="{{ route('register') }}" class="text-[#b9440a] font-semibold hover:underline">Salah email? Daftar ulang</a></p>
</div>

@if($cooldown > 0)
<script>
    (function () {
        let left = {{ (int) $cooldown }};
        const btn = document.getElementById('resend-btn');
        const label = document.getElementById('resend-label');
        const tick = () => {
            if (left <= 0) { btn.disabled = false; label.textContent = 'Kirim ulang kode'; return; }
            label.textContent = 'Kirim ulang kode (' + left + ' dtk)';
            left--; setTimeout(tick, 1000);
        };
        tick();
    })();
</script>
@endif
@endsection
