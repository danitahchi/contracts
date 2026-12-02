<?php
declare(strict_types=1);

/**
 * Reusable data-table state: sorting, pagination and page size from the query string.
 * $sortable maps public sort keys to SQL ORDER BY expressions (whitelist).
 */
function table_state(array $sortable, string $defaultSort, string $defaultDir = 'asc'): array
{
    $sort = q('sort', $defaultSort);
    if (!isset($sortable[$sort])) {
        $sort = $defaultSort;
    }
    $dir = strtolower(q('dir', $defaultDir)) === 'desc' ? 'desc' : 'asc';
    $perPage = (int)q('per_page', (string)config('per_page_default'));
    if (!in_array($perPage, config('per_page_options'), true)) {
        $perPage = (int)config('per_page_default');
    }
    $page = max(1, (int)q('page', '1'));
    $expr = $sortable[$sort];
    // Apply the direction to every comma-separated part that has no explicit direction.
    $parts = array_map(function (string $p) use ($dir) {
        $p = trim($p);
        return preg_match('/\s(asc|desc)$/i', $p) ? $p : "$p $dir";
    }, explode(',', $expr));
    return [
        'sort'     => $sort,
        'dir'      => $dir,
        'page'     => $page,
        'per_page' => $perPage,
        'order'    => implode(', ', $parts),
        'offset'   => ($page - 1) * $perPage,
        'limit'    => $perPage,
    ];
}

/** Clamp the page number once the total is known. */
function table_clamp(array &$state, int $total): void
{
    $pages = max(1, (int)ceil($total / $state['per_page']));
    if ($state['page'] > $pages) {
        $state['page'] = $pages;
        $state['offset'] = ($pages - 1) * $state['per_page'];
    }
}

function sql_limit(array $state): string
{
    return ' LIMIT ' . (int)$state['limit'] . ' OFFSET ' . (int)$state['offset'];
}

/** Current query string with overrides (null removes a key). */
function query_url(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, fn($v) => $v !== null && $v !== '' && !is_array($v));
    return 'index.php?' . http_build_query($params);
}

function sort_th(string $label, string $key, array $state, string $class = ''): string
{
    $active = $state['sort'] === $key;
    $nextDir = $active && $state['dir'] === 'asc' ? 'desc' : 'asc';
    $icon = $active ? ($state['dir'] === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort text-body-tertiary';
    return '<th class="' . e($class) . '"><a class="sort-link" href="' . e(query_url(['sort' => $key, 'dir' => $nextDir, 'page' => null])) . '">'
        . e($label) . ' <i class="fa-solid ' . $icon . ' small"></i></a></th>';
}

/** Footer of a data table: "Showing x–y of z" + pagination links. */
function pagination(int $total, array $state): string
{
    $pages = max(1, (int)ceil($total / $state['per_page']));
    $page = min($state['page'], $pages);
    $from = $total ? ($page - 1) * $state['per_page'] + 1 : 0;
    $to = min($total, $page * $state['per_page']);
    $h = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">'
       . '<div class="text-muted small">Showing ' . $from . '–' . $to . ' of ' . number_format($total) . ' record' . ($total === 1 ? '' : 's') . '</div>';
    if ($pages > 1) {
        $h .= '<nav aria-label="Pagination"><ul class="pagination pagination-sm mb-0">';
        $link = function (int $p, string $label, bool $disabled = false, bool $active = false): string {
            $cls = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
            return '<li class="' . $cls . '"><a class="page-link" href="' . e(query_url(['page' => $p])) . '">' . $label . '</a></li>';
        };
        $h .= $link(max(1, $page - 1), '&laquo;', $page <= 1);
        $window = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], fn($p) => $p >= 1 && $p <= $pages));
        sort($window);
        $prev = 0;
        foreach ($window as $p) {
            if ($p - $prev > 1) {
                $h .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            $h .= $link($p, (string)$p, false, $p === $page);
            $prev = $p;
        }
        $h .= $link(min($pages, $page + 1), '&raquo;', $page >= $pages);
        $h .= '</ul></nav>';
    }
    return $h . '</div>';
}

/** Page-size selector to be placed inside a GET filter form. */
function per_page_select(array $state): string
{
    $h = '<select name="per_page" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="Rows per page">';
    foreach (config('per_page_options') as $n) {
        $h .= '<option value="' . $n . '"' . ($n === $state['per_page'] ? ' selected' : '') . ">$n / page</option>";
    }
    return $h . '</select>';
}

/** Hidden inputs that preserve sort/dir/mode when a filter form is submitted. */
function keep_params(array $keys): string
{
    $h = '';
    foreach ($keys as $k) {
        $v = q($k);
        if ($v !== '') {
            $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
        }
    }
    return $h;
}
