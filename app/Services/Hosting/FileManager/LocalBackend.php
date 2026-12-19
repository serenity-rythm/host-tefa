<?php

namespace App\Services\Hosting\FileManager;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

/**
 * Backend filesystem lokal (driver mock/dev/test, atau panel satu server dengan izin akses penuh).
 * Setiap langkah path diperiksa dengan lstat: symlink di mana pun dalam rantai path ditolak.
 */
final class LocalBackend implements FileManagerBackend
{
    private string $root;

    public function __construct(string $root)
    {
        if (! is_dir($root) && ! @mkdir($root, 0755, true) && ! is_dir($root)) {
            throw new FileManagerException('Folder proyek tidak dapat disiapkan.', 500);
        }

        $real = realpath($root);
        if ($real === false) {
            throw new FileManagerException('Folder proyek tidak dapat disiapkan.', 500);
        }

        $this->root = rtrim($real, DIRECTORY_SEPARATOR);
    }

    public function capabilities(): array
    {
        return ['extract_existing' => true];
    }

    public function list(array $segments, int $limit): array
    {
        $dir = $this->resolve($segments, mustExist: true);
        if (! is_dir($dir)) {
            throw new FileManagerException('Folder tidak ditemukan.', 404);
        }

        $names = @scandir($dir);
        if ($names === false) {
            throw new FileManagerException('Folder tidak dapat dibaca.', 500);
        }

        $entries = [];
        foreach ($names as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }
            $entry = $this->describe($dir.'/'.$name, $name);
            if ($entry !== null) {
                $entries[] = $entry;
            }
            if (count($entries) >= $limit) {
                break;
            }
        }

