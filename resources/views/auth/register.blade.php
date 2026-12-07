@extends('layouts.app')

@section('title', 'Daftar Akun Mahasiswa - TEFA JOSS')

@section('content')
<div class="max-w-md mx-auto bg-white border border-slate-200 rounded-2xl shadow-md p-5 sm:p-7 sm:mt-4 border-t-4 border-t-[#fe9a05]">
    <div class="flex items-center gap-3 mb-5">
        <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-10 w-10 object-contain shrink-0">
        <div>
            <h1 class="font-heading text-xl font-bold text-[#142559]">Registrasi Mahasiswa</h1>
            <p class="text-xs text-slate-600">Buat akun untuk mengajukan subdomain hosting PBL TEFA JOSS.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <div>
            <label for="reg-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
            <input type="text" id="reg-name" name="name" autocomplete="name" value="{{ old('name') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <div>
            <label for="reg-email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" id="reg-email" name="email" autocomplete="email" inputmode="email" autocapitalize="none" value="{{ old('email') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="reg-nim" class="block text-sm font-medium text-slate-700 mb-1">NIM (Opsional)</label>
                <input type="text" id="reg-nim" name="nim_or_nidn" autocomplete="off" inputmode="numeric" value="{{ old('nim_or_nidn') }}"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
            </div>
            <div>
                <label for="reg-group" class="block text-sm font-medium text-slate-700 mb-1">Kelompok Default</label>
                <input type="text" id="reg-group" name="group_default" autocomplete="off" value="{{ old('group_default') }}" placeholder="Kelompok 1 - TRKJ"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
            </div>
        </div>

        <div>
            <label for="reg-pass" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input type="password" id="reg-pass" name="password" autocomplete="new-password" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <div>
            <label for="reg-pass2" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password</label>
            <input type="password" id="reg-pass2" name="password_confirmation" autocomplete="new-password" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
        </div>

        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition">
            Buat Akun Mahasiswa
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="text-[#b9440a] font-semibold hover:underline">Masuk di sini</a>
    </p>
</div>
@endsection
