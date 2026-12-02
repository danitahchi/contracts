<?php
declare(strict_types=1);

session_start();
require __DIR__ . '/db.php';
require __DIR__ . '/contracts.php';

const STATUSES = ['draft' => 'Draft', 'active' => 'Active', 'expired' => 'Expired', 'terminated' => 'Terminated'];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header("Location: $url");
    exit;
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid CSRF token. Go back, reload the page and try again.');
    }
}

function money(?string $value, string $currency): string
{
    return $value === null ? '—' : e($currency) . ' ' . number_format((float)$value, 2);
}

function fmt_date(?string $d): string
{
    return $d ? date('M j, Y', strtotime($d)) : '—';
}

/** Days from today until $date (negative if past), or null. */
function days_until(?string $date): ?int
{
    if (!$date) return null;
    $today = new DateTimeImmutable('today');
    $d = new DateTimeImmutable($date);
    return (int)$today->diff($d)->format('%r%a');
}

function header_html(string $title): void
{
    $flash = flash();
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Contracts</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header class="top">
  <a class="brand" href="index.php">Contracts</a>
  <nav><a href="index.php">All contracts</a><a class="btn" href="edit.php">+ New contract</a></nav>
</header>
<main>
<?php if ($flash): ?><div class="flash"><?= e($flash) ?></div><?php endif;
}

function footer_html(): void
{
    echo "</main>\n</body>\n</html>\n";
}
