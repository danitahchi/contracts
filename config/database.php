<?php
/**
 * Database connection settings.
 * Environment variables DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASS take precedence.
 * Alternatively create config/database.local.php (git-ignored) returning the same keys.
 */
$settings = [
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'name'     => 'contracts_db',
    'user'     => 'contracts',
    'pass'     => '',
    'charset'  => 'utf8mb4',
];
if (is_file(__DIR__ . '/database.local.php')) {
    $settings = array_merge($settings, require __DIR__ . '/database.local.php');
}
foreach (['host' => 'DB_HOST', 'port' => 'DB_PORT', 'name' => 'DB_NAME', 'user' => 'DB_USER', 'pass' => 'DB_PASS'] as $key => $env) {
    $value = getenv($env);
    if ($value !== false) {
        $settings[$key] = $value;
    }
}
return $settings;
