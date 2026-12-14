@extends('layouts.app')

@section('title', 'Panel Admin - TEFA JOSS PBL Hosting')

@section('content')
<div class="mb-6 rounded-2xl bg-gradient-to-r from-[#142559] to-[#223e95] p-5 sm:p-6 text-white shadow-sm border-l-4 border-[#fe9a05] flex items-center gap-4">
    <div class="bg-white rounded-xl p-2 shrink-0 shadow">
        <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-10 w-10 object-contain">
    </div>
    <div class="min-w-0">
        <h1 class="font-heading text-xl sm:text-2xl font-bold">Panel Admin TEFA JOSS: Pengajuan Hosting PBL</h1>
        <p class="text-xs sm:text-sm text-sky-100">Verifikasi pengajuan dan upload ulang mahasiswa, pantau provisioning aaPanel VM 2, dan kelola kebersihan server akhir semester.</p>
    </div>
</div>

@if($pendingUpdates > 0)
    <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
        <strong>{{ $pendingUpdates }} pengajuan upload ulang</strong> menunggu keputusan Anda. Proyek terkait ditandai "Upload ulang menunggu" pada daftar di bawah.
    </div>
@endif

@include('admin._flash-details')

<form method="GET" action="{{ route('admin.projects.index') }}" class="mb-4 flex flex-col sm:flex-row sm:items-end gap-3">
    <div class="flex-1 sm:max-w-sm">
        <label for="q" class="block text-xs font-medium text-slate-700 mb-1">Cari</label>
        <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Judul, subdomain, kelompok, mahasiswa"
            class="w-full min-h-[44px] rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-[#223e95] focus:ring-[#223e95]">
    </div>
    <div class="w-full sm:w-72">
        <label for="status-filter" class="block text-xs font-medium text-slate-700 mb-1">Filter status</label>
        <select id="status-filter" name="status" onchange="this.form.submit()"
            class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#223e95] focus:ring-[#223e95]">
            <option value="" @selected(! $statusFilter)>Semua status ({{ $counts->sum() }})</option>
            @foreach($statuses as $statusOption)
                <option value="{{ $statusOption->value }}" @selected($statusFilter === $statusOption->value)>
                    {{ $statusOption->label() }} ({{ $counts[$statusOption->value] ?? 0 }})
                </option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="min-h-[44px] rounded-lg bg-[#223e95] px-4 py-2 text-sm font-heading font-semibold text-white">Cari</button>
    @if($statusFilter || $q !== '')
        <a href="{{ route('admin.projects.index') }}" class="inline-flex items-center min-h-[44px] text-sm font-medium text-[#223e95] hover:underline">Hapus filter</a>
    @endif
</form>

<form id="bulk-form" method="POST" action="{{ route('admin.projects.bulk') }}" class="mb-4 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 bg-white border border-slate-200 rounded-xl p-3">
    @csrf
    <label class="flex items-center gap-2 text-xs font-medium text-slate-700 min-h-[44px]"><input type="checkbox" id="select-all"> Pilih semua di halaman ini</label>
    <input type="text" name="rejection_reason" placeholder="Alasan (wajib untuk Tolak)" maxlength="1000"
        class="flex-1 min-w-[12rem] min-h-[44px] rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <button type="submit" name="action" value="approve" onclick="return confirm('Setujui semua proyek terpilih?')" class="min-h-[44px] rounded-lg bg-emerald-600 px-3 py-2 text-xs font-heading font-bold text-white hover:bg-emerald-700">Setujui</button>
    <button type="submit" name="action" value="reject" class="min-h-[44px] rounded-lg border border-amber-600 px-3 py-2 text-xs font-heading font-bold text-amber-800 hover:bg-amber-600 hover:text-white">Tolak</button>
    <button type="submit" name="action" value="delete" onclick="return confirm('Hapus proyek terpilih beserta situs, folder, dan databasenya?')" class="min-h-[44px] rounded-lg border border-rose-600 px-3 py-2 text-xs font-heading font-bold text-rose-700 hover:bg-rose-600 hover:text-white">Hapus</button>
