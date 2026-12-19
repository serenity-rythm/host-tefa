@extends('layouts.app')

@section('title', 'Git Actions - '.$project->displayName())

@section('content')
<a href="{{ route('projects.show', $project) }}" class="mb-3 inline-flex items-center min-h-[44px] sm:min-h-0 text-sm text-[#223e95] font-medium hover:underline">&larr; Kembali ke Proyek</a>
<x-page-header :title="'Git Actions - '.$project->displayName()" subtitle="Build dijalankan di runner GitHub, bukan di server hosting.">
    <x-slot:actions>
        <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700">
            {{ $project->git_branch }}
        </span>
    </x-slot:actions>
</x-page-header>

@if(session('success'))
    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
@endif
@if(session('error') || $error)
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">{{ session('error') ?? $error }}</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <section class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-4 sm:p-6">
        <h2 class="font-heading text-base font-bold text-[#142559] mb-2">Build repository proyek</h2>
        <p class="text-sm text-slate-600 mb-4">
            Source harus berupa repository GitHub publik dengan <code>package.json</code>, <code>package-lock.json</code>,
            dan script <code>build</code>. Dependency dipasang memakai <code>npm ci --ignore-scripts</code>.
            Artifact yang dikenali: <code>dist</code>, <code>build</code>, atau <code>public/build</code>.
        </p>
        <p class="text-xs text-slate-500 break-all mb-4">
            Repository: <span class="font-mono">{{ $project->git_url }}</span>
        </p>

        @unless($configured)
            <p class="mb-4 text-sm text-amber-800" role="alert">GitHub Actions belum dikonfigurasi untuk layanan ini.</p>
        @endunless

        <form method="POST" action="{{ route('projects.actions.dispatch', $project) }}">
            @csrf
            <button type="submit" @disabled(! $configured)
                class="inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[#223e95] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#142559] disabled:cursor-not-allowed disabled:opacity-50">
                Jalankan build
            </button>
        </form>

        <p class="mt-4 text-xs text-slate-500">
            Build menjalankan script <code>npm run build</code> dari repository Anda di runner GitHub. Jangan menyimpan secret pada source build.
            Fitur ini menghasilkan artifact saja dan tidak melakukan deploy otomatis.
        </p>
    </section>

    <section class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-6">
        <h2 class="font-heading text-base font-bold text-[#142559] mb-3">Build terakhir</h2>
        @if(! $configured)
            <p class="text-sm text-slate-600">Status tersedia setelah GitHub Actions dikonfigurasi.</p>
        @elseif(! $latestRun)
            <p class="text-sm text-slate-600">Belum ada build untuk proyek ini.</p>
        @else
            <dl class="space-y-2 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Status</dt>
                    <dd class="font-semibold">{{ $latestRun['status'] }}{{ $latestRun['conclusion'] ? ' / '.$latestRun['conclusion'] : '' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Dibuat</dt>
                    <dd>{{ $latestRun['created_at'] }}</dd>
                </div>
            </dl>
            @if($latestRun['status'] === 'completed' && $latestRun['conclusion'] === 'success')
                <a href="{{ route('projects.actions.artifact', $project) }}"
                    class="mt-4 inline-flex items-center justify-center min-h-[44px] w-full rounded-lg border border-[#223e95] px-4 py-2 text-sm font-semibold text-[#223e95] hover:bg-slate-50">
                    Unduh artifact build
                </a>
            @endif
        @endif
        <a href="{{ route('projects.actions.index', $project) }}" class="mt-4 inline-block text-sm text-[#223e95] hover:underline">Muat ulang status</a>
    </section>
</div>
@endsection
