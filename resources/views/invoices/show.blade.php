<x-app-layout>
    <x-slot name="header">Invoice {{ $invoice->number }}</x-slot>
    <x-slot name="subtitle">{{ $invoice->order->plan->name }} · {{ $invoice->order->label }}</x-slot>
    <x-slot name="actions"><a href="{{ route('invoices.index') }}" class="tj-btn tj-btn-outline">Semua invoice</a></x-slot>

    @php
        $payable = in_array($invoice->status, ['unpaid', 'pending_verification']);
        $step = match ($invoice->status) { 'unpaid' => 1, 'pending_verification' => 2, 'paid' => 3, default => 0 };
    @endphp

    @if ($invoice->admin_note)
        <div class="tj-alert tj-alert-bad" role="alert"><x-icon name="alert" :size="18" /><div><strong>Bukti ditolak:</strong> {{ $invoice->admin_note }}. Silakan unggah ulang.</div></div>
    @endif

    <div class="tj-card tj-pad" style="margin-bottom:1rem">
        <div class="tj-track" aria-label="Progres pembayaran">
            <div class="{{ $step >= 1 ? 'done' : '' }}"><i></i>Menunggu pembayaran</div>
            <div class="{{ $step >= 2 ? 'done' : '' }}"><i></i>Verifikasi admin</div>
            <div class="{{ $step >= 3 ? 'done' : '' }}"><i></i>Lunas &amp; aktif</div>
        </div>
    </div>

    <div class="tj-split">
        <section class="tj-stack">
            @if ($payable)
                <div class="tj-card">
                    <div class="tj-card-head"><h2 class="tj-card-title">1. Transfer pembayaran</h2></div>
                    <div class="tj-pad tj-dl">
                        <div><dt>Bank</dt><dd>{{ config('tefa.bank.name') }} a.n. {{ config('tefa.bank.holder') }}</dd></div>
                        <div><dt>Nomor rekening</dt><dd><div class="tj-copy"><code>{{ config('tefa.bank.number') }}</code><button type="button" class="tj-btn tj-btn-outline tj-btn-sm" data-copy="{{ config('tefa.bank.number') }}">Salin</button></div></dd></div>
                        <div><dt>Jumlah transfer</dt><dd><div class="tj-copy"><code>Rp {{ number_format($invoice->amount, 0, ',', '.') }}</code><button type="button" class="tj-btn tj-btn-outline tj-btn-sm" data-copy="{{ $invoice->amount }}">Salin</button></div></dd></div>
                    </div>
                </div>

                <div class="tj-card">
                    <div class="tj-card-head"><h2 class="tj-card-title">2. Unggah bukti transfer</h2></div>
                    <form method="POST" action="{{ route('invoices.proof', $invoice) }}" enctype="multipart/form-data" class="tj-pad tj-stack">
                        @csrf
                        <div class="tj-field">
                            <label class="tj-label" for="proof">Bukti transfer</label>
                            <input id="proof" class="tj-input" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required>
                            <span class="tj-hint">JPG, PNG, atau PDF, maksimal 2 MB.</span>
                        </div>
                        @if ($invoice->proofUrl())
                            <a href="{{ $invoice->proofUrl() }}" target="_blank" rel="noopener" class="tj-sm">Lihat bukti yang sudah diunggah</a>
                        @endif
                        <button class="tj-btn tj-btn-accent" type="submit"><x-icon name="upload" :size="18" /> {{ $invoice->status === 'pending_verification' ? 'Ganti bukti' : 'Kirim bukti' }}</button>
                    </form>
                </div>
            @elseif ($invoice->status === 'paid' && $invoice->service_id)
                <div class="tj-card tj-empty">
                    <span class="tj-ico green"><x-icon name="check" :size="28" /></span>
                    <h3>Pembayaran diterima</h3>
                    <p>Terima kasih. Layanan Anda sudah diproses.</p>
                    <a href="{{ route('services.show', $invoice->service_id) }}" class="tj-btn tj-btn-primary">Buka layanan</a>
                </div>
            @endif
        </section>

        <aside class="tj-card">
            <div class="tj-card-head"><h2 class="tj-card-title">Rincian</h2><x-badge :status="$invoice->status" /></div>
            <dl class="tj-pad tj-meta">
                <div><dt>Layanan</dt><dd>{{ $invoice->order->plan->name }}</dd></div>
                <div><dt>Nama</dt><dd>{{ $invoice->order->label }}</dd></div>
                <div><dt>Periode</dt><dd>{{ $invoice->order->cycle_months }} bulan</dd></div>
                <div><dt>Jatuh tempo</dt><dd>{{ $invoice->due_at->format('d/m/Y H:i') }}</dd></div>
                <div><dt>Total</dt><dd style="font-size:1.2rem;color:var(--navy)">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</dd></div>
            </dl>
        </aside>
    </div>
</x-app-layout>
