<?php

namespace App\Services\Hosting\FileManager;

/**
 * Menerjemahkan path relatif dari browser menjadi path absolut di dalam satu root proyek.
 *
 * Kelas ini murni PHP (tanpa framework) agar mudah diuji. Aturan utamanya:
 *  - root ditentukan server, tidak pernah dari request;
 *  - ".", "..", path absolut, NUL/karakter kontrol, dan backslash ditolak (bukan "dibersihkan");
 *  - nama yang berpotensi disalahgunakan lewat shell aaPanel ditolak;
 *  - ".user.ini" (berisi open_basedir situs) tidak boleh disentuh.
 */
final class PathSandbox
{
    public const MAX_PATH_LENGTH = 1024;

    public const MAX_NAME_BYTES = 255;

    /** Bagian nama yang dicadangkan (tidak boleh dibuat, dibaca, ubah nama, atau diunggah). */
    private const RESERVED_FRAGMENTS = ['.user.ini'];

    /** Karakter yang tidak boleh ada di nama mana pun. aaPanel menjalankan sebagian operasi lewat shell. */
    private const FORBIDDEN_CHARS = '/[\x00-\x1f\x7f\\\\\/&*|;"\'<>$`]/';

    private string $root;

    public function __construct(string $root)
    {
        $root = rtrim($root, '/');

        if ($root === '' || $root[0] !== '/' || str_contains($root, '..') || preg_match('/[\x00-\x1f\x7f]/', $root)) {
            throw new FileManagerException('Folder root proyek tidak valid.', 409);
        }

        $this->root = $root;
    }

    public function root(): string
    {
        return $this->root;
    }

    /**
     * @return list<string>
     */
    public function segments(mixed $relative): array
    {
        if ($relative === null || $relative === '') {
            return [];
        }

        if (! is_string($relative)) {
            throw new FileManagerException('Path tidak valid.');
        }

        if (strlen($relative) > self::MAX_PATH_LENGTH) {
            throw new FileManagerException('Path terlalu panjang.');
        }

        if (preg_match('/[\x00-\x1f\x7f]/', $relative) || str_contains($relative, '\\')) {
            throw new FileManagerException('Path mengandung karakter yang tidak diizinkan.');
        }

        $segments = [];
        foreach (explode('/', $relative) as $part) {
            if ($part === '') {
                continue;
            }

            if ($part === '.' || $part === '..') {
                throw new FileManagerException('Path tidak boleh memuat "." atau "..".', 403);
            }

            $this->assertExistingName($part);
            $segments[] = $part;
        }

        return $segments;
    }

    /** @param  list<string>  $segments */
    public function relative(array $segments): string
    {
        return '/'.implode('/', $segments);
    }

    /** @param  list<string>  $segments */
    public function absolute(array $segments): string
    {
        return $segments === [] ? $this->root : $this->root.'/'.implode('/', $segments);
    }

    /** Nama entri yang sudah ada di server: cukup bebas dari karakter berbahaya dan nama cadangan. */
    public function assertExistingName(string $name): void
    {
        if ($name === '' || $name === '.' || $name === '..' || trim($name, '.') === '') {
            throw new FileManagerException('Nama file atau folder tidak valid.');
        }

        if (strlen($name) > self::MAX_NAME_BYTES || ! mb_check_encoding($name, 'UTF-8')) {
            throw new FileManagerException('Nama file atau folder tidak valid.');
        }

        if (preg_match(self::FORBIDDEN_CHARS, $name)) {
            throw new FileManagerException('Nama "'.$this->printable($name).'" mengandung karakter yang tidak diizinkan.');
        }

        if (str_ends_with($name, '.')) {
            throw new FileManagerException('Nama tidak boleh diakhiri titik.');
        }

        $lower = strtolower($name);
        foreach (self::RESERVED_FRAGMENTS as $fragment) {
            if (str_contains($lower, $fragment)) {
                throw new FileManagerException('Nama "'.$this->printable($name).'" dicadangkan oleh server dan tidak bisa dipakai.', 403);
            }
        }
    }

    /**
     * Nama baru yang dibuat pengguna (buat/ubah nama/unggah).
     * Folder lebih ketat karena aaPanel menghapus folder lewat shell tanpa quoting.
     */
    public function assertNewName(string $name, bool $isDirectory): void
    {
        $this->assertExistingName($name);

        if (strlen($name) > 200) {
            throw new FileManagerException('Nama terlalu panjang (maks. 200 karakter).');
        }

        if ($name !== trim($name)) {
            throw new FileManagerException('Nama tidak boleh diawali atau diakhiri spasi.');
        }

        $pattern = $isDirectory
            ? '/^[A-Za-z0-9._\-+@,=#~]+$/'
            : '/^[\p{L}\p{N}._\-+@,=#~ ()\[\]]+$/u';

        if (! preg_match($pattern, $name)) {
            throw new FileManagerException($isDirectory
                ? 'Nama folder hanya boleh berisi huruf, angka, titik, strip, underscore, dan karakter + @ , = # ~ (tanpa spasi).'
                : 'Nama file hanya boleh berisi huruf, angka, spasi, titik, strip, underscore, tanda kurung, dan karakter + @ , = # ~.');
        }
    }

    /** Path absolut aman untuk perintah shell aaPanel yang tidak memakai quoting (hapus folder). */
    public function isShellSafePath(string $absolute): bool
    {
        return (bool) preg_match('#^/[A-Za-z0-9._\-+@,=\#~/]+$#', $absolute);
    }

    /**
     * aaPanel memperlakukan path yang memuat nginx/apache/rewrite sebagai file konfigurasi web
     * (menjalankan shell dan reload layanan saat simpan). File Manager menolak mengedit path seperti itu.
     */
    public function isConfigLikePath(string $absolute): bool
    {
        return (bool) preg_match('/nginx|apache|rewrite|\/www\/server\//i', $absolute);
    }

    private function printable(string $name): string
    {
        $clean = preg_replace('/[\x00-\x1f\x7f]/', '?', $name) ?? '';

        return mb_substr($clean, 0, 60);
    }
}
