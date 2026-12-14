@extends('layouts.app')

@section('title', 'Proyek Saya - TEFA JOSS PBL Hosting')

@section('content')
<div class="mb-6 rounded-2xl bg-gradient-to-r from-[#142559] to-[#223e95] p-5 sm:p-6 text-white shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-l-4 border-[#fe9a05]">
    <div class="flex items-center gap-4 min-w-0">
        <div class="bg-white rounded-xl p-2 shrink-0 shadow">
            <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-10 w-10 object-contain">
        </div>
        <div class="min-w-0">
            <h1 class="font-heading text-xl sm:text-2xl font-bold">Proyek Hosting PBL Saya</h1>
            <p class="text-xs sm:text-sm text-sky-100">Ajukan hosting, pantau status persetujuan admin, dan ajukan pembaruan kode proyek Anda.</p>
        </div>
    </div>
    @unless(auth()->user()->hasReachedProjectLimit())
    <a href="{{ route('projects.create') }}"
        class="inline-flex items-center justify-center min-h-[44px] rounded-xl bg-[#fe9a05] px-5 py-2.5 text-sm font-heading font-bold text-slate-950 hover:bg-amber-400 transition shadow shrink-0">
        + Ajukan Hosting Baru
    </a>
    @endunless
</div>

@if($projects->isEmpty())
    <div class="bg-white border border-slate-200 rounded-2xl p-8 sm:p-10 text-center shadow-sm">
        <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-14 w-14 mx-auto mb-3 opacity-80">
        <p class="text-slate-700 mb-4 font-medium">Belum ada pengajuan hosting proyek PBL.</p>
        <a href="{{ route('projects.create') }}" class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[#223e95] px-5 py-2.5 text-sm font-heading font-semibold text-white hover:bg-[#142559]">
            Buat Pengajuan Pertama
        </a>
    </div>
@else
    {{-- HP & tablet kecil: kartu --}}
    <ul class="md:hidden space-y-3" aria-label="Daftar proyek">
        @foreach($projects as $project)
            <li class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-slate-900 break-words">{{ $project->project_title }}</div>
                        <div class="text-xs text-slate-600 break-words">{{ $project->group_name }}</div>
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
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Judul Proyek &amp; Kelompok</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Subdomain</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Stack</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider">Status</th>
                        <th scope="col" class="px-5 py-3.5 font-heading font-semibold text-xs uppercase tracking-wider text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($projects as $project)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $project->project_title }}</div>
                                <div class="text-xs text-slate-600">{{ $project->group_name }}</div>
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
