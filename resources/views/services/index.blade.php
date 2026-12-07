<x-app-layout>
    <x-slot name="header">Layanan saya</x-slot>
    <x-slot name="subtitle">Semua VPS dan hosting yang Anda miliki.</x-slot>
    <x-slot name="actions">
        <a href="{{ route('catalog') }}" class="tj-btn tj-btn-accent"><x-icon name="plus" :size="18" /> Pesan layanan</a>
    </x-slot>

    @if ($services->isEmpty())
        <div class="tj-card tj-empty">
            <span class="tj-ico"><x-icon name="server" :size="28" /></span>
            <h3>Belum ada layanan</h3>
            <p>Anda belum memiliki VPS atau hosting. Pilih paket untuk memulai.</p>
            <a href="{{ route('catalog') }}" class="tj-btn tj-btn-primary">Lihat paket</a>
        </div>
    @else
        <div class="tj-grid cards">
            @foreach ($services as $service)
                <x-service-card :service="$service" />
            @endforeach
        </div>
    @endif
</x-app-layout>
