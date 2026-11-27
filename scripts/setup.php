<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(403);exit;}
require __DIR__.'/../app/core.php';
try {
    $c=require __DIR__.'/../app/config.php';
    if (!in_array($c['driver'],PDO::getAvailableDrivers(),true)) throw new RuntimeException('Enable pdo_'.$c['driver'].' in php.ini (run php --ini to locate the file).');
    if ($c['driver']==='mysql') {
        if (!preg_match('/^[A-Za-z0-9_]+$/D',$c['name'])) throw new RuntimeException('Invalid database name.');
        $server=new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4",$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $server->exec('CREATE DATABASE IF NOT EXISTS `'.$c['name'].'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $sql=file_get_contents(__DIR__.'/../sql/club_management.sql');
        $sql=preg_replace('/^CREATE DATABASE[^;]+;\s*USE club_management;/m','',$sql);
    } elseif ($c['driver']==='sqlite') {
        $dir=dirname($c['sqlite_path']); if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new RuntimeException('Cannot create storage directory.');
        $sql=file_get_contents(__DIR__.'/../sql/club_management_sqlite.sql');
    } else throw new RuntimeException('Unsupported database driver.');
    // This schema contains no semicolons inside string literals or procedures.
    $sql = preg_replace('/^\s*--[^\n]*$/m', '', $sql);
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') db()->exec($statement);
    }
    echo "Database initialized ({$c['driver']}).\n";
    if (!one('SELECT id FROM users WHERE is_admin=1 LIMIT 1')) require __DIR__.'/create-admin.php';
    else echo "Administrator already exists; existing data preserved.\n";
} catch(Throwable $e) {fwrite(STDERR,'Setup failed: '.($e instanceof PDOException?'Check the database service, credentials and schema permissions.':$e->getMessage())."\n");exit(1);}
