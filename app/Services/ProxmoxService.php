<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ProxmoxService
{
    private function http(): PendingRequest
    {
        $c = config('tefa.proxmox');

        return Http::baseUrl("https://{$c['host']}/api2/json")
            ->withHeaders(['Authorization' => "PVEAPIToken={$c['token_id']}={$c['token_secret']}"])
            ->withOptions(['verify' => filter_var($c['verify_ssl'], FILTER_VALIDATE_BOOLEAN)])
            ->timeout(60)
            ->acceptJson();
    }

    private function node(): string
    {
        return config('tefa.proxmox.node');
    }

    public function nextId(): int
    {
        return (int) $this->http()->get('/cluster/nextid')->throw()->json('data');
    }

    /** Clone template -> VM baru (full clone), tunggu sampai selesai. */
    public function clone(int $templateId, int $newId, string $name): void
    {
        $params = ['newid' => $newId, 'name' => $name, 'full' => 1];
        if ($storage = config('tefa.proxmox.storage')) {
            $params['storage'] = $storage;
        }

        $upid = $this->http()->asForm()
            ->post("/nodes/{$this->node()}/qemu/{$templateId}/clone", $params)
            ->throw()->json('data');

        $this->waitTask($upid, 600);
    }

    public function configure(int $vmid, array $params): void
    {
        $this->http()->asForm()
            ->put("/nodes/{$this->node()}/qemu/{$vmid}/config", $params)
            ->throw();
    }

    public function resizeDisk(int $vmid, int $gb, string $disk = 'scsi0'): void
    {
        $this->http()->asForm()
            ->put("/nodes/{$this->node()}/qemu/{$vmid}/resize", ['disk' => $disk, 'size' => "{$gb}G"])
            ->throw();
    }

    public function start(int $vmid): void
    {
        $this->power($vmid, 'start');
    }

    public function stop(int $vmid): void
    {
        $this->power($vmid, 'stop');
    }

    public function destroy(int $vmid): void
    {
        try {
            $this->stop($vmid);
        } catch (\Throwable) {
            // VM mungkin sudah mati
        }

        $upid = $this->http()
            ->delete("/nodes/{$this->node()}/qemu/{$vmid}?purge=1&destroy-unreferenced-disks=1")
            ->throw()->json('data');

        $this->waitTask($upid, 300);
    }

    /** IPv4 dari QEMU guest agent (opsional, null jika agent belum aktif). */
    public function guestIp(int $vmid): ?string
    {
        try {
            $ifaces = $this->http()
                ->get("/nodes/{$this->node()}/qemu/{$vmid}/agent/network-get-interfaces")
                ->throw()->json('data.result') ?? [];

            foreach ($ifaces as $if) {
                if (($if['name'] ?? '') === 'lo') {
                    continue;
                }
                foreach ($if['ip-addresses'] ?? [] as $ip) {
                    if (($ip['ip-address-type'] ?? '') === 'ipv4') {
                        return $ip['ip-address'];
                    }
                }
            }
        } catch (\Throwable) {
        }

        return null;
    }

    private function power(int $vmid, string $action): void
    {
        $upid = $this->http()->asForm()
            ->post("/nodes/{$this->node()}/qemu/{$vmid}/status/{$action}")
            ->throw()->json('data');

        $this->waitTask($upid, 120);
    }

    public function waitTask(string $upid, int $timeout = 300): void
    {
        $start = time();

        while (time() - $start < $timeout) {
            $st = $this->http()
                ->get("/nodes/{$this->node()}/tasks/".rawurlencode($upid).'/status')
                ->throw()->json('data');

            if (($st['status'] ?? '') === 'stopped') {
                if (($st['exitstatus'] ?? '') !== 'OK') {
                    throw new RuntimeException('Task Proxmox gagal: '.($st['exitstatus'] ?? 'unknown'));
                }

                return;
            }

            sleep(3);
        }

        throw new RuntimeException('Timeout menunggu task Proxmox.');
    }
}
