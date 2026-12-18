@extends('layouts.app')

@section('title', 'Admin Review: '.$project->displayName().' - TEFA JOSS')

@section('content')
<a href="{{ route('admin.projects.index') }}" class="mb-3 inline-flex items-center min-h-[44px] sm:min-h-0 text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke Daftar Pengajuan</a>
<x-page-header :title="$project->displayName()" :subtitle="($project->group_name ?: 'Perorangan').' • Diajukan oleh '.$project->user->name.' ('.$project->user->email.')'">
    <x-slot:actions>
        <span class="inline-flex items-center rounded-full px-3 py-1.5 text-xs font-semibold {{ $project->account_type === 'mahasiswa' ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
            {{ $project->account_type === 'mahasiswa' ? 'Mahasiswa' : 'Umum' }}
        </span>
        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold {{ $project->status->chipClasses() }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $project->status->dotClasses() }}"></span>{{ $project->status->label() }}
        </span>
    </x-slot:actions>
</x-page-header>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6 min-w-0">
        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6">
            <h2 class="font-heading text-base font-bold text-[#142559] mb-4">Detail Pengajuan</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-slate-600">Subdomain Diminta</dt>
                    <dd class="font-mono font-semibold text-[#223e95]">{{ $project->fullDomain() }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Stack</dt>
                    <dd class="font-medium">{{ $project->stack->label() }} @if($project->stack->usesPhp()) (PHP {{ $project->php_version }}) @endif</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Identitas Kelompok</dt>
                    <dd>{{ $project->group_name ?: 'Perorangan' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Anggota Kelompok</dt>
                    <dd>{{ $project->team_members ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Kebutuhan Database</dt>
                    <dd>{{ $project->needs_database ? 'Ya (MySQL)' : 'Tidak' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-slate-600">Sumber Kode</dt>
                    <dd class="mt-1">
                        @include('admin.projects._source-review', [
                            'review' => $sourceReview,
                            'downloadUrl' => route('admin.projects.zip', $project),
                        ])
                    </dd>
                </div>
                @if($project->description)
                    <div class="sm:col-span-2">
                        <dt class="text-slate-600">Deskripsi</dt>
                        <dd class="mt-0.5 text-slate-700">{{ $project->description }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        @if($project->last_error)
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <strong>Error Terakhir:</strong> {{ $project->last_error }}
            </div>
        @endif

        @if($pendingUpdate)
            <section class="bg-white border border-amber-300 rounded-2xl p-4 sm:p-6" aria-labelledby="h-upd">
                <h2 id="h-upd" class="font-heading text-base font-bold text-[#142559] mb-1">Pengajuan Upload Ulang Kode</h2>
                <p class="text-xs text-slate-600 mb-4">Situs tetap berjalan dengan versi lama sampai Anda menyetujui. Setelah disetujui, sumber kode diganti dan re-deploy masuk ke Queue Worker.</p>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm mb-4">
                    <div class="sm:col-span-2 min-w-0">
                        <dt class="text-slate-600">Sumber kode baru</dt>
                        <dd class="mt-1">
                            @include('admin.projects._source-review', [
                                'review' => $pendingSourceReview,
                                'downloadUrl' => route('admin.projects.update-request.zip', [$project, $pendingUpdate]),
                            ])
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-600">Dikirim</dt>
                        <dd>{{ $pendingUpdate->created_at->format('d M Y H:i') }}</dd>
                    </div>
                    @if($pendingUpdate->start_command)
                        <div class="min-w-0">
                            <dt class="text-slate-600">Start Command</dt>
                            <dd class="font-mono text-xs break-all">{{ $pendingUpdate->start_command }}</dd>
                        </div>
                    @endif
                    @if($pendingUpdate->note)
                        <div class="sm:col-span-2">
                            <dt class="text-slate-600">Catatan mahasiswa</dt>
                            <dd class="break-words">{{ $pendingUpdate->note }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <form method="POST" action="{{ route('admin.projects.update-request.approve', [$project, $pendingUpdate]) }}">
                        @csrf
                        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-emerald-700 py-2.5 text-sm font-heading font-bold text-white hover:bg-emerald-800 transition">
                            Setujui &amp; Re-deploy
                        </button>
                    </form>

                    <form method="POST" action="{{ route('admin.projects.update-request.reject', [$project, $pendingUpdate]) }}" class="space-y-2">
                        @csrf
                        <label for="upd-reason" class="block text-xs font-medium text-slate-700">Alasan penolakan *</label>
                        <textarea id="upd-reason" name="rejection_reason" rows="2" required placeholder="Misal: file .env ikut terunggah"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('rejection_reason') }}</textarea>
                        <button type="submit" class="w-full min-h-[44px] rounded-lg bg-rose-700 py-2 text-sm font-heading font-bold text-white hover:bg-rose-800 transition">
                            Tolak Upload Ulang
                        </button>
                    </form>
                </div>
            </section>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6">
            <h2 class="font-heading text-base font-bold text-[#142559] mb-4">Log Provisioning &amp; Aktivitas</h2>
            <div class="space-y-3 max-h-[32rem]" data-scroll-fade="64">
                @forelse($project->deploymentLogs as $log)
                    <div class="border border-slate-200 rounded-lg p-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                            <span class="font-semibold uppercase {{ in_array($log->status, ['failed', 'error'], true) ? 'text-rose-700' : ($log->status === 'success' ? 'text-emerald-700' : 'text-[#223e95]') }}">
                                {{ $log->action }} ({{ $log->status }})
                            </span>
                            <span class="text-slate-600">{{ $log->created_at->format('d M Y H:i:s') }}</span>
                        </div>
                        <p class="text-slate-700 break-words">{{ $log->message }}</p>
                        @if($log->output)
                            <pre class="mt-2 bg-[#0f172a] text-sky-100 rounded p-2 overflow-x-auto whitespace-pre-wrap">{{ $log->output }}</pre>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-600">Belum ada log.</p>
                @endforelse
            </div>
        </div>

        @if($project->updateRequests->where('status', '!=', 'pending')->isNotEmpty())
            <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6" aria-labelledby="h-updhist">
                <h2 id="h-updhist" class="font-heading text-base font-bold text-[#142559] mb-4">Riwayat Pengajuan Upload Ulang</h2>
                <ul class="space-y-2 text-xs">
                    @foreach($project->updateRequests->where('status', '!=', 'pending') as $req)
                        <li class="border border-slate-200 rounded-lg p-3">
                            <div class="flex flex-wrap items-center justify-between gap-1">
                                <span class="font-semibold text-slate-800">{{ $req->statusLabel() }}</span>
                                <span class="text-slate-600">{{ $req->created_at->format('d M Y H:i') }}</span>
                            </div>
                            <div class="mt-1 text-slate-700 break-all">{{ $req->sourceSummary() }}</div>
                            @if($req->rejection_reason)
                                <div class="mt-1 text-rose-800">Alasan: {{ $req->rejection_reason }}</div>
                            @endif
                            @if($req->reviewer)
                                <div class="mt-1 text-slate-600">Oleh {{ $req->reviewer->name }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <div class="space-y-6 min-w-0">
        @if(in_array($project->status, [\App\Enums\ProjectStatus::PendingApproval, \App\Enums\ProjectStatus::Rejected], true))
            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6 space-y-4">
                <h2 class="font-heading text-base font-bold text-[#142559]">Keputusan Verifikasi</h2>

                <form method="POST" action="{{ route('admin.projects.approve', $project) }}">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] rounded-lg bg-emerald-700 py-2.5 text-sm font-heading font-bold text-white hover:bg-emerald-800 transition">
                        Approve &amp; Masukkan ke Queue Deploy
                    </button>
                </form>

                <hr class="border-slate-200">

                <form method="POST" action="{{ route('admin.projects.reject', $project) }}" class="space-y-3">
                    @csrf
                    <label for="rej-reason" class="block text-xs font-medium text-slate-700">Catatan Alasan Penolakan *</label>
                    <textarea id="rej-reason" name="rejection_reason" rows="3" required
                        placeholder="Misal: Nama subdomain tidak sesuai format kelompok"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('rejection_reason') }}</textarea>
                    <button type="submit" class="w-full min-h-[44px] rounded-lg bg-rose-700 py-2 text-sm font-heading font-bold text-white hover:bg-rose-800 transition">
                        Reject Pengajuan
                    </button>
                </form>
            </div>
        @endif

        @if($project->status === \App\Enums\ProjectStatus::Failed)
            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6">
                <h2 class="font-heading text-base font-bold text-[#142559] mb-3">Ulangi Provisioning</h2>
                <form method="POST" action="{{ route('admin.projects.retry', $project) }}">
                    @csrf
                    <button type="submit" class="w-full min-h-[44px] rounded-lg bg-[#223e95] py-2.5 text-sm font-heading font-bold text-white hover:bg-[#142559] transition">
                        Retry Queue Job
                    </button>
                </form>
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6">
            <h2 class="font-heading text-base font-bold text-[#142559] mb-2">Resource VM 2 (aaPanel)</h2>
            <dl class="space-y-2 text-xs">
                <div>
                    <dt class="text-slate-600">aaPanel Site ID</dt>
                    <dd class="font-mono">{{ $project->aapanel_site_id ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Folder VM 2</dt>
                    <dd class="font-mono break-all">{{ $project->remote_path ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">App Port</dt>
                    <dd class="font-mono">{{ $project->app_port ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Database MySQL</dt>
                    <dd class="font-mono">{{ $project->db_name ?: '-' }}</dd>
                </div>
            </dl>
        </div>

        <div class="bg-white border border-rose-200 rounded-2xl p-4 sm:p-6">
            <h2 class="font-heading text-base font-bold text-rose-700 mb-1">Pemeliharaan Akhir Semester</h2>
            <p class="text-xs text-slate-600 mb-4">
                Menghapus proyek akan menghentikan service, menghapus website, folder proyek, dan database di aaPanel VM 2 secara otomatis.
            </p>
            <form method="POST" action="{{ route('admin.projects.destroy', $project) }}">
                @csrf
                @method('DELETE')
                <button type="submit" data-hold-confirm data-hold-duration="1800" title="Tahan untuk menghapus permanen" class="w-full min-h-[44px] rounded-lg border border-rose-300 bg-rose-50 py-2 text-sm font-heading font-bold text-rose-700 hover:bg-rose-100 transition">
                    Hapus Proyek &amp; Bersihkan VM 2
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
