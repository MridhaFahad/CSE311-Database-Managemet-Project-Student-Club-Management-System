<?php
declare(strict_types=1);
// Local XAMPP defaults; override via environment or a gitignored config.local.php.
$defaults = [
    'driver' => getenv('DB_DRIVER') ?: 'mysql',
    'sqlite_path' => getenv('DB_SQLITE_PATH') ?: dirname(__DIR__) . '/storage/club.sqlite',
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'name' => getenv('DB_NAME') ?: 'club_management',
    'user' => getenv('DB_USER') !== false ? getenv('DB_USER') : 'root',
    'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
    'timezone' => getenv('APP_TIMEZONE') ?: 'Asia/Dhaka',
];
$local = __DIR__ . '/config.local.php';
return is_file($local) ? array_replace($defaults, require $local) : $defaults;
