<?php

namespace App\Services;

use App\Models\Service;
use Illuminate\Support\Str;
use RuntimeException;

class ProvisioningService
{
    public function __construct(
        private ProxmoxService $pve,
        private AaPanelService $panel,
    ) {}

    public function provision(Service $s): void
    {
        $s->update(['status' => 'provisioning', 'provision_error' => null]);

        try {
            $s->type === 'vps' ? $this->provisionVps($s) : $this->provisionShared($s);
            $s->update(['status' => 'active', 'activated_at' => $s->activated_at ?? now()]);
        } catch (\Throwable $e) {
            report($e);
            $s->update(['status' => 'failed', 'provision_error' => Str::limit($e->getMessage(), 1000)]);
        }
    }

    private function provisionVps(Service $s): void
    {
        $plan = $s->plan;
        $cfg = config('tefa.proxmox');

        if (! $plan->proxmox_template_id) {
            throw new RuntimeException('Plan belum memiliki Template ID Proxmox.');
        }

        $first = ! $s->proxmox_vmid;

        if ($first) {
            $vmid = $this->pve->nextId();
            $this->pve->clone($plan->proxmox_template_id, $vmid, Str::slug($s->label) ?: "vps-{$vmid}");
            $s->update(['proxmox_vmid' => $vmid]);
        }

        $vmid = $s->proxmox_vmid;
        $password = Str::password(16, symbols: false);

        $this->pve->configure($vmid, [
            'cores' => $plan->cpu_cores,
            'memory' => $plan->ram_mb,
            'agent' => 1,
            'ciuser' => $cfg['ci_user'],
            'cipassword' => $password,
            'ipconfig0' => $cfg['ipconfig'],
            'nameserver' => $cfg['nameserver'],
        ]);

        if ($first && $plan->disk_gb > $cfg['template_disk_gb']) {
            $this->pve->resizeDisk($vmid, $plan->disk_gb);
        }

        $this->pve->start($vmid);
        sleep(30); // beri waktu VM boot agar IP terbaca

        $s->update([
            'ip_address' => $this->pve->guestIp($vmid),
            'credentials' => ['username' => $cfg['ci_user'], 'password' => $password],
        ]);
    }

    private function provisionShared(Service $s): void
    {
        if ($s->aapanel_site_id) {
            return; // sudah dibuat pada percobaan sebelumnya
        }

        $ftpPass = Str::password(16, symbols: false);
        $dbPass = Str::password(16, symbols: false);

        $r = $this->panel->createSite($s->label, $ftpPass, $dbPass, $s->plan->php_version);

        $s->update([
            'aapanel_site_id' => $r['site_id'],
            'credentials' => [
                'ftp_user' => $r['ftp_user'],
                'ftp_password' => $ftpPass,
                'db_name' => $r['db_name'],
                'db_user' => $r['db_user'],
                'db_password' => $dbPass,
            ],
        ]);
    }

    public function suspend(Service $s): void
    {
        $this->run($s, 'suspended', fn () => $s->type === 'vps'
            ? ($s->proxmox_vmid && $this->pve->stop($s->proxmox_vmid))
            : ($s->aapanel_site_id && $this->panel->suspendSite($s->aapanel_site_id, $s->label)));
    }

    public function unsuspend(Service $s): void
    {
        $this->run($s, 'active', fn () => $s->type === 'vps'
            ? ($s->proxmox_vmid && $this->pve->start($s->proxmox_vmid))
            : ($s->aapanel_site_id && $this->panel->unsuspendSite($s->aapanel_site_id, $s->label)));
    }

    public function terminate(Service $s): void
    {
        $this->run($s, 'terminated', function () use ($s) {
            $s->type === 'vps'
                ? ($s->proxmox_vmid && $this->pve->destroy($s->proxmox_vmid))
                : ($s->aapanel_site_id && $this->panel->deleteSite($s->aapanel_site_id, $s->label));

            $s->update(['credentials' => null, 'ip_address' => null]);
        });
    }

    public function syncIp(Service $s): void
    {
        if ($s->type === 'vps' && $s->proxmox_vmid) {
            $s->update(['ip_address' => $this->pve->guestIp($s->proxmox_vmid)]);
        }
    }

    private function run(Service $s, string $status, callable $fn): void
    {
        try {
            $fn();
            $s->update(['status' => $status, 'provision_error' => null]);
        } catch (\Throwable $e) {
            report($e);
            $s->update(['provision_error' => Str::limit($e->getMessage(), 1000)]);
        }
    }
}
