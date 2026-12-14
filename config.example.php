<?php

declare(strict_types=1);

/**
 * SyncViet Agency Configuration Template.
 * Copy to config.php (outside public_html) or configure via the first-run web installer.
 */
return [
    'app_url' => 'https://syncviet.com',
    'app_env' => 'production',
    'timezone' => 'Asia/Ho_Chi_Minh',
    'db' => [
        'driver' => 'mysql', // 'mysql' for Hostinger production, 'sqlite' for local testing
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'u137711404_syncviet',
        'username' => 'u137711404_syncviet',
        'password' => '',
        'sqlite_path' => __DIR__.'/storage/database/syncviet.sqlite',
    ],
];
