@extends('layouts.app')

@section('title', 'Daftar Akun - TEFA JOSS')

@section('content')
@php $input = 'w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none'; @endphp
<div class="max-w-md mx-auto bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 sm:mt-4">
    <div class="flex items-center gap-3 mb-5">
        <div class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-[#142559] to-[#223e95]" aria-hidden="true">
            <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-7 w-7 object-contain brightness-0 invert">
        </div>
        <div>
            <h1 class="font-heading text-xl font-bold text-slate-900">Daftar Akun</h1>
            <p class="text-xs text-slate-600">Kode OTP akan dikirim ke email Anda untuk verifikasi.</p>
        </div>
    </div>

    @if($mahasiswaDomains)
        <p class="mb-4 rounded-lg bg-sky-50 border border-sky-100 px-3 py-2 text-xs text-slate-700">
            Email <strong>&#64;{{ $mahasiswaDomains[0] }}</strong> otomatis mendapat peran <strong>Mahasiswa</strong> dan dapat mengajukan hosting PBL. Email lain mendapat peran <strong>User</strong>.
        </p>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <div>
            <label for="reg-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
            <input type="text" id="reg-name" name="name" autocomplete="name" value="{{ old('name') }}" required class="{{ $input }}">
        </div>
        <div>
            <label for="reg-email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" id="reg-email" name="email" autocomplete="email" inputmode="email" autocapitalize="none" value="{{ old('email') }}" required class="{{ $input }}">
        </div>
        <div>
            <label for="reg-pass" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input type="password" id="reg-pass" name="password" autocomplete="new-password" minlength="8" required class="{{ $input }}">
            <p class="mt-1 text-xs text-slate-600">Minimal 8 karakter.</p>
        </div>
        <div>
            <label for="reg-pass2" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password</label>
            <input type="password" id="reg-pass2" name="password_confirmation" autocomplete="new-password" required class="{{ $input }}">
        </div>
        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition">
            Daftar dan Kirim Kode OTP
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="text-[#b9440a] font-semibold hover:underline">Masuk di sini</a>
    </p>
</div>
@endsection
