<?php

namespace App\Services\Hosting;

use InvalidArgumentException;
use RuntimeException;
use ZipArchive;

class ArchiveSecurityValidator
{
    private const MAX_ZIP_ENTRIES = 5000;

    /**
     * Validasi URL repository Git agar hanya mengakses host publik yang diizinkan (mencegah SSRF).
     */
    public function validateGitUrl(string $url): void
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            throw new InvalidArgumentException('URL Git harus menggunakan HTTPS yang valid.');
        }

        $host = strtolower($parts['host']);
        $allowedHosts = config('hosting.allowed_git_hosts', []);
        if ($allowedHosts !== [] && ! in_array($host, $allowedHosts, true)) {
            throw new InvalidArgumentException(
                'Host Git tidak diizinkan. Gunakan host yang didukung: '.implode(', ', $allowedHosts).'.'
            );
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! $this->isPublicIp($host)) {
                throw new InvalidArgumentException('URL Git tidak boleh mengarah ke alamat IP privat atau lokal.');
            }

            return;
        }

        $records = @gethostbynamel($host);
        if (is_array($records)) {
            foreach ($records as $ip) {
                if (! $this->isPublicIp($ip)) {
                    throw new InvalidArgumentException('Host repository Git mengarah ke IP privat atau lokal.');
                }
            }
        }
    }

    /**
     * Bangun URL archive ZIP untuk provider Git umum (GitHub, GitLab, Bitbucket, Codeberg).
     */
    public function buildGitArchiveUrl(string $gitUrl, string $branch): string
    {
        $this->validateGitUrl($gitUrl);

        $parts = parse_url(trim($gitUrl));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $repoUrl = preg_replace('/\.git$/', '', rtrim(trim($gitUrl), '/'));
        $encodedBranch = implode('/', array_map('rawurlencode', explode('/', $branch ?: 'main')));

        if (str_contains($host, 'gitlab')) {
            $repoName = basename((string) parse_url($repoUrl, PHP_URL_PATH));

            return "{$repoUrl}/-/archive/{$encodedBranch}/{$repoName}-".rawurlencode(str_replace('/', '-', $branch ?: 'main')).'.zip';
        }

        if (str_contains($host, 'bitbucket')) {
            return "{$repoUrl}/get/{$encodedBranch}.zip";
        }

        return "{$repoUrl}/archive/refs/heads/{$encodedBranch}.zip";
    }

    /**
     * Periksa isi arsip .zip untuk mencegah Zip Slip, symlink berbahaya, dan Zip Bomb.
     */
    public function validateZipFile(string $localZipPath, ?int $maxCompressedKb = null): void
    {
        if (! file_exists($localZipPath) || ! is_readable($localZipPath)) {
            throw new RuntimeException('File ZIP tidak dapat dibaca.');
        }

        $maxCompressedKb ??= (int) config('hosting.max_zip_size_kb', 51200);
        $maxCompressedBytes = $maxCompressedKb * 1024;
        $fileSize = filesize($localZipPath);
        if ($fileSize === false || $fileSize === 0 || $fileSize > $maxCompressedBytes) {
            throw new RuntimeException('Ukuran file ZIP kosong atau melebihi batas maksimal.');
        }

        $zip = new ZipArchive;
        if ($zip->open($localZipPath) !== true) {
            throw new RuntimeException('File bukan arsip .zip yang valid atau arsip rusak.');
        }

        try {
            if ($zip->numFiles > self::MAX_ZIP_ENTRIES) {
                throw new RuntimeException('Jumlah file di dalam arsip .zip melebihi batas ('.self::MAX_ZIP_ENTRIES.').');
            }

            $totalUncompressed = 0;
            $maxUncompressed = max(256 * 1024 * 1024, $maxCompressedBytes * 5);

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $name = (string) ($stat['name'] ?? '');
                $this->assertSafeEntryName($name);

                // Tolak symlink (mode POSIX S_IFLNK = 0120000 pada 16 bit atas external attributes).
                // statIndex() tidak memuat atribut ini, jadi dibaca lewat getExternalAttributesIndex().
                $opsys = 0;
                $externalAttr = 0;
                $zip->getExternalAttributesIndex($i, $opsys, $externalAttr);
                $unixMode = $opsys === ZipArchive::OPSYS_UNIX ? (($externalAttr >> 16) & 0170000) : 0;
                if ($unixMode === 0120000) {
                    throw new RuntimeException("Arsip .zip mengandung symlink yang tidak diizinkan ({$name}).");
                }

                $totalUncompressed += max(0, (int) ($stat['size'] ?? 0));
                if ($totalUncompressed > $maxUncompressed) {
                    throw new RuntimeException('Ukuran hasil ekstraksi arsip .zip melebihi batas keamanan.');
                }
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * Bangun tautan "lihat repository" pada branch yang diajukan (hanya untuk admin meninjau kode).
     * Mengembalikan null bila URL bukan HTTPS, memuat kredensial, atau host tidak diizinkan.
     */
    public function gitBrowseUrl(?string $gitUrl, ?string $branch): ?string
    {
        $parts = parse_url(trim((string) $gitUrl));
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return null;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $allowedHosts = config('hosting.allowed_git_hosts', []);
        if ($allowedHosts !== [] && ! in_array($host, $allowedHosts, true)) {
            return null;
        }

        $path = preg_replace('/\.git$/', '', trim(rawurldecode((string) ($parts['path'] ?? '')), '/'));
        if ($path === '' || $path === null) {
            return null;
        }

        $encode = static fn (string $value): string => implode('/', array_map('rawurlencode', explode('/', $value)));
        $base = 'https://'.$host.(isset($parts['port']) ? ':'.(int) $parts['port'] : '').'/'.$encode($path);
        $branchPath = $encode(trim($branch ?: 'main', '/'));

        return match ($host) {
            'github.com' => "{$base}/tree/{$branchPath}",
            'gitlab.com' => "{$base}/-/tree/{$branchPath}",
            'bitbucket.org' => "{$base}/src/{$branchPath}",
            'codeberg.org' => "{$base}/src/branch/{$branchPath}",
            default => $base,
        };
    }

    /**
     * Baca daftar isi arsip .zip (tanpa mengekstrak) dan tandai berkas berisiko untuk ditinjau admin.
     * Hanya membaca metadata; tidak pernah melempar exception.
     *
     * @return array{
     *   error: ?string, total_files: int, total_size: int, truncated: bool,
     *   danger_count: int, warning_count: int, warnings: list<array{level: string, name: string, reason: string}>,
     *   entries: list<array{name: string, size: int, level: ?string}>, hidden: int
     * }
     */
    public function inspectZipContents(string $localZipPath, int $maxListed = 300): array
    {
        $report = [
            'error' => null,
            'total_files' => 0,
            'total_size' => 0,
            'truncated' => false,
            'danger_count' => 0,
            'warning_count' => 0,
            'warnings' => [],
            'entries' => [],
            'hidden' => 0,
        ];

        if (! is_file($localZipPath) || ! is_readable($localZipPath)) {
            $report['error'] = 'File ZIP tidak ditemukan di penyimpanan.';

            return $report;
        }

        $zip = new ZipArchive;
        if ($zip->open($localZipPath, ZipArchive::RDONLY) !== true) {
            $report['error'] = 'File bukan arsip .zip yang valid atau arsip rusak.';

            return $report;
        }

        $entries = [];
        $gitSeen = false;

        try {
            $limit = min($zip->numFiles, self::MAX_ZIP_ENTRIES);
            $report['truncated'] = $zip->numFiles > $limit;

            for ($i = 0; $i < $limit; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                $name = (string) ($stat['name'] ?? '');
                if ($name === '' || str_ends_with($name, '/')) {
                    continue;
                }

                $size = max(0, (int) ($stat['size'] ?? 0));
                $report['total_files']++;
                $report['total_size'] += $size;

                $segments = explode('/', trim(strtolower(str_replace('\\', '/', $name)), '/'));
                if (in_array('.git', array_slice($segments, 0, -1), true)) {
                    if (! $gitSeen) {
                        $gitSeen = true;
                        $report['warning_count']++;
                        $report['warnings'][] = [
                            'level' => 'warning',
                            'name' => '.git/',
                            'reason' => 'Folder .git ikut terunggah (riwayat commit dan konfigurasi bisa bocor).',
                        ];
                    }
                    $entries[] = ['name' => $name, 'size' => $size, 'level' => null];

                    continue;
                }

                $flag = $this->classifyEntry($segments);
                if ($flag !== null) {
                    $report[$flag['level'].'_count']++;
                    $report['warnings'][] = ['level' => $flag['level'], 'name' => $name, 'reason' => $flag['reason']];
                }
                $entries[] = ['name' => $name, 'size' => $size, 'level' => $flag['level'] ?? null];
            }
        } finally {
            $zip->close();
        }

        // Berkas bertanda ditampilkan lebih dulu (bahaya, lalu waspada), sisanya urut nama.
        $rank = fn (?string $level): int => match ($level) {
            'danger' => 0,
            'warning' => 1,
            default => 2,
        };
        usort($entries, fn (array $a, array $b) => [$rank($a['level']), $a['name']] <=> [$rank($b['level']), $b['name']]);
        usort($report['warnings'], fn (array $a, array $b) => [$rank($a['level']), $a['name']] <=> [$rank($b['level']), $b['name']]);

        $report['hidden'] = max(0, count($entries) - $maxListed);
        $report['entries'] = array_slice($entries, 0, $maxListed);

        return $report;
    }

    /**
     * @param  list<string>  $segments  Path berkas (huruf kecil) dipecah per folder.
     * @return array{level: string, reason: string}|null
     */
    private function classifyEntry(array $segments): ?array
    {
        $base = (string) end($segments);
        $dirs = array_slice($segments, 0, -1);

        // Rahasia / kredensial: selalu ditandai, di folder mana pun.
        if ($base === '.env' || (str_starts_with($base, '.env.') && ! preg_match('/\.(example|sample|dist|template)$/', $base))) {
            return ['level' => 'danger', 'reason' => 'File .env berisi kredensial dan tidak boleh ikut terunggah.'];
        }
        if (in_array($base, ['id_rsa', 'id_dsa', 'id_ecdsa', 'id_ed25519', '.git-credentials', '.htpasswd', '.npmrc', 'credentials.json'], true)
            || preg_match('/\.(pem|key|p12|pfx|ppk)$/', $base)) {
            return ['level' => 'danger', 'reason' => 'Berpotensi berisi kunci privat atau kredensial.'];
        }

        // Berkas PHP dengan ekstensi ganda yang menyamar sebagai gambar/dokumen (shell.php.jpg).
        if (preg_match('/\.(php\d?|phtml|pht|phar)\.[a-z0-9]{2,5}$/', $base)) {
            return ['level' => 'danger', 'reason' => 'Ekstensi ganda mencurigakan (PHP menyamar sebagai berkas lain).'];
        }

        // Folder dependensi berisi banyak skrip/binary sah; periksa sisanya saja.
        $inDependencyDir = (bool) array_intersect($dirs, ['node_modules', 'vendor', 'venv', '.venv', 'site-packages']);

        if (! $inDependencyDir && preg_match('/\.(php\d?|phtml|pht|phar)$/', $base)
            && array_intersect($dirs, ['upload', 'uploads', 'images', 'image', 'img', 'media', 'files', 'attachments', 'photos', 'foto', 'gambar'])) {
            return ['level' => 'danger', 'reason' => 'File PHP di dalam folder upload/media (umum dipakai untuk web shell).'];
        }

        if (! $inDependencyDir && preg_match('/\.(sh|bash|zsh|bat|cmd|ps1|exe|dll|so|msi|scr|jar)$/', $base, $m)) {
            return ['level' => 'warning', 'reason' => 'Skrip atau berkas eksekusi (.'.$m[1].'), periksa isinya.'];
        }
        if ($base === '.htaccess') {
            return ['level' => 'warning', 'reason' => '.htaccess dapat mengubah perilaku server (rewrite, eksekusi file).'];
        }
        if (preg_match('/\.(sql|sqlite|db)$/', $base)) {
            return ['level' => 'warning', 'reason' => 'Dump atau file database, mungkin memuat data pribadi.'];
        }

        return null;
    }

    private function assertSafeEntryName(string $name): void
    {
        if ($name === '' || str_contains($name, "\0") || str_contains($name, '\\')) {
            throw new RuntimeException('Nama file di dalam arsip .zip tidak valid.');
        }

        if (str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name)) {
            throw new RuntimeException("Path absolut di dalam arsip .zip tidak diizinkan ({$name}).");
        }

        foreach (explode('/', $name) as $segment) {
            if ($segment === '..') {
                throw new RuntimeException("Path traversal (..) di dalam arsip .zip tidak diizinkan ({$name}).");
            }
        }
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }
}
