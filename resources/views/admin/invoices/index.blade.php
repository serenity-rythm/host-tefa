<x-app-layout>
    <x-slot name="header">Invoice &amp; pembayaran</x-slot>
    <x-slot name="subtitle">Verifikasi bukti transfer pelanggan.</x-slot>

    @php
        $current = request('status');
        $filters = ['' => 'Semua', 'pending_verification' => 'Perlu verifikasi', 'unpaid' => 'Belum dibayar', 'paid' => 'Lunas', 'cancelled' => 'Dibatalkan'];
    @endphp

    <div class="tj-chips" style="margin-bottom:1rem" role="group" aria-label="Filter status">
        @foreach ($filters as $key => $text)
            <a href="{{ $key ? route('admin.invoices.index', ['status' => $key]) : route('admin.invoices.index') }}" class="tj-chip {{ (string) $current === (string) $key ? 'active' : '' }}">{{ $text }}</a>
        @endforeach
    </div>

    <div class="tj-card">
        @if ($invoices->isEmpty())
            <div class="tj-empty">
                <span class="tj-ico"><x-icon name="receipt" :size="28" /></span>
                <h3>Tidak ada invoice</h3>
                <p>Tidak ada data untuk filter ini.</p>
            </div>
        @else
            <div class="tj-table-wrap">
                <table class="tj-table">
                    <thead><tr><th>Invoice</th><th>Pelanggan</th><th>Layanan</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($invoices as $inv)
                            <tr>
                                <td data-label="Invoice"><div><div class="tj-cell-title">{{ $inv->number }}</div><div class="tj-cell-sub">{{ $inv->created_at->format('d/m/Y') }}</div></div></td>
                                <td data-label="Pelanggan"><div>{{ $inv->user->name }}<div class="tj-cell-sub">{{ $inv->user->email }} · {{ $inv->user->customer_type === 'internal' ? 'internal' : 'publik' }}</div></div></td>
                                <td data-label="Layanan"><div>{{ $inv->order->plan->name }}<div class="tj-cell-sub">{{ $inv->order->label }} · {{ $inv->service_id ? 'perpanjangan' : 'order baru' }}</div></div></td>
                                <td data-label="Jumlah">Rp {{ number_format($inv->amount, 0, ',', '.') }}</td>
                                <td data-label="Status"><x-badge :status="$inv->status" /></td>
                                <td data-label="Aksi">
                                    <div class="tj-actions">
                                        @if ($inv->proofUrl())
                                            <a href="{{ $inv->proofUrl() }}" target="_blank" rel="noopener" class="tj-btn tj-btn-outline tj-btn-sm">Lihat bukti</a>
                                        @endif
                                        @if ($inv->status === 'pending_verification')
                                            <form method="POST" action="{{ route('admin.invoices.confirm', $inv) }}" onsubmit="return confirm('Konfirmasi pembayaran ini?')">
                                                @csrf
                                                <button class="tj-btn tj-btn-success tj-btn-sm">Konfirmasi</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.invoices.reject', $inv) }}" class="tj-inline-form">
                                                @csrf
                                                <input name="admin_note" required placeholder="Alasan penolakan" aria-label="Alasan penolakan" class="tj-input tj-input-sm" style="width:170px">
                                                <button class="tj-btn tj-btn-danger tj-btn-sm">Tolak</button>
                                            </form>
                                        @elseif ($inv->status === 'unpaid' && $inv->admin_note)
                                            <span class="tj-cell-sub">Ditolak: {{ $inv->admin_note }}</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($invoices->hasPages())<div class="tj-pager">{{ $invoices->links() }}</div>@endif
        @endif
    </div>
</x-app-layout>
