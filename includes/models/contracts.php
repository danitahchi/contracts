<?php
declare(strict_types=1);

/*
 * Contracts live in tb_contract_person. The schema has no status column, so status is derived:
 *   canceled   pco_canceled = 1
 *   terminated pco_termination_date <= today
 *   upcoming   pco_from > today
 *   expired    pco_to < today
 *   active     otherwise
 * Subcontracts are contracts whose pco_pco_id points to a parent contract (any depth).
 */

function contract_status_sql(string $a = 'c'): string
{
    $t = db()->quote(today());
    return "(CASE WHEN $a.pco_canceled = 1 THEN 'canceled'
             WHEN $a.pco_termination_date IS NOT NULL AND $a.pco_termination_date <= $t THEN 'terminated'
             WHEN $a.pco_from IS NOT NULL AND $a.pco_from > $t THEN 'upcoming'
             WHEN $a.pco_to IS NOT NULL AND $a.pco_to < $t THEN 'expired'
             ELSE 'active' END)";
}

/** Effective end date: termination date when earlier than (or instead of) the planned end. */
function contract_end_sql(string $a = 'c'): string
{
    return "(CASE WHEN $a.pco_termination_date IS NOT NULL AND ($a.pco_to IS NULL OR $a.pco_termination_date < $a.pco_to)
             THEN $a.pco_termination_date ELSE $a.pco_to END)";
}

function contract_select_sql(): string
{
    return 'SELECT c.*, ' . contract_status_sql('c') . ' AS status, ' . contract_end_sql('c') . ' AS end_date,
                   p.per_id, p.per_firstname, p.per_lastname, p.per_pathername, p.per_codemp,
                   ct.descr AS type_descr, ct.abrev AS type_abrev,
                   i.descr AS inst_descr, i.abrev AS inst_abrev,
                   f.descr AS fonc_descr, f.abrev AS fonc_abrev,
                   COALESCE(sc.n, 0) AS sub_count
              FROM tb_contract_person c
              LEFT JOIN tb_person p ON p.per_id = c.pco_per_id
              LEFT JOIN code_contracttype ct ON ct.code = c.pco_code_contracttype
              LEFT JOIN code_institution i ON i.code = c.pco_code_institution
              LEFT JOIN code_fonction f ON f.code = c.pco_code_fonction
              LEFT JOIN (SELECT pco_pco_id, COUNT(*) n FROM tb_contract_person WHERE pco_pco_id IS NOT NULL GROUP BY pco_pco_id) sc
                     ON sc.pco_pco_id = c.pco_id';
}

/** Human title for a contract row (the schema has no title column). */
function contract_title(array $c): string
{
    $type = $c['type_descr'] ?? null ?: ($c['type_abrev'] ?? null);
    $t = $type ?: 'Contract';
    if (!empty($c['inst_abrev']) || !empty($c['inst_descr'])) {
        $t .= ' — ' . ($c['inst_abrev'] ?: $c['inst_descr']);
    }
    return $t;
}

function contract_find(int $id): ?array
{
    return db_one(contract_select_sql() . ' WHERE c.pco_id = ?', [$id]);
}

function contract_sortable(): array
{
    return [
        'ref'         => 'c.pco_id',
        'person'      => 'p.per_lastname, p.per_firstname',
        'type'        => 'ct.descr',
        'institution' => 'i.descr',
        'fonction'    => 'f.descr',
        'from'        => 'c.pco_from',
        'to'          => 'c.pco_to',
        'status'      => 'status',
        'created'     => 'c.sys_date',
        'modified'    => 'c.sys_modif',
    ];
}