        return $entries;
    }

    public function stat(array $segments): ?array
    {
        if ($segments === []) {
            return $this->describe($this->root, '');
        }

        $path = $this->resolve($segments, mustExist: false, allowFinalLink: true);

        return (file_exists($path) || is_link($path)) ? $this->describe($path, end($segments)) : null;
    }

    public function read(array $segments, int $maxBytes): array
    {
        $path = $this->resolve($segments, mustExist: true);
        if (! is_file($path)) {
            throw new FileManagerException('File tidak ditemukan.', 404);
        }

        $size = (int) filesize($path);
        if ($size > $maxBytes) {
            throw new FileManagerException('File terlalu besar untuk dibuka di editor.');
        }

        $content = @file_get_contents($path);
        if ($content === false) {
            throw new FileManagerException('File tidak dapat dibaca.', 500);
        }

        return ['content' => $content, 'size' => $size, 'mtime' => (int) filemtime($path)];
    }

    public function write(array $segments, string $content): int
    {
        $path = $this->resolve($segments, mustExist: true);
        if (! is_file($path)) {
            throw new FileManagerException('File tidak ditemukan.', 404);
        }

        if (@file_put_contents($path, $content, LOCK_EX) === false) {
            throw new FileManagerException('File tidak dapat disimpan.', 500);
        }
        clearstatcache(true, $path);

        return (int) filemtime($path);
    }

    public function createFile(array $segments): void
    {
        $path = $this->resolveNew($segments);

        if (@touch($path) === false) {
            throw new FileManagerException('File tidak dapat dibuat.', 500);
        }
        @chmod($path, 0644);
    }

    public function createDirectory(array $segments): void
    {
        $path = $this->resolveNew($segments);

        if (! @mkdir($path, 0755)) {
            throw new FileManagerException('Folder tidak dapat dibuat.', 500);
        }
    }

    public function rename(array $segments, string $newName): void
    {
        $from = $this->resolve($segments, mustExist: true, allowFinalLink: true);
        $to = dirname($from).'/'.$newName;

        if (file_exists($to) || is_link($to)) {
            throw new FileManagerException('Nama tujuan sudah dipakai.', 409);
        }

        if (! @rename($from, $to)) {
            throw new FileManagerException('Nama tidak dapat diubah.', 500);
        }
    }

    public function delete(array $segments): void
    {
        if ($segments === []) {
            throw new FileManagerException('Folder root proyek tidak boleh dihapus.', 403);
        }

        $path = $this->resolve($segments, mustExist: true, allowFinalLink: true);

        if (is_link($path) || is_file($path)) {
            @unlink($path);
        } elseif (is_dir($path)) {
            $this->removeTree($path);
        }

        if (file_exists($path) || is_link($path)) {
            throw new FileManagerException('Gagal menghapus.', 500);
        }
    }

    public function upload(array $dirSegments, string $localPath, string $name, bool $overwrite): void
    {
        $dir = $this->resolve($dirSegments, mustExist: true);
        if (! is_dir($dir)) {
            throw new FileManagerException('Folder tujuan tidak ditemukan.', 404);
        }

        $target = $dir.'/'.$name;
        if (is_link($target)) {
            throw new FileManagerException('Tujuan unggah adalah symlink dan tidak diizinkan.', 403);
        }
        if (is_dir($target)) {
            throw new FileManagerException('Sudah ada folder dengan nama yang sama.', 409);
        }
        if (is_file($target) && ! $overwrite) {
            throw new FileManagerException('File dengan nama itu sudah ada.', 409);
        }

        $tmp = $dir.'/.upload-'.bin2hex(random_bytes(6)).'.tmp';
        if (! @copy($localPath, $tmp)) {
            @unlink($tmp);
            throw new FileManagerException('File tidak dapat disimpan.', 500);
        }
        @chmod($tmp, 0644);

        if (! @rename($tmp, $target)) {
            @unlink($tmp);
            throw new FileManagerException('File tidak dapat disimpan.', 500);
        }
    }

    public function extractZip(array $dirSegments, string $localZipPath, int $maxExtractedBytes): void
    {
        $dir = $this->resolve($dirSegments, mustExist: true);
        if (! is_dir($dir)) {
            throw new FileManagerException('Folder tujuan tidak ditemukan.', 404);
        }

        $zip = new ZipArchive;
        if ($zip->open($localZipPath, ZipArchive::RDONLY) !== true) {
            throw new FileManagerException('File bukan arsip .zip yang valid.');
        }

        $written = 0;
        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                $isDir = str_ends_with($name, '/');
                $parts = array_values(array_filter(explode('/', $name), fn ($p) => $p !== ''));
                if ($parts === []) {
                    continue;
                }

                $current = $dir;
                $last = count($parts) - 1;
                foreach ($parts as $idx => $part) {
                    $current .= '/'.$part;
                    $mustBeDir = $idx < $last || $isDir;

                    if (is_link($current)) {
                        throw new FileManagerException('Arsip menyentuh symlink yang sudah ada dan dibatalkan.', 403);
                    }

                    if ($mustBeDir) {
                        if (file_exists($current) && ! is_dir($current)) {
                            throw new FileManagerException('Arsip bentrok dengan file yang sudah ada: '.$part, 409);
                        }
                        if (! is_dir($current) && ! @mkdir($current, 0755)) {
                            throw new FileManagerException('Folder hasil ekstrak tidak dapat dibuat.', 500);
                        }
                    }
                }

                if ($isDir) {
                    continue;
                }

                if (is_dir($current)) {
                    throw new FileManagerException('Arsip bentrok dengan folder yang sudah ada: '.end($parts), 409);
                }

                $in = $zip->getStream($name);
                $out = $in ? @fopen($current, 'wb') : false;
                if (! $in || ! $out) {
                    throw new FileManagerException('Isi arsip tidak dapat diekstrak.', 500);
                }

                while (! feof($in)) {
                    $chunk = fread($in, 65536);
                    if ($chunk === false) {
                        break;
                    }
                    $written += strlen($chunk);
                    if ($written > $maxExtractedBytes) {
                        fclose($in);
                        fclose($out);
                        @unlink($current);
                        throw new FileManagerException('Ukuran hasil ekstraksi melebihi batas keamanan.');
                    }
                    fwrite($out, $chunk);
                }
                fclose($in);
                fclose($out);
                @chmod($current, 0644);
            }
        } finally {
            $zip->close();
        }
    }

    public function localFile(array $segments): ?string
    {
        $path = $this->resolve($segments, mustExist: true);

        return is_file($path) ? $path : null;
    }

    public function usedBytes(): ?int
    {
        $total = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if ($file->isFile() && ! $file->isLink()) {
                $total += $file->getSize();
            }
        }

        return $total;
    }

    /**
     * Path absolut dari segmen. Setiap segmen diperiksa lstat; symlink dalam rantai ditolak.
     *
     * @param  list<string>  $segments
     */
    private function resolve(array $segments, bool $mustExist, bool $allowFinalLink = false): string
    {
        $current = $this->root;
        $last = count($segments) - 1;

        foreach ($segments as $i => $segment) {
            $current .= '/'.$segment;

            if (is_link($current)) {
                if ($i === $last && $allowFinalLink) {
                    return $current;
                }
                throw new FileManagerException('Symlink tidak diizinkan di File Manager.', 403);
            }

            if (! file_exists($current)) {
                if ($mustExist || $i < $last) {
                    throw new FileManagerException('File atau folder tidak ditemukan.', 404);
                }
            }
        }

        $this->assertInsideRoot($current);

        return $current;
    }

    /** @param  list<string>  $segments */
    private function resolveNew(array $segments): string
    {
        if ($segments === []) {
            throw new FileManagerException('Nama tidak valid.');
        }

        $path = $this->resolve($segments, mustExist: false, allowFinalLink: true);
        if (file_exists($path) || is_link($path)) {
            throw new FileManagerException('Nama itu sudah dipakai.', 409);
        }

        if (! is_dir(dirname($path))) {
            throw new FileManagerException('Folder tujuan tidak ditemukan.', 404);
        }

        return $path;
    }

    private function assertInsideRoot(string $path): void
    {
        $real = file_exists($path) ? realpath($path) : realpath(dirname($path));

        if ($real === false || ($real !== $this->root && ! str_starts_with($real, $this->root.DIRECTORY_SEPARATOR))) {
            throw new FileManagerException('Path berada di luar folder proyek.', 403);
        }
    }

    /** @return array{name: string, type: string, size: int, mtime: int, mode: string, symlink: bool}|null */
    private function describe(string $path, string $name): ?array
    {
        $stat = @lstat($path);
        if ($stat === false) {
            return null;
        }

        $isLink = is_link($path);

        return [
            'name' => $name,
            'type' => (! $isLink && is_dir($path)) ? 'dir' : 'file',
            'size' => (int) $stat['size'],
            'mtime' => (int) $stat['mtime'],
            'mode' => substr(sprintf('%o', $stat['mode']), -3),
            'symlink' => $isLink,
        ];
    }

    private function removeTree(string $dir): void
    {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $path = $item->getPathname();
            if ($item->isLink() || $item->isFile()) {
                @unlink($path);
            } elseif ($item->isDir()) {
                @rmdir($path);
            }
        }

        @rmdir($dir);
    }
}
