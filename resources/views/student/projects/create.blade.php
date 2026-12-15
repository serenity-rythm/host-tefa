@extends('layouts.app')

@section('title', 'Ajukan Hosting - TEFA JOSS PBL')

@section('content')
<div class="max-w-3xl mx-auto">
    <a href="{{ route('projects.index') }}" class="mb-3 inline-flex items-center text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke Proyek Saya</a>
    <x-page-header title="Formulir Pengajuan Hosting PBL" subtitle="Pengajuan akan diverifikasi admin TEFA JOSS sebelum di-deploy ke server." />

    <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="note">
        <p class="font-semibold mb-1">Catatan penting sebelum mengajukan</p>
        <ul class="list-disc list-inside space-y-1">
            <li>Pengajuan ini diperiksa dan disetujui admin sebelum situs dibuat.</li>
            <li>Setelah situs Anda aktif, <strong>setiap upload ulang kode</strong> (file .zip baru atau pembaruan dari Git) <strong>wajib mendapat persetujuan admin</strong> terlebih dahulu.</li>
            <li>Selama menunggu persetujuan, situs Anda tetap berjalan dengan versi kode yang sedang aktif.</li>
        </ul>
    </div>

    <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data"
        class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-5">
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