/** Build WHERE clause for contract filters. */
function contract_filter_sql(array $f, array &$params): string
{
    $where = [];
    $status = contract_status_sql('c');
    $end = contract_end_sql('c');
    if (($f['q'] ?? '') !== '') {
        $like = '%' . $f['q'] . '%';
        $id = preg_match('/^(?:' . preg_quote((string)config('contract_ref_prefix'), '/') . ')?0*(\d+)$/i', $f['q'], $m) ? (int)$m[1] : -1;
        $where[] = "(c.pco_id = ? OR CONCAT_WS(' ', p.per_lastname, p.per_firstname, p.per_pathername) LIKE ?
                     OR CONCAT_WS(' ', p.per_firstname, p.per_lastname) LIKE ? OR ct.descr LIKE ? OR ct.abrev LIKE ?
                     OR i.descr LIKE ? OR i.abrev LIKE ? OR f.descr LIKE ? OR c.pco_psgens LIKE ? OR c.pco_observations LIKE ?)";
        array_push($params, $id, $like, $like, $like, $like, $like, $like, $like, $like, $like);
    }
    foreach (['person' => 'c.pco_per_id', 'type' => 'c.pco_code_contracttype', 'institution' => 'c.pco_code_institution',
              'fonction' => 'c.pco_code_fonction', 'parent' => 'c.pco_pco_id'] as $key => $col) {
        if (isset($f[$key]) && preg_match('/^\d+$/', (string)$f[$key])) {
            $where[] = "$col = ?";
            $params[] = (int)$f[$key];
        }
    }
    if (isset(CONTRACT_STATUSES[$f['status'] ?? ''])) {
        $where[] = "$status = ?";
        $params[] = $f['status'];
    }
    if (($f['from'] ?? '') !== '' && strtotime($f['from'])) {
        $where[] = 'c.pco_from >= ?';
        $params[] = date('Y-m-d', strtotime($f['from']));
    }
    if (($f['to'] ?? '') !== '' && strtotime($f['to'])) {
        $where[] = 'c.pco_to <= ?';
        $params[] = date('Y-m-d', strtotime($f['to']));
    }
    if (($f['year'] ?? '') !== '' && preg_match('/^\d{4}$/', $f['year'])) {
        // In force at some point during the year
        $where[] = "(c.pco_from IS NULL OR c.pco_from <= ?) AND ($end IS NULL OR $end >= ?)";
        array_push($params, $f['year'] . '-12-31', $f['year'] . '-01-01');
    }
    if (($f['expiring'] ?? '') !== '' && preg_match('/^\d{1,4}$/', $f['expiring'])) {
        $where[] = "$status = 'active' AND $end BETWEEN ? AND ?";
        array_push($params, today(), date('Y-m-d', strtotime('+' . (int)$f['expiring'] . ' days')));
    }
    if (($f['kind'] ?? '') === 'main') {
        $where[] = 'c.pco_pco_id IS NULL';
    } elseif (($f['kind'] ?? '') === 'sub') {
        $where[] = 'c.pco_pco_id IS NOT NULL';
    }
    if (($f['printed'] ?? '') === 'yes') {
        $where[] = 'c.pco_printed = 1';
    } elseif (($f['printed'] ?? '') === 'no') {
        $where[] = '(c.pco_printed = 0 OR c.pco_printed IS NULL)';
    }
    return $where ? ' WHERE ' . implode(' AND ', $where) : '';
}

/** @return array{0: array, 1: int} */
function contract_search(array $f, array &$state): array
{
    $params = [];
    $where = contract_filter_sql($f, $params);
    $total = (int)db_value(
        'SELECT COUNT(*) FROM tb_contract_person c
           LEFT JOIN tb_person p ON p.per_id = c.pco_per_id
           LEFT JOIN code_contracttype ct ON ct.code = c.pco_code_contracttype
           LEFT JOIN code_institution i ON i.code = c.pco_code_institution
           LEFT JOIN code_fonction f ON f.code = c.pco_code_fonction' . $where,
        $params
    );
    table_clamp($state, $total);
    $rows = db_all(contract_select_sql() . $where . ' ORDER BY ' . $state['order'] . ', c.pco_id DESC' . sql_limit($state), $params);
    return [$rows, $total];
}

function contracts_for_person(int $perId): array
{
    return db_all(contract_select_sql() . ' WHERE c.pco_per_id = ? ORDER BY c.pco_from DESC, c.pco_id DESC', [$perId]);
}

function contract_children(int $id): array
{
    return db_all(contract_select_sql() . ' WHERE c.pco_pco_id = ? ORDER BY c.pco_from DESC, c.pco_id DESC', [$id]);
}

