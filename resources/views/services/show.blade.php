<x-app-layout>
    <x-slot name="header">{{ $service->label }}</x-slot>
    <x-slot name="subtitle">{{ $service->plan->name }} · {{ $service->type === 'vps' ? 'VPS' : 'Shared hosting' }}</x-slot>
    <x-slot name="actions">
        <a href="{{ route('services.index') }}" class="tj-btn tj-btn-outline">Kembali</a>
        @if (in_array($service->status, ['active', 'suspended']))
            <form method="POST" action="{{ route('services.renew', $service) }}">
                @csrf
                <button class="tj-btn tj-btn-accent">Perpanjang</button>
            </form>
        @endif
    </x-slot>

    @php
        $cred = $service->credentials ?? [];
        $days = $service->expires_at ? (int) ceil(now()->diffInDays($service->expires_at, false)) : null;
    @endphp

    @if (in_array($service->status, ['pending', 'provisioning']))
        <div class="tj-alert tj-alert-warn" role="status"><x-icon name="clock" :size="18" /><div>Layanan sedang disiapkan. Muat ulang halaman ini beberapa menit lagi.</div></div>
    @elseif ($service->status === 'failed')
        <div class="tj-alert tj-alert-bad" role="alert"><x-icon name="alert" :size="18" /><div>Penyiapan layanan mengalami kendala. Admin akan memprosesnya ulang.</div></div>
    @elseif ($service->status === 'suspended')
        <div class="tj-alert tj-alert-warn" role="alert"><x-icon name="alert" :size="18" /><div>Layanan ditangguhkan karena masa aktif habis. Perpanjang untuk mengaktifkan kembali.</div></div>
    @endif

    <div class="tj-split">
        <section class="tj-stack">
            @if ($cred && in_array($service->status, ['active', 'suspended']))
                <div class="tj-card">
                    <div class="tj-card-head"><h2 class="tj-card-title">Akses {{ $service->type === 'vps' ? 'VPS' : 'hosting' }}</h2></div>
                    <div class="tj-pad tj-dl">
                        @if ($service->type === 'vps')
                            @foreach ([['Username', $cred['username'] ?? '-'], ['Password', $cred['password'] ?? '-'], ['Perintah SSH', 'ssh '.($cred['username'] ?? 'user').'@'.($service->ip_address ?? 'IP-SERVER')]] as [$k, $v])
                                <div><dt>{{ $k }}</dt><dd><div class="tj-copy"><code>{{ $v }}</code><button type="button" class="tj-btn tj-btn-outline tj-btn-sm" data-copy="{{ $v }}">Salin</button></div></dd></div>
                            @endforeach
                        @else
                            @foreach ([['FTP user', $cred['ftp_user'] ?? '-'], ['FTP password', $cred['ftp_password'] ?? '-'], ['Nama database', $cred['db_name'] ?? '-'], ['User database', $cred['db_user'] ?? '-'], ['Password database', $cred['db_password'] ?? '-']] as [$k, $v])
                                <div><dt>{{ $k }}</dt><dd><div class="tj-copy"><code>{{ $v }}</code><button type="button" class="tj-btn tj-btn-outline tj-btn-sm" data-copy="{{ $v }}">Salin</button></div></dd></div>
                            @endforeach
                        @endif
                    </div>
                    <div class="tj-pad tj-muted tj-sm" style="padding-top:0">Segera ganti password setelah login pertama dan jangan bagikan kepada siapa pun.</div>
                </div>
            @endif
        </section>

        <aside class="tj-card">
            <div class="tj-card-head"><h2 class="tj-card-title">Detail</h2><x-badge :status="$service->status" /></div>
            <dl class="tj-pad tj-meta">
                <div><dt>Paket</dt><dd>{{ $service->plan->name }}</dd></div>
                @if ($service->ip_address)<div><dt>IP</dt><dd class="mono">{{ $service->ip_address }}</dd></div>@endif
                <div><dt>Aktif sejak</dt><dd>{{ $service->activated_at?->format('d/m/Y') ?? '-' }}</dd></div>
                <div><dt>Berlaku hingga</dt><dd>{{ $service->expires_at?->format('d/m/Y') ?? '-' }}</dd></div>
                @if ($days !== null && $service->status === 'active')
                    <div><dt>Sisa waktu</dt><dd class="{{ $days <= 7 ? 'tj-days-bad' : ($days <= 14 ? 'tj-days-warn' : '') }}">{{ $days >= 0 ? $days.' hari' : 'lewat' }}</dd></div>
                @endif
            </dl>
        </aside>
    </div>
</x-app-layout>
