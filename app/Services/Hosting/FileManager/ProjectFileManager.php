<?php

namespace App\Services\Hosting\FileManager;

use App\Models\Project;
use App\Services\Hosting\AaPanelClient;
use App\Services\Hosting\ArchiveSecurityValidator;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use ZipArchive;

/**
 * Pintu tunggal File Manager untuk satu proyek: menentukan root dari data proyek di server,
 * menerapkan aturan (nama, ukuran, kuota, zip) lalu meneruskan ke backend.
 * Browser hanya pernah mengirim path RELATIF terhadap root ini.
 */
final class ProjectFileManager
{
    /** Ekstensi biner yang tidak dibuka di editor teks. */
    private const BINARY_EXTENSIONS = [
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'bmp', 'ico', 'psd', 'pdf', 'zip', 'gz', 'tgz', 'rar', '7z', 'tar',
        'bz2', 'xz', 'exe', 'dll', 'so', 'bin', 'woff', 'woff2', 'ttf', 'otf', 'eot', 'mp3', 'mp4', 'mov', 'avi',
        'mkv', 'webm', 'ogg', 'wav', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'sqlite', 'db', 'jar', 'war',
        'class', 'pyc', 'pyd', 'phar', 'iso', 'dmg',
    ];

    /** aaPanel mengekstrak sinkron hanya untuk arsip < 50 MB; di atas itu masuk antrean dan zip sementara bisa hilang. */
    private const MAX_EXTRACT_ZIP_BYTES = 50 * 1024 * 1024 - 1;

    public function __construct(
        private readonly Project $project,
        private readonly FileManagerBackend $backend,
        private readonly PathSandbox $sandbox,
        private readonly ArchiveSecurityValidator $archives,
        private readonly ?int $actorId = null,
    ) {}

    /** Bangun File Manager untuk proyek. Root HANYA diturunkan dari data proyek di server. */
    public static function for(Project $project, ?int $actorId = null): self
    {
        $domain = $project->fullDomain();
        if (! preg_match('/^[a-z0-9]([a-z0-9.\-]*[a-z0-9])?$/', $domain) || str_contains($domain, '..')) {
            throw new FileManagerException('Domain proyek tidak valid.', 409);
        }

        $wwwroot = rtrim((string) config('hosting.aapanel.wwwroot', '/www/wwwroot'), '/');
        $expected = $wwwroot.'/'.$domain;

        if ($project->remote_path !== $expected) {
            throw new FileManagerException('Folder proyek belum siap di server.', 409);
        }

        $driver = config('hosting.file_manager.driver')
            ?: (config('hosting.driver', 'mock') === 'live' ? 'aapanel' : 'local');

        $backend = $driver === 'aapanel'
            ? new AaPanelBackend(app(AaPanelClient::class), $expected)
            : new LocalBackend(storage_path('app/mock-sites/'.$domain));

        $sandbox = new PathSandbox($expected);

        return new self($project, $backend, $sandbox, app(ArchiveSecurityValidator::class), $actorId);
    }

    /** @return array<string, mixed> */
    public function limits(): array
    {
        return [
            'max_upload_bytes' => $this->maxUploadBytes(),
            'max_edit_bytes' => $this->maxEditBytes(),
            'max_files' => max(1, (int) config('hosting.file_manager.max_files_per_upload', 10)),
            'quota_bytes' => $this->quotaBytes(),
        ];
    }

    /** @return array<string, mixed> */
    public function listing(mixed $path): array
    {
        $segments = $this->sandbox->segments($path);
        $limit = max(1, (int) config('hosting.file_manager.max_list_entries', 1000));

        $raw = $this->backend->list($segments, $limit + 1);
        $truncated = count($raw) > $limit;
        $raw = array_slice($raw, 0, $limit);

        $entries = [];
        foreach ($raw as $item) {
            $reason = null;
            try {
                $this->sandbox->assertExistingName($item['name']);
            } catch (FileManagerException) {
                $reason = 'Nama memuat karakter khusus';
            }
            if ($reason === null && $item['symlink']) {
                $reason = 'Symlink tidak diizinkan';
            }

            $isDir = $item['type'] === 'dir' && ! $item['symlink'];
            $entries[] = [
                'name' => $item['name'],
                'path' => $reason === 'Nama memuat karakter khusus' ? null : $this->sandbox->relative([...$segments, $item['name']]),
                'type' => $isDir ? 'dir' : 'file',
                'size' => $item['size'],
                'mtime' => $item['mtime'],
                'mode' => $item['mode'],
                'locked' => $reason !== null,
                'reason' => $reason,
                'editable' => $reason === null && ! $isDir && $this->isEditable($item['name'], $item['size']),
                'extractable' => $reason === null && ! $isDir && $this->isZip($item['name']),
            ];
        }

        usort($entries, static function (array $a, array $b): int {
            return [$a['type'] === 'dir' ? 0 : 1, mb_strtolower($a['name'])]
                <=> [$b['type'] === 'dir' ? 0 : 1, mb_strtolower($b['name'])];
        });

        $crumbs = [['name' => 'root', 'path' => '/']];
        foreach ($segments as $i => $segment) {
            $crumbs[] = ['name' => $segment, 'path' => $this->sandbox->relative(array_slice($segments, 0, $i + 1))];
        }

        return [
            'path' => $this->sandbox->relative($segments),
            'breadcrumbs' => $crumbs,
            'entries' => $entries,
            'truncated' => $truncated,
            'capabilities' => $this->backend->capabilities(),
            'limits' => $this->limits(),
        ];
    }

