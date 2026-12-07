@extends('layouts.app')

@section('title', 'Ajukan Hosting - TEFA JOSS PBL')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('projects.index') }}" class="text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke Proyek Saya</a>
        <div class="flex items-center gap-3 mt-2">
            <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-9 w-9 object-contain shrink-0">
            <div>
                <h1 class="font-heading text-2xl font-bold text-[#142559]">Formulir Pengajuan Hosting PBL</h1>
                <p class="text-sm text-slate-500">Pengajuan akan diverifikasi admin TEFA JOSS sebelum di-deploy ke server.</p>
            </div>
        </div>
    </div>

    <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="note">
        <p class="font-semibold mb-1">Catatan penting sebelum mengajukan</p>
        <ul class="list-disc list-inside space-y-1">
            <li>Pengajuan ini diperiksa dan disetujui admin sebelum situs dibuat.</li>
            <li>Setelah situs Anda aktif, <strong>setiap upload ulang kode</strong> (file .zip baru atau pembaruan dari Git) <strong>wajib mendapat persetujuan admin</strong> terlebih dahulu.</li>
            <li>Selama menunggu persetujuan, situs Anda tetap berjalan dengan versi kode yang sedang aktif.</li>
        </ul>
    </div>

    <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data"
        class="bg-white border border-slate-200 border-t-4 border-t-[#223e95] rounded-2xl shadow-sm p-4 sm:p-6 space-y-5">
        @csrf
        @include('student.projects._form')

        <div class="pt-4 border-t border-slate-200 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ route('projects.index') }}" class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-lg border border-slate-300 text-sm text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit" class="min-h-[44px] px-5 py-2.5 rounded-lg bg-[#223e95] text-white text-sm font-heading font-bold hover:bg-[#142559] transition">
                Ajukan Hosting
            </button>
        </div>
    </form>
</div>
@endsection
