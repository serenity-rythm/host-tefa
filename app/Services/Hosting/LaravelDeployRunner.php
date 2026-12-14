<?php

namespace App\Services\Hosting;

use App\Models\Project;
use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Net\SSH2;
use RuntimeException;
use Throwable;

/**
 * Menjalankan skrip deploy Laravel (composer install, migrate, dll.) di VPS yang sama lewat SSH lokal.
 *
 * Aplikasi panel berjalan sebagai user "www" (terbatas). Skrip di bawah dijalankan sebagai user SSH
 * yang dikonfigurasi (umumnya root) tanpa mengubah kunci keamanan aaPanel. Dinonaktifkan secara bawaan:
 * aktifkan lewat HOSTING_LARAVEL_DEPLOY=true setelah mengikuti docs/LARAVEL_DEPLOY_SETUP.md.
 */
class LaravelDeployRunner
{
    private const MAX_LOGGED_OUTPUT = 4000;

    public function enabled(): bool
    {
        return (bool) config('hosting.laravel_deploy.enabled', false);
    }

    public function run(Project $project, ?int $triggeredBy = null): void
    {
        if (! $this->enabled()) {
            return;
        }

        $domain = $project->fullDomain();
        $secret = (string) ($project->db_password ?? '');
        $command = $this->buildCommand($project);

        $project->recordLog(
            'laravel_deploy',
            'info',
            "Menjalankan skrip deploy Laravel untuk {$domain} (composer install dan setup)...",
            null,
            $triggeredBy
        );

        try {
            [$output, $exitCode] = $this->execute($command);
        } catch (Throwable $e) {
            $message = $this->redact($e->getMessage(), $secret);
            $project->recordLog('laravel_deploy', 'error', 'Deploy Laravel gagal: '.$message, null, $triggeredBy);

            throw new RuntimeException('Deploy Laravel gagal: '.$message, previous: $e);
        }

        $output = $this->tail($this->redact(trim($output), $secret));

        if ($exitCode !== 0) {
            $project->recordLog('laravel_deploy', 'error', "Skrip deploy Laravel gagal (exit code {$exitCode}).", $output, $triggeredBy);

            throw new RuntimeException("Skrip deploy Laravel gagal (exit code {$exitCode}). Lihat log admin untuk detailnya.");
        }

        $project->recordLog('laravel_deploy', 'success', 'Skrip deploy Laravel selesai.', $output, $triggeredBy);
    }

    /**
     * Susun perintah: skrip + domain, nama DB, user DB, password DB (semua di-escape).
     */
    public function buildCommand(Project $project): string
    {
        $domain = $project->fullDomain();
        if (! preg_match('/^[a-z0-9]([a-z0-9.-]{0,251}[a-z0-9])?$/', $domain)) {
            throw new RuntimeException('Nama domain tidak valid untuk skrip deploy Laravel.');
        }

        $script = (string) config('hosting.laravel_deploy.script', '/usr/local/bin/deploy-laravel.sh');
        if (! str_starts_with($script, '/')) {
            throw new RuntimeException('HOSTING_LARAVEL_DEPLOY_SCRIPT harus berupa path absolut.');
        }

        return sprintf(
            '%s %s %s %s %s',
            escapeshellarg($script),
            escapeshellarg($domain),
            escapeshellarg((string) ($project->db_name ?? '')),
            escapeshellarg((string) ($project->db_username ?? '')),
            escapeshellarg((string) ($project->db_password ?? ''))
        );
    }

    /**
     * Hapus nilai rahasia dari teks sebelum disimpan ke log.
     */
    public function redact(string $text, string $secret): string
    {
        return $secret === '' ? $text : str_replace($secret, '[disembunyikan]', $text);
    }

    /**
     * @return array{0: string, 1: int} [output, exit code]
     */
    protected function execute(string $command): array
    {
        if (! class_exists(SSH2::class)) {
            throw new RuntimeException('Paket phpseclib belum terpasang. Jalankan: composer require phpseclib/phpseclib');
        }

        $keyPath = (string) config('hosting.laravel_deploy.key_path');
        if ($keyPath === '' || ! is_file($keyPath) || ! is_readable($keyPath)) {
            throw new RuntimeException("Kunci SSH deploy tidak ditemukan atau tidak terbaca ({$keyPath}).");
        }

        $key = PublicKeyLoader::load((string) file_get_contents($keyPath));

        $ssh = new SSH2(
            (string) config('hosting.laravel_deploy.host', '127.0.0.1'),
            (int) config('hosting.laravel_deploy.port', 22)
        );
        $ssh->setTimeout((int) config('hosting.laravel_deploy.timeout', 300));

        if (! $ssh->login((string) config('hosting.laravel_deploy.user', 'root'), $key)) {
            throw new RuntimeException('Login SSH lokal gagal saat deploy Laravel.');
        }

        $output = (string) $ssh->exec($command);
        $status = $ssh->getExitStatus();
        $ssh->disconnect();

        return [$output, $status === false ? -1 : (int) $status];
    }

    private function tail(string $text): string
    {
        return mb_strlen($text) > self::MAX_LOGGED_OUTPUT
            ? '...'.mb_substr($text, -self::MAX_LOGGED_OUTPUT)
            : $text;
    }
}
