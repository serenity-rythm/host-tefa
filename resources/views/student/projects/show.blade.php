@extends('layouts.app')

@section('title', $project->displayName().' - TEFA JOSS')

@php
    $toneBorder = ['success' => 'border-emerald-500', 'danger' => 'border-rose-500', 'info' => 'border-[#2ea3f2]'];
    $payment = $project->paymentOrder?->payments->sortByDesc('id')->first();
@endphp

@section('content')
<a href="{{ route('projects.index') }}" class="mb-3 inline-flex items-center min-h-[44px] sm:min-h-0 text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke Proyek Saya</a>
<x-page-header :title="$project->displayName()" :subtitle="$project->account_type === 'mahasiswa' ? trim(($project->group_name ?? '').($project->team_members ? ' • '.$project->team_members : '')) : ($project->plan?->name ?? 'Hosting umum')">
    <x-slot:actions>
        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold {{ $project->status->chipClasses() }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}"></span>{{ $project->status->label() }}
        </span>
        @if($project->canUseFileManager())
            <a href="{{ route('projects.files.index', $project) }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-[#223e95] bg-white text-[#223e95] text-sm font-semibold hover:bg-slate-50 transition">
                File Manager
            </a>
        @endif
        @if($project->source_type === 'git')
            <a href="{{ route('projects.actions.index', $project) }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl border border-[#223e95] bg-white text-[#223e95] text-sm font-semibold hover:bg-slate-50 transition">
                Git Actions
            </a>
        @endif
        @if($project->isEditableByStudent())
            <a href="{{ route('projects.edit', $project) }}"
                class="inline-flex items-center justify-center min-h-[44px] px-4 py-2 rounded-xl bg-[#142559] text-white text-sm font-semibold hover:bg-[#223e95] transition">
                Edit Pengajuan
            </a>
        @endif
    </x-slot:actions>
</x-page-header>

@if($project->status === \App\Enums\ProjectStatus::PendingPayment)
    <div class="mb-6 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900" role="status">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <strong>Status pembayaran: {{ match ($project->payment_status) { 'expired' => 'Kedaluwarsa', 'failed' => 'Gagal', default => 'Menunggu Pembayaran' } }}</strong>
                <p class="mt-1">Paket {{ $project->plan?->name }} &bull; Total Rp {{ number_format($project->price, 0, ',', '.') }} &bull; {{ $project->billing_period === 'annual' ? '12 bulan' : ($project->billing_period === 'semiannual' ? '6 bulan' : ($project->billing_period === 'quarterly' ? '3 bulan' : '1 bulan')) }}</p>
                <p class="mt-1 text-xs">Pengajuan belum dikirim untuk persetujuan admin sampai status menjadi Lunas.</p>
                @if($project->paymentOrder?->expires_at)
                    <p class="mt-1 text-xs">Batas pembayaran: {{ $project->paymentOrder->expires_at->format('d/m/Y H:i') }}</p>
                @endif
            </div>
            <button type="button" id="start-midtrans-payment" data-url="{{ route('projects.payment', $project) }}" class="min-h-[44px] rounded-lg bg-[#223e95] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#142559]">
                {{ in_array($project->payment_status, ['failed', 'expired'], true) ? 'Coba Bayar Lagi' : 'Bayar dengan Midtrans' }}
            </button>
        </div>
    </div>
@elseif($project->payment_status === 'lunas')
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
        <strong>Status pembayaran: Lunas</strong> &bull; Rp {{ number_format($project->price, 0, ',', '.') }}
        @if($payment?->payment_type)
            &bull; Metode: {{ strtoupper(str_replace('_', ' ', $payment->payment_type)) }}
        @endif
    </div>
@elseif($project->account_type === 'mahasiswa')
    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
        <strong>Layanan gratis untuk mahasiswa</strong> &bull; Rp 0
    </div>
@endif

@if($project->status === \App\Enums\ProjectStatus::PendingApproval)
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
        <strong>Menunggu persetujuan admin.</strong> Pengajuan Anda sudah tersimpan dan akan diproses otomatis setelah disetujui admin TEFA JOSS.
    </div>
@endif

@if($project->status === \App\Enums\ProjectStatus::Rejected && $project->rejection_reason)
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
        <strong>Pengajuan Ditolak:</strong> {{ $project->rejection_reason }}
        <div class="mt-2">
            <a href="{{ route('projects.edit', $project) }}" class="underline font-semibold">Perbaiki dan ajukan ulang sekarang &rarr;</a>
        </div>
    </div>
@endif

