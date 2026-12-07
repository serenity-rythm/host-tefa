@props(['status'])
@php
    $map = [
        'active' => ['b-ok', 'Aktif'],
        'paid' => ['b-ok', 'Lunas'],
        'pending' => ['b-warn', 'Menunggu'],
        'pending_verification' => ['b-warn', 'Menunggu verifikasi'],
        'provisioning' => ['b-blue', 'Sedang disiapkan'],
        'unpaid' => ['b-gray', 'Belum dibayar'],
        'suspended' => ['b-orange', 'Ditangguhkan'],
        'failed' => ['b-bad', 'Gagal'],
        'terminated' => ['b-gray', 'Dihentikan'],
        'cancelled' => ['b-gray', 'Dibatalkan'],
    ];
    [$class, $label] = $map[$status] ?? ['b-gray', str_replace('_', ' ', $status)];
@endphp
<span class="tj-badge {{ $class }}">{{ $label }}</span>
