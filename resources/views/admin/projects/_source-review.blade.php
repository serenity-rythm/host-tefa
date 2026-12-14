{{-- Tinjauan sumber kode untuk admin: tautan Git / unduh ZIP / daftar isi ZIP + peringatan berkas berisiko. --}}
@php
    $fmt = fn (int $bytes) => \Illuminate\Support\Number::fileSize($bytes, 1);
    $report = $review['zip_report'] ?? null;
@endphp

<div class="space-y-3 text-sm">
    @if($review['type'] === 'git')
        <p class="font-mono text-xs break-all text-slate-700">Git ({{ $review['git_branch'] }}): {{ $review['git_url'] ?: '-' }}</p>

        @if($review['git_link'])
            <a href="{{ $review['git_link'] }}" target="_blank" rel="noopener noreferrer nofollow"
                class="inline-flex items-center justify-center gap-1.5 min-h-[44px] rounded-lg bg-[#223e95] px-4 py-2 text-sm font-heading font-semibold text-white hover:bg-[#142559] transition">
                Buka repository (branch {{ $review['git_branch'] }}) <span aria-hidden="true">&#8599;</span>
            </a>
            <p class="text-xs text-slate-600">Terbuka di tab baru. Periksa kode sebelum menyetujui, terutama skrip dan file konfigurasi.</p>
        @else
            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                Tautan tidak dapat dibuat otomatis (URL bukan HTTPS, memuat kredensial, atau host tidak diizinkan). Salin URL di atas secara manual dan jangan dibuka bila ragu.
            </p>
        @endif
    @else
        @if($review['zip_missing'])
            <p class="text-xs text-rose-800 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">Arsip .zip tidak ditemukan di penyimpanan (mungkin sudah dihapus).</p>
        @elseif($report)
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <p class="text-xs text-slate-700">
                    Arsip .zip &bull; <strong>{{ number_format($report['total_files']) }}</strong> file &bull; <strong>{{ $fmt($report['total_size']) }}</strong> setelah diekstrak
                    @if($report['truncated']) <span class="text-amber-800">(hanya 5.000 file pertama dibaca)</span> @endif
                </p>
                <a href="{{ $downloadUrl }}"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[44px] rounded-lg bg-[#223e95] px-4 py-2 text-sm font-heading font-semibold text-white hover:bg-[#142559] transition shrink-0">
                    Unduh ZIP
                </a>
            </div>
            <p class="text-xs text-slate-600">Buka hanya di komputer yang aman dan pindai dengan antivirus sebelum diekstrak.</p>

            @if($report['error'])
                <p class="text-xs text-rose-800 bg-rose-50 border border-rose-200 rounded-lg px-3 py-2">{{ $report['error'] }}</p>
            @else
                @if($report['danger_count'] > 0 || $report['warning_count'] > 0)
                    <div class="rounded-lg border {{ $report['danger_count'] > 0 ? 'border-rose-300 bg-rose-50' : 'border-amber-300 bg-amber-50' }} p-3" role="alert">
                        <p class="text-xs font-bold {{ $report['danger_count'] > 0 ? 'text-rose-900' : 'text-amber-900' }}">
                            @if($report['danger_count'] > 0)
                                {{ $report['danger_count'] }} berkas berbahaya
                            @endif
                            @if($report['danger_count'] > 0 && $report['warning_count'] > 0) &bull; @endif
                            @if($report['warning_count'] > 0)
                                {{ $report['warning_count'] }} perlu diperiksa
                            @endif
                        </p>
                        <ul class="mt-2 space-y-1.5 text-xs">
                            @foreach(array_slice($report['warnings'], 0, 50) as $w)
                                <li class="flex gap-2 min-w-0">
                                    <span class="shrink-0 rounded px-1.5 py-0.5 font-bold uppercase text-[10px] {{ $w['level'] === 'danger' ? 'bg-rose-700 text-white' : 'bg-amber-700 text-white' }}">{{ $w['level'] === 'danger' ? 'Bahaya' : 'Periksa' }}</span>
                                    <span class="min-w-0"><span class="font-mono break-all">{{ $w['name'] }}</span> <span class="text-slate-700">&mdash; {{ $w['reason'] }}</span></span>
                                </li>
                            @endforeach
                        </ul>
                        @if(count($report['warnings']) > 50)
                            <p class="mt-2 text-xs text-slate-700">+ {{ count($report['warnings']) - 50 }} peringatan lainnya.</p>
                        @endif
                    </div>
                @else
                    <p class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
                        Tidak ada berkas berisiko yang terdeteksi otomatis. Ini bukan jaminan aman, kode tetap perlu ditinjau.
                    </p>
                @endif

                <details class="rounded-lg border border-slate-200">
                    <summary class="cursor-pointer select-none px-3 py-2.5 min-h-[44px] flex items-center text-xs font-semibold text-[#223e95]">Lihat daftar isi arsip</summary>
                    <ul class="max-h-80 overflow-y-auto divide-y divide-slate-100 border-t border-slate-200 text-xs">
                        @foreach($report['entries'] as $entry)
                            <li class="flex items-start justify-between gap-3 px-3 py-1.5 {{ $entry['level'] === 'danger' ? 'bg-rose-50' : ($entry['level'] === 'warning' ? 'bg-amber-50' : '') }}">
                                <span class="font-mono break-all min-w-0 {{ $entry['level'] === 'danger' ? 'text-rose-900 font-semibold' : ($entry['level'] === 'warning' ? 'text-amber-900 font-semibold' : 'text-slate-700') }}">{{ $entry['name'] }}</span>
                                <span class="shrink-0 text-slate-600 tabular-nums">{{ $fmt($entry['size']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if($report['hidden'] > 0)
                        <p class="border-t border-slate-200 px-3 py-2 text-xs text-slate-600">+ {{ number_format($report['hidden']) }} file lainnya tidak ditampilkan (berkas bertanda selalu ditampilkan lebih dulu).</p>
                    @endif
                </details>
            @endif
        @endif
    @endif
</div>
