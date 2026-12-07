<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign key dibuat TERAKHIR, setelah semua tabel ada, sehingga urutan pembuatan
 * tabel tidak lagi berpengaruh. Jika satu FK gagal (sudah ada / tipe kolom beda),
 * dilewati dan tidak menghentikan migrasi; aplikasi tetap berjalan normal.
 */
return new class extends Migration
{
    /** [tabel, kolom, tabel referensi, onDelete] */
    private array $keys = [
        ['orders', 'user_id', 'users', 'cascade'],
        ['orders', 'plan_id', 'plans', null],
        ['services', 'user_id', 'users', 'cascade'],
        ['services', 'plan_id', 'plans', null],
        ['services', 'order_id', 'orders', null],
        ['invoices', 'user_id', 'users', 'cascade'],
        ['invoices', 'order_id', 'orders', null],
        ['invoices', 'service_id', 'services', 'null'],
    ];

    public function up(): void
    {
        foreach ($this->keys as [$table, $col, $ref, $onDelete]) {
            if (! Schema::hasTable($table) || ! Schema::hasTable($ref)) {
                continue;
            }

            try {
                Schema::table($table, function (Blueprint $t) use ($col, $ref, $onDelete) {
                    $fk = $t->foreign($col)->references('id')->on($ref);

                    if ($onDelete === 'cascade') {
                        $fk->cascadeOnDelete();
                    } elseif ($onDelete === 'null') {
                        $fk->nullOnDelete();
                    }
                });
            } catch (\Throwable $e) {
                // sudah ada atau tidak kompatibel: abaikan
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->keys) as [$table, $col]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            try {
                Schema::table($table, fn (Blueprint $t) => $t->dropForeign([$col]));
            } catch (\Throwable $e) {
            }
        }
    }
};
