@props(['title', 'subtitle' => null])

{{-- Kepala halaman seragam: ikon TEFA di ubin navy, judul, subjudul, dan area aksi di kanan. --}}
<div {{ $attributes->class('mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between') }}>
    <div class="flex items-center gap-4 min-w-0">
        <div class="shrink-0 grid place-items-center h-14 w-14 rounded-xl bg-gradient-to-br from-[#142559] to-[#223e95] shadow-sm" aria-hidden="true">
            <img src="{{ asset('images/tefa-joss-icon.png') }}" alt="" class="h-8 w-8 object-contain brightness-0 invert">
        </div>
        <div class="min-w-0">
            <h1 class="font-heading text-2xl font-bold text-slate-900 break-words">{{ $title }}</h1>
            @if($subtitle)
                <p class="text-sm text-slate-600">{{ $subtitle }}</p>
            @endif
        </div>
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $actions }}</div>
    @endisset
</div>
