<?php
declare(strict_types=1);

const REPORT_DIMENSIONS = [
    'type'        => ['Contract type', 'code_contracttype', 'pco_code_contracttype'],
    'institution' => ['Institution', 'code_institution', 'pco_code_institution'],
    'fonction'    => ['Function', 'code_fonction', 'pco_code_fonction'],
];

/** Contracts in force during $year grouped by a lookup dimension, with a column per status. */
function report_by_dimension(string $dim, int $year): array
{
    [, $table, $col] = REPORT_DIMENSIONS[$dim] ?? REPORT_DIMENSIONS['type'];
    $s = contract_status_sql('c');
    $end = contract_end_sql('c');
    $cols = [];
    foreach (array_keys(CONTRACT_STATUSES) as $st) {
        $cols[] = "COALESCE(SUM($s = '$st'), 0) AS `$st`";
    }
    return db_all(
        'SELECT l.code, l.descr, l.abrev, COUNT(*) AS total, ' . implode(', ', $cols) . ', COALESCE(SUM(c.pco_pco_id IS NOT NULL), 0) AS subs
           FROM tb_contract_person c LEFT JOIN ' . db_ident($table) . ' l ON l.code = c.' . db_ident($col) . "
          WHERE (c.pco_from IS NULL OR c.pco_from <= ?) AND ($end IS NULL OR $end >= ?)
          GROUP BY l.code, l.descr, l.abrev ORDER BY total DESC, l.descr",
        [$year . '-12-31', $year . '-01-01']
    );
}

function report_expiring(int $days): array
{
    $end = contract_end_sql('c');
    return db_all(contract_select_sql() . ' WHERE ' . contract_status_sql('c') . " = 'active' AND $end BETWEEN ? AND ?
                   ORDER BY $end ASC, p.per_lastname", [today(), date('Y-m-d', strtotime("+$days days"))]);
}

function report_pending_workflows(?int $institution): array
{
    $params = [];
    $sql = workflow_select_sql() . ' WHERE w.cwo_returned_date IS NULL AND w.cwo_sent_date IS NOT NULL';
    if ($institution) {
        $sql .= ' AND w.cwo_code_institution = ?';
        $params[] = $institution;
    }
    return db_all($sql . ' ORDER BY w.cwo_due_date IS NULL, w.cwo_due_date ASC, w.cwo_sent_date ASC', $params);
}

/** Contracts that ended (expired or terminated) during a year. */
function report_ended(int $year): array
{
    $end = contract_end_sql('c');
    return db_all(contract_select_sql() . " WHERE YEAR($end) = ? AND $end < ? AND (c.pco_canceled = 0 OR c.pco_canceled IS NULL)
                   ORDER BY $end ASC, p.per_lastname", [$year, today()]);
}
