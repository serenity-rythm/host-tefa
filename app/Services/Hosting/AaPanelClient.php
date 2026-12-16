<?php

namespace App\Services\Hosting;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class AaPanelClient
{
    private string $baseUrl;

    private string $apiKey;

    private bool $verifySsl;

    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('hosting.aapanel.url'), '/');
        $this->apiKey = (string) config('hosting.aapanel.api_key');
        $this->verifySsl = (bool) config('hosting.aapanel.verify_ssl', false);
        $this->timeout = (int) config('hosting.aapanel.timeout', 30);
    }

    /** Salinan klien dengan batas waktu lebih pendek (untuk pengecekan status yang tidak boleh membuat halaman lambat). */
    public function withTimeout(int $seconds): static
    {
        $copy = clone $this;
        $copy->timeout = max(1, $seconds);

        return $copy;
    }

    private function authPayload(): array
    {
        $time = time();

        return [
            'request_time' => $time,
            'request_token' => md5($time.md5($this->apiKey)),
        ];
    }

    private function client(): PendingRequest
    {
        if ($this->baseUrl === '' || ! str_starts_with($this->baseUrl, 'http')) {
            throw new RuntimeException('AAPANEL_URL belum dikonfigurasi dengan benar (harus diawali http:// atau https://).');
        }

        $request = Http::timeout($this->timeout);

        return $this->verifySsl ? $request : $request->withoutVerifying();
    }

    public function post(string $endpoint, array $params = []): array
    {
        $response = $this->client()
            ->asForm()
            ->post($this->baseUrl.$endpoint, array_merge($this->authPayload(), $params));

        if (! $response->successful()) {
            throw new RuntimeException("aaPanel HTTP {$response->status()} on {$endpoint}");
        }

        $data = $response->json() ?? [];

        if (isset($data['status']) && $data['status'] === false) {
            throw new RuntimeException((string) ($data['msg'] ?? "aaPanel mengembalikan error pada {$endpoint}."));
        }

        return $data;
    }

    public function createSite(
        string $domain,
        string $path,
        string $phpVersion = '83',
        ?string $dbUser = null,
        ?string $dbPass = null
    ): array {
        $payload = [
            'webname' => json_encode(['domain' => $domain, 'domainlist' => [], 'count' => 0]),
            'path' => $path,
            'type_id' => (int) config('hosting.aapanel.site_type_id', 0),
            'type' => 'PHP',
            'version' => $phpVersion,
            'port' => 80,
            'ps' => "PBL - {$domain}",
            'ftp' => 'false',
            'sql' => $dbUser ? 'MySQL' : 'false',
            'codeing' => 'utf8mb4',
            'datauser' => $dbUser ?? '',
            'datapassword' => $dbPass ?? '',
        ];

        return $this->post('/site?action=AddSite', $payload);
    }

    public function uploadFile(string $remoteDir, string $localFilePath, string $remoteFileName): array
    {
        $auth = $this->authPayload();
        $stream = fopen($localFilePath, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Gagal membuka file lokal untuk diunggah ke aaPanel.');
        }

        try {
            $response = $this->client()
                ->attach('blob', $stream, $remoteFileName)
                ->post($this->baseUrl.'/files?action=upload', [
                    'request_time' => $auth['request_time'],
                    'request_token' => $auth['request_token'],
                    'f_path' => $remoteDir,
                    'f_name' => $remoteFileName,
                    'f_size' => filesize($localFilePath),
                    'f_start' => 0,
                ]);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (! $response->successful()) {
            throw new RuntimeException("aaPanel file upload failed with HTTP {$response->status()}");
        }

        $data = $response->json() ?? [];

        if (isset($data['status']) && $data['status'] === false) {
            throw new RuntimeException((string) ($data['msg'] ?? 'aaPanel menolak upload file.'));
        }

        return $data;
    }

    public function unzipFile(string $zipRemotePath, string $destinationDir): array
    {
        return $this->post('/files?action=UnZip', [
            'sfile' => $zipRemotePath,
            'dfile' => $destinationDir,
            'type' => 'zip',
            'coding' => 'UTF-8',
            'password' => '',
        ]);
    }

    public function deleteFile(string $remoteFilePath): array
    {
        return $this->post('/files?action=DeleteFile', [
            'path' => $remoteFilePath,
        ]);
    }

    public function deleteSite(int $siteId, string $domain, bool $deleteDatabase = true): array
    {
        return $this->post('/site?action=DeleteSite', [
            'id' => $siteId,
            'webname' => $domain,
            'path' => 1,
            'database' => $deleteDatabase ? 1 : 0,
        ]);
    }
}
