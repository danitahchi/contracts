<?php
declare(strict_types=1);

const CONTRACT_FIELDS = ['title', 'counterparty', 'contract_type', 'owner', 'value', 'currency',
    'start_date', 'end_date', 'notice_days', 'auto_renew', 'status', 'notes'];

function contract_find(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM contracts WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** @return array<int,array> */
function contract_search(string $q, string $status, string $sort): array
{
    $sorts = [
        'end_date'   => 'end_date IS NULL, end_date ASC',
        'title'      => 'title ASC',
        'value'      => 'value DESC',
        'updated'    => 'updated_at DESC',
    ];
    $order = $sorts[$sort] ?? $sorts['end_date'];

    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(title LIKE :q1 OR counterparty LIKE :q2 OR owner LIKE :q3 OR contract_type LIKE :q4)';
        foreach (['q1', 'q2', 'q3', 'q4'] as $k) $params[$k] = "%$q%";
    }
    if ($status !== '' && isset(STATUSES[$status])) {
        $where[] = 'status = :status';
        $params['status'] = $status;
    }
    $sql = 'SELECT * FROM contracts' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $order";
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Active contracts whose notice deadline (end_date - notice_days) falls within $days from today, or has passed but the contract hasn't ended. */
function contract_attention(int $days = 30): array
{
    $st = db()->prepare(
        "SELECT * FROM contracts
         WHERE status = 'active' AND end_date IS NOT NULL
           AND end_date >= CURDATE()
           AND DATE_SUB(end_date, INTERVAL notice_days DAY) <= DATE_ADD(CURDATE(), INTERVAL :days DAY)
         ORDER BY end_date ASC"
    );
    $st->execute(['days' => $days]);
    return $st->fetchAll();
}

function contract_stats(): array
{
    $row = db()->query(
        "SELECT
            COUNT(*) AS total,
            SUM(status = 'active') AS active,
            SUM(status = 'active' AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)) AS ending_90,
            SUM(status = 'active' AND end_date < CURDATE()) AS overdue
         FROM contracts"
    )->fetch();
    return array_map('intval', $row);
}

/** Validate input; returns [cleanData, errors]. */
function contract_validate(array $in): array
{
    $d = [];
    $err = [];
    $str = fn($k) => trim((string)($in[$k] ?? ''));

    $d['title'] = $str('title');
    if ($d['title'] === '') $err['title'] = 'Title is required.';
    $d['counterparty'] = $str('counterparty');
    if ($d['counterparty'] === '') $err['counterparty'] = 'Counterparty is required.';
    $d['contract_type'] = $str('contract_type');
    $d['owner'] = $str('owner');

    $v = str_replace([',', ' '], '', $str('value'));
    if ($v === '') {
        $d['value'] = null;
    } elseif (!is_numeric($v) || (float)$v < 0) {
        $err['value'] = 'Value must be a positive number.';
        $d['value'] = $v;
    } else {
        $d['value'] = number_format((float)$v, 2, '.', '');
    }

    $d['currency'] = strtoupper($str('currency') ?: 'USD');
    if (!preg_match('/^[A-Z]{3}$/', $d['currency'])) $err['currency'] = 'Use a 3-letter currency code.';

    foreach (['start_date', 'end_date'] as $k) {
        $d[$k] = $str($k) ?: null;
        if ($d[$k] !== null) {
            $dt = DateTime::createFromFormat('!Y-m-d', $d[$k]);
            if (!$dt || $dt->format('Y-m-d') !== $d[$k]) $err[$k] = 'Invalid date.';
        }
    }
    if (!isset($err['start_date'], $err['end_date']) && $d['start_date'] && $d['end_date'] && $d['end_date'] < $d['start_date']) {
        $err['end_date'] = 'End date must be on or after the start date.';
    }

    $n = $str('notice_days');
    $d['notice_days'] = $n === '' ? 30 : $n;
    if (!ctype_digit((string)$d['notice_days']) || (int)$d['notice_days'] > 3650) {
        $err['notice_days'] = 'Notice period must be 0–3650 days.';
    } else {
        $d['notice_days'] = (int)$d['notice_days'];
    }

    $d['auto_renew'] = !empty($in['auto_renew']) ? 1 : 0;
    $d['status'] = $str('status');
    if (!isset(STATUSES[$d['status']])) $err['status'] = 'Pick a status.';
    $d['notes'] = $str('notes');

    return [$d, $err];
}

function contract_save(array $d, ?int $id = null): int
{
    $cols = CONTRACT_FIELDS;
    $params = [];
    foreach ($cols as $c) $params[$c] = $d[$c];

    if ($id === null) {
        $sql = 'INSERT INTO contracts (' . implode(',', $cols) . ') VALUES (:' . implode(',:', $cols) . ')';
        db()->prepare($sql)->execute($params);
        return (int)db()->lastInsertId();
    }
    $sets = implode(', ', array_map(fn($c) => "$c = :$c", $cols));
    $params['id'] = $id;
    db()->prepare("UPDATE contracts SET $sets WHERE id = :id")->execute($params);
    return $id;
}

function contract_delete(int $id): void
{
    db()->prepare('DELETE FROM contracts WHERE id = ?')->execute([$id]);
}
