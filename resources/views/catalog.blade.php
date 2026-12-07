<x-app-layout>
    <x-slot name="header">Pesan layanan baru</x-slot>
    <x-slot name="subtitle">Pilih paket yang sesuai kebutuhan Anda.{{ $user->isInternal() ? ' Harga internal kampus sudah diterapkan.' : '' }}</x-slot>

    <div class="tj-chips" style="margin-bottom:1.25rem" role="group" aria-label="Filter jenis layanan">
        <a href="{{ route('catalog') }}" class="tj-chip {{ ! $type ? 'active' : '' }}">Semua</a>
        <a href="{{ route('catalog', ['type' => 'vps']) }}" class="tj-chip {{ $type === 'vps' ? 'active' : '' }}"><x-icon name="server" :size="16" /> VPS</a>
        <a href="{{ route('catalog', ['type' => 'shared']) }}" class="tj-chip {{ $type === 'shared' ? 'active' : '' }}"><x-icon name="cube" :size="16" /> Shared hosting</a>
    </div>

    @if ($vps->isEmpty() && $shared->isEmpty())
        <div class="tj-card tj-empty">
            <span class="tj-ico"><x-icon name="tag" :size="28" /></span>
            <h3>Belum ada paket tersedia</h3>
            <p>Paket belum dibuat oleh admin. Silakan kembali lagi nanti.</p>
        </div>
    @endif

    @if ($vps->isNotEmpty())
        <section style="margin-bottom:2rem">
            <h2 class="tj-card-title" style="font-size:1.15rem;margin-bottom:.25rem">VPS</h2>
            <p class="tj-muted tj-sm" style="margin-bottom:1rem">Server virtual dengan akses root, cocok untuk aplikasi dan project sendiri.</p>
            <div class="tj-grid plans">
                @foreach ($vps as $plan)
                    <x-plan-card :plan="$plan" :price="$plan->priceFor($user)" :internal="$user->isInternal()" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($shared->isNotEmpty())
        <section>
            <h2 class="tj-card-title" style="font-size:1.15rem;margin-bottom:.25rem">Shared hosting</h2>
            <p class="tj-muted tj-sm" style="margin-bottom:1rem">Hosting siap pakai (PHP + MySQL + FTP) untuk website tanpa perlu mengurus server.</p>
            <div class="tj-grid plans">
                @foreach ($shared as $plan)
                    <x-plan-card :plan="$plan" :price="$plan->priceFor($user)" :internal="$user->isInternal()" />
                @endforeach
            </div>
        </section>
    @endif
</x-app-layout>
