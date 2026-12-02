<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

/** Read an application setting from config/app.php (+ optional config/app.local.php). */
function config(string $key, mixed $default = null): mixed
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require APP_ROOT . '/config/app.php';
        if (is_file(APP_ROOT . '/config/app.local.php')) {
            $cfg = array_merge($cfg, require APP_ROOT . '/config/app.local.php');
        }
        if (getenv('APP_DEBUG') !== false) {
            $cfg['debug'] = filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOL);
        }
    }
    return $cfg[$key] ?? $default;
}

date_default_timezone_set((string)config('timezone', 'UTC'));
error_reporting(E_ALL);
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_name('cms_session');
    session_start();
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
}

require __DIR__ . '/db.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/validator.php';
require __DIR__ . '/table.php';
require __DIR__ . '/forms.php';
require __DIR__ . '/models/lookups.php';
require __DIR__ . '/models/persons.php';
require __DIR__ . '/models/contracts.php';
require __DIR__ . '/models/workflows.php';
require __DIR__ . '/models/details.php';
require __DIR__ . '/models/batches.php';
require __DIR__ . '/models/dashboard.php';
require __DIR__ . '/models/reports.php';
require __DIR__ . '/attachment_manager.php';

set_exception_handler(static function (Throwable $e): void {
    error_log('[CMS] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if ($e instanceof HttpException) {
        render_error($e->status, $e->getMessage());
        return;
    }
    $msg = config('debug')
        ? get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
        : 'An unexpected error occurred. The error has been logged; please try again or contact the administrator.';
    if ($e instanceof PDOException && !config('debug')) {
        $msg = 'A database error occurred. The error has been logged; please try again or contact the administrator.';
    }
    render_error(500, $msg);
});
