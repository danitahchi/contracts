<?php
declare(strict_types=1);

/**
 * Lookup (code_*) tables. Each definition drives the generic Settings CRUD,
 * dropdown options and "in use" checks before deletion.
 */
const LOOKUPS = [
    'code_institution' => [
        'title'  => 'Institutions',
        'single' => 'Institution',
        'icon'   => 'fa-building-columns',
        'user'   => false,
        'fields' => [
            'abrev' => ['label' => 'Abbreviation', 'max' => 10],
            'descr' => ['label' => 'Description', 'max' => 90, 'required' => true],
        ],
        'usage'  => [['tb_contract_person', 'pco_code_institution', 'contracts'], ['tb_contrat_workflow', 'cwo_code_institution', 'workflow records']],
    ],
    'code_contracttype' => [
        'title'  => 'Contract types',
        'single' => 'Contract type',
        'icon'   => 'fa-file-signature',
        'user'   => true,
        'fields' => [
            'abrev'           => ['label' => 'Abbreviation', 'max' => 255],
            'descr'           => ['label' => 'Description', 'max' => 50, 'required' => true],
            'psgens'          => ['label' => 'PSGENS (default for new contracts)', 'max' => 255],
            'code_auxiliaire' => ['label' => 'Auxiliary code', 'lookup' => 'code_auxiliere'],
        ],
        'usage'  => [['tb_contract_person', 'pco_code_contracttype', 'contracts']],
    ],
    'code_fonction' => [
        'title'  => 'Functions / roles',
        'single' => 'Function',
        'icon'   => 'fa-user-tie',
        'user'   => true,
        'fields' => [
            'abrev' => ['label' => 'Abbreviation', 'max' => 255],
            'descr' => ['label' => 'Description', 'max' => 50, 'required' => true],
        ],
        'usage'  => [['tb_contract_person', 'pco_code_fonction', 'contracts']],
    ],
    'code_details' => [
        'title'  => 'Detail types',
        'single' => 'Detail type',
        'icon'   => 'fa-list-check',
        'user'   => true,
        'fields' => [
            'abrev'            => ['label' => 'Abbreviation', 'max' => 255],
            'descr'            => ['label' => 'Description', 'max' => 50, 'required' => true],
            'cde_datatype'     => ['label' => 'Data type', 'max' => 255, 'datalist' => ['text', 'number', 'date', 'list', 'boolean'],
                                   'help' => 'text, number, date, list or boolean. Controls the input shown when entering a value.'],
            'cde_defaultvalue' => ['label' => 'Default value', 'max' => 255],
            'cde_valueslist'   => ['label' => 'List of values', 'max' => 255, 'help' => 'Allowed values separated by ; (shown as a dropdown).'],
        ],
        'usage'  => [['tb_contract_details', 'cde_code_details', 'contract details']],
    ],
    'code_auxiliere' => [
        'title'  => 'Auxiliary codes',
        'single' => 'Auxiliary code',
        'icon'   => 'fa-tags',
        'user'   => true,
        'fields' => [
            'abrev' => ['label' => 'Abbreviation', 'max' => 255],
            'descr' => ['label' => 'Description', 'max' => 50, 'required' => true],
        ],
        'usage'  => [['code_contracttype', 'code_auxiliaire', 'contract types']],
    ],
];

function lookup_def(string $table): array
{
    if (!isset(LOOKUPS[$table])) {
        not_found('Lookup table');
    }
    return LOOKUPS[$table];
}

/** All rows of a lookup table, cached per request. */
function lookup_rows(string $table): array
{
    static $cache = [];
    lookup_def($table);
    return $cache[$table] ??= db_all('SELECT * FROM ' . db_ident($table) . ' ORDER BY descr, abrev, code');
}

/** code => "Description (ABR)" */
function lookup_options(string $table): array
{
    $out = [];
    foreach (lookup_rows($table) as $r) {
        $out[$r['code']] = lookup_text($r);
    }
    return $out;
}

function lookup_text(?array $r): string
{
    if (!$r) {
        return '—';
    }
    $d = trim((string)($r['descr'] ?? ''));
    $a = trim((string)($r['abrev'] ?? ''));
    if ($d !== '' && $a !== '' && strcasecmp($d, $a) !== 0) {
        return "$d ($a)";
    }
    return $d !== '' ? $d : ($a !== '' ? $a : '#' . $r['code']);
}

function lookup_exists(string $table, int $code): bool
{
    lookup_def($table);
    return (bool)db_value('SELECT 1 FROM ' . db_ident($table) . ' WHERE code = ?', [$code]);
}

function lookup_find(string $table, int $code): ?array
{
    lookup_def($table);
    return db_one('SELECT * FROM ' . db_ident($table) . ' WHERE code = ?', [$code]);
}

/** Usage counts per code for one lookup table: code => total references. */
function lookup_usage_counts(string $table): array
{
    $counts = [];
    foreach (lookup_def($table)['usage'] as [$t, $col]) {
        $rows = db_all('SELECT ' . db_ident($col) . ' AS code, COUNT(*) AS n FROM ' . db_ident($t)
            . ' WHERE ' . db_ident($col) . ' IS NOT NULL GROUP BY ' . db_ident($col));
        foreach ($rows as $r) {
            $counts[$r['code']] = ($counts[$r['code']] ?? 0) + (int)$r['n'];
        }
    }
    return $counts;
}

function lookup_validate(string $table, array $input): Validator
{
    $v = new Validator($input);
    foreach (lookup_def($table)['fields'] as $col => $f) {
        if (isset($f['lookup'])) {
            $v->lookup($col, $f['label'], $f['lookup']);
        } else {
            $v->string($col, $f['label'], $f['max'], !empty($f['required']));
        }
    }
    return $v;
}

function lookup_save(string $table, array $data, ?int $code): int
{
    $def = lookup_def($table);
    if ($code === null) {
        if ($def['user']) {
            $data['sys_user'] = config('sys_user');
        }
        return db_insert($table, $data);
    }
    db_update($table, $data, 'code', $code);
    return $code;
}

/** Delete unless referenced; returns an error message or null. */
function lookup_delete(string $table, int $code): ?string
{
    $def = lookup_def($table);
    foreach ($def['usage'] as [$t, $col, $what]) {
        $n = (int)db_value('SELECT COUNT(*) FROM ' . db_ident($t) . ' WHERE ' . db_ident($col) . ' = ?', [$code]);
        if ($n > 0) {
            return "This {$def['single']} is used by $n $what and cannot be deleted.";
        }
    }
    db_exec('DELETE FROM ' . db_ident($table) . ' WHERE code = ?', [$code]);
    return null;
}
