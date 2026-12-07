<x-app-layout>
    <x-slot name="header">Paket / plan</x-slot>
    <x-slot name="subtitle">Atur paket VPS dan hosting yang dijual.</x-slot>
    <x-slot name="actions"><a href="{{ route('admin.plans.create') }}" class="tj-btn tj-btn-accent"><x-icon name="plus" :size="18" /> Plan baru</a></x-slot>

    <div class="tj-card">
        @if ($plans->isEmpty())
            <div class="tj-empty">
                <span class="tj-ico"><x-icon name="tag" :size="28" /></span>
                <h3>Belum ada plan</h3>
                <p>Buat plan pertama, atau jalankan <code>php artisan db:seed</code> untuk contoh data.</p>
                <a href="{{ route('admin.plans.create') }}" class="tj-btn tj-btn-primary">Buat plan</a>
            </div>
        @else
            <div class="tj-table-wrap">
                <table class="tj-table">
                    <thead><tr><th>Paket</th><th>Jenis</th><th>Spesifikasi</th><th>Harga</th><th>Internal</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($plans as $p)
                            <tr>
                                <td data-label="Paket"><div><div class="tj-cell-title">{{ $p->name }}</div><div class="tj-cell-sub">{{ $p->description }}</div></div></td>
                                <td data-label="Jenis"><span class="tj-badge {{ $p->type === 'vps' ? 'b-blue' : 'b-orange' }}">{{ $p->type === 'vps' ? 'VPS' : 'Hosting' }}</span></td>
                                <td data-label="Spesifikasi">{{ $p->type === 'vps' ? $p->cpu_cores.' vCPU · '.$p->ram_mb.' MB · ' : '' }}{{ $p->disk_gb }} GB</td>
                                <td data-label="Harga">Rp {{ number_format($p->price_monthly, 0, ',', '.') }}</td>
                                <td data-label="Internal">{{ $p->internal_price_monthly !== null ? 'Rp '.number_format($p->internal_price_monthly, 0, ',', '.') : '-' }}</td>
                                <td data-label="Status"><span class="tj-badge {{ $p->is_active ? 'b-ok' : 'b-gray' }}">{{ $p->is_active ? 'Tampil' : 'Disembunyikan' }}</span></td>
                                <td data-label="">
                                    <div class="tj-actions">
                                        <a href="{{ route('admin.plans.edit', $p) }}" class="tj-btn tj-btn-outline tj-btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.plans.destroy', $p) }}" onsubmit="return confirm('Hapus plan ini?')">
                                            @csrf @method('DELETE')
                                            <button class="tj-btn tj-btn-danger tj-btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>
