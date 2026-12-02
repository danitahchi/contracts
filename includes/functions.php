<?php
declare(strict_types=1);

final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message, $status);
    }
}

/* ---------- Output / URLs ---------- */

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $module = 'dashboard', string $action = 'index', array $params = []): string
{
    $q = ['m' => $module];
    if ($action !== 'index') {
        $q['a'] = $action;
    }
    $q += array_filter($params, fn($v) => $v !== null && $v !== '');
    return 'index.php?' . http_build_query($q);
}

function redirect(string $location): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

/** Only allow redirects back into this application (prevents open redirects). */
function safe_return(?string $candidate, string $fallback): string
{
    $candidate = (string)$candidate;
    if ($candidate !== '' && preg_match('#^index\.php(\?[^\s<>"\'\\\\]*)?(\#[A-Za-z0-9_-]+)?$#', $candidate)) {
        return $candidate;
    }
    return $fallback;
}

function current_url(): string
{
    return 'index.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
}

function not_found(string $what = 'Record'): never
{
    throw new HttpException(404, "$what not found.");
}

/** Render an error page inside the main layout (used by the exception handler). */
function render_error(int $status, string $message): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($status);
    }
    $titles = [400 => 'Bad request', 403 => 'Forbidden', 404 => 'Not found', 405 => 'Method not allowed', 503 => 'Service unavailable'];
    $pageTitle = $titles[$status] ?? 'Error';
    $breadcrumbs = [[$pageTitle, null]];
    $pageActions = '';
    $content = '<div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>' . e($message) . '</div>'
             . '<a class="btn btn-outline-secondary" href="' . e(url()) . '"><i class="fa-solid fa-house me-1"></i>Back to dashboard</a>';
    require APP_ROOT . '/includes/header.php';
    echo $content;
    require APP_ROOT . '/includes/footer.php';
}

/* ---------- Requests / CSRF / flash ---------- */

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function require_post(): void
{
    if (!is_post()) {
        throw new HttpException(405, 'This action requires a form submission.');
    }
}

function q(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_array($v) ? $default : trim((string)$v);
}

function q_int(string $key): ?int
{
    $v = q($key);
    return preg_match('/^\d+$/', $v) ? (int)$v : null;
}

