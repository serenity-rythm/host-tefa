<?php

namespace App\Services\Hosting\FileManager;

use App\Services\Hosting\AaPanelClient;
use Illuminate\Support\Str;
use Throwable;

/**
 * Backend yang memakai API aaPanel (/files?action=...). Panel tidak butuh akses filesystem langsung,
 * sehingga tetap bekerja walau aaPanel berada di server lain.
 *
 * Kunci API aaPanel punya akses seluas root, jadi SELURUH isolasi ada di sini:
 *  - path absolut selalu root proyek + segmen tervalidasi;
 *  - GetDir aaPanel diam-diam jatuh ke /www/wwwroot bila path tidak ada, jadi PATH balikan diverifikasi;
 *  - setiap segmen di rantai path dicek lewat daftar folder induknya: symlink ditolak
 *    (aplikasi Node/Python milik mahasiswa bisa membuat symlink sendiri);
 *  - hapus folder hanya untuk path yang aman bagi shell aaPanel.
 */
final class AaPanelBackend implements FileManagerBackend
{
    private readonly PathSandbox $sandbox;

    public function __construct(
        private readonly AaPanelClient $client,
        string $root,
    ) {
        $this->sandbox = new PathSandbox($root);
    }

    public function capabilities(): array
    {
        // aaPanel menjalankan "unzip" sebagai root pada arsip di server; isi arsip yang sudah ada
        // tidak bisa diperiksa dulu dari sini, jadi ekstrak hanya saat unggah (sudah divalidasi lokal).
        return ['extract_existing' => false];
    }

    public function list(array $segments, int $limit): array
    {
        $this->requireDirectory($segments);

        return array_slice($this->fetchDirectory($this->sandbox->absolute($segments), null), 0, $limit);
    }

    public function stat(array $segments): ?array
    {
        return $this->lookup($segments);
    }

    public function read(array $segments, int $maxBytes): array
    {
        $entry = $this->requireFile($segments);
        $absolute = $this->sandbox->absolute($segments);
        $this->assertEditable($absolute);

        if ($entry['size'] > $maxBytes) {
            throw new FileManagerException('File terlalu besar untuk dibuka di editor.');
        }

        $data = $this->call('GetFileBody', ['path' => $absolute]);

        if (! empty($data['only_read'])) {
            throw new FileManagerException('File terlalu besar untuk dibuka di editor.');
        }

        $encoding = strtolower((string) ($data['encoding'] ?? 'utf-8'));
        if (! in_array($encoding, ['utf-8', 'utf8', 'ascii'], true) || ! array_key_exists('data', $data)) {
            throw new FileManagerException('File ini bukan UTF-8 dan tidak bisa diedit di browser.');
        }

        return [
            'content' => (string) $data['data'],
            'size' => $entry['size'],
            'mtime' => $entry['mtime'],
        ];
    }

    public function write(array $segments, string $content): int
    {
        $this->requireFile($segments);
        $absolute = $this->sandbox->absolute($segments);
        $this->assertEditable($absolute);

        $this->call('SaveFileBody', [
            'path' => $absolute,
            'data' => $content,
            'encoding' => 'utf-8',
        ]);

        return (int) ($this->lookup($segments)['mtime'] ?? time());
    }

    public function createFile(array $segments): void
    {
        $this->assertFree($segments);
        $this->call('CreateFile', ['path' => $this->sandbox->absolute($segments)]);
    }

    public function createDirectory(array $segments): void
    {
        $this->assertFree($segments);
        $this->call('CreateDir', ['path' => $this->sandbox->absolute($segments)]);
    }

    public function rename(array $segments, string $newName): void
    {
        $entry = $this->lookup($segments);
        if ($entry === null) {
            throw new FileManagerException('File atau folder tidak ditemukan.', 404);
        }

        $target = [...array_slice($segments, 0, -1), $newName];
        if ($this->lookup($target) !== null) {
            throw new FileManagerException('Nama tujuan sudah dipakai.', 409);
        }

        $this->call('MvFile', [
            'sfile' => $this->sandbox->absolute($segments),
            'dfile' => $this->sandbox->absolute($target),
            'rename' => 'true',
        ]);
    }

