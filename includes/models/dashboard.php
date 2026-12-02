<?php
declare(strict_types=1);

function dashboard_totals(): array
{
    $s = contract_status_sql('c');
    $end = contract_end_sql('c');
    $row = db_one(
        "SELECT COUNT(*) AS contracts,
                COALESCE(SUM($s = 'active'), 0) AS active,
                COALESCE(SUM($s = 'expired'), 0) AS expired,
                COALESCE(SUM($s = 'active' AND $end BETWEEN ? AND ?), 0) AS expiring,
                COALESCE(SUM(YEAR(c.sys_date) = ?), 0) AS created_year,
                COALESCE(SUM(c.pco_pco_id IS NOT NULL), 0) AS subcontracts
           FROM tb_contract_person c",
        [today(), date('Y-m-d', strtotime('+' . (int)config('expiring_days') . ' days')), (int)date('Y')]
    );
    $row['persons'] = db_value('SELECT COUNT(*) FROM tb_person');
    $row['workflows'] = db_value('SELECT COUNT(*) FROM tb_contrat_workflow');
    $row['batches'] = db_value('SELECT COUNT(*) FROM tb_batches');
    return array_map('intval', $row);
}

/** Statistics for one year, optionally restricted to one derived status. */
function dashboard_year(int $year, string $status): array
{
    $s = contract_status_sql('c');
    $end = contract_end_sql('c');
    $statusSql = isset(CONTRACT_STATUSES[$status]) ? " AND $s = " . db()->quote($status) : '';

    $monthly = array_fill(1, 12, ['created' => 0, 'started' => 0, 'ending' => 0]);
    foreach ([
        'created' => "SELECT MONTH(c.sys_date) m, COUNT(*) n FROM tb_contract_person c WHERE YEAR(c.sys_date) = ? $statusSql GROUP BY m",
        'started' => "SELECT MONTH(c.pco_from) m, COUNT(*) n FROM tb_contract_person c WHERE YEAR(c.pco_from) = ? $statusSql GROUP BY m",
        'ending'  => "SELECT MONTH($end) m, COUNT(*) n FROM tb_contract_person c WHERE YEAR($end) = ? $statusSql GROUP BY m",
    ] as $key => $sql) {
        foreach (db_all($sql, [$year]) as $r) {
            $monthly[(int)$r['m']][$key] = (int)$r['n'];
        }
    }

    // Contracts in force at some point during the year
    $inForce = "(c.pco_from IS NULL OR c.pco_from <= ?) AND ($end IS NULL OR $end >= ?)";
    $yp = [$year . '-12-31', $year . '-01-01'];
    $byStatus = array_fill_keys(array_keys(CONTRACT_STATUSES), 0);
    foreach (db_all("SELECT $s AS st, COUNT(*) n FROM tb_contract_person c WHERE $inForce GROUP BY st", $yp) as $r) {
        $byStatus[$r['st']] = (int)$r['n'];
    }
    $byType = db_all(
        "SELECT COALESCE(ct.descr, ct.abrev, 'Unspecified') AS label, COUNT(*) n
           FROM tb_contract_person c LEFT JOIN code_contracttype ct ON ct.code = c.pco_code_contracttype
          WHERE $inForce $statusSql GROUP BY label ORDER BY n DESC LIMIT 10",
        $yp
    );
    $createdYear = (int)db_value("SELECT COUNT(*) FROM tb_contract_person c WHERE YEAR(c.sys_date) = ? $statusSql", [$year]);
    $startedYear = (int)db_value("SELECT COUNT(*) FROM tb_contract_person c WHERE YEAR(c.pco_from) = ? $statusSql", [$year]);

    return compact('monthly', 'byStatus', 'byType', 'createdYear', 'startedYear');
}

/** Current expiration overview for active contracts. */
function dashboard_expiration_buckets(): array
{
    $s = contract_status_sql('c');
    $end = contract_end_sql('c');
    $t = today();
    $row = db_one(
        "SELECT COALESCE(SUM($s = 'active' AND $end BETWEEN ? AND ?), 0) AS d30,
                COALESCE(SUM($s = 'active' AND $end > ? AND $end <= ?), 0) AS d60,
                COALESCE(SUM($s = 'active' AND $end > ? AND $end <= ?), 0) AS d90,
                COALESCE(SUM($s = 'active' AND $end > ?), 0) AS later,
                COALESCE(SUM($s = 'active' AND $end IS NULL), 0) AS open_ended,
                COALESCE(SUM($s = 'expired'), 0) AS expired
           FROM tb_contract_person c",
        [$t, date('Y-m-d', strtotime('+30 days')),
         date('Y-m-d', strtotime('+30 days')), date('Y-m-d', strtotime('+60 days')),
         date('Y-m-d', strtotime('+60 days')), date('Y-m-d', strtotime('+90 days')),
         date('Y-m-d', strtotime('+90 days'))]
    );
    return array_map('intval', $row);
}

function dashboard_recent_contracts(string $status, int $limit = 8): array
{
    $where = isset(CONTRACT_STATUSES[$status]) ? ' WHERE ' . contract_status_sql('c') . ' = ' . db()->quote($status) : '';
    return db_all(contract_select_sql() . $where . ' ORDER BY c.sys_date DESC, c.pco_id DESC LIMIT ' . $limit);
}

function dashboard_modified_contracts(string $status, int $limit = 8): array
{
    $where = ' WHERE c.sys_modif IS NOT NULL' . (isset(CONTRACT_STATUSES[$status]) ? ' AND ' . contract_status_sql('c') . ' = ' . db()->quote($status) : '');
    return db_all(contract_select_sql() . $where . ' ORDER BY c.sys_modif DESC LIMIT ' . $limit);
}

function dashboard_expiring_contracts(int $days, int $limit = 10): array
{
    $end = contract_end_sql('c');
    return db_all(contract_select_sql() . ' WHERE ' . contract_status_sql('c') . " = 'active' AND $end BETWEEN ? AND ?
                   ORDER BY $end ASC LIMIT " . $limit, [today(), date('Y-m-d', strtotime("+$days days"))]);
}

function dashboard_recent_persons(int $limit = 8): array
{
    return db_all('SELECT * FROM tb_person ORDER BY sys_date DESC, per_id DESC LIMIT ' . $limit);
}

function dashboard_recent_workflows(int $limit = 8): array
{
    return db_all(workflow_select_sql() . ' ORDER BY COALESCE(w.sys_modif, w.sys_date) DESC, w.cwo_id DESC LIMIT ' . $limit);
}
