<x-app-layout>
    <x-slot name="header">Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</x-slot>
    <x-slot name="subtitle">Ringkasan layanan dan tagihan Anda.</x-slot>
    <x-slot name="actions">
        <a href="{{ route('catalog') }}" class="tj-btn tj-btn-accent"><x-icon name="plus" :size="18" /> Pesan layanan</a>
    </x-slot>

    <div class="tj-grid stats">
        <div class="tj-card tj-stat">
            <span class="tj-ico green"><x-icon name="check" /></span>
            <div><div class="tj-stat-val">{{ $activeCount }}</div><div class="tj-stat-lbl">Layanan aktif</div></div>
        </div>
        <div class="tj-card tj-stat">
            <span class="tj-ico"><x-icon name="server" /></span>
            <div><div class="tj-stat-val">{{ $services->count() }}</div><div class="tj-stat-lbl">Total layanan</div></div>
        </div>
        <div class="tj-card tj-stat">
            <span class="tj-ico orange"><x-icon name="wallet" /></span>
            <div><div class="tj-stat-val">{{ $invoices->count() }}</div><div class="tj-stat-lbl">Invoice menunggu</div></div>
        </div>
        <div class="tj-card tj-stat">
            <span class="tj-ico {{ $expiring ? 'red' : '' }}"><x-icon name="clock" /></span>
            <div><div class="tj-stat-val">{{ $expiring }}</div><div class="tj-stat-lbl">Berakhir ≤ 14 hari</div></div>
        </div>
    </div>

    <div class="tj-split" style="margin-top:1rem">
        <section class="tj-stack">
            <div class="tj-card">
                <div class="tj-card-head">
                    <h2 class="tj-card-title">Layanan saya</h2>
                    @if ($services->isNotEmpty())
                        <a href="{{ route('services.index') }}" class="tj-sm">Lihat semua</a>
                    @endif
                </div>

                @if ($services->isEmpty())
                    <div class="tj-empty">
                        <span class="tj-ico"><x-icon name="server" :size="28" /></span>
                        <h3>Belum ada layanan</h3>
                        <p>Pilih paket VPS atau shared hosting. Layanan aktif otomatis setelah pembayaran diverifikasi.</p>
                        <div class="tj-actions" style="justify-content:center">
                            <a href="{{ route('catalog', ['type' => 'vps']) }}" class="tj-btn tj-btn-primary">Lihat paket VPS</a>
                            <a href="{{ route('catalog', ['type' => 'shared']) }}" class="tj-btn tj-btn-outline">Lihat paket hosting</a>
                        </div>
                    </div>
                @else
                    <div class="tj-pad">
                        <div class="tj-grid cards">
                            @foreach ($services->take(4) as $service)
                                <x-service-card :service="$service" />
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <aside class="tj-stack">
            <div class="tj-card">
                <div class="tj-card-head"><h2 class="tj-card-title">Tagihan menunggu</h2></div>
                @if ($invoices->isEmpty())
                    <div class="tj-pad tj-muted tj-sm">Tidak ada tagihan yang perlu dibayar.</div>
                @else
                    <ul class="tj-list">
                        @foreach ($invoices as $inv)
                            <li>
                                <div>
                                    <div class="tj-cell-title">{{ $inv->number }}</div>
                                    <div class="tj-cell-sub">{{ $inv->order->plan->name }} · Rp {{ number_format($inv->amount, 0, ',', '.') }}</div>
                                </div>
                                <a href="{{ route('invoices.show', $inv) }}" class="tj-btn tj-btn-sm {{ $inv->status === 'unpaid' ? 'tj-btn-accent' : 'tj-btn-outline' }}">
                                    {{ $inv->status === 'unpaid' ? 'Bayar' : 'Lihat' }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="tj-card tj-pad">
                <h2 class="tj-card-title" style="margin-bottom:.9rem">Cara memesan</h2>
                <ol class="tj-steps">
                    <li><div><strong>Pilih paket</strong><span>Tentukan VPS atau shared hosting.</span></div></li>
                    <li><div><strong>Transfer & unggah bukti</strong><span>Ke {{ config('tefa.bank.name') }} {{ config('tefa.bank.number') }}.</span></div></li>
                    <li><div><strong>Layanan aktif otomatis</strong><span>Setelah admin memverifikasi pembayaran.</span></div></li>
                </ol>
            </div>
        </aside>
    </div>
</x-app-layout>
