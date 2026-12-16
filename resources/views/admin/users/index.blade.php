@extends('layouts.app')

@section('title', 'Pengguna - TEFA JOSS PBL Hosting')

@section('content')
<x-page-header title="Pengguna" :subtitle="'Hanya admin yang dapat membuat akun mahasiswa. Email mahasiswa wajib email kampus'.($campusDomains ? ' (@'.implode(', @', $campusDomains).')' : '').'.'">
    <x-slot:actions>
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center justify-center min-h-[44px] rounded-xl bg-[#142559] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#223e95] transition">+ Tambah Pengguna</a>
    </x-slot:actions>
</x-page-header>

@include('admin._flash-details')

<form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-col sm:flex-row sm:items-end gap-3">
    <div class="flex-1 sm:max-w-sm">
        <label for="q" class="block text-xs font-medium text-slate-700 mb-1">Cari</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Nama, email, NIM, kelompok"
            class="w-full min-h-[44px] rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-[#223e95]">
    </div>
    <div class="sm:w-44">
        <label for="role" class="block text-xs font-medium text-slate-700 mb-1">Peran</label>
        <select id="role" name="role" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua</option>
            <option value="student" @selected($role === 'student')>Mahasiswa</option>
            <option value="user" @selected($role === 'user')>User</option>
            <option value="admin" @selected($role === 'admin')>Admin</option>
        </select>
    </div>
    <button type="submit" class="min-h-[44px] rounded-xl bg-[#142559] px-5 py-2 text-sm font-semibold text-white hover:bg-[#223e95]">Cari</button>
    @if($q !== '' || $role)
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center min-h-[44px] text-sm font-medium text-[#223e95] hover:underline">Hapus filter</a>
    @endif
</form>

<form id="bulk-form" method="POST" action="{{ route('admin.users.bulk') }}" class="mb-3 flex flex-wrap items-center gap-2 bg-sky-50 border border-sky-100 rounded-xl p-3">
    @csrf
    <span class="text-xs font-medium text-slate-700">Aksi untuk yang dipilih:</span>
    <button type="submit" name="action" value="send_reset" class="min-h-[44px] rounded-lg border border-[#223e95] px-3 py-2 text-xs font-heading font-bold text-[#223e95] hover:bg-[#223e95] hover:text-white">Kirim tautan reset password</button>
    <button type="submit" name="action" value="delete" onclick="return confirm('Hapus akun yang dipilih? Tindakan ini tidak dapat dibatalkan.')" class="min-h-[44px] rounded-lg border border-rose-600 px-3 py-2 text-xs font-heading font-bold text-rose-700 hover:bg-rose-600 hover:text-white">Hapus</button>
</form>

<div class="bg-white border border-slate-200 rounded-2xl overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-white text-slate-500 text-left border-b border-slate-200">
            <tr>
                <th class="px-4 py-3 w-10"><input type="checkbox" id="select-all" aria-label="Pilih semua"></th>
                <th class="px-4 py-3.5 text-xs uppercase tracking-wider font-semibold">Nama</th>
                <th class="px-4 py-3.5 text-xs uppercase tracking-wider font-semibold">Email</th>
                <th class="px-4 py-3.5 text-xs uppercase tracking-wider font-semibold">NIM / Kelompok</th>
                <th class="px-4 py-3.5 text-xs uppercase tracking-wider font-semibold">Peran</th>
                <th class="px-4 py-3.5 text-xs uppercase tracking-wider font-semibold">Tipe Akun</th>
                <th class="px-4 py-3.5 text-xs uppercase tracking-wider font-semibold">Proyek</th>
                <th class="px-4 py-3.5 text-xs uppercase tracking-wider font-semibold">Ganti password</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @forelse($users as $user)
                <tr>
                    <td class="px-4 py-3"><input type="checkbox" form="bulk-form" name="ids[]" value="{{ $user->id }}" class="row-check" aria-label="Pilih {{ $user->name }}"></td>
                    <td class="px-4 py-3 font-medium text-slate-900">{{ $user->name }}</td>
                    <td class="px-4 py-3 text-xs break-all">{{ $user->email }}</td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $user->nim_or_nidn ?: '-' }}<br>{{ $user->group_default ?: '-' }}</td>
                    <td class="px-4 py-3">
                        @if($user->is(auth()->user()))
                            <span class="inline-flex rounded-md px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide bg-[#fe9a05] text-slate-950" title="Peran akun sendiri tidak dapat diubah">{{ $user->roleLabel() }}</span>
                        @else
                            <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex items-center gap-2"
                                onsubmit="return confirm('Ubah peran {{ $user->email }}? Sesi aktifnya akan diakhiri.')">
                                @csrf @method('PUT')
                                <select name="role" aria-label="Peran untuk {{ $user->name }}" class="min-h-[44px] rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs">
                                    @foreach(\App\Models\User::ROLES as $value => $label)
                                        <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="min-h-[44px] rounded-lg border border-[#223e95] px-3 py-1 text-xs font-heading font-bold text-[#223e95] hover:bg-[#223e95] hover:text-white">Simpan</button>
                            </form>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->isMahasiswa() ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-700' }}">
                            {{ $user->accountTypeLabel() }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs">{{ $user->projects_count }}</td>
                    <td class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.users.password', $user) }}" class="flex items-center gap-2"
                            onsubmit="return confirm('Ganti password {{ $user->email }}? Kosongkan isian untuk password acak.')">
                            @csrf @method('PUT')
                            <input type="text" name="password" autocomplete="off" placeholder="Baru / kosong = acak" minlength="8"
                                class="w-40 min-h-[44px] rounded-lg border border-slate-300 px-2 py-1 text-xs" aria-label="Password baru untuk {{ $user->name }}">
                            <button type="submit" class="min-h-[44px] rounded-lg bg-[#223e95] px-3 text-xs font-heading font-bold text-white hover:bg-[#142559]">Ganti</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-4 py-8 text-center text-slate-600">Tidak ada pengguna.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4"><div class="flex justify-end">{{ $users->links('vendor.pagination.tefa') }}</div></div>

<script>
    document.getElementById('select-all')?.addEventListener('change', e =>
        document.querySelectorAll('.row-check').forEach(c => c.checked = e.target.checked));
</script>
@endsection
