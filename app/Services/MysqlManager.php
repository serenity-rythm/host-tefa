<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MysqlManager
{
    private const SYSTEM_DBS = ['mysql', 'information_schema', 'performance_schema', 'sys', 'phpmyadmin', 'test'];

    private function db()
    {
        return DB::connection('mysql_admin');
    }

    private function assertName(string $name): void
    {
        // Nama database/user tidak bisa memakai binding, jadi WAJIB divalidasi ketat
        if (!preg_match('/^[A-Za-z0-9_]{1,32}$/', $name)) {
            throw new InvalidArgumentException('Nama hanya boleh huruf, angka, underscore (maks 32 karakter).');
        }
    }

    public function databases(): array
    {
        $list = "'" . implode("','", self::SYSTEM_DBS) . "'";

        return $this->db()->select("
            SELECT s.SCHEMA_NAME AS name,
                   s.DEFAULT_COLLATION_NAME AS collation,
                   COUNT(t.TABLE_NAME) AS tables_count,
                   COALESCE(SUM(t.DATA_LENGTH + t.INDEX_LENGTH), 0) AS size_bytes
            FROM information_schema.SCHEMATA s
            LEFT JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = s.SCHEMA_NAME
            WHERE s.SCHEMA_NAME NOT IN ($list)
            GROUP BY s.SCHEMA_NAME, s.DEFAULT_COLLATION_NAME
            ORDER BY s.SCHEMA_NAME
        ");
    }

    public function tables(string $database): array
    {
        $this->assertName($database);

        return $this->db()->select("
            SELECT TABLE_NAME AS name, ENGINE AS engine, TABLE_ROWS AS rows_count,
                   (DATA_LENGTH + INDEX_LENGTH) AS size_bytes
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = ?
            ORDER BY TABLE_NAME
        ", [$database]);
    }

    public function create(string $name, string $user, string $password): void
    {
        $this->assertName($name);
        $this->assertName($user);

        if (in_array(strtolower($name), self::SYSTEM_DBS, true)) {
            throw new InvalidArgumentException('Nama database tidak diperbolehkan.');
        }

        $db = $this->db();
        $db->statement("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $db->statement("CREATE USER ?@'localhost' IDENTIFIED BY ?", [$user, $password]);
        $db->statement("GRANT ALL PRIVILEGES ON `$name`.* TO ?@'localhost'", [$user]);
    }

    public function drop(string $name): void
    {
        $this->assertName($name);

        if (in_array(strtolower($name), self::SYSTEM_DBS, true)) {
            throw new InvalidArgumentException('Database sistem tidak boleh dihapus.');
        }

        // Jangan biarkan dashboard menghapus databasenya sendiri
        if ($name === config('database.connections.mysql.database')) {
            throw new InvalidArgumentException('Database milik dashboard tidak boleh dihapus.');
        }

        $this->db()->statement("DROP DATABASE `$name`");
    }

    public function status(): array
    {
        $rows = $this->db()->select("
            SHOW GLOBAL STATUS WHERE Variable_name IN
            ('Uptime','Threads_connected','Questions','Slow_queries','Connections')
        ");

        $out = [];
        foreach ($rows as $r) {
            $out[$r->Variable_name] = $r->Value;
        }
        $out['version'] = $this->db()->selectOne('SELECT VERSION() AS v')->v;

        return $out;
    }
}