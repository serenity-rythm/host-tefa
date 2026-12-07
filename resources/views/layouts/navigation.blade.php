@php
    $user = auth()->user();

    if ($user->isAdmin()) {
        $pending = \App\Models\Invoice::where('status', 'pending_verification')->count();
        $groups = [
            'Ringkasan' => [
                ['admin.dashboard', 'Dashboard', 'grid', ['admin.dashboard'], null],
            ],
            'Pengelolaan' => [
                ['admin.invoices.index', 'Invoice & pembayaran', 'receipt', ['admin.invoices.*'], $pending ?: null],
                ['admin.services.index', 'Layanan pelanggan', 'server', ['admin.services.*'], null],
                ['admin.plans.index', 'Paket / plan', 'tag', ['admin.plans.*'], null],
                ['admin.users.index', 'Pengguna', 'users', ['admin.users.*'], null],
            ],
        ];
    } else {
        $groups = [
            'Menu' => [
                ['dashboard', 'Dashboard', 'grid', ['dashboard'], null],
                ['services.index', 'Layanan saya', 'server', ['services.*'], null],
                ['catalog', 'Pesan layanan baru', 'plus', ['catalog', 'orders.*'], null],
                ['invoices.index', 'Invoice', 'receipt', ['invoices.*'], null],
            ],
        ];
    }
@endphp

<aside class="tj-sidebar" id="sidebar" aria-label="Menu utama">
    <div class="tj-side-brand">
        <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('tefa.name') }}">
        <div>
            <strong>{{ config('tefa.name') }}</strong>
            <span>Jaringan Optimalisasi Sistem dan Solusi</span>
        </div>
        <button type="button" class="tj-side-close" aria-label="Tutup menu" onclick="document.body.classList.remove('tj-nav-open')"><x-icon name="x" /></button>
    </div>

    <nav class="tj-side-nav">
        @foreach ($groups as $title => $items)
            <div class="tj-side-group">{{ $title }}</div>
            @foreach ($items as [$route, $label, $icon, $patterns, $badge])
                <a href="{{ route($route) }}" class="tj-nav-item {{ request()->routeIs(...$patterns) ? 'active' : '' }}"
                   @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
                    <x-icon :name="$icon" />
                    <span>{{ $label }}</span>
                    @if ($badge)
                        <span class="tj-nav-count" aria-label="{{ $badge }} menunggu">{{ $badge }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach

        <div class="tj-side-group">Akun</div>
        <a href="{{ route('profile.edit') }}" class="tj-nav-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <x-icon name="user" /><span>Profil saya</span>
        </a>
        <a href="{{ route('home') }}" class="tj-nav-item">
            <x-icon name="globe" /><span>Lihat website</span>
        </a>
    </nav>

    <div class="tj-side-foot">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="tj-nav-item"><x-icon name="logout" /><span>Keluar</span></button>
        </form>
    </div>
</aside>
