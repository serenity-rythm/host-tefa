@extends('layouts.app')

@section('title', 'Ajukan Hosting - TEFA JOSS PBL')

@section('content')
<div class="max-w-3xl mx-auto">
    <a href="{{ route('projects.index') }}" class="mb-3 inline-flex items-center text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke Proyek Saya</a>
    <x-page-header :title="auth()->user()->isMahasiswa() ? 'Formulir Pengajuan Hosting PBL' : 'Formulir Pengajuan Hosting'" subtitle="Pengajuan akan diverifikasi admin TEFA JOSS sebelum di-deploy ke server." />

    @if(auth()->user()->isMahasiswa())
        <div class="mb-5 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900" role="status">
            <p class="font-bold">Layanan gratis untuk mahasiswa</p>
            <p class="mt-1">
                Kuota: {{ config('hosting.student_max_projects') }} proyek &bull;
                Storage: {{ number_format(config('hosting.student_storage_mb') / 1024, 1, ',', '.') }} GB &bull;
                Layanan: {{ implode(', ', config('hosting.student_allowed_types', ['hosting'])) }}
            </p>
        </div>
    @elseif(! $selectedPlan)
        <div class="mb-5">
            <h2 class="text-lg font-heading font-bold text-[#142559]">Pilih Paket Hosting</h2>
            <p class="mt-1 text-sm text-slate-600">Pilih paket aktif yang ingin digunakan. Paket Sembunyi tidak ditampilkan.</p>
        </div>
        @if($plans->isEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-slate-600">
                Belum ada paket yang dapat dipilih.
            </div>
        @else
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($plans as $plan)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <h3 class="font-heading font-bold text-[#142559]">{{ $plan->name }}</h3>
                            <span class="rounded-full bg-orange-100 px-2.5 py-1 text-xs font-semibold text-orange-800">{{ $plan->isVps() ? 'VPS' : 'Hosting' }}</span>
                        </div>
                        @if($plan->description)<p class="mt-2 text-sm text-slate-600">{{ $plan->description }}</p>@endif
                        <div class="mt-3 flex flex-wrap gap-1.5 text-xs">
                            @if($plan->isVps())
                                <span class="rounded bg-slate-100 px-2 py-1">{{ $plan->cpu_cores }} vCPU</span>
                                <span class="rounded bg-slate-100 px-2 py-1">{{ $plan->ram_mb >= 1024 ? rtrim(rtrim(number_format($plan->ram_mb / 1024, 1), '0'), '.').' GB RAM' : $plan->ram_mb.' MB RAM' }}</span>
                            @endif
                            <span class="rounded bg-slate-100 px-2 py-1">{{ $plan->disk_gb }} GB</span>
                        </div>
                        <div class="mt-5 text-xl font-bold text-slate-900">Rp {{ number_format($plan->priceFor(auth()->user()), 0, ',', '.') }}</div>
                        <div class="text-xs text-slate-500">/ {{ $plan->billing_period === 'annual' ? '12 bulan' : ($plan->billing_period === 'semiannual' ? '6 bulan' : ($plan->billing_period === 'quarterly' ? '3 bulan' : 'bulan')) }}</div>
                        <a href="{{ route('projects.create', ['plan' => $plan->id]) }}" class="mt-4 inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-[#223e95] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#142559]">Pilih Paket</a>
                    </article>
                @endforeach
            </div>
        @endif
    @elseif(auth()->user()->isUmum())
        <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="font-heading font-bold text-[#142559]">Ringkasan Pesanan</h2>
            <dl class="mt-3 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Paket</dt><dd class="mt-1 font-semibold">{{ $selectedPlan->name }}</dd></div>
                <div><dt class="text-slate-500">Harga</dt><dd class="mt-1 font-semibold">Rp {{ number_format($selectedPlan->priceFor(auth()->user()), 0, ',', '.') }}</dd></div>
                <div><dt class="text-slate-500">Periode</dt><dd class="mt-1 font-semibold">{{ $selectedPlan->billing_period === 'annual' ? '12 bulan' : ($selectedPlan->billing_period === 'semiannual' ? '6 bulan' : ($selectedPlan->billing_period === 'quarterly' ? '3 bulan' : '1 bulan')) }}</dd></div>
                <div><dt class="text-slate-500">Pembayaran</dt><dd class="mt-1 font-semibold text-orange-700">Pembayaran Midtrans</dd></div>
            </dl>
        </div>
    @endif

    <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900" role="note">
        <p class="font-semibold mb-1">Catatan penting sebelum mengajukan</p>
        <ul class="list-disc list-inside space-y-1">
            <li>Pengajuan ini diperiksa dan disetujui admin sebelum situs dibuat.</li>
            <li>Setelah situs Anda aktif, <strong>setiap upload ulang kode</strong> (file .zip baru atau pembaruan dari Git) <strong>wajib mendapat persetujuan admin</strong> terlebih dahulu.</li>
            <li>Selama menunggu persetujuan, situs Anda tetap berjalan dengan versi kode yang sedang aktif.</li>
        </ul>
    </div>

    @if(auth()->user()->isMahasiswa() || $selectedPlan)
    <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data"
        class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-5">
        @csrf
        @if($selectedPlan)
            <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
        @endif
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
    @endif
</div>
@endsection