function p_int(string $key): ?int
{
    $v = $_POST[$key] ?? '';
    return is_string($v) && preg_match('/^\d+$/', trim($v)) ? (int)trim($v) : null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        throw new HttpException(400, 'Your session has expired or the form is invalid. Reload the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Formatting ---------- */

function today(): string
{
    return date('Y-m-d');
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function fmt_date(?string $value): string
{
    if ($value === null || $value === '' || str_starts_with($value, '0000')) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date((string)config('date_format'), $ts) : e($value);
}

function fmt_datetime(?string $value): string
{
    if ($value === null || $value === '' || str_starts_with($value, '0000')) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date((string)config('datetime_format'), $ts) : e($value);
}

function fmt_size(?int $bytes): string
{
    if ($bytes === null) {
        return '—';
    }
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    $n = (float)$bytes;
    while ($n >= 1024 && $i < count($units) - 1) {
        $n /= 1024;
        $i++;
    }
    return ($i === 0 ? (string)$bytes : number_format($n, 1)) . ' ' . $units[$i];
}

function fmt_number(mixed $value, int $decimals = 2): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $s = number_format((float)$value, $decimals, '.', ',');
    return str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
}

function yes_no(mixed $v): string
{
    return $v ? '<span class="badge text-bg-success">Yes</span>' : '<span class="badge text-bg-light border">No</span>';
}

/** Days from today until a date (negative when past). */
function days_until(?string $date): ?int
{
    if (!$date) {
        return null;
    }
    return (int)(new DateTimeImmutable('today'))->diff(new DateTimeImmutable($date))->format('%r%a');
}

function person_name(?array $row, string $prefix = 'per_'): string
{
    if (!$row) {
        return '—';
    }
    $parts = array_filter([
        $row[$prefix . 'lastname'] ?? null,
        $row[$prefix . 'firstname'] ?? null,
        $row[$prefix . 'pathername'] ?? null,
    ], fn($v) => $v !== null && $v !== '');
    return $parts ? implode(' ', $parts) : 'Person #' . ($row[$prefix . 'id'] ?? $row['pco_per_id'] ?? '?');
}

function contract_ref(int|string|null $id): string
{
    return $id === null ? '—' : config('contract_ref_prefix') . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
}

const CONTRACT_STATUSES = [
    'active'     => ['Active', 'success'],
    'upcoming'   => ['Upcoming', 'info'],
    'expired'    => ['Expired', 'secondary'],
    'terminated' => ['Terminated', 'warning'],
    'canceled'   => ['Canceled', 'danger'],
];

function status_badge(string $status): string
{
    [$label, $color] = CONTRACT_STATUSES[$status] ?? [ucfirst($status), 'secondary'];
    return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
}

/** Badge shown beside active contracts that end within the next N days. */
function expiry_badge(?string $status, ?string $endDate, ?int $days = null): string
{
    $days ??= (int)config('expiring_days', 30);
    if ($status !== 'active' || !$endDate) {
        return '';
    }
    $left = days_until($endDate);
    if ($left === null || $left < 0 || $left > $days) {
        return '';
    }
    $txt = $left === 0 ? 'ends today' : "ends in $left d";
    return ' <span class="badge text-bg-warning"><i class="fa-regular fa-clock me-1"></i>' . $txt . '</span>';
}

/* ---------- Reusable UI pieces ---------- */

/**
 * Actions dropdown.
 * Item: ['label'=>..., 'icon'=>'fa-eye', 'url'=>...]  (link)
 *       ['label'=>..., 'icon'=>..., 'post'=>url, 'confirm'=>'...', 'danger'=>true, 'fields'=>[name=>value]]  (POST form)
 *       '-' (divider)
 */
function actions_dropdown(array $items, string $label = 'Actions', string $size = 'sm'): string
{
    $h = '<div class="dropdown d-inline-block">'
       . '<button class="btn btn-' . $size . ' btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false">'
       . e($label) . '</button><ul class="dropdown-menu dropdown-menu-end shadow-sm">';
    foreach ($items as $it) {
        if ($it === '-') {
            $h .= '<li><hr class="dropdown-divider"></li>';
            continue;
        }
        $icon = '<i class="fa-solid ' . e($it['icon'] ?? 'fa-circle') . ' fa-fw me-2"></i>';
        $cls = 'dropdown-item' . (!empty($it['danger']) ? ' text-danger' : '');
        if (isset($it['post'])) {
            $h .= '<li><form method="post" action="' . e($it['post']) . '"'
                . (isset($it['confirm']) ? ' data-confirm="' . e($it['confirm']) . '"' : '') . '>' . csrf_field();
            foreach ($it['fields'] ?? [] as $k => $v) {
                $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
            }
            $h .= '<button type="submit" class="' . $cls . '">' . $icon . e($it['label']) . '</button></form></li>';
        } else {
            $target = !empty($it['blank']) ? ' target="_blank" rel="noopener"' : '';
            $h .= '<li><a class="' . $cls . '" href="' . e($it['url']) . '"' . $target . '>' . $icon . e($it['label']) . '</a></li>';
        }
    }
    return $h . '</ul></div>';
}

/** A standalone POST button (e.g. Delete) with confirmation dialog. */
function post_button(string $action, string $label, string $icon, string $class = 'btn btn-outline-danger', ?string $confirm = null, array $fields = []): string
{
    $h = '<form method="post" action="' . e($action) . '" class="d-inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($fields as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $h . '<button type="submit" class="' . e($class) . '"><i class="fa-solid ' . e($icon) . ' me-1"></i>' . e($label) . '</button></form>';
}

function empty_state(string $message, string $icon = 'fa-folder-open'): string
{
    return '<div class="empty-state text-center text-muted py-5"><i class="fa-solid ' . e($icon) . ' fa-2x mb-2 d-block opacity-50"></i>' . e($message) . '</div>';
}

/** Render a module template with local variables (presentation helpers). */
function partial(string $path, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/includes/components/' . $path . '.php';
    return (string)ob_get_clean();
}
