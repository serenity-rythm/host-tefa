<?php

return [
    'php_versions' => [
        '74' => 'PHP 7.4',
        '81' => 'PHP 8.1',
        '82' => 'PHP 8.2',
        '83' => 'PHP 8.3',
        '84' => 'PHP 8.4',
    ],
    'stacks' => [
        'static' => [
            'slug' => 'static',
            'label' => 'Static HTML / CSS / JS',
            'short_label' => 'Static',
            'requires_php_version' => false,
            'requires_port' => false,
        ],
        'php' => [
            'slug' => 'php',
            'label' => 'PHP Native',
            'short_label' => 'PHP',
            'requires_php_version' => true,
            'requires_port' => false,
        ],
        'laravel' => [
            'slug' => 'laravel',
            'label' => 'Laravel',
            'short_label' => 'Laravel',
            'requires_php_version' => true,
            'requires_port' => false,
        ],
        'nodejs' => [
            'slug' => 'nodejs',
            'label' => 'Node.js',
            'short_label' => 'Node.js',
            'requires_php_version' => false,
            'requires_port' => true,
        ],
        'python' => [
            'slug' => 'python',
            'label' => 'Python',
            'short_label' => 'Python',
            'requires_php_version' => false,
            'requires_port' => true,
        ],
    ],
    'student_defaults' => [
        'allowed_stacks' => array_values(array_filter(explode(',', (string) env('STUDENT_ALLOWED_STACKS', 'static,php,laravel,nodejs,python')))),
        'allowed_php_versions' => array_values(array_filter(explode(',', (string) env('STUDENT_PHP_VERSIONS', '81,82,83,84')))),
        'allow_database' => filter_var(env('STUDENT_ALLOW_DATABASE', true), FILTER_VALIDATE_BOOL),
        'max_databases' => (int) env('STUDENT_MAX_DATABASES', 1),
    ],
];
