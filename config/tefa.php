<?php

return [
    'name' => env('TEFA_NAME', 'TEFA JOSS'),

    'bank' => [
        'name' => env('TEFA_BANK_NAME', 'BRI'),
        'number' => env('TEFA_BANK_NUMBER', '0000-00-000000-00-0'),
        'holder' => env('TEFA_BANK_HOLDER', 'TEFA Politala'),
    ],

    'invoice_due_days' => 3,        // batas bayar invoice
    'renewal_notice_days' => 7,     // invoice perpanjangan dibuat H-7
    'grace_days' => 3,              // masa tenggang sebelum suspend
    'terminate_after_days' => 14,   // terminate setelah N hari lewat expired

    'proxmox' => [
        'host' => env('PROXMOX_HOST'),
        'token_id' => env('PROXMOX_TOKEN_ID'),
        'token_secret' => env('PROXMOX_TOKEN_SECRET'),
        'node' => env('PROXMOX_NODE', 'pve'),
        'verify_ssl' => env('PROXMOX_VERIFY_SSL', false),
        'template_disk_gb' => (int) env('PROXMOX_TEMPLATE_DISK_GB', 10),
        'ci_user' => env('PROXMOX_CI_USER', 'tefa'),
        'ipconfig' => env('PROXMOX_IPCONFIG', 'ip=dhcp'),
        'nameserver' => env('PROXMOX_NAMESERVER', '1.1.1.1'),
        'storage' => env('PROXMOX_STORAGE'),
    ],

    'aapanel' => [
        'url' => env('AAPANEL_URL'),
        'api_key' => env('AAPANEL_API_KEY'),
        'verify_ssl' => env('AAPANEL_VERIFY_SSL', false),
        'webroot' => env('AAPANEL_WEBROOT', '/www/wwwroot'),
    ],
];
