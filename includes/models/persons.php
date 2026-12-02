<?php
declare(strict_types=1);

function person_find(int $id): ?array
{
    return db_one(
        'SELECT p.*, COALESCE(pc.n, 0) AS contract_count
           FROM tb_person p
           LEFT JOIN (SELECT pco_per_id, COUNT(*) n FROM tb_contract_person GROUP BY pco_per_id) pc ON pc.pco_per_id = p.per_id
          WHERE p.per_id = ?',
        [$id]
    );
}

function person_sortable(): array
{
    return [
        'id'        => 'p.per_id',
        'codemp'    => 'p.per_codemp',
        'lastname'  => 'p.per_lastname, p.per_firstname',
        'firstname' => 'p.per_firstname, p.per_lastname',
        'father'    => 'p.per_pathername',
        'dob'       => 'p.per_dob',
        'nation'    => 'p.per_code_nation',
        'contracts' => 'contract_count',
        'created'   => 'p.sys_date',
    ];
}

/** @return array{0: array, 1: int} rows, total */
function person_search(array $f, array &$state): array
{
    $where = [];
    $params = [];
    if (($f['q'] ?? '') !== '') {
        $where[] = "(CONCAT_WS(' ', p.per_lastname, p.per_firstname, p.per_pathername) LIKE ?
                    OR CONCAT_WS(' ', p.per_firstname, p.per_lastname) LIKE ?
                    OR p.per_codemp = ? OR p.per_ldap = ? OR p.per_id = ?)";
        $like = '%' . $f['q'] . '%';
        $num = preg_match('/^\d+$/', $f['q']) ? (int)$f['q'] : -1;
        array_push($params, $like, $like, $num, $num, $num);
    }
    if (($f['contracts'] ?? '') === 'with') {
        $where[] = 'COALESCE(pc.n, 0) > 0';
    } elseif (($f['contracts'] ?? '') === 'without') {
        $where[] = 'COALESCE(pc.n, 0) = 0';
    } elseif (($f['contracts'] ?? '') === 'active') {
        $where[] = 'p.per_id IN (SELECT c.pco_per_id FROM tb_contract_person c WHERE ' . contract_status_sql('c') . " = 'active')";
    }
    if (($f['nation'] ?? '') !== '' && preg_match('/^\d+$/', $f['nation'])) {
        $where[] = 'p.per_code_nation = ?';
        $params[] = (int)$f['nation'];
    }
    $from = ' FROM tb_person p
              LEFT JOIN (SELECT pco_per_id, COUNT(*) n FROM tb_contract_person GROUP BY pco_per_id) pc ON pc.pco_per_id = p.per_id'
          . ($where ? ' WHERE ' . implode(' AND ', $where) : '');
    $total = (int)db_value('SELECT COUNT(*)' . $from, $params);
    table_clamp($state, $total);
    $rows = db_all('SELECT p.*, COALESCE(pc.n, 0) AS contract_count' . $from . ' ORDER BY ' . $state['order'] . ', p.per_id' . sql_limit($state), $params);
    return [$rows, $total];
}

/** per_id => display name, for dropdowns. */
function person_options(): array
{
    $out = [];
    foreach (db_all('SELECT per_id, per_lastname, per_firstname, per_pathername, per_codemp FROM tb_person ORDER BY per_lastname, per_firstname, per_id') as $r) {
        $out[$r['per_id']] = person_name($r) . ($r['per_codemp'] !== null ? ' (#' . $r['per_codemp'] . ')' : '');
    }
    return $out;
}

function person_validate(array $input): Validator
{
    return (new Validator($input))
        ->string('per_lastname', 'Last name', 40, true)
        ->string('per_firstname', 'First name', 40, true)
        ->string('per_pathername', "Father's name", 50)
        ->int('per_codemp', 'Employee code', -32768, 32767)
        ->int('per_ldap', 'LDAP ID')
        ->date('per_dob', 'Date of birth')
        ->int('per_code_nation', 'Nationality code');
}

function person_save(array $d, ?int $id): int
{
    $cols = ['per_lastname', 'per_firstname', 'per_pathername', 'per_codemp', 'per_ldap', 'per_dob', 'per_code_nation'];
    $data = array_intersect_key($d, array_flip($cols));
    if ($id === null) {
        $data['sys_user'] = config('sys_user');
        return db_insert('tb_person', $data);
    }
    $data['sys_modif'] = now();
    db_update('tb_person', $data, 'per_id', $id);
    return $id;
}

/** Deletes a person and their attachments. Refuses when contracts reference the person. */
function person_delete(int $id): ?string
{
    $n = (int)db_value('SELECT COUNT(*) FROM tb_contract_person WHERE pco_per_id = ?', [$id]);
    if ($n > 0) {
        return "This person has $n contract" . ($n === 1 ? '' : 's') . '. Delete or reassign the contracts before deleting the person.';
    }
    $files = db_transaction(function () use ($id) {
        $files = attachments_delete_for('tb_person', [$id]);
        db_exec('DELETE FROM tb_person WHERE per_id = ?', [$id]);
        return $files;
    });
    attachment_unlink_files($files);
    return null;
}
