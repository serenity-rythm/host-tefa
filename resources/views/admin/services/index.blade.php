<x-app-layout>
    <x-slot name="header">Layanan pelanggan</x-slot>
    <x-slot name="subtitle">Pantau, suspend, aktifkan, atau ulangi provisioning.</x-slot>

    <div class="tj-card">
        @if ($services->isEmpty())
            <div class="tj-empty">
                <span class="tj-ico"><x-icon name="server" :size="28" /></span>
                <h3>Belum ada layanan</h3>
                <p>Layanan muncul setelah pembayaran pelanggan dikonfirmasi.</p>
            </div>
        @else
            <div class="tj-table-wrap">
                <table class="tj-table">
                    <thead><tr><th>Layanan</th><th>Pemilik</th><th>Status</th><th>Detail teknis</th><th>Berakhir</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($services as $s)
                            @php
                                $actions = match ($s->status) {
                                    'failed', 'pending' => ['provision' => 'Ulangi provisioning'],
                                    'active' => ['suspend' => 'Suspend', 'terminate' => 'Terminate'],
                                    'suspended' => ['unsuspend' => 'Aktifkan', 'terminate' => 'Terminate'],
                                    default => [],
                                };
                                if ($s->type === 'vps' && $s->proxmox_vmid && $s->status === 'active') {
                                    $actions['sync_ip'] = 'Sync IP';
                                }
                            @endphp
                            <tr>
                                <td data-label="Layanan"><div><div class="tj-cell-title">{{ $s->label }}</div><div class="tj-cell-sub">{{ $s->plan->name }}</div></div></td>
                                <td data-label="Pemilik">{{ $s->user->name }}</td>
                                <td data-label="Status"><x-badge :status="$s->status" /></td>
                                <td data-label="Detail teknis">
                                    <div class="tj-cell-sub">
                                        @if ($s->proxmox_vmid) VMID {{ $s->proxmox_vmid }} @endif
                                        @if ($s->aapanel_site_id) Site #{{ $s->aapanel_site_id }} @endif
                                        @if ($s->ip_address) · {{ $s->ip_address }} @endif
                                        @if (! $s->proxmox_vmid && ! $s->aapanel_site_id) - @endif
                                        @if ($s->provision_error)
                                            <div style="color:#b91c1c;max-width:260px;overflow-wrap:anywhere">{{ $s->provision_error }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Berakhir">{{ $s->expires_at?->format('d/m/Y') ?? '-' }}</td>
                                <td data-label="Aksi">
                                    <div class="tj-actions">
                                        @forelse ($actions as $act => $text)
                                            <form method="POST" action="{{ route('admin.services.action', [$s, $act]) }}"
                                                  @if ($act === 'terminate') onsubmit="return confirm('Hapus layanan secara permanen? Data tidak bisa dikembalikan.')" @endif>
                                                @csrf
                                                <button class="tj-btn tj-btn-sm {{ $act === 'terminate' ? 'tj-btn-danger' : 'tj-btn-outline' }}">{{ $text }}</button>
                                            </form>
                                        @empty
                                            <span class="tj-cell-sub">-</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($services->hasPages())<div class="tj-pager">{{ $services->links() }}</div>@endif
        @endif
    </div>
</x-app-layout>
