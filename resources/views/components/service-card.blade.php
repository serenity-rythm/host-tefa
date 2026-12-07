@props(['service'])
@php
    $days = $service->expires_at ? (int) ceil(now()->diffInDays($service->expires_at, false)) : null;
    $dayClass = $days === null ? '' : ($days < 0 ? 'tj-days-bad' : ($days <= 14 ? 'tj-days-warn' : ''));
@endphp
<article class="tj-card tj-svc">
    <div class="tj-svc-head">
        <span class="tj-ico {{ $service->type === 'vps' ? '' : 'orange' }}"><x-icon :name="$service->type === 'vps' ? 'server' : 'cube'" /></span>
        <div class="tj-svc-title">
            <div class="tj-cell-title">{{ $service->label }}</div>
            <div class="tj-cell-sub">{{ $service->plan->name }}</div>
        </div>
        <x-badge :status="$service->status" />
    </div>

    <dl class="tj-meta">
        <div><dt>Jenis</dt><dd>{{ $service->type === 'vps' ? 'VPS' : 'Shared hosting' }}</dd></div>
        @if ($service->ip_address)
            <div><dt>IP</dt><dd class="mono">{{ $service->ip_address }}</dd></div>
        @endif
        <div>
            <dt>Berlaku hingga</dt>
            <dd class="{{ $dayClass }}">
                {{ $service->expires_at?->format('d/m/Y') ?? '-' }}
                @if ($days !== null && $service->status === 'active' && $days <= 14)
                    <br><small>{{ $days >= 0 ? $days.' hari lagi' : 'sudah lewat' }}</small>
                @endif
            </dd>
        </div>
    </dl>

    <a href="{{ route('services.show', $service) }}" class="tj-btn tj-btn-outline tj-btn-block">Kelola layanan</a>
</article>