    /** @return array{path: string, name: string, content: string, size: int, mtime: int} */
    public function read(mixed $path): array
    {
        $segments = $this->requireItem($path);
        $name = end($segments);

        if (! $this->isEditableName($name)) {
            throw new FileManagerException('Tipe file ini tidak bisa dibuka di editor teks.');
        }

        $file = $this->backend->read($segments, $this->maxEditBytes());

        if (! mb_check_encoding($file['content'], 'UTF-8') || str_contains($file['content'], "\0")) {
            throw new FileManagerException('File ini bukan teks UTF-8 dan tidak bisa diedit di browser.');
        }

        return [
            'path' => $this->sandbox->relative($segments),
            'name' => $name,
            'content' => $file['content'],
            'size' => $file['size'],
            'mtime' => $file['mtime'],
        ];
    }

    /** @return array{mtime: int, size: int} */
    public function save(mixed $path, string $content, ?int $expectedMtime): array
    {
        $segments = $this->requireItem($path);
        $name = end($segments);

        if (! $this->isEditableName($name)) {
            throw new FileManagerException('Tipe file ini tidak bisa diedit di editor teks.');
        }

        $size = strlen($content);
        if ($size > $this->maxEditBytes()) {
            throw new FileManagerException('Isi file melebihi batas editor ('.round($this->maxEditBytes() / 1024).' KB).');
        }
        if (! mb_check_encoding($content, 'UTF-8') || str_contains($content, "\0")) {
            throw new FileManagerException('Isi file harus berupa teks UTF-8.');
        }

        $current = $this->backend->stat($segments);
        if ($current === null || $current['type'] !== 'file') {
            throw new FileManagerException('File tidak ditemukan.', 404);
        }
        if ($current['symlink']) {
            throw new FileManagerException('Symlink tidak diizinkan di File Manager.', 403);
        }
        if ($expectedMtime !== null && $current['mtime'] !== $expectedMtime) {
            throw new FileManagerException('File berubah di server sejak Anda membukanya. Muat ulang sebelum menyimpan.', 409);
        }

        $this->assertQuota(max(0, $size - $current['size']));
        $mtime = $this->backend->write($segments, $content);
        $this->audit('Edit file '.$this->sandbox->relative($segments));

        return ['mtime' => $mtime, 'size' => $size];
    }

    public function create(mixed $dirPath, string $name, string $type): void
    {
        $isDirectory = $type === 'dir';
        $this->sandbox->assertNewName($name, $isDirectory);

        $dir = $this->sandbox->segments($dirPath);
        $target = [...$dir, $name];

        if ($isDirectory) {
            $this->backend->createDirectory($target);
        } else {
            $this->backend->createFile($target);
        }

        $this->audit(($isDirectory ? 'Buat folder ' : 'Buat file ').$this->sandbox->relative($target));
    }

    public function rename(mixed $path, string $newName): void
    {
        $segments = $this->requireItem($path);

        $entry = $this->backend->stat($segments);
        if ($entry === null) {
            throw new FileManagerException('File atau folder tidak ditemukan.', 404);
        }

        $this->sandbox->assertNewName($newName, $entry['type'] === 'dir' && ! $entry['symlink']);
        $this->backend->rename($segments, $newName);

        $this->audit('Ubah nama '.$this->sandbox->relative($segments).' menjadi '.$newName);
    }

    public function delete(mixed $path): void
    {
        $segments = $this->requireItem($path);

        $this->backend->delete($segments);

        $this->audit('Hapus '.$this->sandbox->relative($segments));
    }

    /**
     * Unggah satu file. File .zip dapat langsung diekstrak ke folder tujuan (zip tidak disimpan).
     *
     * @return array{message: string}
     */
    public function upload(mixed $dirPath, UploadedFile $file, bool $extract, bool $overwrite): array
    {
        if (! $file->isValid() || ! is_file((string) $file->getRealPath())) {
            throw new FileManagerException('Unggahan gagal diterima server. Periksa ukuran file lalu coba lagi.');
        }

        $dir = $this->sandbox->segments($dirPath);
        $name = $this->cleanUploadName($file->getClientOriginalName());
        $size = (int) $file->getSize();

        if ($size <= 0) {
            throw new FileManagerException('File kosong tidak dapat diunggah.');
        }
        if ($size > $this->maxUploadBytes()) {
            throw new FileManagerException('Ukuran file melebihi batas '.round($this->maxUploadBytes() / 1048576).' MB.');
        }

        $path = (string) $file->getRealPath();

        if ($extract && $this->isZip($name)) {
            return $this->extractUploadedZip($dir, $path, $name, $size);
        }

        $this->sandbox->assertNewName($name, false);
        $this->assertQuota($size);
        $this->backend->upload($dir, $path, $name, $overwrite);
        $this->audit('Unggah '.$this->sandbox->relative([...$dir, $name]).' ('.$size.' byte)');

        return ['message' => 'File "'.$name.'" berhasil diunggah.'];
    }

