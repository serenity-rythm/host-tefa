@props(['plan', 'price' => null, 'internal' => false])
<article class="tj-card tj-plan {{ $plan->type }}">
    <div class="tj-plan-top">
        <h3 class="tj-plan-name">{{ $plan->name }}</h3>
        <span class="tj-badge {{ $plan->type === 'vps' ? 'b-blue' : 'b-orange' }}">{{ $plan->type === 'vps' ? 'VPS' : 'Hosting' }}</span>
    </div>
    <p class="tj-plan-desc">{{ $plan->description }}</p>

    <ul class="tj-specs">
        @if ($plan->type === 'vps')
            <li><x-icon name="cpu" :size="18" /> {{ $plan->cpu_cores }} vCPU</li>
            <li><x-icon name="memory" :size="18" /> {{ $plan->ram_mb >= 1024 ? rtrim(rtrim(number_format($plan->ram_mb / 1024, 1), '0'), '.').' GB' : $plan->ram_mb.' MB' }} RAM</li>
            <li><x-icon name="disk" :size="18" /> {{ $plan->disk_gb }} GB SSD</li>
            <li><x-icon name="shield" :size="18" /> Akses root penuh (SSH)</li>
        @else
            <li><x-icon name="disk" :size="18" /> {{ $plan->disk_gb }} GB SSD</li>
            <li><x-icon name="code" :size="18" /> PHP {{ substr($plan->php_version, 0, 1).'.'.substr($plan->php_version, 1) }} + MySQL</li>
            <li><x-icon name="upload" :size="18" /> Akun FTP</li>
            <li><x-icon name="globe" :size="18" /> Panel aaPanel</li>
        @endif
    </ul>

    <div class="tj-plan-foot">
        @php $shown = $price ?? $plan->price_monthly; @endphp
        <div class="tj-price">Rp {{ number_format($shown, 0, ',', '.') }} <small>/ bulan</small></div>
        <div class="tj-price-note">
            @if ($price !== null && $internal && $price < $plan->price_monthly)
                Harga internal kampus (normal Rp {{ number_format($plan->price_monthly, 0, ',', '.') }})
            @elseif ($price === null && $plan->internal_price_monthly !== null)
                Internal kampus: Rp {{ number_format($plan->internal_price_monthly, 0, ',', '.') }} / bulan
            @endif
        </div>
        <a href="{{ route('orders.create', $plan) }}" class="tj-btn tj-btn-accent tj-btn-block">Pilih paket</a>
    </div>
</article>
