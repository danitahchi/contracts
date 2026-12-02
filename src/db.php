<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $root = dirname(__DIR__);
    $file = is_file("$root/config.php") ? "$root/config.php" : "$root/config.example.php";
    $cfg  = require $file;

    $host = getenv('DB_HOST') ?: $cfg['db_host'];
    $port = getenv('DB_PORT') ?: $cfg['db_port'];
    $name = getenv('DB_NAME') ?: $cfg['db_name'];
    $user = getenv('DB_USER') ?: $cfg['db_user'];
    $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : $cfg['db_pass'];

    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}
