@extends('layouts.app')

@section('title', 'Masuk - TEFA JOSS PBL Hosting')

@section('content')
<div class="max-w-4xl mx-auto sm:mt-4 bg-white border border-slate-200 rounded-2xl shadow-md overflow-hidden grid grid-cols-1 md:grid-cols-5">
    <div class="md:col-span-2 bg-gradient-to-br from-[#142559] via-[#223e95] to-[#1e40af] text-white p-5 sm:p-8 flex flex-col justify-between relative overflow-hidden">
        <div class="absolute -right-10 -bottom-10 w-44 h-44 rounded-full bg-[#2ea3f2]/15 blur-xl"></div>
        <div>
            <div class="inline-flex items-center gap-2 bg-white/10 border border-white/15 rounded-full px-3 py-1 text-xs font-medium text-sky-100 mb-6">
                <span class="w-2 h-2 rounded-full bg-[#fe9a05]"></span>
                TRKJ POLITALA
            </div>
            <img src="{{ asset('images/tefa-joss-logo-white.png') }}" alt="TEFA JOSS" class="h-9 w-auto mb-4">
            <h2 class="font-heading text-xl font-bold leading-snug mb-2">
                Portal Hosting Proyek PBL
            </h2>
            <p class="text-sm text-sky-100 leading-relaxed">
                Ajukan subdomain, deploy aplikasi Laravel, PHP, Static, Node.js, maupun Python dalam satu platform terintegrasi.
            </p>
        </div>

        <div class="mt-6 md:mt-8 pt-4 border-t border-white/15 text-xs text-sky-100">
            Teaching Factory Jaringan Optimalisasi Sistem dan Solusi
        </div>
    </div>

    <div class="md:col-span-3 p-5 sm:p-8">
        <div class="flex items-center gap-3 mb-6">
            <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-9 w-9 object-contain shrink-0">
            <div>
                <h1 class="font-heading text-xl font-bold text-[#142559]">Masuk ke Akun Anda</h1>
                <p class="text-xs text-slate-600">Masuk sebagai Mahasiswa, User, atau Admin Lab PBL</p>
            </div>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="login-email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" id="login-email" name="email" autocomplete="username" inputmode="email" autocapitalize="none" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
            </div>

            <div>
                <label for="login-password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                <input type="password" id="login-password" name="password" autocomplete="current-password" required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700 min-h-[44px]">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#223e95]">
                Ingat saya
            </label>

            <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition shadow-sm">
                Masuk Sekarang
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            <a href="{{ route('password.request') }}" class="text-[#b9440a] font-semibold hover:underline">Lupa password?</a>
        </p>
        <p class="mt-3 text-center text-xs text-slate-500">
            Belum punya akun? <a href="{{ route('register') }}" class="text-[#b9440a] font-semibold hover:underline">Daftar di sini</a>
        </p>
    </div>
</div>
@endsection
