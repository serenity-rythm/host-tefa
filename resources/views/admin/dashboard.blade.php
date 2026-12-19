<x-app-layout>
    <x-slot name="header">Dashboard admin</x-slot>
    <x-slot name="subtitle">Ringkasan operasional TEFA hosting.</x-slot>

    <div class="tj-grid stats">
        <div class="tj-card tj-stat">
            <span class="tj-ico"><x-icon name="users" /></span>
            <div><div class="tj-stat-val">{{ $customers }}</div><div class="tj-stat-lbl">Pelanggan</div></div>
        </div>
        <div class="tj-card tj-stat">
            <span class="tj-ico green"><x-icon name="server" /></span>
            <div><div class="tj-stat-val">{{ $activeServices }}</div><div class="tj-stat-lbl">Layanan aktif</div></div>
        </div>
        <div class="tj-card tj-stat">
            <span class="tj-ico orange"><x-icon name="receipt" /></span>
            <div><div class="tj-stat-val">{{ $pendingInvoices }}</div><div class="tj-stat-lbl">Perlu verifikasi</div></div>
        </div>
        <div class="tj-card tj-stat">
            <span class="tj-ico {{ $failedServices ? 'red' : '' }}"><x-icon name="alert" /></span>
            <div><div class="tj-stat-val">{{ $failedServices }}</div><div class="tj-stat-lbl">Provisioning gagal</div></div>
        </div>
        <div class="tj-card tj-stat">
            <span class="tj-ico"><x-icon name="wallet" /></span>
            <div><div class="tj-stat-val" style="font-size:1.2rem">Rp {{ number_format($revenue, 0, ',', '.') }}</div><div class="tj-stat-lbl">Pendapatan bulan ini</div></div>
        </div>
    </div>

    <div class="tj-split" style="margin-top:1rem">
        <section class="tj-stack">
            <div class="tj-card">
                <div class="tj-card-head"><h2 class="tj-card-title">Pendapatan 6 bulan terakhir</h2></div>
                <div class="tj-pad">
                    <div class="tj-bars" role="img" aria-label="Grafik pendapatan: {{ $months->map(fn ($m) => $m['label'].' Rp '.number_format($m['total'], 0, ',', '.'))->implode(', ') }}">
                        @foreach ($months as $m)
                            <div class="tj-bar {{ $loop->last ? 'current' : '' }}">
                                <b>{{ $m['total'] >= 1000000 ? rtrim(rtrim(number_format($m['total'] / 1000000, 1), '0'), '.').' jt' : ($m['total'] >= 1000 ? round($m['total'] / 1000).' rb' : $m['total']) }}</b>
                                <i style="height: {{ max(2, round($m['total'] / $maxMonth * 100)) }}%"></i>
                                <span>{{ $m['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="tj-card">
                <div class="tj-card-head">
                    <h2 class="tj-card-title">Menunggu verifikasi pembayaran</h2>
                    <a href="{{ route('admin.invoices.index', ['status' => 'pending_verification']) }}" class="tj-sm">Kelola</a>
                </div>
                @forelse ($pending as $inv)
                    @if ($loop->first)<ul class="tj-list">@endif
                    <li>
                        <div><div class="tj-cell-title">{{ $inv->number }}</div><div class="tj-cell-sub">{{ $inv->user->name }} · Rp {{ number_format($inv->amount, 0, ',', '.') }}</div></div>
                        <a href="{{ route('admin.invoices.index', ['status' => 'pending_verification']) }}" class="tj-btn tj-btn-sm tj-btn-outline">Periksa</a>
                    </li>
                    @if ($loop->last)</ul>@endif
                @empty
                    <div class="tj-pad tj-muted tj-sm">Tidak ada pembayaran yang menunggu.</div>
                @endforelse
            </div>
        </section>

        <aside class="tj-stack">
            <div class="tj-card">
                <div class="tj-card-head"><h2 class="tj-card-title">Provisioning gagal</h2></div>
                @forelse ($failed as $s)
                    @if ($loop->first)<ul class="tj-list">@endif
                    <li>
                        <div><div class="tj-cell-title">{{ $s->label }}</div><div class="tj-cell-sub">{{ $s->user->name }}</div></div>
                        <a href="{{ route('admin.services.index') }}" class="tj-btn tj-btn-sm tj-btn-outline">Tangani</a>
                    </li>
                    @if ($loop->last)</ul>@endif
                @empty
                    <div class="tj-pad tj-muted tj-sm">Semua layanan berjalan baik.</div>
                @endforelse
            </div>

            <div class="tj-card">
                <div class="tj-card-head"><h2 class="tj-card-title">Berakhir ≤ 7 hari</h2></div>
                @forelse ($expiring as $s)
                    @if ($loop->first)<ul class="tj-list">@endif
                    <li>
                        <div><div class="tj-cell-title">{{ $s->label }}</div><div class="tj-cell-sub">{{ $s->user->name }}</div></div>
                        <span class="tj-sm tj-days-warn">{{ $s->expires_at->format('d/m/Y') }}</span>
                    </li>
                    @if ($loop->last)</ul>@endif
                @empty
                    <div class="tj-pad tj-muted tj-sm">Tidak ada layanan yang segera berakhir.</div>
                @endforelse
            </div>

            <div class="tj-grid tiles">
                <a href="{{ route('admin.actions.index') }}" class="tj-tile"><span class="tj-ico"><x-icon name="code" /></span><span>Git Actions<small>Build frontend di runner GitHub</small></span></a>
                <a href="{{ route('admin.plans.create') }}" class="tj-tile"><span class="tj-ico"><x-icon name="tag" /></span><span>Plan baru<small>Tambah paket</small></span></a>
                <a href="{{ route('admin.users.index') }}" class="tj-tile"><span class="tj-ico orange"><x-icon name="users" /></span><span>Pengguna<small>Atur harga internal</small></span></a>
            </div>
        </aside>
    </div>
</x-app-layout>
