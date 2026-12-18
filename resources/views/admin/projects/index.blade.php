@extends('layouts.app')

@section('title', 'Panel Admin - TEFA JOSS PBL Hosting')

@php
    $icons = [
        'clock' => 'M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'check' => 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'x' => 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'sync' => 'M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99',
        'sparkles' => 'M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z',
        'search' => 'm21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z',
        'external' => 'M4.5 19.5l15-15m0 0H8.25m11.25 0v11.25',
        'info' => 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z',
        'drive' => 'M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7m0 0a3 3 0 0 1-3 3m0 3h.008v.008h-.008v-.008Zm0-6h.008v.008h-.008v-.008Z',
    ];

    $ram = $server['ram'];
    $barColor = $ram === null ? 'bg-slate-300' : ($ram >= 90 ? 'bg-rose-500' : ($ram >= 75 ? 'bg-amber-500' : 'bg-blue-600'));
    [$serverLabel, $serverChip, $serverDot] = match ($server['state']) {
        'online' => ['Online', 'bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
        'mock' => ['Simulasi', 'bg-amber-50 text-amber-800', 'bg-amber-500'],
        default => ['Offline', 'bg-rose-50 text-rose-700', 'bg-rose-500'],
    };

    $keep = fn (array $extra = []) => array_filter(array_merge([
        'status' => $statusFilter,
        'semester' => $semester ?? 'all',
        'stack' => $stackFilter,
        'q' => $q !== '' ? $q : null,
    ], $extra), fn ($v) => $v !== null && $v !== '');

    $filtered = $q !== '' || $stackFilter || $statusFilter || $semester !== $currentSemester;

    // Semester yang boleh di-cleanup: yang punya proyek. Bawaan: yang bukan semester berjalan.
    $cleanable = collect($semesters)->filter(fn ($n) => $n > 0);
    $cleanupDefault = $cleanable->keys()->first(fn ($label) => $label !== $currentSemester) ?? $cleanable->keys()->first();
@endphp

@section('content')
<x-page-header title="Pengajuan Hosting PBL" subtitle="Verifikasi pengajuan mahasiswa, pantau provisioning aaPanel VM 2, dan kelola kebersihan server.">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.aapanel.sync') }}">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 min-h-[44px] rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 hover:bg-slate-50 transition">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['sync'] }}"/></svg>
                Sync aaPanel
            </button>
        </form>
        <button type="button" id="open-cleanup" class="inline-flex items-center gap-2 min-h-[44px] rounded-xl bg-[#142559] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#223e95] transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['sparkles'] }}"/></svg>
            Cleanup Semester
        </button>
    </x-slot:actions>
</x-page-header>

@include('admin._flash-details')

@include('admin._flash-details')

{{-- Ringkasan --}}
<div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
    <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-500">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['clock'] }}"/></svg>
        </div>
        <div class="min-w-0">
            <div class="text-sm font-medium text-slate-700">Menunggu Verifikasi</div>
            <div class="font-heading text-3xl font-bold leading-tight text-slate-900">{{ $counts[\App\Enums\ProjectStatus::PendingApproval->value] ?? 0 }}</div>
            <div class="text-xs text-slate-600">
                Perlu ditinjau @if($pendingUpdates > 0)&bull; <span class="font-semibold text-amber-800">+{{ $pendingUpdates }} upload ulang</span>@endif
            </div>
        </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-600">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['check'] }}"/></svg>
        </div>
        <div class="min-w-0">
            <div class="text-sm font-medium text-slate-700">Hosting Aktif</div>
            <div class="font-heading text-3xl font-bold leading-tight text-slate-900">{{ $counts[\App\Enums\ProjectStatus::Running->value] ?? 0 }}</div>
            <div class="text-xs text-slate-600">Berjalan di VM 2</div>
        </div>
    </div>

    <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-5">
        <div class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-rose-100 text-rose-500">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['x'] }}"/></svg>
        </div>
        <div class="min-w-0">
            <div class="text-sm font-medium text-slate-700">Ditolak / Revisi</div>
            <div class="font-heading text-3xl font-bold leading-tight text-slate-900">{{ $counts[\App\Enums\ProjectStatus::Rejected->value] ?? 0 }}</div>
            <div class="text-xs text-slate-600">Upload ulang</div>
        </div>
    </div>
</div>

{{-- Daftar pengajuan --}}
<section class="rounded-2xl border border-slate-200 bg-white overflow-clip" aria-label="Daftar pengajuan hosting">
    <div class="space-y-4 p-4 sm:p-5">
        <div class="flex flex-wrap gap-2" role="tablist" aria-label="Filter status">
            @foreach($tabs as $tab)
                @php $active = $statusFilter === $tab['key']; @endphp
                <a href="{{ route('admin.projects.index', $keep(['status' => $tab['key'], 'page' => null])) }}"
                    role="tab" aria-selected="{{ $active ? 'true' : 'false' }}"
                    class="inline-flex items-center min-h-[40px] rounded-full px-4 py-2 text-sm font-semibold transition {{ $active ? 'bg-[#142559] text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    {{ $tab['label'] }} ({{ $tab['count'] }})
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.projects.index') }}" class="flex flex-col gap-3 lg:flex-row" role="search">
            @if($statusFilter) <input type="hidden" name="status" value="{{ $statusFilter }}"> @endif
            <div class="relative flex-1">
                <label for="q" class="sr-only">Cari pengajuan</label>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['search'] }}"/></svg>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Cari judul, subdomain, kelompok, mahasiswa..."
                    class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white py-2 pl-10 pr-3 text-sm placeholder:text-slate-500 focus:border-[#223e95] focus:ring-[#223e95]">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:flex">
                <div>
                    <label for="semester" class="sr-only">Semester</label>
                    <select id="semester" name="semester" onchange="this.form.submit()"
                        class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#223e95] focus:ring-[#223e95] lg:w-56">
                        <option value="all" @selected($semester === null)>Semester: Semua</option>
                        @foreach($semesters as $label => $total)
                            <option value="{{ $label }}" @selected($semester === $label)>Semester: {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stack" class="sr-only">Stack</label>
                    <select id="stack" name="stack" onchange="this.form.submit()"
                        class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-[#223e95] focus:ring-[#223e95] lg:w-48">
                        <option value="">Stack: Semua</option>
                        @foreach($stacks as $stack)
                            <option value="{{ $stack->value }}" @selected($stackFilter === $stack->value)>Stack: {{ $stack->shortLabel() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="submit" class="sr-only">Cari</button>
        </form>

        @if($filtered)
            <div>
                <a href="{{ route('admin.projects.index') }}" class="inline-flex items-center min-h-[44px] sm:min-h-0 text-sm font-medium text-[#223e95] hover:underline">Hapus filter</a>
            </div>
        @endif
    </div>

    {{-- Bilah aksi massal: tampil bila ada proyek dipilih --}}
    <form id="bulk-form" method="POST" action="{{ route('admin.projects.bulk') }}"
        class="sticky top-[4.25rem] z-20 hidden flex-wrap items-center gap-2 border-y border-sky-100 bg-sky-50 px-4 py-3 sm:px-5">
        @csrf
        <input type="hidden" name="action" value="">
        <span id="selected-count" class="mr-auto text-sm font-medium text-slate-800" aria-live="polite">0 proyek dipilih</span>
        <input type="text" name="rejection_reason" maxlength="1000" placeholder="Alasan penolakan (wajib)" aria-label="Alasan penolakan"
            class="hidden min-h-[40px] w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm sm:w-64">
        <button type="button" data-bulk="approve" class="min-h-[40px] rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui</button>
        <button type="button" data-bulk="reject" class="min-h-[40px] rounded-lg border border-amber-400 bg-white px-4 py-2 text-sm font-semibold text-amber-700 hover:bg-amber-50">Tolak</button>
        <button type="button" data-bulk="delete" data-hold-confirm title="Tahan untuk menghapus proyek terpilih" class="min-h-[40px] rounded-lg border border-rose-400 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
    </form>

    {{-- HP: kartu --}}
    <div class="md:hidden">
        <label class="flex min-h-[44px] items-center gap-3 border-t border-slate-200 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-slate-600">
            <input type="checkbox" class="select-all"> Pilih semua di halaman ini
        </label>
        <ul class="divide-y divide-slate-200 border-t border-slate-200" aria-label="Daftar proyek">
            @forelse($projects as $project)
                @php($payment = $project->paymentOrder?->payments->sortByDesc('id')->first())
                <li class="p-4">
                    <div class="flex items-start gap-3">
                        <input type="checkbox" form="bulk-form" name="ids[]" value="{{ $project->id }}" class="row-check mt-1" aria-label="Pilih {{ $project->displayName() }}">
                        <div class="min-w-0 flex-1">
                            <div class="break-words font-semibold text-slate-900">{{ $project->displayName() }}</div>
                            <div class="break-all font-mono text-xs text-[#223e95]">{{ $project->fullDomain() }}</div>
                            <div class="mt-1 break-words text-xs text-slate-600">
                                <span class="mr-1 rounded-full px-2 py-0.5 font-semibold {{ $project->account_type === 'mahasiswa' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">{{ $project->account_type === 'mahasiswa' ? 'Mahasiswa' : 'Umum' }}</span>
                                {{ $project->group_name ?: 'Perorangan' }} &bull; {{ $project->user->name }}
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $project->status->chipClasses() }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}"></span>{{ $project->status->shortLabel() }}
                        </span>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="rounded-full border border-slate-200 px-2.5 py-0.5 font-medium text-slate-700">{{ $project->stack->shortLabel() }}</span>
                        @if($project->needs_database)
                            <span class="rounded-full border border-slate-200 px-2.5 py-0.5 font-medium text-slate-700">MySQL</span>
                        @endif
                        <span class="text-slate-600">{{ $project->semester }}</span>
                        <span class="{{ $project->account_type === 'mahasiswa' ? 'text-emerald-700' : 'text-slate-800' }} font-semibold">
                            {{ $project->account_type === 'mahasiswa' ? 'Rp 0 / Gratis' : 'Rp '.number_format($project->price, 0, ',', '.') }}
                        </span>
                        <span class="{{ $project->payment_status === 'lunas' || $project->payment_status === 'gratis' ? 'text-emerald-700' : 'text-orange-700' }}">
                            {{ match ($project->payment_status) { 'lunas' => 'Lunas', 'gratis' => 'Gratis', 'menunggu_pembayaran' => 'Menunggu Pembayaran', default => ucfirst(str_replace('_', ' ', $project->payment_status)) } }}
                        </span>
                        @if($payment?->payment_type)
                            <span class="text-slate-600">Metode: {{ strtoupper(str_replace('_', ' ', $payment->payment_type)) }}</span>
                        @endif
                        @if($project->pendingUpdateRequest)
                            <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 font-medium text-amber-800">Upload ulang menunggu</span>
                        @endif
                    </div>
                    <a href="{{ route('admin.projects.show', $project) }}"
                        class="mt-3 flex min-h-[44px] items-center justify-center rounded-lg bg-[#e3ecfb] text-sm font-semibold text-[#142559] hover:bg-[#cfdcf7] transition">
                        Periksa / Kelola
                    </a>
                </li>
            @empty
                <li class="p-8 text-center text-sm text-slate-600">Tidak ada proyek pada filter ini.</li>
            @endforelse
        </ul>
    </div>

    {{-- Tablet & desktop: tabel --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="border-y border-slate-200 bg-white text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th scope="col" class="w-12 py-3.5 pl-5 pr-2"><input type="checkbox" class="select-all" aria-label="Pilih semua di halaman ini"></th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Kelompok &amp; Pemohon</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Proyek &amp; Subdomain</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Stack / DB</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Harga / Pembayaran</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Semester</th>
                    <th scope="col" class="px-4 py-3.5 font-semibold">Status</th>
                    <th scope="col" class="py-3.5 pl-4 pr-5 text-right font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse($projects as $project)
                    @php($payment = $project->paymentOrder?->payments->sortByDesc('id')->first())
                    <tr class="group/row transition hover:bg-slate-50 has-[:checked]:bg-sky-50/80">
                        <td class="py-4 pl-5 pr-2"><input type="checkbox" form="bulk-form" name="ids[]" value="{{ $project->id }}" class="row-check" aria-label="Pilih {{ $project->displayName() }}"></td>
                        <td class="px-4 py-4">
                            <div class="font-semibold text-slate-900">{{ $project->group_name ?: 'Perorangan' }}</div>
                            <div class="break-all text-xs text-slate-600">
                                <span class="mr-1 rounded-full px-2 py-0.5 font-semibold {{ $project->account_type === 'mahasiswa' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">{{ $project->account_type === 'mahasiswa' ? 'Mahasiswa' : 'Umum' }}</span>
                                {{ $project->user->name }} ({{ $project->user->email }})
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            <div class="font-semibold text-slate-900">{{ $project->displayName() }}</div>
                            @if($project->status === \App\Enums\ProjectStatus::Running)
                                <a href="{{ $project->siteUrl() }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 break-all text-xs font-medium text-[#223e95] hover:underline">
                                    {{ $project->fullDomain() }}
                                    <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['external'] }}"/></svg>
                                    <span class="sr-only">(buka situs di tab baru)</span>
                                </a>
                            @else
                                <div class="break-all text-xs text-slate-600">{{ $project->fullDomain() }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex flex-wrap gap-1.5 text-xs">
                                <span class="rounded-full border border-slate-200 bg-white px-3 py-0.5 font-medium text-slate-700">{{ $project->stack->shortLabel() }}</span>
                                @if($project->needs_database)
                                    <span class="rounded-full border border-slate-200 bg-white px-3 py-0.5 font-medium text-slate-700">MySQL</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-4">
                            @if($project->account_type === 'mahasiswa')
                                <div class="font-semibold text-emerald-700">Rp 0 / Gratis</div>
                            @else
                                <div class="font-semibold text-slate-900">Rp {{ number_format($project->price, 0, ',', '.') }}</div>
                            @endif
                            <div class="mt-1 text-xs {{ $project->payment_status === 'lunas' || $project->payment_status === 'gratis' ? 'text-emerald-700' : 'text-orange-700' }}">
                                {{ match ($project->payment_status) { 'lunas' => 'Lunas', 'gratis' => 'Gratis', 'menunggu_pembayaran' => 'Menunggu Pembayaran', default => ucfirst(str_replace('_', ' ', $project->payment_status)) } }}
                            </div>
                            @if($payment?->payment_type)
                                <div class="mt-1 text-xs text-slate-600">Metode: {{ strtoupper(str_replace('_', ' ', $payment->payment_type)) }}</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <div class="font-semibold text-slate-900">{{ $project->semester ?? '-' }}</div>
                            <div class="text-xs text-slate-600" title="{{ $project->created_at->format('d/m/Y H:i') }}">{{ $project->created_at->locale('id')->diffForHumans() }}</div>
                        </td>
                        <td class="px-4 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $project->status->chipClasses() }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}"></span>{{ $project->status->shortLabel() }}
                                @if($project->status === \App\Enums\ProjectStatus::Rejected && $project->rejection_reason)
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><title>{{ $project->rejection_reason }}</title><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['info'] }}"/></svg>
                                @endif
                            </span>
                            @if($project->pendingUpdateRequest)
                                <div class="mt-1 text-xs font-medium text-amber-800">Upload ulang menunggu</div>
                            @endif
                        </td>
                        <td class="py-4 pl-4 pr-5 text-right">
                            <a href="{{ route('admin.projects.show', $project) }}"
                                class="inline-block whitespace-nowrap rounded-lg bg-[#e3ecfb] px-4 py-2 text-sm font-semibold text-[#142559] transition hover:bg-[#cfdcf7] group-has-[:checked]/row:bg-[#142559] group-has-[:checked]/row:text-white">
                                Periksa / Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-600">Tidak ada proyek pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-4 text-sm text-slate-600 sm:flex-row sm:items-center sm:justify-between sm:px-5">
        <div>
            @if($projects->total() > 0)
                Menampilkan {{ $projects->firstItem() }}&ndash;{{ $projects->lastItem() }} dari {{ $projects->total() }} pengajuan
            @else
                Belum ada pengajuan
            @endif
        </div>
        {{ $projects->links('vendor.pagination.tefa') }}
    </div>
</section>

{{-- Cleanup akhir semester --}}
<dialog id="cleanup-dialog" class="w-[calc(100%-2rem)] max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50" aria-labelledby="cleanup-title">
    <form method="POST" action="{{ route('admin.projects.cleanup') }}" class="space-y-4 p-6">
        @csrf
        <div>
            <h2 id="cleanup-title" class="font-heading text-lg font-bold text-slate-900">Cleanup Semester</h2>
            <p class="mt-1 text-sm text-slate-600">Menghapus semua proyek pada satu semester beserta site, folder, dan databasenya di VM 2. Tindakan ini tidak dapat dibatalkan.</p>
        </div>

        @if($cleanable->isEmpty())
            <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">Belum ada proyek pada semester mana pun.</p>
        @else
            <div>
                <label for="cleanup-semester" class="mb-1 block text-xs font-medium text-slate-700">Semester yang dibersihkan</label>
                <select id="cleanup-semester" name="semester" required class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-[#223e95] focus:ring-[#223e95]">
                    @foreach($cleanable as $label => $total)
                        <option value="{{ $label }}" @selected($label === $cleanupDefault)>{{ $label }} ({{ $total }} proyek){{ $label === $currentSemester ? ' - berjalan' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cleanup-confirm" class="mb-1 block text-xs font-medium text-slate-700">Ketik <span class="font-mono font-bold text-rose-700">HAPUS</span> untuk melanjutkan</label>
                <input type="text" id="cleanup-confirm" name="confirm" required autocomplete="off" autocapitalize="characters"
                    class="w-full min-h-[44px] rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-rose-500 focus:ring-rose-500">
            </div>
        @endif

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <button type="button" id="close-cleanup" class="min-h-[44px] rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            @unless($cleanable->isEmpty())
                <button type="submit" class="min-h-[44px] rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Hapus Semester</button>
            @endunless
        </div>
    </form>
</dialog>

<script>
    (function () {
        const form = document.getElementById('bulk-form');
        const counter = document.getElementById('selected-count');
        const reason = form.querySelector('[name="rejection_reason"]');
        const actionInput = form.querySelector('[name="action"]');
        const checks = () => Array.from(document.querySelectorAll('.row-check'));

        function refresh() {
            const picked = new Set(checks().filter(c => c.checked).map(c => c.value));
            counter.textContent = picked.size + ' proyek dipilih';
            form.classList.toggle('hidden', picked.size === 0);
            form.classList.toggle('flex', picked.size > 0);
            if (picked.size === 0) reason.classList.add('hidden');

            const visible = checks().filter(c => c.offsetParent !== null);
            document.querySelectorAll('.select-all').forEach(box => {
                const on = visible.filter(c => c.checked).length;
                box.checked = visible.length > 0 && on === visible.length;
                box.indeterminate = on > 0 && on < visible.length;
            });
        }

        document.addEventListener('change', e => {
            if (e.target.classList.contains('row-check')) refresh();
            if (e.target.classList.contains('select-all')) {
                checks().forEach(c => { if (c.offsetParent !== null) c.checked = e.target.checked; });
                refresh();
            }
        });

        reason.addEventListener('input', () => reason.setCustomValidity(''));

        // Hapus massal memakai "tahan untuk konfirmasi" (event hold-confirm), bukan dialog confirm().
        form.querySelectorAll('[data-bulk]').forEach(btn => btn.addEventListener(btn.dataset.bulk === 'delete' ? 'hold-confirm' : 'click', () => {
            const action = btn.dataset.bulk;
            if (action === 'approve' && !confirm('Setujui semua proyek terpilih?')) return;
            if (action === 'reject') {
                if (reason.classList.contains('hidden')) { reason.classList.remove('hidden'); reason.focus(); return; }
                if (reason.value.trim().length < 5) {
                    reason.setCustomValidity('Alasan penolakan minimal 5 karakter.');
                    reason.reportValidity();
                    return;
                }
            }
            actionInput.value = action;
            form.requestSubmit();
        }));

        const dialog = document.getElementById('cleanup-dialog');
        document.getElementById('open-cleanup').addEventListener('click', () => dialog.showModal());
        document.getElementById('close-cleanup').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });

        refresh();
    })();
</script>
@endsection
