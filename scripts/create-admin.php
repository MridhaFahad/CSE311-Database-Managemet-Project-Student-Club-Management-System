<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(403);exit;}
require_once __DIR__.'/../app/core.php';
function prompt(string $label): string {fwrite(STDOUT,$label);$line=fgets(STDIN);if($line===false) throw new RuntimeException('Input ended.');return rtrim($line,"\r\n");}
try {
    $config=require_once __DIR__.'/../app/config.php';
    if (!in_array($config['driver'],PDO::getAvailableDrivers(),true)) throw new RuntimeException('Enable the PDO driver: '.$config['driver']);
    $student=prompt('Administrator student ID: ');$name=prompt('Full name: ');$email=prompt('Email: ');
    fwrite(STDOUT,"Password input is visible in this terminal. Use a private terminal.\n");
    $password=prompt('Password (8–72 bytes): ');$confirm=prompt('Confirm password: ');
    if ($password!==$confirm) throw new DomainException('Passwords do not match.');
    create_user($student,$name,$email,$password,true);echo "Administrator created. Sign in using the student ID or email.\n";
} catch (Throwable $e) {fwrite(STDERR,($e instanceof PDOException?'Database error: verify database setup and unique student ID/email.':$e->getMessage())."\n");exit(1);}