    public function delete(array $segments): void
    {
        if ($segments === []) {
            throw new FileManagerException('Folder root proyek tidak boleh dihapus.', 403);
        }

        $entry = $this->lookup($segments);
        if ($entry === null) {
            throw new FileManagerException('File atau folder tidak ditemukan.', 404);
        }

        $absolute = $this->sandbox->absolute($segments);

        if ($entry['type'] === 'dir' && ! $entry['symlink']) {
            if (! $this->sandbox->isShellSafePath($absolute)) {
                throw new FileManagerException('Nama folder memuat karakter khusus. Ubah nama folder (huruf, angka, titik, strip, underscore) lalu hapus lagi.');
            }
            $this->call('DeleteDir', ['path' => $absolute]);

            return;
        }

        // File biasa dan symlink: DeleteFile hanya menghapus tautannya, bukan targetnya.
        $this->call('DeleteFile', ['path' => $absolute]);
    }

    public function upload(array $dirSegments, string $localPath, string $name, bool $overwrite): void
    {
        $this->requireDirectory($dirSegments);

        $existing = $this->lookup([...$dirSegments, $name]);
        if ($existing !== null) {
            if ($existing['type'] === 'dir' || $existing['symlink']) {
                throw new FileManagerException('Sudah ada folder atau tautan dengan nama yang sama.', 409);
            }
            if (! $overwrite) {
                throw new FileManagerException('File dengan nama itu sudah ada.', 409);
            }
        }

        $this->sendFile($this->sandbox->absolute($dirSegments), $localPath, $name);
    }

    public function extractZip(array $dirSegments, string $localZipPath, int $maxExtractedBytes): void
    {
        $this->requireDirectory($dirSegments);

        $dir = $this->sandbox->absolute($dirSegments);
        $tmpName = '.fm-extract-'.Str::lower(Str::random(10)).'.zip';
        $remoteZip = $dir.'/'.$tmpName;

        try {
            $this->sendFile($dir, $localZipPath, $tmpName);
            $this->client->unzipFile($remoteZip, $dir);
        } catch (FileManagerException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new FileManagerException('aaPanel gagal mengekstrak arsip: '.$e->getMessage(), 502);
        } finally {
            try {
                $this->client->deleteFile($remoteZip);
            } catch (Throwable) {
                // Zip sementara dibiarkan bila gagal dihapus; pengguna bisa menghapusnya dari daftar.
            }
        }
    }

    public function localFile(array $segments): ?string
    {
        return null;
    }

    public function usedBytes(): ?int
    {
        try {
            $data = $this->call('get_path_size', ['path' => $this->sandbox->root()]);

            return isset($data['size']) ? (int) $data['size'] : null;
        } catch (Throwable) {
            return null;
        }
    }

    // ------------------------------------------------------------------ internals

    /** @param  list<string>  $segments */
    private function requireDirectory(array $segments): void
    {
        if ($segments === []) {
            return;
        }

        $entry = $this->lookup($segments);
        if ($entry === null || $entry['type'] !== 'dir') {
            throw new FileManagerException('Folder tidak ditemukan.', 404);
        }
        if ($entry['symlink']) {
            throw new FileManagerException('Symlink tidak diizinkan di File Manager.', 403);
        }
    }

    /**
     * @param  list<string>  $segments
     * @return array{name: string, type: string, size: int, mtime: int, mode: string, symlink: bool}
     */
    private function requireFile(array $segments): array
    {
        $entry = $segments === [] ? null : $this->lookup($segments);
        if ($entry === null || $entry['type'] !== 'file') {
            throw new FileManagerException('File tidak ditemukan.', 404);
        }
        if ($entry['symlink']) {
            throw new FileManagerException('Symlink tidak diizinkan di File Manager.', 403);
        }

        return $entry;
    }

    /** @param  list<string>  $segments */
    private function assertFree(array $segments): void
    {
        if ($segments === []) {
            throw new FileManagerException('Nama tidak valid.');
        }

        $this->requireDirectory(array_slice($segments, 0, -1));

        if ($this->lookup($segments) !== null) {
            throw new FileManagerException('Nama itu sudah dipakai.', 409);
        }
    }

    private function assertEditable(string $absolute): void
    {
        if ($this->sandbox->isConfigLikePath($absolute)) {
            throw new FileManagerException('Path ini memuat kata yang dicadangkan server (nginx/apache/rewrite) dan tidak bisa diedit di browser.', 403);
        }
    }