/** Map parent_id => children rows for the whole subtree below $id (one query per level). */
function contract_subtree(int $id, int $maxDepth = 20): array
{
    $tree = [];
    $level = [$id];
    $seen = [$id => true];
    for ($depth = 0; $level && $depth < $maxDepth; $depth++) {
        $rows = db_all(contract_select_sql() . ' WHERE c.pco_pco_id IN ' . db_in($level) . ' ORDER BY c.pco_from DESC, c.pco_id DESC', $level);
        $level = [];
        foreach ($rows as $r) {
            if (isset($seen[$r['pco_id']])) {
                continue; // guard against cycles in legacy data
            }
            $seen[$r['pco_id']] = true;
            $tree[$r['pco_pco_id']][] = $r;
            $level[] = (int)$r['pco_id'];
        }
    }
    return $tree;
}

function contract_descendant_ids(int $id): array
{
    $ids = [];
    foreach (contract_subtree($id) as $children) {
        foreach ($children as $c) {
            $ids[] = (int)$c['pco_id'];
        }
    }
    return $ids;
}

/** Ancestors from the root down to the direct parent. */
function contract_ancestors(array $contract): array
{
    $chain = [];
    $seen = [(int)$contract['pco_id'] => true];
    $parentId = $contract['pco_pco_id'];
    while ($parentId !== null && !isset($seen[(int)$parentId]) && count($chain) < 20) {
        $seen[(int)$parentId] = true;
        $p = db_one('SELECT c.pco_id, c.pco_pco_id, c.pco_from, c.pco_to, ct.descr AS type_descr, ct.abrev AS type_abrev, i.descr AS inst_descr, i.abrev AS inst_abrev
                       FROM tb_contract_person c
                       LEFT JOIN code_contracttype ct ON ct.code = c.pco_code_contracttype
                       LEFT JOIN code_institution i ON i.code = c.pco_code_institution
                      WHERE c.pco_id = ?', [(int)$parentId]);
        if (!$p) {
            break;
        }
        array_unshift($chain, $p);
        $parentId = $p['pco_pco_id'];
    }
    return $chain;
}

/** pco_id => label, for parent-contract dropdowns. */
function contract_options(array $excludeIds = []): array
{
    $out = [];
    $exclude = array_flip($excludeIds);
    $rows = db_all('SELECT c.pco_id, c.pco_from, c.pco_to, p.per_lastname, p.per_firstname, p.per_pathername, ct.descr AS type_descr
                      FROM tb_contract_person c
                      LEFT JOIN tb_person p ON p.per_id = c.pco_per_id
                      LEFT JOIN code_contracttype ct ON ct.code = c.pco_code_contracttype
                     ORDER BY c.pco_id DESC');
    foreach ($rows as $r) {
        if (isset($exclude[$r['pco_id']])) {
            continue;
        }
        $out[$r['pco_id']] = contract_ref($r['pco_id']) . ' · ' . person_name($r) . ' · ' . ($r['type_descr'] ?: 'Contract')
            . ' · ' . fmt_date($r['pco_from']) . ' – ' . fmt_date($r['pco_to']);
    }
    return $out;
}

function contract_validate(array $input, ?int $id): Validator
{
    $v = (new Validator($input))
        ->int('pco_per_id', 'Person', 1, 2147483647, true)
        ->int('pco_pco_id', 'Parent contract', 1)
        ->lookup('pco_code_contracttype', 'contract type', 'code_contracttype', true)
        ->lookup('pco_code_institution', 'institution', 'code_institution')
        ->lookup('pco_code_fonction', 'function', 'code_fonction')
        ->string('pco_psgens', 'PSGENS', 255)
        ->date('pco_from', 'From date', true)
        ->date('pco_to', 'To date')
        ->date('pco_termination_date', 'Termination date')
        ->number('pco_horaire', 'Working hours', 0, 100000)
        ->text('pco_observations', 'Observations')
        ->bool('pco_printed')
        ->datetime('pco_printed_date', 'Printed date')
        ->bool('pco_canceled')
        ->datetime('pco_canceled_date', 'Canceled date')
        ->notBefore('pco_to', 'pco_from', 'To date must be on or after the from date.')
        ->notBefore('pco_termination_date', 'pco_from', 'Termination date must be on or after the from date.');

    if (!isset($v->errors['pco_per_id']) && $v->data['pco_per_id'] !== null
        && !db_value('SELECT 1 FROM tb_person WHERE per_id = ?', [$v->data['pco_per_id']])) {
        $v->error('pco_per_id', 'Select a valid person.');
    }
    $parent = $v->data['pco_pco_id'];
    if (!isset($v->errors['pco_pco_id']) && $parent !== null) {
        if (!db_value('SELECT 1 FROM tb_contract_person WHERE pco_id = ?', [$parent])) {
            $v->error('pco_pco_id', 'Select a valid parent contract.');
        } elseif ($id !== null && ($parent === $id || in_array($parent, contract_descendant_ids($id), true))) {
            $v->error('pco_pco_id', 'A contract cannot be its own parent or a subcontract of one of its subcontracts.');
        }
    }
    // Flags and their dates go together.
    foreach (['pco_printed' => 'pco_printed_date', 'pco_canceled' => 'pco_canceled_date'] as $flag => $date) {
        if ($v->data[$flag] && $v->data[$date] === null) {
            $v->data[$date] = now();
        } elseif (!$v->data[$flag]) {
            $v->data[$date] = null;
        }
    }
    return $v;
}

const CONTRACT_COLUMNS = ['pco_per_id', 'pco_psgens', 'pco_pco_id', 'pco_code_institution', 'pco_code_contracttype', 'pco_from', 'pco_to',
    'pco_termination_date', 'pco_code_fonction', 'pco_horaire', 'pco_observations', 'pco_printed', 'pco_printed_date',
    'pco_canceled', 'pco_canceled_date'];

function contract_save(array $d, ?int $id): int
{
    $data = array_intersect_key($d, array_flip(CONTRACT_COLUMNS));
    if ($id === null) {
        $data['sys_user'] = config('sys_user');
        return db_insert('tb_contract_person', $data);
    }
    $data['sys_modif'] = now();
    db_update('tb_contract_person', $data, 'pco_id', $id);
    return $id;
}

function contract_mark_printed(int $id): void
{
    db_exec('UPDATE tb_contract_person SET pco_printed = 1, pco_printed_date = ?, sys_modif = ? WHERE pco_id = ?', [now(), now(), $id]);
}

/**
 * Delete a contract together with its workflow records, detail records, batch memberships,
 * temporary print rows and all related attachments (rows + files). Refuses when subcontracts exist.
 */
function contract_delete(int $id): ?string
{
    $subs = (int)db_value('SELECT COUNT(*) FROM tb_contract_person WHERE pco_pco_id = ?', [$id]);
    if ($subs > 0) {
        return "This contract has $subs subcontract" . ($subs === 1 ? '' : 's') . '. Delete or re-assign them first.';
    }
    $files = db_transaction(function () use ($id) {
        $wf = array_map('intval', array_column(db_all('SELECT cwo_id FROM tb_contrat_workflow WHERE cwo_pco_id = ?', [$id]), 'cwo_id'));
        $dt = array_map('intval', array_column(db_all('SELECT cde_id FROM tb_contract_details WHERE cde_pco_id = ?', [$id]), 'cde_id'));
        $files = array_merge(
            attachments_delete_for('tb_contrat_workflow', $wf),
            attachments_delete_for('tb_contract_details', $dt),
            attachments_delete_for('tb_contract_person', [$id])
        );
        db_exec('DELETE FROM tb_contrat_workflow WHERE cwo_pco_id = ?', [$id]);
        db_exec('DELETE FROM tb_contract_details WHERE cde_pco_id = ?', [$id]);
        db_exec('DELETE FROM tb_batch_contracts WHERE bco_pco_id = ?', [$id]);
        db_exec('DELETE FROM tb_tmp_print WHERE tpr_pco_id = ?', [$id]);
        db_exec('DELETE FROM tb_contract_person WHERE pco_id = ?', [$id]);
        return $files;
    });
    attachment_unlink_files($files);
    return null;
}

/** Years available for filters (contract start years + record years + current year). */
function contract_years(): array
{
    $years = array_map('intval', array_column(db_all(
        'SELECT DISTINCT y FROM (SELECT YEAR(pco_from) y FROM tb_contract_person WHERE pco_from IS NOT NULL
                                 UNION SELECT YEAR(sys_date) FROM tb_contract_person WHERE sys_date IS NOT NULL) t ORDER BY y DESC'
    ), 'y'));
    $years[] = (int)date('Y');
    $years = array_unique($years);
    rsort($years);
    return $years;
}