</form>

{{-- HP: kartu --}}
<ul class="md:hidden space-y-3" aria-label="Daftar proyek">
    @forelse($projects as $project)
        <li class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4">
            <div class="flex items-start justify-between gap-3">
                <input type="checkbox" form="bulk-form" name="ids[]" value="{{ $project->id }}" class="row-check mt-1" aria-label="Pilih {{ $project->project_title }}">
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-slate-900 break-words">{{ $project->project_title }}</div>
                    <div class="text-xs font-mono text-[#223e95] break-all">{{ $project->fullDomain() }}</div>
                </div>
                <span class="shrink-0 inline-block px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $project->status->badgeClasses() }}">
                    {{ $project->status->label() }}
                </span>
            </div>
            <div class="mt-2 text-xs text-slate-600 break-words">{{ $project->group_name }} &bull; {{ $project->user->name }}</div>
            <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                <span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $project->stack->label() }}</span>
                @if($project->needs_database)
                    <span class="px-2 py-0.5 rounded bg-sky-50 text-[#223e95] border border-sky-200">MySQL</span>
                @endif
                @if($project->pendingUpdateRequest)
                    <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-medium border border-amber-200">Upload ulang menunggu</span>
                @endif
            </div>
            <a href="{{ route('admin.projects.show', $project) }}"
                class="mt-4 flex items-center justify-center min-h-[44px] rounded-lg bg-[#223e95]/10 text-[#223e95] text-sm font-heading font-bold hover:bg-[#223e95] hover:text-white transition">
                Periksa / Kelola
            </a>
        </li>
    @empty
        <li class="bg-white border border-slate-200 rounded-2xl p-6 text-center text-sm text-slate-600">Tidak ada proyek pada filter ini.</li>
    @endforelse
</ul>

{{-- Tablet & desktop: tabel --}}
<div class="hidden md:block bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-slate-600 text-left">
                <tr>
                    <th scope="col" class="px-4 py-3.5 w-10"><span class="sr-only">Pilih</span></th>
                    <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Kelompok &amp; Mahasiswa</th>
                    <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Proyek &amp; Subdomain</th>
                    <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Stack / DB</th>
                    <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($projects as $project)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="px-4 py-3.5"><input type="checkbox" form="bulk-form" name="ids[]" value="{{ $project->id }}" class="row-check" aria-label="Pilih {{ $project->project_title }}"></td>
                        <td class="px-5 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $project->group_name }}</div>
                            <div class="text-xs text-slate-600 break-all">{{ $project->user->name }} ({{ $project->user->email }})</div>
                        </td>
                        <td class="px-5 py-3.5">
                            <div class="font-medium text-slate-900">{{ $project->project_title }}</div>
                            <div class="text-xs font-mono text-[#223e95] break-all">{{ $project->fullDomain() }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-xs">
                            <div class="flex flex-wrap gap-1.5">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $project->stack->label() }}</span>
                                @if($project->needs_database)
                                    <span class="px-2 py-0.5 rounded bg-sky-50 text-[#223e95] border border-sky-200">MySQL</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $project->status->badgeClasses() }}">
                                {{ $project->status->label() }}
                            </span>
                            @if($project->pendingUpdateRequest)
                                <div class="mt-1 text-xs font-medium text-amber-800">Upload ulang menunggu</div>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <a href="{{ route('admin.projects.show', $project) }}"
                                class="inline-block px-3.5 py-2 rounded-lg bg-[#223e95]/10 text-[#223e95] text-xs font-heading font-bold hover:bg-[#223e95] hover:text-white transition whitespace-nowrap">
                                Periksa / Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-600">Tidak ada proyek pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $projects->links() }}
</div>
<script>
    document.getElementById('select-all')?.addEventListener('change', e =>
        document.querySelectorAll('.row-check').forEach(c => { if (c.offsetParent !== null) c.checked = e.target.checked; }));
</script>
@endsection
