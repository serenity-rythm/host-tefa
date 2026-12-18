@extends('layouts.app')

@section('title', 'Proyek Saya - TEFA JOSS PBL Hosting')

@section('content')
@php($isStudent = auth()->user()->isMahasiswa())
<x-page-header :title="$isStudent ? 'Proyek Hosting PBL Saya' : 'Proyek Saya'" subtitle="Ajukan hosting, pantau status persetujuan admin, dan ajukan pembaruan kode proyek Anda.">
    <x-slot:actions>
        @if(auth()->user()->canSubmitHosting() && ! auth()->user()->hasReachedProjectLimit())
            <a href="{{ route('projects.create') }}"
                class="inline-flex items-center justify-center min-h-[44px] rounded-xl bg-[#142559] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#223e95] transition">
                + Ajukan Hosting Baru
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

@if($projects->isEmpty())
    <div class="bg-white border border-slate-200 rounded-2xl p-8 sm:p-10 text-center shadow-sm">
        <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-14 w-14 mx-auto mb-3 opacity-80">
        @if(auth()->user()->canSubmitHosting())
            <p class="text-slate-700 mb-4 font-medium">{{ $isStudent ? 'Belum ada pengajuan hosting proyek PBL.' : 'Belum ada pengajuan hosting.' }}</p>
            <a href="{{ route('projects.create') }}" class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[#223e95] px-5 py-2.5 text-sm font-heading font-semibold text-white hover:bg-[#142559]">
                Buat Pengajuan Pertama
            </a>
        @else
            <p class="text-slate-700 mb-1 font-medium">Akun Anda berperan sebagai User.</p>
            <p class="text-sm text-slate-600">Pengajuan hosting PBL hanya untuk mahasiswa. Hubungi admin bila Anda perlu akses mahasiswa.</p>
        @endif
    </div>
@else
    {{-- HP & tablet kecil: kartu --}}
    <ul class="md:hidden space-y-3" aria-label="Daftar proyek">
        @foreach($projects as $project)
            @php($payment = $project->paymentOrder?->payments->sortByDesc('id')->first())
            <li class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-900 break-words">{{ $project->displayName() }}</div>
                        @if($project->account_type === 'mahasiswa')
                            <div class="text-xs text-slate-600 break-words">{{ $project->group_name }}</div>
                        @else
                            <div class="text-xs text-slate-600">{{ $project->plan?->name ?? 'Paket hosting' }} · {{ match ($project->payment_status) { 'lunas' => 'Lunas', 'menunggu_pembayaran' => 'Menunggu pembayaran', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', default => ucfirst((string) $project->payment_status) } }}</div>
                        @endif
                    </div>
                    <span class="shrink-0 inline-block px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $project->status->badgeClasses() }}">
                        {{ $project->status->label() }}
                    </span>
                </div>

                <div class="mt-3 font-mono text-xs break-all">
                    @if($project->status === \App\Enums\ProjectStatus::Running)
                        <a href="{{ $project->siteUrl() }}" target="_blank" rel="noopener" class="text-[#223e95] font-semibold hover:underline">{{ $project->fullDomain() }}</a>
                    @else
                        <span class="text-slate-700">{{ $project->fullDomain() }}</span>
                    @endif
                </div>

                <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                    <span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $project->stack->label() }}</span>
                    @if($project->needs_database)
                        <span class="px-2 py-0.5 rounded bg-sky-50 text-[#223e95] font-medium border border-sky-200">MySQL</span>
                    @endif
                    @if($project->pendingUpdateRequest)
                        <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-800 font-medium border border-amber-200">Upload ulang menunggu admin</span>
                    @endif
                </div>
                @if($payment?->payment_type)
                    <div class="mt-2 text-xs text-slate-600">Metode pembayaran: {{ strtoupper(str_replace('_', ' ', $payment->payment_type)) }}</div>
                @endif

                <div class="mt-4 flex gap-2">
                    <a href="{{ route('projects.show', $project) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[#223e95]/10 text-[#223e95] text-sm font-semibold hover:bg-[#223e95] hover:text-white transition">
                        Detail
                    </a>
                    @if($project->isEditableByStudent())
                        <a href="{{ route('projects.edit', $project) }}" class="flex-1 inline-flex items-center justify-center min-h-[44px] rounded-lg border border-orange-300 text-[#b9440a] text-sm font-semibold hover:bg-orange-50 transition">
                            Edit
                        </a>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>

    {{-- Tablet & desktop: tabel --}}
    <div class="hidden md:block bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-slate-600 text-left">
                    <tr>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">{{ $isStudent ? 'Judul Proyek & Kelompok' : 'Nama Proyek & Paket' }}</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Subdomain</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Stack</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($projects as $project)
                        @php($payment = $project->paymentOrder?->payments->sortByDesc('id')->first())
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $project->displayName() }}</div>
                                @if($project->account_type === 'mahasiswa')
                                    <div class="text-xs text-slate-600">{{ $project->group_name }}</div>
                                @else
                                    <div class="text-xs text-slate-600">{{ $project->plan?->name ?? 'Paket hosting' }} · {{ match ($project->payment_status) { 'lunas' => 'Lunas', 'menunggu_pembayaran' => 'Menunggu pembayaran', 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', default => ucfirst((string) $project->payment_status) } }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs break-all">
                                @if($project->status === \App\Enums\ProjectStatus::Running)
                                    <a href="{{ $project->siteUrl() }}" target="_blank" rel="noopener" class="text-[#223e95] font-semibold hover:underline">{{ $project->fullDomain() }}</a>
                                @else
                                    {{ $project->fullDomain() }}
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 text-xs font-medium">{{ $project->stack->label() }}</span>
                                    @if($project->needs_database)
                                        <span class="px-2 py-0.5 rounded bg-sky-50 text-[#223e95] text-xs font-medium border border-sky-200">MySQL</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $project->status->badgeClasses() }}">
                                    {{ $project->status->label() }}
                                </span>
                                @if($payment?->payment_type)
                                    <div class="mt-1 text-xs text-slate-600">Pembayaran: {{ strtoupper(str_replace('_', ' ', $payment->payment_type)) }}</div>
                                @endif
                                @if($project->pendingUpdateRequest)
                                    <div class="mt-1 text-xs text-amber-800">Upload ulang menunggu admin</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('projects.show', $project) }}" class="text-[#223e95] hover:underline font-semibold px-2 py-1">Detail</a>
                                @if($project->isEditableByStudent())
                                    <a href="{{ route('projects.edit', $project) }}" class="text-[#b9440a] hover:underline font-semibold px-2 py-1">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">
        {{ $projects->links() }}
    </div>
@endif
@endsection
