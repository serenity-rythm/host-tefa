<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Catatan: endpoint aaPanel bisa berbeda antar versi.
 * Cocokkan dengan dokumentasi API di panel Anda (Settings > API Interface).
 */
class AaPanelService
{
    private function call(string $path, array $data = []): array
    {
        $c = config('tefa.aapanel');
        $time = time();

        $res = Http::asForm()
            ->withOptions(['verify' => filter_var($c['verify_ssl'], FILTER_VALIDATE_BOOLEAN)])
            ->timeout(120)
            ->post(rtrim($c['url'], '/').$path, array_merge([
                'request_time' => $time,
                'request_token' => md5($time.md5($c['api_key'])),
            ], $data))
            ->throw()
            ->json();

        if (! is_array($res)) {
            throw new RuntimeException('Respon aaPanel tidak valid.');
        }

        if (array_key_exists('status', $res) && $res['status'] === false) {
            throw new RuntimeException('aaPanel: '.($res['msg'] ?? json_encode($res)));
        }

        return $res;
    }

    /** Buat website + FTP + database MySQL. */
    public function createSite(string $domain, string $ftpPass, string $dbPass, string $phpVersion = '82'): array
    {
        $user = substr(preg_replace('/[^a-z0-9]/', '_', strtolower($domain)), 0, 10).'_'.Str::lower(Str::random(4));

        $res = $this->call('/site?action=AddSite', [
            'webname' => json_encode(['domain' => $domain, 'domainlist' => [], 'count' => 0]),
            'path' => rtrim(config('tefa.aapanel.webroot'), '/').'/'.$domain,
            'type_id' => 0,
            'type' => 'PHP',
            'version' => $phpVersion,
            'port' => 80,
            'ps' => $domain,
            'ftp' => 'true',
            'ftp_username' => $user,
            'ftp_password' => $ftpPass,
            'sql' => 'true',
            'codeing' => 'utf8mb4',
            'datauser' => $user,
            'datapassword' => $dbPass,
        ]);

        if (empty($res['siteStatus'])) {
            throw new RuntimeException('aaPanel gagal membuat site: '.json_encode($res));
        }

        return [
            'site_id' => (int) ($res['siteId'] ?? $this->findSiteId($domain)),
            'ftp_user' => $user,
            'db_name' => $user,
            'db_user' => $user,
        ];
    }

    public function findSiteId(string $domain): int
    {
        $res = $this->call('/data?action=getData', [
            'table' => 'sites', 'limit' => 1, 'p' => 1, 'search' => $domain, 'order' => 'id desc',
        ]);

        $id = $res['data'][0]['id'] ?? null;
        if (! $id) {
            throw new RuntimeException("Site {$domain} tidak ditemukan di aaPanel.");
        }

        return (int) $id;
    }

    public function suspendSite(int $siteId, string $domain): void
    {
        $this->call('/site?action=SiteStop', ['id' => $siteId, 'name' => $domain]);
    }

    public function unsuspendSite(int $siteId, string $domain): void
    {
        $this->call('/site?action=SiteStart', ['id' => $siteId, 'name' => $domain]);
    }

    public function deleteSite(int $siteId, string $domain): void
    {
        $this->call('/site?action=DeleteSite', [
            'id' => $siteId, 'webname' => $domain, 'ftp' => 1, 'path' => 1, 'database' => 1,
        ]);
    }
}
