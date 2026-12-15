<?php

namespace App\Services\Hosting;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Ringkasan kondisi server aaPanel VM 2 untuk kartu status di Panel Admin.
 * Hasil di-cache singkat supaya halaman tidak menunggu aaPanel di setiap muat ulang.
 */
class ServerStatus
{
    private const CACHE_KEY = 'hosting.server_status';

    private const TTL_SECONDS = 60;

    public function __construct(private readonly AaPanelClient $client) {}

    /**
     * @return array{state: 'online'|'offline'|'mock', ram: ?int, disk: ?int, error: ?string, checked_at: string}
     */
    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, self::TTL_SECONDS, fn () => $this->probe());
    }

    /** Lewati cache dan cek ulang sekarang. */
    public function refresh(): array
    {
        Cache::forget(self::CACHE_KEY);

        return $this->get();
    }

    private function probe(): array
    {
        $base = ['ram' => null, 'disk' => null, 'error' => null, 'checked_at' => now()->toIso8601String()];

        if (config('hosting.driver', 'mock') === 'mock') {
            return ['state' => 'mock'] + $base;
        }

        try {
            $client = $this->client->withTimeout(5);
            $network = $client->post('/system?action=GetNetWork');
            $disks = $client->post('/system?action=GetDiskInfo');

            return [
                'state' => 'online',
                'ram' => $this->ramPercent($network),
                'disk' => $this->diskPercent($disks),
            ] + $base;
        } catch (Throwable $e) {
            return ['state' => 'offline', 'error' => mb_substr($e->getMessage(), 0, 200)] + $base;
        }
    }

    private function ramPercent(array $network): ?int
    {
        $total = (float) ($network['mem']['memTotal'] ?? 0);
        $used = (float) ($network['mem']['memRealUsed'] ?? 0);

        return $total > 0 ? (int) min(100, round($used / $total * 100)) : null;
    }

    private function diskPercent(array $disks): ?int
    {
        // Pilih partisi "/" bila ada, jika tidak pakai entri pertama.
        $root = collect($disks)->first(fn ($d) => is_array($d) && ($d['path'] ?? null) === '/')
            ?? collect($disks)->first(fn ($d) => is_array($d) && isset($d['size']));

        $percent = is_array($root['size'] ?? null) ? ($root['size'][3] ?? null) : null;

        return $percent !== null ? (int) min(100, round((float) rtrim((string) $percent, '%'))) : null;
    }
}
