<x-app-layout>
    <x-slot name="header">Git Actions</x-slot>
    <x-slot name="subtitle">Build frontend di GitHub Actions; server aplikasi tidak menjalankan npm install atau build.</x-slot>
    <x-slot name="actions">
        <a href="{{ route('admin.dashboard') }}" class="tj-btn tj-btn-outline">Kembali ke dashboard</a>
    </x-slot>

    <section class="tj-card tj-pad">
        <div class="tj-card-head">
            <div>
                <h2 class="tj-card-title">Build frontend</h2>
                <p class="tj-sm tj-muted" style="margin-top:.35rem">
                    Repository <strong>{{ $repository }}</strong> · workflow <code>{{ $workflow }}</code> · branch <code>{{ $ref }}</code>
                </p>
            </div>
        </div>

        <p class="tj-sm tj-muted">
            Workflow menginstal dependency dengan lifecycle scripts dinonaktifkan, menjalankan build di runner GitHub,
            lalu menyimpan <code>public/build</code> sebagai artifact selama 7 hari. Ini tidak melakukan deploy otomatis.
        </p>

        @if (! $configured)
            <p role="alert" class="tj-sm" style="margin-top:1rem;color:#b45309">
                GitHub Actions belum dikonfigurasi. Isi <code>GITHUB_ACTIONS_TOKEN</code> pada environment server.
            </p>
        @elseif ($error)
            <p role="alert" class="tj-sm" style="margin-top:1rem;color:#b45309">{{ $error }}</p>
        @endif

        <form method="POST" action="{{ route('admin.actions.dispatch') }}" style="margin-top:1rem">
            @csrf
            <button type="submit" class="tj-btn tj-btn-primary" @disabled(! $configured)>
                <x-icon name="bolt" :size="18" /> Jalankan build
            </button>
        </form>
    </section>

    <section class="tj-card" style="margin-top:1rem">
        <div class="tj-card-head">
            <h2 class="tj-card-title">Riwayat workflow</h2>
            <a href="{{ route('admin.actions.index') }}" class="tj-sm">Muat ulang</a>
        </div>

        @if (! $configured)
            <div class="tj-pad tj-muted tj-sm">Riwayat tersedia setelah integrasi GitHub dikonfigurasi.</div>
        @elseif ($runs === [])
            <div class="tj-pad tj-muted tj-sm">Belum ada run untuk branch yang dikonfigurasi.</div>
        @else
            <ul class="tj-list">
                @foreach ($runs as $run)
                    <li>
                        <div>
                            <div class="tj-cell-title">
                                <a href="{{ $run['html_url'] }}" target="_blank" rel="noopener noreferrer">
                                    #{{ $run['run_number'] }} · {{ $run['name'] }}
                                </a>
                            </div>
                            <div class="tj-cell-sub">
                                {{ $run['branch'] }} · {{ $run['status'] }}{{ $run['conclusion'] ? ' / '.$run['conclusion'] : '' }}
                                · {{ $run['created_at'] }}
                            </div>
                        </div>
                        <x-icon :name="$run['conclusion'] === 'success' ? 'check' : ($run['conclusion'] === 'failure' ? 'alert' : 'clock')" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-app-layout>
