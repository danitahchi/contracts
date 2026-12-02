<?php
/**
 * Front controller: index.php?m=<module>&a=<action>
 * Every module action is a file modules/<module>/<action>.php from the whitelist below.
 * Actions set $pageTitle, $breadcrumbs, $pageActions and echo their content; the layout is applied here.
 * Set $layout = 'print' for print templates. Actions that redirect or stream files exit early.
 */
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

const ROUTES = [
    'dashboard'   => ['index'],
    'persons'     => ['index', 'form', 'view', 'delete', 'print'],
    'contracts'   => ['index', 'form', 'view', 'delete', 'print', 'batch', 'mark_printed'],
    'workflows'   => ['index', 'form', 'view', 'delete', 'print', 'history'],
    'details'     => ['form', 'view', 'delete', 'print'],
    'batches'     => ['index', 'form', 'view', 'delete', 'print', 'add', 'remove'],
    'attachments' => ['index', 'upload', 'download', 'preview', 'delete'],
    'reports'     => ['index'],
    'settings'    => ['index', 'lookup', 'lookup_delete'],
];

$module = q('m', 'dashboard');
$action = q('a', 'index');
if (!isset(ROUTES[$module]) || !in_array($action, ROUTES[$module], true)) {
    throw new HttpException(404, 'Page not found.');
}
$GLOBALS['route_module'] = $module;

if (is_post()) {
    // PHP drops the whole request body when it exceeds post_max_size; explain instead of reporting a CSRF failure.
    if ($_POST === [] && $_FILES === [] && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        throw new HttpException(400, 'The upload is larger than the server allows (post_max_size = ' . ini_get('post_max_size') . '). Upload fewer or smaller files.');
    }
    csrf_verify();
}

$pageTitle = '';
$breadcrumbs = [];
$pageActions = '';
$layout = 'main';
$useCharts = false;

ob_start();
require __DIR__ . "/modules/$module/$action.php";
$content = ob_get_clean();

if ($layout === 'print') {
    require __DIR__ . '/includes/print_header.php';
    echo $content;
    require __DIR__ . '/includes/print_footer.php';
} else {
    require __DIR__ . '/includes/header.php';
    echo $content;
    require __DIR__ . '/includes/footer.php';
}
