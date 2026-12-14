@extends('layouts.app')

@section('title', 'Perbaiki Pengajuan - TEFA JOSS')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('projects.show', $project) }}" class="text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke Detail Proyek</a>
        <h1 class="font-heading text-2xl font-bold text-[#142559] mt-2">Perbaiki Pengajuan Hosting</h1>
        <p class="text-sm text-slate-600">Setelah disimpan, status pengajuan kembali menjadi Menunggu Persetujuan Admin.</p>
    </div>

    @if($project->rejection_reason)
        <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
            <span class="font-semibold">Alasan Penolakan Admin:</span> {{ $project->rejection_reason }}
        </div>
    @endif

    <form method="POST" action="{{ route('projects.update', $project) }}" enctype="multipart/form-data"
        class="bg-white border border-slate-200 border-t-4 border-t-[#fe9a05] rounded-2xl shadow-sm p-4 sm:p-6 space-y-5">
        @csrf
        @method('PUT')
        @include('student.projects._form')

        <div class="pt-4 border-t border-slate-200 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ route('projects.show', $project) }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-[#223e95] text-white text-sm font-heading font-bold hover:bg-[#142559] transition">
                Ajukan Ulang Hosting
            </button>
        </div>
    </form>
</div>
@endsection
