<?php
declare(strict_types=1);

/* Additional contract details (tb_contract_details), typed by code_details. */

function detail_select_sql(): string
{
    return 'SELECT d.*, cd.descr AS code_descr, cd.abrev AS code_abrev, cd.cde_datatype, cd.cde_valueslist, cd.cde_defaultvalue
              FROM tb_contract_details d
              LEFT JOIN code_details cd ON cd.code = d.cde_code_details';
}

function detail_find(int $id): ?array
{
    return db_one(detail_select_sql() . ' WHERE d.cde_id = ?', [$id]);
}

function details_for_contract(int $pcoId): array
{
    return db_all(detail_select_sql() . ' WHERE d.cde_pco_id = ? ORDER BY d.sys_date DESC, d.cde_id DESC', [$pcoId]);
}

/** Options for the detail type dropdown, carrying data-type/default/values for the dynamic value input. */
function detail_type_options(): array
{
    $out = [];
    foreach (lookup_rows('code_details') as $r) {
        $out[$r['code']] = ['label' => lookup_text($r), 'data' => [
            'type'    => strtolower(trim((string)$r['cde_datatype'])),
            'default' => (string)$r['cde_defaultvalue'],
            'values'  => (string)$r['cde_valueslist'],
        ]];
    }
    return $out;
}

/** Split a code_details value list ("a;b;c", "a,b", "a|b" or one per line). */
function detail_values_list(?string $list): array
{
    if ($list === null || trim($list) === '') {
        return [];
    }
    $sep = str_contains($list, ';') ? ';' : (str_contains($list, '|') ? '|' : (str_contains($list, "\n") ? "\n" : ','));
    return array_values(array_filter(array_map('trim', explode($sep, $list)), fn($s) => $s !== ''));
}

/** Format a detail value for display according to its data type. */
function detail_display(array $d): string
{
    $v = $d['cde_value'];
    if ($v === null || $v === '') {
        return '—';
    }
    $type = strtolower((string)($d['cde_datatype'] ?? ''));
    if (str_contains($type, 'date') && preg_match('/^\d{4}-\d{2}-\d{2}/', $v)) {
        return fmt_date($v);
    }
    if (in_array($type, ['boolean', 'bool', 'yesno', 'yes/no', 'logical'], true)) {
        return in_array(strtolower($v), ['1', 'yes', 'true', 'oui'], true) ? 'Yes' : 'No';
    }
    return e($v);
}

function detail_validate(array $input): Validator
{
    $v = (new Validator($input))
        ->int('cde_pco_id', 'Contract', 1, 2147483647, true)
        ->lookup('cde_code_details', 'detail type', 'code_details', true)
        ->string('cde_value', 'Value', 255);
    if (!isset($v->errors['cde_pco_id']) && !db_value('SELECT 1 FROM tb_contract_person WHERE pco_id = ?', [$v->data['cde_pco_id']])) {
        $v->error('cde_pco_id', 'Select a valid contract.');
    }
    if (!isset($v->errors['cde_code_details'], $v->errors['cde_value']) && $v->data['cde_code_details'] && $v->data['cde_value'] !== null) {
        $code = lookup_find('code_details', $v->data['cde_code_details']);
        $type = strtolower(trim((string)($code['cde_datatype'] ?? '')));
        $val = $v->data['cde_value'];
        $allowed = detail_values_list($code['cde_valueslist'] ?? null);
        if ($allowed && !in_array($val, $allowed, true)) {
            $v->error('cde_value', 'Choose one of: ' . implode(', ', $allowed) . '.');
        } elseif (in_array($type, ['number', 'numeric', 'integer', 'int', 'double', 'decimal', 'currency'], true) && !is_numeric(str_replace(',', '.', $val))) {
            $v->error('cde_value', 'Value must be a number.');
        } elseif (str_contains($type, 'date')) {
            $d = DateTime::createFromFormat('!Y-m-d', $val);
            if (!$d || $d->format('Y-m-d') !== $val) {
                $v->error('cde_value', 'Value must be a valid date.');
            }
        }
    }
    return $v;
}

function detail_save(array $d, ?int $id): int
{
    $data = array_intersect_key($d, array_flip(['cde_pco_id', 'cde_code_details', 'cde_value']));
    if ($id === null) {
        $data['sys_user'] = config('sys_user');
        return db_insert('tb_contract_details', $data);
    }
    $data['sys_modif'] = now();
    db_update('tb_contract_details', $data, 'cde_id', $id);
    return $id;
}

function detail_delete(int $id): void
{
    $files = db_transaction(function () use ($id) {
        $files = attachments_delete_for('tb_contract_details', [$id]);
        db_exec('DELETE FROM tb_contract_details WHERE cde_id = ?', [$id]);
        return $files;
    });
    attachment_unlink_files($files);
}
