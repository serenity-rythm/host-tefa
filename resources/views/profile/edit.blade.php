@extends('layouts.app')

@section('title', 'Profil Saya - TEFA JOSS PBL Hosting')

@php
    $initials = collect(preg_split('/\s+/', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

@section('content')
<div class="mb-6 rounded-2xl bg-gradient-to-r from-[#142559] to-[#223e95] p-5 sm:p-6 text-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-l-4 border-[#fe9a05]">
    <div class="flex items-center gap-4 min-w-0">
        <div class="h-14 w-14 rounded-2xl bg-[#fe9a05] text-slate-950 font-heading font-extrabold text-lg flex items-center justify-center shrink-0 shadow" aria-hidden="true">
            {{ $initials ?: 'TJ' }}
        </div>
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="font-heading text-xl sm:text-2xl font-bold break-words">{{ $user->name }}</h1>
                <span class="px-2.5 py-0.5 text-[11px] rounded-full font-heading font-bold uppercase tracking-wide {{ $user->isAdmin() ? 'bg-[#fe9a05] text-slate-950' : 'bg-white/15 text-sky-100' }}">
                    {{ $user->isAdmin() ? 'Admin' : 'Mahasiswa' }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-sky-100 break-all mt-0.5">
                {{ $user->email }}
                @if($user->nim_or_nidn)
                    &bull; NIM: <span class="font-mono">{{ $user->nim_or_nidn }}</span>
                @endif
                @if($user->phone)
                    &bull; <span class="font-mono">{{ $user->phone }}</span>
                @endif
            </p>
        </div>
    </div>

    <a href="{{ $user->isAdmin() ? route('admin.projects.index') : route('projects.index') }}"
        class="inline-flex items-center justify-center min-h-[44px] rounded-xl bg-white/15 border border-white/25 px-4 py-2.5 text-sm font-heading font-semibold text-white hover:bg-white/25 transition shrink-0">
        &larr; {{ $user->isAdmin() ? 'Ke Panel Admin' : 'Ke Proyek Saya' }}
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6 min-w-0">
        {{-- Informasi Profil --}}
        <section class="bg-white border border-slate-200 border-t-4 border-t-[#223e95] rounded-2xl shadow-sm p-4 sm:p-6" aria-labelledby="heading-profile-info">
            <div class="mb-4">
                <h2 id="heading-profile-info" class="font-heading text-base font-bold text-[#142559]">Informasi Profil</h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Perbarui nama, email, identitas akademik, dan kelompok default akun Anda.</p>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="profile-name" class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                    <input type="text" id="profile-name" name="name" autocomplete="name" value="{{ old('name', $user->name) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                    @error('name')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile-email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" id="profile-email" name="email" autocomplete="email" inputmode="email" autocapitalize="none" value="{{ old('email', $user->email) }}" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="profile-nim" class="block text-sm font-medium text-slate-700 mb-1">
                            NIM (Opsional)
                        </label>
                        <input type="text" id="profile-nim" name="nim_or_nidn" autocomplete="off" inputmode="numeric" value="{{ old('nim_or_nidn', $user->nim_or_nidn) }}"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                        @error('nim_or_nidn')
                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="profile-phone" class="block text-sm font-medium text-slate-700 mb-1">
                            No. Telepon (Opsional)
                        </label>
                        <input type="tel" id="profile-phone" name="phone" autocomplete="tel" inputmode="tel" value="{{ old('phone', $user->phone) }}" placeholder="Contoh: 081234567890"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                        @error('phone')
                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="profile-group" class="block text-sm font-medium text-slate-700 mb-1">Kelompok Default (Opsional)</label>
                    <input type="text" id="profile-group" name="group_default" autocomplete="off" value="{{ old('group_default', $user->group_default) }}" placeholder="Contoh: Kelompok 1 - TRKJ"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                    <p class="mt-1 text-xs text-slate-600">Otomatis terisi saat membuat pengajuan hosting baru.</p>
                    @error('group_default')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[#223e95] px-5 py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </section>

        {{-- Ubah Password --}}
        <section class="bg-white border border-slate-200 border-t-4 border-t-[#fe9a05] rounded-2xl shadow-sm p-4 sm:p-6" aria-labelledby="heading-password">
            <div class="mb-4">
                <h2 id="heading-password" class="font-heading text-base font-bold text-[#142559]">Ubah Password</h2>
                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">Gunakan password minimal 8 karakter untuk menjaga keamanan akun.</p>
            </div>

            <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current-password" class="block text-sm font-medium text-slate-700 mb-1">Password Saat Ini</label>
                    <input type="password" id="current-password" name="current_password" autocomplete="current-password" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                    @error('current_password')
                        <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="new-password" class="block text-sm font-medium text-slate-700 mb-1">Password Baru</label>
                        <input type="password" id="new-password" name="password" autocomplete="new-password" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                        @error('password')
                            <p class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new-password-confirm" class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password Baru</label>
                        <input type="password" id="new-password-confirm" name="password_confirmation" autocomplete="new-password" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[#fe9a05] px-5 py-2.5 text-sm font-heading font-bold text-slate-950 hover:bg-amber-400 transition">
                        Perbarui Password
                    </button>
                </div>
            </form>
        </section>
    </div>

    {{-- Ringkasan Akun --}}
    <div class="space-y-6 min-w-0">
        <aside class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 sm:p-6" aria-labelledby="heading-summary">
            <h2 id="heading-summary" class="font-heading text-base font-bold text-[#142559] mb-4">Ringkasan Akun</h2>

            <dl class="space-y-3 text-sm">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-600">Peran</dt>
                    <dd class="font-semibold text-slate-900 uppercase text-xs px-2 py-0.5 rounded bg-slate-100">
                        {{ $user->isAdmin() ? 'Admin' : 'Mahasiswa' }}
                    </dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-600 shrink-0">NIM</dt>
                    <dd class="font-mono text-slate-900 text-right break-all">{{ $user->nim_or_nidn ?: '—' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-600 shrink-0">No. Telepon</dt>
                    <dd class="font-mono text-slate-900 text-right break-all">{{ $user->phone ?: '—' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5">
                    <dt class="text-slate-600 shrink-0">Kelompok Default</dt>
                    <dd class="font-medium text-slate-900 text-right break-words">{{ $user->group_default ?: '—' }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="text-slate-600 shrink-0">Terdaftar</dt>
                    <dd class="text-slate-900 text-right">{{ $user->created_at?->format('d M Y') ?? '—' }}</dd>
                </div>
            </dl>

            <div class="mt-5 pt-4 border-t border-slate-200">
                <h3 class="font-heading text-xs font-bold uppercase tracking-wider text-slate-600 mb-3">Aktivitas Hosting Saya</h3>
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-2.5">
                        <div class="font-heading text-lg font-bold text-[#142559]">{{ $projectStats['total'] }}</div>
                        <div class="text-[11px] text-slate-600">Total</div>
                    </div>
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-2.5">
                        <div class="font-heading text-lg font-bold text-emerald-800">{{ $projectStats['running'] }}</div>
                        <div class="text-[11px] text-emerald-800">Aktif</div>
                    </div>
                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-2.5">
                        <div class="font-heading text-lg font-bold text-amber-800">{{ $projectStats['pending'] }}</div>
                        <div class="text-[11px] text-amber-800">Menunggu</div>
                    </div>
                </div>

                <a href="{{ route('projects.index') }}" class="mt-4 w-full inline-flex items-center justify-center min-h-[44px] rounded-lg border border-[#223e95]/30 text-[#223e95] text-sm font-semibold hover:bg-[#223e95]/5 transition">
                    Lihat Daftar Proyek
                </a>
            </div>
        </aside>
    </div>
</div>
@endsection