    /** Ekstrak .zip yang sudah ada di proyek (hanya backend lokal; lihat capabilities). */
    public function extractExisting(mixed $zipPath, mixed $destPath): array
    {
        if (! ($this->backend->capabilities()['extract_existing'] ?? false)) {
            throw new FileManagerException('Ekstrak arsip yang sudah ada tidak tersedia. Unggah ulang .zip dengan opsi "Ekstrak setelah unggah".');
        }

        $zip = $this->requireItem($zipPath);
        $dest = $this->sandbox->segments($destPath);
        $local = $this->backend->localFile($zip);

        if ($local === null || ! $this->isZip((string) end($zip))) {
            throw new FileManagerException('File bukan arsip .zip.');
        }

        return $this->extractUploadedZip($dest, $local, (string) end($zip), (int) filesize($local));
    }

    // ------------------------------------------------------------------ internals

    /**
     * @param  list<string>  $dir
     * @return array{message: string}
     */
    private function extractUploadedZip(array $dir, string $localZip, string $name, int $size): array
    {
        $maxKb = (int) config('hosting.max_zip_size_kb', 51200);
        $maxCompressed = min($maxKb * 1024, self::MAX_EXTRACT_ZIP_BYTES);
        if ($size > $maxCompressed) {
            throw new FileManagerException('Arsip untuk diekstrak maksimal '.round($maxCompressed / 1048576).' MB.');
        }

        try {
            $this->archives->validateZipFile($localZip, (int) floor($maxCompressed / 1024));
        } catch (RuntimeException $e) {
            throw new FileManagerException('Arsip ditolak: '.$e->getMessage());
        }

        $uncompressed = $this->assertZipEntries($localZip);
        $this->assertQuota($uncompressed);

        $maxExtracted = max(256 * 1024 * 1024, $maxCompressed * 5);
        $this->backend->extractZip($dir, $localZip, $maxExtracted);
        $this->audit('Ekstrak '.$name.' ke '.$this->sandbox->relative($dir));

        return ['message' => 'Arsip "'.$name.'" berhasil diekstrak.'];
    }

    /** Semua nama di dalam arsip harus lolos aturan nama server. Mengembalikan total ukuran tak terkompresi. */
    private function assertZipEntries(string $localZip): int
    {
        $zip = new ZipArchive;
        if ($zip->open($localZip, ZipArchive::RDONLY) !== true) {
            throw new FileManagerException('File bukan arsip .zip yang valid.');
        }

        $total = 0;
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    continue;
                }

                try {
                    foreach (explode('/', (string) $stat['name']) as $part) {
                        if ($part !== '') {
                            $this->sandbox->assertExistingName($part);
                        }
                    }
                } catch (FileManagerException $e) {
                    throw new FileManagerException('Arsip ditolak: '.$e->getMessage(), $e->status());
                }

                $total += max(0, (int) ($stat['size'] ?? 0));
            }
        } finally {
            $zip->close();
        }

        return $total;
    }

    /** @return list<string> */
    private function requireItem(mixed $path): array
    {
        $segments = $this->sandbox->segments($path);
        if ($segments === []) {
            throw new FileManagerException('Pilih file atau folder di dalam proyek.');
        }

        return $segments;
    }

    private function cleanUploadName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);

        return trim($name);
    }

    private function isZip(string $name): bool
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'zip';
    }

    private function isEditableName(string $name): bool
    {
        return ! in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::BINARY_EXTENSIONS, true);
    }

    private function isEditable(string $name, int $size): bool
    {
        return $this->isEditableName($name) && $size <= $this->maxEditBytes();
    }

    private function maxUploadBytes(): int
    {
        return max(1, (int) config('hosting.file_manager.max_upload_mb', 50)) * 1024 * 1024;
    }

    private function maxEditBytes(): int
    {
        return max(1, (int) config('hosting.file_manager.max_edit_kb', 1024)) * 1024;
    }

    private function quotaBytes(): int
    {
        $plan = $this->project->plan;
        if ($plan && (int) $plan->disk_gb > 0 && ! $this->project->user?->isMahasiswa()) {
            return (int) $plan->disk_gb * 1024 * 1024 * 1024;
        }

        return max(1, (int) config('hosting.student_storage_mb', 500)) * 1024 * 1024;
    }

    private function assertQuota(int $incomingBytes): void
    {
        if ($incomingBytes <= 0) {
            return;
        }

        $used = $this->backend->usedBytes();
        if ($used !== null && $used + $incomingBytes > $this->quotaBytes()) {
            throw new FileManagerException('Kuota penyimpanan proyek ('.round($this->quotaBytes() / 1048576).' MB) akan terlampaui.');
        }
    }

    private function audit(string $message): void
    {
        $this->project->recordLog('files', 'info', mb_substr($message, 0, 400), null, $this->actorId);
    }
}
