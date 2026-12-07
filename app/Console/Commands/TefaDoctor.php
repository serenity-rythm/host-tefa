<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TefaDoctor extends Command
{
    protected $signature = 'tefa:doctor {--fix : Jalankan migrate dan perbaikan otomatis} {--seed : Isi admin + contoh plan jika masih kosong}';

    protected $description = 'Periksa koneksi database, tabel, kolom, dan konfigurasi TEFA Hosting';

    public function handle(): int
    {
        try {
            $conn = DB::connection();
            $conn->getPdo();
            $this->components->info("Koneksi database OK ({$conn->getDriverName()} / {$conn->getDatabaseName()})");
        } catch (\Throwable $e) {
            $this->components->error('Tidak bisa terhubung ke database: '.$e->getMessage());
            $this->line('Periksa DB_* di file .env, lalu jalankan: php artisan config:clear');

            return self::FAILURE;
        }

        if ($this->option('fix')) {
            $this->fix();
        }

        $problems = $this->checkSchema();
        $problems += $this->checkData();
        $problems += $this->checkConfig();

        $this->newLine();
        if ($problems === 0) {
            $this->components->info('Semua pemeriksaan lulus.');

            return self::SUCCESS;
        }

        $this->components->warn("{$problems} masalah ditemukan. Jalankan: php artisan tefa:doctor --fix --seed");

        return self::FAILURE;
    }

    private function fix(): void
    {
        $this->components->info('Menjalankan migrate...');

        try {
            $this->call('migrate', ['--force' => true]);
        } catch (\Throwable $e) {
            $this->components->error('Migrate gagal: '.$e->getMessage());
            $this->line('Jika pesannya "table already exists", tabel itu sudah ada tetapi belum tercatat. Migration TEFA sudah');
            $this->line('aman dijalankan ulang; jika tetap gagal untuk tabel bawaan Laravel (users/sessions/cache/jobs),');
            $this->line('gunakan: php artisan migrate:fresh --seed (HAPUS semua data, hanya untuk tahap pengembangan).');
        }

        if (! file_exists(public_path('storage'))) {
            $this->call('storage:link');
        }

        if ($this->option('seed')) {
            $this->call('db:seed', ['--force' => true]);
        }
    }

    private function checkSchema(): int
    {
        $required = [
            'users' => ['id', 'name', 'email', 'password', 'role', 'customer_type'],
            'plans' => ['id', 'type', 'name', 'cpu_cores', 'ram_mb', 'disk_gb', 'price_monthly', 'internal_price_monthly', 'proxmox_template_id', 'php_version', 'is_active', 'sort'],
            'orders' => ['id', 'user_id', 'plan_id', 'cycle_months', 'label', 'status'],
            'services' => ['id', 'user_id', 'plan_id', 'order_id', 'type', 'label', 'status', 'ip_address', 'proxmox_vmid', 'aapanel_site_id', 'credentials', 'provision_error', 'activated_at', 'expires_at'],
            'invoices' => ['id', 'number', 'user_id', 'order_id', 'service_id', 'amount', 'status', 'proof_path', 'admin_note', 'due_at', 'paid_at'],
        ];

        if (config('session.driver') === 'database') {
            $required['sessions'] = ['id', 'payload', 'last_activity'];
        }
        if (config('cache.default') === 'database') {
            $required['cache'] = ['key', 'value', 'expiration'];
        }
        if (config('queue.default') === 'database') {
            $required['jobs'] = ['id', 'queue', 'payload'];
        }

        $rows = [];
        $problems = 0;

        foreach ($required as $table => $columns) {
            if (! Schema::hasTable($table)) {
                $rows[] = [$table, 'TABEL TIDAK ADA', '-'];
                $problems++;

                continue;
            }

            $missing = array_values(array_filter($columns, fn ($c) => ! Schema::hasColumn($table, $c)));

            if ($missing) {
                $rows[] = [$table, 'KOLOM KURANG', implode(', ', $missing)];
                $problems++;
            } else {
                $rows[] = [$table, 'OK', '-'];
            }
        }

        $this->table(['Tabel', 'Status', 'Kolom yang kurang'], $rows);

        return $problems;
    }

    private function checkData(): int
    {
        $problems = 0;

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role') && ! User::where('role', 'admin')->exists()) {
            $this->components->warn('Belum ada akun admin. Jalankan: php artisan db:seed');
            $problems++;
        }

        if (Schema::hasTable('plans') && ! Plan::exists()) {
            $this->components->warn('Belum ada plan, katalog akan kosong. Jalankan: php artisan db:seed (atau buat di menu Admin > Paket).');
            $problems++;
        }

        return $problems;
    }

    private function checkConfig(): int
    {
        $problems = 0;

        if (! file_exists(public_path('storage'))) {
            $this->components->warn('Symlink storage belum ada (bukti transfer tidak bisa ditampilkan). Jalankan: php artisan storage:link');
            $problems++;
        }

        $checks = [
            'PROXMOX_HOST' => config('tefa.proxmox.host'),
            'PROXMOX_TOKEN_ID' => config('tefa.proxmox.token_id'),
            'PROXMOX_TOKEN_SECRET' => config('tefa.proxmox.token_secret'),
            'AAPANEL_URL' => config('tefa.aapanel.url'),
            'AAPANEL_API_KEY' => config('tefa.aapanel.api_key'),
        ];

        $empty = array_keys(array_filter($checks, fn ($v) => empty($v)));
        if ($empty) {
            $this->components->warn('Belum diisi di .env (provisioning otomatis belum bisa jalan): '.implode(', ', $empty));
        }

        return $problems;
    }
}
