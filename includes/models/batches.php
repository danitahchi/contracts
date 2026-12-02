<?php
declare(strict_types=1);

/* Contract batches (tb_batches + tb_batch_contracts). */

function batch_find(int $id): ?array
{
    return db_one('SELECT b.*, (SELECT COUNT(*) FROM tb_batch_contracts bc WHERE bc.bco_bat_id = b.bat_id) AS contract_count
                     FROM tb_batches b WHERE b.bat_id = ?', [$id]);
}

function batch_sortable(): array
{
    return ['id' => 'b.bat_id', 'name' => 'b.bat_name', 'date' => 'b.bat_date', 'count' => 'contract_count', 'created' => 'b.sys_date'];
}

/** @return array{0: array, 1: int} */
function batch_search(array $f, array &$state): array
{
    $where = [];
    $params = [];
    if (($f['q'] ?? '') !== '') {
        $where[] = '(b.bat_name LIKE ? OR b.bat_descr LIKE ?)';
        array_push($params, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
    }
    if (($f['year'] ?? '') !== '' && preg_match('/^\d{4}$/', $f['year'])) {
        $where[] = 'YEAR(COALESCE(b.bat_date, b.sys_date)) = ?';
        $params[] = (int)$f['year'];
    }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int)db_value('SELECT COUNT(*) FROM tb_batches b' . $w, $params);
    table_clamp($state, $total);
    $rows = db_all('SELECT b.*, COALESCE(bc.n, 0) AS contract_count FROM tb_batches b
                      LEFT JOIN (SELECT bco_bat_id, COUNT(*) n FROM tb_batch_contracts GROUP BY bco_bat_id) bc ON bc.bco_bat_id = b.bat_id'
        . $w . ' ORDER BY ' . $state['order'] . ', b.bat_id DESC' . sql_limit($state), $params);
    return [$rows, $total];
}

function batch_options(): array
{
    $out = [];
    foreach (db_all('SELECT bat_id, bat_name, bat_date FROM tb_batches ORDER BY COALESCE(bat_date, DATE(sys_date)) DESC, bat_id DESC') as $r) {
        $out[$r['bat_id']] = $r['bat_name'] . ($r['bat_date'] ? ' (' . fmt_date($r['bat_date']) . ')' : '');
    }
    return $out;
}

function batch_contracts(int $batId): array
{
    return db_all(str_replace('SELECT c.*,', 'SELECT bc.bco_id, bc.sys_date AS added_date, c.*,', contract_select_sql())
        . ' JOIN tb_batch_contracts bc ON bc.bco_pco_id = c.pco_id WHERE bc.bco_bat_id = ?
           ORDER BY p.per_lastname, p.per_firstname, c.pco_from DESC', [$batId]);
}

function batches_for_contract(int $pcoId): array
{
    return db_all('SELECT b.* FROM tb_batches b JOIN tb_batch_contracts bc ON bc.bco_bat_id = b.bat_id
                    WHERE bc.bco_pco_id = ? ORDER BY b.bat_id DESC', [$pcoId]);
}

function batch_validate(array $input): Validator
{
    return (new Validator($input))
        ->string('bat_name', 'Batch name', 255, true)
        ->date('bat_date', 'Batch date')
        ->text('bat_descr', 'Description');
}

function batch_save(array $d, ?int $id): int
{
    $data = array_intersect_key($d, array_flip(['bat_name', 'bat_date', 'bat_descr']));
    if ($id === null) {
        $data['sys_user'] = config('sys_user');
        return db_insert('tb_batches', $data);
    }
    $data['sys_modif'] = now();
    db_update('tb_batches', $data, 'bat_id', $id);
    return $id;
}

/** Adds contracts to a batch, skipping ones already in it. Returns [added, skipped]. */
function batch_add_contracts(int $batId, array $pcoIds): array
{
    $pcoIds = array_values(array_unique(array_map('intval', $pcoIds)));
    if (!$pcoIds) {
        return [0, 0];
    }
    return db_transaction(function () use ($batId, $pcoIds) {
        $valid = array_map('intval', array_column(db_all('SELECT pco_id FROM tb_contract_person WHERE pco_id IN ' . db_in($pcoIds), $pcoIds), 'pco_id'));
        $added = 0;
        $st = db()->prepare('INSERT IGNORE INTO tb_batch_contracts (bco_bat_id, bco_pco_id) VALUES (?, ?)');
        foreach ($valid as $pcoId) {
            $st->execute([$batId, $pcoId]);
            $added += $st->rowCount();
        }
        db_exec('UPDATE tb_batches SET sys_modif = ? WHERE bat_id = ?', [now(), $batId]);
        return [$added, count($pcoIds) - $added];
    });
}

function batch_remove_contract(int $batId, int $pcoId): int
{
    return db_exec('DELETE FROM tb_batch_contracts WHERE bco_bat_id = ? AND bco_pco_id = ?', [$batId, $pcoId]);
}

function batch_delete(int $id): void
{
    $files = db_transaction(function () use ($id) {
        $files = attachments_delete_for('tb_batches', [$id]);
        db_exec('DELETE FROM tb_batch_contracts WHERE bco_bat_id = ?', [$id]);
        db_exec('DELETE FROM tb_batches WHERE bat_id = ?', [$id]);
        return $files;
    });
    attachment_unlink_files($files);
}
