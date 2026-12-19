<?php

namespace App\Services\Hosting\FileManager;

/**
 * Operasi file di dalam satu root proyek. Semua parameter path sudah divalidasi PathSandbox
 * dan berupa daftar segmen (tanpa "..", tanpa "/"). Backend tidak boleh keluar dari root.
 *
 * Bentuk entri daftar: ['name' => string, 'type' => 'dir'|'file', 'size' => int,
 *                       'mtime' => int, 'mode' => string, 'symlink' => bool]
 */
interface FileManagerBackend
{
    /** @return array{extract_existing: bool} */
    public function capabilities(): array;

    /**
     * @param  list<string>  $segments
     * @return list<array{name: string, type: string, size: int, mtime: int, mode: string, symlink: bool}>
     */
    public function list(array $segments, int $limit): array;

    /**
     * Metadata satu entri, atau null bila tidak ada.
     *
     * @param  list<string>  $segments
     * @return array{name: string, type: string, size: int, mtime: int, mode: string, symlink: bool}|null
     */
    public function stat(array $segments): ?array;

    /**
     * @param  list<string>  $segments
     * @return array{content: string, size: int, mtime: int}
     */
    public function read(array $segments, int $maxBytes): array;

    /** @param  list<string>  $segments */
    public function write(array $segments, string $content): int;

    /** @param  list<string>  $segments */
    public function createFile(array $segments): void;

    /** @param  list<string>  $segments */
    public function createDirectory(array $segments): void;

    /** @param  list<string>  $segments */
    public function rename(array $segments, string $newName): void;

    /** @param  list<string>  $segments */
    public function delete(array $segments): void;

    /** @param  list<string>  $dirSegments */
    public function upload(array $dirSegments, string $localPath, string $name, bool $overwrite): void;

    /**
     * Ekstrak arsip .zip yang SUDAH divalidasi ke folder tujuan. Arsip tidak disimpan di proyek.
     *
     * @param  list<string>  $dirSegments
     */
    public function extractZip(array $dirSegments, string $localZipPath, int $maxExtractedBytes): void;

    /**
     * Path lokal nyata sebuah file bila backend bekerja di filesystem lokal (untuk validasi zip yang sudah ada).
     *
     * @param  list<string>  $segments
     */
    public function localFile(array $segments): ?string;

    /** Total byte yang dipakai proyek (untuk kuota); null bila tidak bisa dihitung. */
    public function usedBytes(): ?int;
}
