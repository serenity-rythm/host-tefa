@extends('layouts.app')

@section('title', 'Atur Password Baru - TEFA JOSS')

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-200 rounded-2xl shadow-md p-5 sm:p-7 sm:mt-4 border-t-4 border-t-[#fe9a05]">
    <div class="flex items-center gap-3 mb-5">
        <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-10 w-10 object-contain shrink-0">
        <div>
            <h1 class="font-heading text-xl font-bold text-[#142559]">Atur Password Baru</h1>
            <p class="text-xs text-slate-600">Minimal 8 karakter.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="rp-email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" id="rp-email" name="email" autocomplete="username" inputmode="email" autocapitalize="none" value="{{ old('email', $email) }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <div>
            <label for="rp-pass" class="block text-sm font-medium text-slate-700 mb-1">Password Baru</label>
            <input type="password" id="rp-pass" name="password" autocomplete="new-password" required autofocus
                class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <div>
            <label for="rp-pass2" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password</label>
            <input type="password" id="rp-pass2" name="password_confirmation" autocomplete="new-password" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition">
            Simpan Password
        </button>
    </form>
</div>
@endsection
