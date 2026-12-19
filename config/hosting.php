<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Provisioning Driver
    |--------------------------------------------------------------------------
    | "mock" = Simulasi lokal tanpa koneksi ke aaPanel (cocok untuk development/testing).
    | "live" = Eksekusi nyata ke aaPanel API.
    */
    'driver' => env('HOSTING_DRIVER', 'mock'),

    'base_domain' => env('HOSTING_BASE_DOMAIN', 'tefa.my.id'),

    'phpmyadmin_url' => env('HOSTING_PHPMYADMIN_URL', 'https://pma.pbl.example.com'),

    // false = mahasiswa tidak melihat kredensial DB / link phpMyAdmin di panel; admin yang mengelola.
    // Ubah ke true (HOSTING_STUDENT_VIEW_DB=true) bila kelompok perlu mengambil kredensial sendiri.
    'student_can_view_database' => filter_var(getenv('HOSTING_STUDENT_VIEW_DB') ?: false, FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | Akun & Pengajuan
    |--------------------------------------------------------------------------
    | Registrasi publik dinonaktifkan: hanya admin yang membuat akun mahasiswa.
    | campus_email_domains: akun mahasiswa wajib memakai email kampus (subdomain ikut diterima,
    | mis. student.politala.ac.id). Kosongkan (HOSTING_CAMPUS_EMAIL_DOMAINS=) untuk menerima email apa saja.
    | max_requests_per_account: jumlah pengajuan hosting aktif yang boleh dimiliki satu akun mahasiswa.
    */
    /*
    | Registrasi publik memakai OTP email. Email berdomain mahasiswa_email_domains (subdomain ikut diterima)
    | mendapat peran Mahasiswa, selain itu peran User. otp_ttl_minutes = masa berlaku kode,
    | otp_resend_seconds = jeda kirim ulang, otp_max_attempts = salah input sebelum kode dibatalkan.
    */
    'mahasiswa_email_domains' => array_values(array_filter(array_map(
        static fn (string $d) => strtolower(ltrim(trim($d), '@')),
        explode(',', (string) env('STUDENT_EMAIL_DOMAINS', env('HOSTING_MAHASISWA_EMAIL_DOMAINS', 'politala.ac.id,student.politala.ac.id')))
    ))),
    'student_max_projects' => (int) env('STUDENT_MAX_PROJECTS', 1),
    'student_storage_mb' => (int) env('STUDENT_STORAGE_MB', 500),
    'student_allowed_types' => array_values(array_filter(array_map(
        static fn (string $type) => strtolower(trim($type)),
        explode(',', (string) env('STUDENT_ALLOWED_TYPES', 'hosting'))
    ))),
    'otp_ttl_minutes' => (int) env('HOSTING_OTP_TTL_MINUTES', 10),
    'otp_resend_seconds' => (int) env('HOSTING_OTP_RESEND_SECONDS', 60),
    'otp_max_attempts' => (int) env('HOSTING_OTP_MAX_ATTEMPTS', 5),

    'campus_email_domains' => array_values(array_filter(array_map(
        static fn (string $d) => strtolower(ltrim(trim($d), '@')),
        explode(',', (string) env('HOSTING_CAMPUS_EMAIL_DOMAINS', 'politala.ac.id'))
    ))),

    'max_requests_per_account' => (int) env('HOSTING_MAX_REQUESTS_PER_ACCOUNT', 1),

    'max_zip_size_kb' => (int) env('HOSTING_MAX_ZIP_KB', 51200), // 50 MB

    'allowed_git_hosts' => array_values(array_filter(array_map(
        static fn (string $host) => strtolower(trim($host)),
        explode(',', (string) env('HOSTING_ALLOWED_GIT_HOSTS', 'github.com,gitlab.com,bitbucket.org,codeberg.org'))
    ))),

    'reserved_subdomains' => [
        'www', 'api', 'admin', 'panel', 'pma', 'phpmyadmin',
        'aapanel', 'mail', 'webmail', 'smtp', 'ssh', 'ftp',
        'ns1', 'ns2', 'proxy', 'status', 'db', 'mysql',
    ],

    'ports' => [
        'node_start' => (int) env('HOSTING_NODE_PORT_START', 3100),
        'node_end' => (int) env('HOSTING_NODE_PORT_END', 3999),
        'python_start' => (int) env('HOSTING_PYTHON_PORT_START', 8100),
        'python_end' => (int) env('HOSTING_PYTHON_PORT_END', 8999),
    ],

    'aapanel' => [
        'url' => rtrim((string) env('AAPANEL_URL', 'https://192.168.50.3:8888'), '/'),
        'api_key' => env('AAPANEL_API_KEY', ''),
        'verify_ssl' => filter_var(env('AAPANEL_VERIFY_SSL', false), FILTER_VALIDATE_BOOL),
        'timeout' => (int) env('AAPANEL_TIMEOUT', 30),
        'wwwroot' => rtrim((string) env('AAPANEL_WWWROOT', '/www/wwwroot'), '/'),
        'wwwlogs' => rtrim((string) env('AAPANEL_WWWLOGS', '/www/wwwlogs'), '/'),
        'default_php_version' => env('AAPANEL_PHP_VERSION', '83'),
        'site_type_id' => (int) env('AAPANEL_SITE_TYPE_ID', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Deploy Laravel via SSH lokal (opsional)
    |--------------------------------------------------------------------------
    | Setelah kode diunggah, panel menjalankan skrip di VPS yang sama lewat SSH ke 127.0.0.1
    | (composer install, .env, migrate, dll.). Nonaktif secara bawaan. Panduan: docs/LARAVEL_DEPLOY_SETUP.md
    | Skrip dipanggil: <script> <domain> <db_name> <db_user> <db_pass>
    */
    'laravel_deploy' => [
        'enabled' => filter_var(env('HOSTING_LARAVEL_DEPLOY', false), FILTER_VALIDATE_BOOL),
        'host' => env('HOSTING_LARAVEL_DEPLOY_HOST', '127.0.0.1'),
        'port' => (int) env('HOSTING_LARAVEL_DEPLOY_PORT', 22),
        'user' => env('HOSTING_LARAVEL_DEPLOY_USER', 'root'),
        'key_path' => env('HOSTING_LARAVEL_DEPLOY_KEY', storage_path('app/deploy_key')),
        'script' => env('HOSTING_LARAVEL_DEPLOY_SCRIPT', '/usr/local/bin/deploy-laravel.sh'),
        'timeout' => (int) env('HOSTING_LARAVEL_DEPLOY_TIMEOUT', 300),
    ],

    /*
    |--------------------------------------------------------------------------
    | File Manager (per proyek)
    |--------------------------------------------------------------------------
    | Pengelola file berbasis web untuk folder root proyek. Tidak ada terminal/SSH.
    | driver: "aapanel" = lewat API aaPanel (live), "local" = folder lokal storage/app/mock-sites
    | (mock/dev/test). Kosong = otomatis (HOSTING_DRIVER=live -> aapanel, selain itu -> local).
    | Kuota penyimpanan memakai student_storage_mb (mahasiswa) atau disk_gb paket (akun umum).
    */
    'file_manager' => [
        'enabled' => filter_var(env('HOSTING_FILE_MANAGER', true), FILTER_VALIDATE_BOOL),
        'driver' => env('HOSTING_FILE_MANAGER_DRIVER') ?: null,
        'max_upload_mb' => (int) env('HOSTING_FILE_MANAGER_MAX_UPLOAD_MB', 50),
        'max_edit_kb' => (int) env('HOSTING_FILE_MANAGER_MAX_EDIT_KB', 1024),
        'max_files_per_upload' => (int) env('HOSTING_FILE_MANAGER_MAX_FILES', 10),
        'max_list_entries' => (int) env('HOSTING_FILE_MANAGER_MAX_LIST', 1000),
    ],

    'database' => [
        'host' => env('HOSTING_STUDENT_DB_HOST', '127.0.0.1'),
        'port' => (int) env('HOSTING_STUDENT_DB_PORT', 3306),
    ],
];
