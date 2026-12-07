<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pada MySQL 5.7 / MariaDB lama, kolom TIMESTAMP NOT NULL pertama otomatis mendapat
 * "ON UPDATE CURRENT_TIMESTAMP" sehingga tanggal jatuh tempo bisa berubah sendiri.
 * Migrasi ini memastikan kolom tanggal memakai DATETIME (aman, tidak berubah jika sudah DATETIME).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            return;
        }

        $columns = [
            ['invoices', 'due_at', 'DATETIME NOT NULL'],
            ['invoices', 'paid_at', 'DATETIME NULL DEFAULT NULL'],
            ['services', 'activated_at', 'DATETIME NULL DEFAULT NULL'],
            ['services', 'expires_at', 'DATETIME NULL DEFAULT NULL'],
        ];

        foreach ($columns as [$table, $col, $definition]) {
            if (! Schema::hasColumn($table, $col)) {
                continue;
            }

            try {
                DB::statement("ALTER TABLE `{$table}` MODIFY `{$col}` {$definition}");
            } catch (\Throwable $e) {
                // abaikan
            }
        }
    }

    public function down(): void
    {
        //
    }
};
