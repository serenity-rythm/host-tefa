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
    'student_can_view_database' => filter_var(env('HOSTING_STUDENT_VIEW_DB', false), FILTER_VALIDATE_BOOL),

    'max_zip_size_kb' => (int) env('HOSTING_MAX_ZIP_KB', 51200), // 50 MB

    'reserved_subdomains' => [
        'www', 'api', 'admin', 'panel', 'pma', 'phpmyadmin',
        'aapanel', 'mail', 'webmail', 'smtp', 'ssh', 'ftp',
        'ns1', 'ns2', 'proxy', 'status', 'db', 'mysql',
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

    'database' => [
        'host' => env('HOSTING_STUDENT_DB_HOST', '127.0.0.1'),
        'port' => (int) env('HOSTING_STUDENT_DB_PORT', 3306),
    ],
];