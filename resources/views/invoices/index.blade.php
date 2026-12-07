<x-app-layout>
    <x-slot name="header">Invoice</x-slot>
    <x-slot name="subtitle">Riwayat tagihan dan status pembayaran.</x-slot>

    <div class="tj-card">
        @if ($invoices->isEmpty())
            <div class="tj-empty">
                <span class="tj-ico"><x-icon name="receipt" :size="28" /></span>
                <h3>Belum ada invoice</h3>
                <p>Invoice muncul setelah Anda memesan layanan.</p>
                <a href="{{ route('catalog') }}" class="tj-btn tj-btn-primary">Pesan layanan</a>
            </div>
        @else
            <div class="tj-table-wrap">
                <table class="tj-table">
                    <thead>
                        <tr><th>Invoice</th><th>Layanan</th><th>Jumlah</th><th>Status</th><th>Jatuh tempo</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $inv)
                            <tr>
                                <td data-label="Invoice"><div class="tj-cell-title">{{ $inv->number }}</div></td>
                                <td data-label="Layanan"><div>{{ $inv->order->plan->name }}<div class="tj-cell-sub">{{ $inv->order->label }}</div></div></td>
                                <td data-label="Jumlah">Rp {{ number_format($inv->amount, 0, ',', '.') }}</td>
                                <td data-label="Status"><x-badge :status="$inv->status" /></td>
                                <td data-label="Jatuh tempo">{{ $inv->due_at->format('d/m/Y') }}</td>
                                <td data-label="" class="tj-right">
                                    <a href="{{ route('invoices.show', $inv) }}" class="tj-btn tj-btn-sm {{ $inv->status === 'unpaid' ? 'tj-btn-accent' : 'tj-btn-outline' }}">{{ $inv->status === 'unpaid' ? 'Bayar' : 'Detail' }}</a>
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