    /**
     * Cari satu entri dengan menelusuri rantai path dari root. Setiap level dicek lewat daftar folder
     * induknya: segmen tengah harus folder biasa (bukan symlink); entri terakhir boleh berupa symlink
     * (pemanggil yang memutuskan).
     *
     * @param  list<string>  $segments
     * @return array{name: string, type: string, size: int, mtime: int, mode: string, symlink: bool}|null
     */
    private function lookup(array $segments): ?array
    {
        if ($segments === []) {
            return ['name' => '', 'type' => 'dir', 'size' => 0, 'mtime' => 0, 'mode' => '755', 'symlink' => false];
        }

        $entry = null;
        $last = count($segments) - 1;

        foreach ($segments as $i => $name) {
            $parent = $this->sandbox->absolute(array_slice($segments, 0, $i));
            $matches = $this->fetchDirectory($parent, $name);
            $entry = null;
            foreach ($matches as $candidate) {
                if ($candidate['name'] !== $name) {
                    continue;
                }
                // Bila ada beberapa baris bernama sama, satu saja yang symlink sudah cukup untuk menolak.
                $entry = $entry === null ? $candidate : ($candidate['symlink'] ? $candidate : $entry);
            }

            if ($entry === null) {
                return null;
            }

            if ($i < $last) {
                if ($entry['symlink']) {
                    throw new FileManagerException('Symlink tidak diizinkan di File Manager.', 403);
                }
                if ($entry['type'] !== 'dir') {
                    return null;
                }
            }
        }

        return $entry;
    }

    /**
     * @return list<array{name: string, type: string, size: int, mtime: int, mode: string, symlink: bool}>
     */
    private function fetchDirectory(string $absolute, ?string $search): array
    {
        $params = ['path' => $absolute, 'showRow' => 2000, 'p' => 1];
        if ($search !== null) {
            $params['search'] = $search;
        }

        $data = $this->call('GetDir', $params);

        // aaPanel mengembalikan daftar /www/wwwroot bila path tidak ada: pastikan yang kembali memang path kita.
        $returned = rtrim((string) ($data['PATH'] ?? ''), '/');
        if ($returned !== rtrim($absolute, '/')) {
            throw new FileManagerException('Folder tidak ditemukan di server.', 404);
        }

        $entries = [];
        foreach (['DIR' => 'dir', 'FILES' => 'file'] as $key => $type) {
            foreach ((array) ($data[$key] ?? []) as $line) {
                $entry = $this->parseEntry((string) $line, $type);
                if ($entry !== null) {
                    $entries[] = $entry;
                }
            }
        }

        return $entries;
    }

    /**
     * Format baris aaPanel: nama;ukuran;mtime;izin;pemilik;tautan;... (nama tidak boleh memuat ";").
     *
     * @return array{name: string, type: string, size: int, mtime: int, mode: string, symlink: bool}|null
     */
    private function parseEntry(string $line, string $type): ?array
    {
        $parts = explode(';', $line);

        // Baris tidak sesuai format (mis. nama memuat ";") disembunyikan, bukan ditebak.
        if (count($parts) < 6 || count($parts) > 12 || $parts[0] === ''
            || ! ctype_digit($parts[1]) || ! ctype_digit($parts[2]) || ! preg_match('/^[0-7]{3,4}$/', $parts[3])) {
            return null;
        }

        return [
            'name' => $parts[0],
            'type' => $type,
            'size' => (int) $parts[1],
            'mtime' => (int) $parts[2],
            'mode' => (string) $parts[3],
            'symlink' => trim((string) $parts[5]) !== '',
        ];
    }

    /** @return array<string, mixed> */
    private function call(string $action, array $params): array
    {
        try {
            $data = $this->client->post('/files?action='.$action, $params);
        } catch (Throwable $e) {
            throw new FileManagerException('aaPanel: '.$e->getMessage(), 502);
        }

        // aaPanel v2 membungkus hasil dalam "message".
        if (isset($data['message']) && is_array($data['message'])) {
            return $data['message'];
        }

        return $data;
    }

    private function sendFile(string $dir, string $localPath, string $name): void
    {
        try {
            $this->client->uploadFile($dir, $localPath, $name);
        } catch (Throwable $first) {
            // Sisa unggahan yang terputus (<nama>.<ukuran>.upload.tmp) membuat unggahan berikutnya ditolak aaPanel.
            try {
                $this->client->deleteFile($dir.'/'.$name.'.'.filesize($localPath).'.upload.tmp');
                $this->client->uploadFile($dir, $localPath, $name);
            } catch (Throwable $e) {
                throw new FileManagerException('Unggah ke aaPanel gagal: '.$e->getMessage(), 502);
            }
        }
    }
}
