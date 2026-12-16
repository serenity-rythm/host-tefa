@extends('layouts.app')

@section('title', 'Tambah Pengguna - TEFA JOSS')

@section('content')
@php $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-2 focus:ring-[#223e95]/20 focus:outline-none'; @endphp
<div class="mb-4"><a href="{{ route('admin.users.index') }}" class="text-sm text-[#223e95] hover:underline">&larr; Kembali ke daftar pengguna</a></div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <form method="POST" action="{{ route('admin.users.store') }}" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 space-y-4">
        @csrf
        <h1 class="font-heading text-lg font-bold text-[#142559]">Tambah Satu Pengguna</h1>
        <div><label for="u-name" class="block text-sm font-medium mb-1">Nama Lengkap</label>
            <input id="u-name" name="name" value="{{ old('name') }}" required class="{{ $input }}"></div>
        <div><label for="u-email" class="block text-sm font-medium mb-1">Email @if($campusDomains)(kampus: {{ '@'.implode(', @', $campusDomains) }})@endif</label>
            <input id="u-email" type="email" name="email" value="{{ old('email') }}" required autocapitalize="none" class="{{ $input }}"></div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label for="u-nim" class="block text-sm font-medium mb-1">NIM (opsional)</label>
                <input id="u-nim" name="nim_or_nidn" value="{{ old('nim_or_nidn') }}" class="{{ $input }}"></div>
            <div><label for="u-group" class="block text-sm font-medium mb-1">Kelompok (opsional)</label>
                <input id="u-group" name="group_default" value="{{ old('group_default') }}" class="{{ $input }}"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label for="u-role" class="block text-sm font-medium mb-1">Peran</label>
                <select id="u-role" name="role" class="{{ $input }} bg-white">
                    <option value="student" @selected(old('role', 'student') === 'student')>Mahasiswa</option>
                    <option value="user" @selected(old('role') === 'user')>User</option>
                    <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                </select></div>
            <div><label for="u-pass" class="block text-sm font-medium mb-1">Password awal (kosong = acak)</label>
                <input id="u-pass" type="text" name="password" autocomplete="off" class="{{ $input }}"></div>
        </div>
        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559]">Buat Akun</button>
    </form>

    <form method="POST" action="{{ route('admin.users.import') }}" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 space-y-4">
        @csrf
        <h2 class="font-heading text-lg font-bold text-[#142559]">Tambah Banyak Mahasiswa</h2>
        <p class="text-xs text-slate-600">Satu baris per mahasiswa: <code>Nama; email kampus; NIM; Kelompok</code> (NIM dan Kelompok opsional; pemisah <code>;</code> <code>,</code> atau tab). Maksimal {{ $maxImport }} baris. Password acak dibuat otomatis.</p>
        <textarea name="bulk_text" rows="10" required class="{{ $input }} font-mono" placeholder="Andi Saputra; andi@student.politala.ac.id; 230101001; Kelompok 1">{{ old('bulk_text') }}</textarea>
        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#fe9a05] py-2.5 text-sm font-heading font-bold text-slate-950 hover:bg-amber-400">Impor Mahasiswa</button>
    </form>
</div>
@endsection