@if($project->status === \App\Enums\ProjectStatus::Failed)
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
        <strong>Deploy terakhir gagal.</strong> Admin TEFA JOSS akan menindaklanjuti. Anda juga dapat mengajukan upload ulang kode yang sudah diperbaiki di bawah.
    </div>
@endif

@if($rejectedUpdate)
    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
        <strong>Upload ulang terakhir ditolak:</strong> {{ $rejectedUpdate->rejection_reason }}
        <div class="mt-1 text-xs text-rose-800">Situs Anda tetap berjalan dengan versi sebelumnya. Anda dapat mengajukan upload ulang lagi.</div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6 min-w-0">
        {{-- Informasi hosting --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6" aria-labelledby="h-info">
            <h2 id="h-info" class="font-heading text-base font-bold text-[#142559] mb-4">Informasi Hosting</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="min-w-0">
                    <dt class="text-slate-600">URL Situs</dt>
                    <dd class="font-mono font-medium mt-0.5 break-all">
                        @if($project->status === \App\Enums\ProjectStatus::Running)
                            <a href="{{ $project->siteUrl() }}" target="_blank" rel="noopener" class="text-[#223e95] font-semibold hover:underline">{{ $project->siteUrl() }}</a>
                        @else
                            {{ $project->siteUrl() }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-600">Stack</dt>
                    <dd class="font-medium mt-0.5">
                        {{ $project->stack->label() }}
                        @if($project->stack->usesPhp())
                            (PHP {{ $project->php_version }})
                        @endif
                    </dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-slate-600">Sumber Kode</dt>
                    <dd class="font-medium mt-0.5">
                        @if($project->source_type === 'git')
                            Git ({{ $project->git_branch }}): <span class="font-mono text-xs break-all">{{ $project->git_url }}</span>
                        @else
                            Arsip .zip ({{ $project->zip_path ? 'Tersimpan' : 'Belum ada' }})
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-600">Terakhir Di-deploy</dt>
                    <dd class="font-medium mt-0.5">{{ $project->deployed_at?->format('d M Y H:i') ?? 'Belum pernah' }}</dd>
                </div>
            </dl>
        </section>

        {{-- Upload ulang kode: SELALU lewat persetujuan admin --}}
        @if($pendingUpdate)
            <section class="bg-white border border-amber-300 rounded-2xl p-4 sm:p-6" aria-labelledby="h-pending">
                <h2 id="h-pending" class="font-heading text-base font-bold text-[#142559] mb-1">Upload Ulang Menunggu Persetujuan Admin</h2>
                <p class="text-sm text-slate-700 mb-4">
                    Situs Anda tetap berjalan dengan versi saat ini. Kode baru baru akan dipasang setelah admin menyetujui.
                </p>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm mb-4">
                    <div class="min-w-0">
                        <dt class="text-slate-600">Sumber kode yang diajukan</dt>
                        <dd class="font-medium break-all">{{ $pendingUpdate->sourceSummary() }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-600">Dikirim</dt>
                        <dd class="font-medium">{{ $pendingUpdate->created_at->format('d M Y H:i') }}</dd>
                    </div>
                    @if($pendingUpdate->note)
                        <div class="sm:col-span-2">
                            <dt class="text-slate-600">Catatan Anda</dt>
                            <dd class="font-medium break-words">{{ $pendingUpdate->note }}</dd>
                        </div>
                    @endif
                </dl>
                <form method="POST" action="{{ route('projects.update-request.cancel', [$project, $pendingUpdate]) }}"
                    onsubmit="return confirm('Batalkan pengajuan upload ulang ini?');">
                    @csrf
                    <button type="submit" class="min-h-[44px] px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Batalkan Pengajuan
                    </button>
                </form>
            </section>
        @elseif($canRequestUpdate)
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6" aria-labelledby="h-update">
                <h2 id="h-update" class="font-heading text-base font-bold text-[#142559] mb-3">Ajukan Upload Ulang Kode</h2>

                <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="note">
                    <strong>Wajib persetujuan admin.</strong> Setiap upload ulang file <code>.zip</code> atau pembaruan dari Git harus disetujui admin dahulu. Situs Anda tetap berjalan dengan versi saat ini sampai pengajuan disetujui.
                </div>

                <form method="POST" action="{{ route('projects.update-request', $project) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <fieldset>
                        <legend class="sr-only">Sumber kode</legend>
                        <div class="flex flex-col sm:flex-row gap-1 sm:gap-6 text-sm">
                            <label class="flex items-center gap-2 cursor-pointer min-h-[44px]">
                                <input type="radio" name="source_type" value="zip" @checked(old('source_type', $project->source_type) === 'zip') class="update-radio">
                                Upload .zip Baru
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer min-h-[44px]">
                                <input type="radio" name="source_type" value="git" @checked(old('source_type', $project->source_type) === 'git') class="update-radio">
                                Perbarui dari Repository Git
                            </label>
                        </div>
                    </fieldset>

                    <div id="update-zip-box">
                        <input type="file" name="zip_file" accept=".zip" data-max-size="{{ config('hosting.max_zip_size_kb', 51200) * 1024 }}" data-hint="Maks. {{ round(config('hosting.max_zip_size_kb', 51200) / 1024) }} MB" aria-label="File proyek terbaru (.zip)"
                            class="w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:bg-[#223e95]/10 file:text-[#223e95] file:font-semibold">
                        <p class="mt-1 text-xs text-slate-600">Maksimal {{ round(config('hosting.max_zip_size_kb', 51200) / 1024) }} MB.</p>
                    </div>

                    <div id="update-git-box" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <input type="text" name="git_url" value="{{ old('git_url', $project->git_url) }}" aria-label="URL repository Git"
                                inputmode="url" autocapitalize="none" autocorrect="off" spellcheck="false"
                                placeholder="https://github.com/kelompok/proyek.git"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <input type="text" name="git_branch" value="{{ old('git_branch', $project->git_branch) }}" aria-label="Branch Git"
                                autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="main"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    @if($project->stack->needsPort())
                        <div>
                            <label for="u-start" class="block text-xs font-medium text-slate-700 mb-1">Start Command</label>
                            <input type="text" id="u-start" name="start_command" value="{{ old('start_command', $project->start_command) }}"
                                autocapitalize="none" autocorrect="off" spellcheck="false"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    @endif

                    <div>
                        <label for="u-note" class="block text-xs font-medium text-slate-700 mb-1">Catatan untuk admin (opsional)</label>
                        <textarea id="u-note" name="note" rows="2" maxlength="500" placeholder="Misal: perbaikan bug halaman login"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('note') }}</textarea>
                    </div>

                    <button type="submit" class="w-full sm:w-auto min-h-[44px] px-5 py-2 rounded-lg bg-[#223e95] text-white text-sm font-heading font-bold hover:bg-[#142559] transition">
                        Kirim Pengajuan Upload Ulang
                    </button>
                </form>
            </section>
        @endif

        {{-- Perubahan subdomain / layanan: juga wajib persetujuan admin --}}
        @if($project->canStudentRedeploy())
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6" aria-labelledby="h-service">
                <h2 id="h-service" class="font-heading text-base font-bold text-[#142559] mb-1">Ajukan Perubahan Subdomain / Layanan</h2>
                <p class="text-xs text-slate-600 mb-4">
                    Mengubah subdomain, stack, atau menambah layanan database membutuhkan persetujuan ulang admin.
                </p>
                <form method="POST" action="{{ route('projects.service-change', $project) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:items-end">
                    @csrf
                    <div>
                        <label for="s-sub" class="block text-xs font-medium text-slate-700 mb-1">Subdomain</label>
                        <input type="text" id="s-sub" name="subdomain" value="{{ old('subdomain', $project->subdomain) }}" required
                            autocapitalize="none" autocorrect="off" spellcheck="false"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="s-stack" class="block text-xs font-medium text-slate-700 mb-1">Stack</label>
                        <select id="s-stack" name="stack" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                            @foreach($stacks as $stackOption)
                                <option value="{{ $stackOption->value }}" @selected($project->stack === $stackOption)>{{ $stackOption->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <label class="flex items-center gap-2 text-xs font-medium text-slate-700 min-h-[44px]">
                            <input type="hidden" name="needs_database" value="0">
                            <input type="checkbox" name="needs_database" value="1" @checked($project->needs_database)>
                            Database MySQL
                        </label>
                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold hover:bg-slate-100">
                            Ajukan Perubahan
                        </button>
                    </div>
                </form>
            </section>
        @endif
    </div>

    <div class="space-y-6 min-w-0">
        {{-- Database --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6" aria-labelledby="h-db">
            <h2 id="h-db" class="font-heading text-base font-bold text-[#142559] mb-3">Database</h2>
            @if(! $project->needs_database)
                <p class="text-sm text-slate-600">Proyek ini tidak memakai layanan database MySQL.</p>
            @elseif(! $project->db_name)
                <p class="text-sm text-slate-600">Database akan disiapkan setelah pengajuan disetujui dan situs selesai dibuat.</p>
            @elseif(! $showDatabaseCredentials)
                <p class="text-sm text-slate-700">
                    <span class="inline-block px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-semibold mr-1">Aktif</span>
                    Database MySQL sudah disiapkan untuk proyek ini. Kredensial dikelola admin TEFA JOSS; hubungi admin bila Anda membutuhkan akses.
                </p>
            @else
                <dl class="space-y-2.5 text-sm">
                    <div><dt class="text-xs text-slate-600">DB Host</dt><dd class="font-mono break-all">{{ $dbHost }}</dd></div>
                    <div><dt class="text-xs text-slate-600">Database Name</dt><dd class="font-mono break-all">{{ $project->db_name }}</dd></div>
                    <div><dt class="text-xs text-slate-600">Username</dt><dd class="font-mono break-all">{{ $project->db_username }}</dd></div>
                    <div>
                        <dt class="text-xs text-slate-600">Password</dt>
                        <dd class="flex items-center gap-2">
                            <input type="password" id="db-pass-field" readonly value="{{ $project->db_password }}" autocomplete="off" aria-label="Password database"
                                class="font-mono text-xs bg-slate-100 rounded px-2 py-1 w-full min-w-0">
                            <button type="button" onclick="toggleDbPass()" class="text-xs text-[#223e95] font-semibold shrink-0 min-h-[44px] px-2">Lihat</button>
                        </dd>
                    </div>
                </dl>
                <a href="{{ $phpmyadminUrl }}" target="_blank" rel="noopener"
                    class="mt-4 flex items-center justify-center min-h-[44px] w-full rounded-lg bg-[#223e95] text-sm font-heading font-bold text-white hover:bg-[#142559] transition">
                    Buka phpMyAdmin &rarr;
                </a>
            @endif
        </section>

        {{-- Riwayat yang aman untuk mahasiswa --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6" aria-labelledby="h-history">
            <h2 id="h-history" class="font-heading text-base font-bold text-[#142559] mb-3">Riwayat Status</h2>
            <ol class="space-y-3 max-h-96 pr-1" data-scroll-fade="56">
                @forelse($history as $row)
                    <li class="border-l-2 pl-3 py-0.5 text-xs {{ $toneBorder[$row['summary']['tone']] }}">
                        <div class="font-semibold text-slate-800">{{ $row['summary']['text'] }}</div>
                        <div class="text-slate-600 mt-0.5">{{ $row['log']->created_at->format('d M Y H:i') }}</div>
                    </li>
                @empty
                    <li class="text-xs text-slate-600">Belum ada riwayat.</li>
                @endforelse
            </ol>
        </section>
    </div>
</div>

<script>
    function toggleDbPass() {
        const input = document.getElementById('db-pass-field');
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
    }

    (function () {
        const radios = document.querySelectorAll('.update-radio');
        const zipBox = document.getElementById('update-zip-box');
        const gitBox = document.getElementById('update-git-box');
        if (!radios.length || !zipBox || !gitBox) return;

        function sync() {
            const val = document.querySelector('.update-radio:checked')?.value || 'zip';
            zipBox.style.display = val === 'zip' ? 'block' : 'none';
            gitBox.style.display = val === 'git' ? 'grid' : 'none';
        }
        radios.forEach(r => r.addEventListener('change', sync));
        sync();
    })();

    (function () {
        const clientKey = @json(config('midtrans.client_key'));
        const production = @json((bool) config('midtrans.is_production'));
        const snapToken = @json(session('snap_token'));
        const csrfToken = @json(csrf_token());
        const button = document.getElementById('start-midtrans-payment');
        const script = document.createElement('script');
        script.src = production
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
        script.setAttribute('data-client-key', clientKey || '');

        if (!clientKey || (!snapToken && !button)) return;

        function openSnap(token) {
            window.snap.pay(token, {
                onSuccess: function () { window.location.reload(); },
                onPending: function () { window.location.reload(); },
                onError: function () { alert('Pembayaran belum berhasil. Silakan coba kembali.'); },
            });
        }

        script.onload = function () {
            if (snapToken) openSnap(snapToken);
        };
        document.head.appendChild(script);

        if (button) {
            button.addEventListener('click', async function () {
                button.disabled = true;
                try {
                    if (!window.snap) {
                        await new Promise((resolve, reject) => {
                            script.addEventListener('load', resolve, { once: true });
                            script.addEventListener('error', reject, { once: true });
                        });
                    }
                    const response = await fetch(button.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Sesi pembayaran tidak dapat dibuat.');
                    openSnap(result.token);
                } catch (error) {
                    alert(error.message || 'Sesi pembayaran tidak dapat dibuat.');
                } finally {
                    button.disabled = false;
                }
            });
        }
    })();
</script>
@endsection
