<?php
declare(strict_types=1);

/* Contract workflow records (tb_contrat_workflow): documents sent to an institution and returned. */

const WORKFLOW_STATES = [
    'returned' => ['Returned', 'success'],
    'overdue'  => ['Overdue', 'danger'],
    'pending'  => ['Pending', 'warning'],
    'draft'    => ['Not sent', 'secondary'],
];

function workflow_state_sql(string $a = 'w'): string
{
    $t = db()->quote(today());
    return "(CASE WHEN $a.cwo_returned_date IS NOT NULL THEN 'returned'
             WHEN $a.cwo_due_date IS NOT NULL AND $a.cwo_due_date < $t THEN 'overdue'
             WHEN $a.cwo_sent_date IS NOT NULL THEN 'pending'
             ELSE 'draft' END)";
}

function workflow_badge(string $state): string
{
    [$label, $color] = WORKFLOW_STATES[$state] ?? [ucfirst($state), 'secondary'];
    return '<span class="badge text-bg-' . $color . '">' . e($label) . '</span>';
}

/** Date used for chronological ordering. */
function workflow_date_sql(string $a = 'w'): string
{
    return "COALESCE($a.cwo_sent_date, $a.cwo_due_date, DATE($a.sys_date))";
}

function workflow_select_sql(): string
{
    return 'SELECT w.*, ' . workflow_state_sql('w') . ' AS state, ' . workflow_date_sql('w') . ' AS wf_date,
                   i.descr AS inst_descr, i.abrev AS inst_abrev,
                   c.pco_id, c.pco_from, c.pco_to, ct.descr AS type_descr,
                   p.per_id, p.per_lastname, p.per_firstname, p.per_pathername
              FROM tb_contrat_workflow w
              LEFT JOIN code_institution i ON i.code = w.cwo_code_institution
              LEFT JOIN tb_contract_person c ON c.pco_id = w.cwo_pco_id
              LEFT JOIN code_contracttype ct ON ct.code = c.pco_code_contracttype
              LEFT JOIN tb_person p ON p.per_id = c.pco_per_id';
}

function workflow_find(int $id): ?array
{
    return db_one(workflow_select_sql() . ' WHERE w.cwo_id = ?', [$id]);
}

function workflows_for_contract(int $pcoId): array
{
    return db_all(workflow_select_sql() . ' WHERE w.cwo_pco_id = ? ORDER BY wf_date DESC, w.cwo_id DESC', [$pcoId]);
}

function workflow_sortable(): array
{
    return [
        'date'        => 'wf_date',
        'sent'        => 'w.cwo_sent_date',
        'due'         => 'w.cwo_due_date',
        'returned'    => 'w.cwo_returned_date',
        'contract'    => 'w.cwo_pco_id',
        'person'      => 'p.per_lastname, p.per_firstname',
        'institution' => 'i.descr',
        'state'       => 'state',
        'created'     => 'w.sys_date',
    ];
}

/** @return array{0: array, 1: int} */
function workflow_search(array $f, array &$state): array
{
    $where = [];
    $params = [];
    if (($f['q'] ?? '') !== '') {
        $like = '%' . $f['q'] . '%';
        $id = preg_match('/^(?:' . preg_quote((string)config('contract_ref_prefix'), '/') . ')?0*(\d+)$/i', $f['q'], $m) ? (int)$m[1] : -1;
        $where[] = "(w.cwo_note LIKE ? OR i.descr LIKE ? OR i.abrev LIKE ? OR w.cwo_pco_id = ?
                     OR CONCAT_WS(' ', p.per_lastname, p.per_firstname, p.per_pathername) LIKE ?)";
        array_push($params, $like, $like, $like, $id, $like);
    }
    if (isset($f['institution']) && preg_match('/^\d+$/', (string)$f['institution'])) {
        $where[] = 'w.cwo_code_institution = ?';
        $params[] = (int)$f['institution'];
    }
    if (isset($f['contract']) && preg_match('/^\d+$/', (string)$f['contract'])) {
        $where[] = 'w.cwo_pco_id = ?';
        $params[] = (int)$f['contract'];
    }
    if (isset(WORKFLOW_STATES[$f['state'] ?? ''])) {
        $where[] = workflow_state_sql('w') . ' = ?';
        $params[] = $f['state'];
    }
    if (($f['from'] ?? '') !== '' && strtotime($f['from'])) {
        $where[] = workflow_date_sql('w') . ' >= ?';
        $params[] = date('Y-m-d', strtotime($f['from']));
    }
    if (($f['to'] ?? '') !== '' && strtotime($f['to'])) {
        $where[] = workflow_date_sql('w') . ' <= ?';
        $params[] = date('Y-m-d', strtotime($f['to']));
    }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int)db_value('SELECT COUNT(*) FROM tb_contrat_workflow w
                              LEFT JOIN code_institution i ON i.code = w.cwo_code_institution
                              LEFT JOIN tb_contract_person c ON c.pco_id = w.cwo_pco_id
                              LEFT JOIN tb_person p ON p.per_id = c.pco_per_id' . $w, $params);
    table_clamp($state, $total);
    $rows = db_all(workflow_select_sql() . $w . ' ORDER BY ' . $state['order'] . ', w.cwo_id DESC' . sql_limit($state), $params);
    return [$rows, $total];
}

function workflow_validate(array $input): Validator
{
    $v = (new Validator($input))
        ->int('cwo_pco_id', 'Contract', 1, 2147483647, true)
        ->lookup('cwo_code_institution', 'institution', 'code_institution')
        ->date('cwo_sent_date', 'Sent date')
        ->date('cwo_due_date', 'Due date')
        ->date('cwo_returned_date', 'Returned date')
        ->string('cwo_note', 'Note', 50)
        ->notBefore('cwo_due_date', 'cwo_sent_date', 'Due date must be on or after the sent date.')
        ->notBefore('cwo_returned_date', 'cwo_sent_date', 'Returned date must be on or after the sent date.');
    if (!isset($v->errors['cwo_pco_id']) && !db_value('SELECT 1 FROM tb_contract_person WHERE pco_id = ?', [$v->data['cwo_pco_id']])) {
        $v->error('cwo_pco_id', 'Select a valid contract.');
    }
    return $v;
}

function workflow_save(array $d, ?int $id): int
{
    $data = array_intersect_key($d, array_flip(['cwo_pco_id', 'cwo_code_institution', 'cwo_sent_date', 'cwo_due_date', 'cwo_returned_date', 'cwo_note']));
    if ($id === null) {
        $data['sys_user'] = config('sys_user');
        return db_insert('tb_contrat_workflow', $data);
    }
    $data['sys_modif'] = now();
    db_update('tb_contrat_workflow', $data, 'cwo_id', $id);
    return $id;
}

function workflow_delete(int $id): void
{
    $files = db_transaction(function () use ($id) {
        $files = attachments_delete_for('tb_contrat_workflow', [$id]);
        db_exec('DELETE FROM tb_contrat_workflow WHERE cwo_id = ?', [$id]);
        return $files;
    });
    attachment_unlink_files($files);
}
