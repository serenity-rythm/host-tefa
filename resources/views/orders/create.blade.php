<x-app-layout>
    <x-slot name="header">Pesan {{ $plan->name }}</x-slot>
    <x-slot name="subtitle">Isi detail pesanan, invoice dibuat setelah Anda menekan tombol di bawah.</x-slot>
    <x-slot name="actions"><a href="{{ route('catalog') }}" class="tj-btn tj-btn-outline">Ganti paket</a></x-slot>

    <form method="POST" action="{{ route('orders.store', $plan) }}" class="tj-split" id="order-form" data-price="{{ $price }}">
        @csrf

        <div class="tj-card tj-pad tj-stack">
            <div class="tj-field">
                <label class="tj-label" for="label">{{ $plan->isVps() ? 'Hostname VPS' : 'Nama domain' }}</label>
                <input id="label" class="tj-input" type="text" name="label" value="{{ old('label') }}" required
                       autocomplete="off" inputmode="{{ $plan->isVps() ? 'text' : 'url' }}"
                       placeholder="{{ $plan->isVps() ? 'contoh: server-web-01' : 'contoh: situsku.com' }}">
                <span class="tj-hint">{{ $plan->isVps() ? 'Huruf, angka, dan tanda minus (3-40 karakter).' : 'Domain yang akan dipasang di hosting ini. Arahkan DNS-nya setelah layanan aktif.' }}</span>
            </div>

            <fieldset class="tj-field" style="border:0;padding:0;margin:0">
                <legend class="tj-label" style="margin-bottom:.5rem">Periode berlangganan</legend>
                <div class="tj-options">
                    @foreach ([1 => '1 bulan', 3 => '3 bulan', 6 => '6 bulan', 12 => '12 bulan'] as $m => $text)
                        <label class="tj-option">
                            <input type="radio" name="cycle_months" value="{{ $m }}" @checked((int) old('cycle_months', 1) === $m)>
                            <span><strong>{{ $text }}</strong><small>Rp {{ number_format($price * $m, 0, ',', '.') }}</small></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <button class="tj-btn tj-btn-accent tj-btn-block" type="submit">Buat pesanan</button>
        </div>

        <aside class="tj-card">
            <div class="tj-card-head"><h2 class="tj-card-title">Ringkasan</h2><span class="tj-badge {{ $plan->isVps() ? 'b-blue' : 'b-orange' }}">{{ $plan->isVps() ? 'VPS' : 'Hosting' }}</span></div>
            <div class="tj-pad tj-stack">
                <div>
                    <div class="tj-cell-title" style="font-size:1.05rem">{{ $plan->name }}</div>
                    <div class="tj-cell-sub">
                        @if ($plan->isVps())
                            {{ $plan->cpu_cores }} vCPU · {{ $plan->ram_mb >= 1024 ? rtrim(rtrim(number_format($plan->ram_mb / 1024, 1), '0'), '.').' GB' : $plan->ram_mb.' MB' }} RAM · {{ $plan->disk_gb }} GB SSD
                        @else
                            {{ $plan->disk_gb }} GB SSD · PHP + MySQL + FTP
                        @endif
                    </div>
                </div>
                <dl class="tj-meta">
                    <div><dt>Harga / bulan</dt><dd>Rp {{ number_format($price, 0, ',', '.') }}</dd></div>
                    @if ($price < $plan->price_monthly)
                        <div><dt>Diskon internal</dt><dd>Rp {{ number_format($plan->price_monthly - $price, 0, ',', '.') }}</dd></div>
                    @endif
                    <div><dt>Total</dt><dd style="font-size:1.2rem;color:var(--navy)" id="total">Rp {{ number_format($price, 0, ',', '.') }}</dd></div>
                </dl>
                <div class="tj-alert tj-alert-info" style="margin:0"><x-icon name="bolt" :size="18" /><div>Layanan aktif otomatis setelah pembayaran Anda diverifikasi admin.</div></div>
            </div>
        </aside>
    </form>

    <script>
        (function () {
            var form = document.getElementById('order-form'), price = parseInt(form.dataset.price, 10), total = document.getElementById('total');
            function update() {
                var m = parseInt(form.querySelector('input[name=cycle_months]:checked').value, 10);
                total.textContent = 'Rp ' + (price * m).toLocaleString('id-ID');
            }
            form.addEventListener('change', update); update();
        })();
    </script>
</x-app-layout>
