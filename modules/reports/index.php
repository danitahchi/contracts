<?php
$types = [
    'type'        => ['Contracts by type', 'fa-table'],
    'institution' => ['Contracts by institution', 'fa-building-columns'],
    'fonction'    => ['Contracts by function', 'fa-user-tie'],
    'expiring'    => ['Expiring contracts', 'fa-regular fa-clock'],
    'ended'       => ['Ended contracts', 'fa-calendar-xmark'],
    'workflows'   => ['Pending workflows', 'fa-route'],
];
$type = isset($types[q('type')]) ? q('type') : 'type';
$years = contract_years();
$year = in_array((int)q('year'), $years, true) ? (int)q('year') : (int)date('Y');
$days = in_array((int)q('days'), [30, 60, 90, 180, 365], true) ? (int)q('days') : 90;
$institution = q_int('institution');
$print = q('print') === '1';

$pageTitle = $types[$type][0];
if (in_array($type, ['type', 'institution', 'fonction', 'ended'], true)) {
    $pageTitle .= " — $year";
} elseif ($type === 'expiring') {
    $pageTitle .= " — next $days days";
}
$breadcrumbs = [['Reports', url('reports')], [$types[$type][0], null]];

if ($print) {
    $layout = 'print';
    $printSubtitle = 'Report';
    $printBack = query_url(['print' => null]);
} else {
    $pageActions = '<a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="' . e(query_url(['print' => '1'])) . '"><i class="fa-solid fa-print me-1"></i>Print report</a>';
}
$tableClass = $print ? 'grid' : 'table table-hover align-middle';
?>
<?php if (!$print): ?>
<ul class="nav nav-pills mb-3 flex-wrap gap-1">
  <?php foreach ($types as $k => [$label, $icon]): ?>
    <li class="nav-item"><a class="nav-link<?= $k === $type ? ' active' : '' ?>" href="<?= e(url('reports', 'index', ['type' => $k, 'year' => $year])) ?>"><i class="<?= str_contains($icon, ' ') ? $icon : 'fa-solid ' . $icon ?> me-1"></i><?= e($label) ?></a></li>
  <?php endforeach; ?>
</ul>
<form class="filter-card row g-2 align-items-end" method="get">
  <input type="hidden" name="m" value="reports"><input type="hidden" name="type" value="<?= e($type) ?>">
  <?php if (in_array($type, ['type', 'institution', 'fonction', 'ended'], true)): ?>
    <div class="col-auto"><label class="form-label small mb-1">Year</label>
      <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ($years as $y): ?><option value="<?= $y ?>"<?= $y === $year ? ' selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
      </select></div>
  <?php elseif ($type === 'expiring'): ?>
    <div class="col-auto"><label class="form-label small mb-1">Expiring within</label>
      <select name="days" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ([30, 60, 90, 180, 365] as $d): ?><option value="<?= $d ?>"<?= $d === $days ? ' selected' : '' ?>><?= $d ?> days</option><?php endforeach; ?>
      </select></div>
  <?php else: ?>
    <div class="col-auto"><label class="form-label small mb-1">Institution</label>
      <select name="institution" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">All institutions</option>
        <?php foreach (lookup_options('code_institution') as $k => $l): ?><option value="<?= $k ?>"<?= $institution === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select></div>
  <?php endif; ?>
  <noscript><div class="col-auto"><button class="btn btn-sm btn-primary">Apply</button></div></noscript>
</form>
<?php endif; ?>

<?php if (in_array($type, ['type', 'institution', 'fonction'], true)):
    $rows = report_by_dimension($type, $year);
    [$dimLabel] = REPORT_DIMENSIONS[$type];
    $filterKey = $type; ?>
  <p class="text-muted small">Contracts in force at any time during <?= $year ?>, grouped by <?= strtolower($dimLabel) ?>, with their current status.</p>
  <?php if (!$rows): ?><?= empty_state("No contracts were in force during $year.", 'fa-table') ?><?php else: ?>
  <div class="<?= $print ? '' : 'table-card table-responsive' ?>"><table class="<?= $tableClass ?>">
    <thead><tr><th><?= e($dimLabel) ?></th><th class="text-end">Total</th>
      <?php foreach (CONTRACT_STATUSES as [$l]): ?><th class="text-end"><?= $l ?></th><?php endforeach; ?><th class="text-end">Subcontracts</th></tr></thead>
    <tbody>
    <?php $totals = []; foreach ($rows as $r): ?>
      <tr>
        <td><?php $lbl = $r['code'] === null ? 'Unspecified' : lookup_text($r); ?>
          <?= $print || $r['code'] === null ? e($lbl) : '<a href="' . e(url('contracts', 'index', [$filterKey => $r['code'], 'year' => $year])) . '">' . e($lbl) . '</a>' ?></td>
        <td class="text-end fw-semibold"><?= (int)$r['total'] ?></td>
        <?php foreach (array_keys(CONTRACT_STATUSES) as $st): $totals[$st] = ($totals[$st] ?? 0) + (int)$r[$st]; ?><td class="text-end"><?= (int)$r[$st] ?: '<span class="text-muted">0</span>' ?></td><?php endforeach; ?>
        <td class="text-end"><?= (int)$r['subs'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot class="fw-bold"><tr><td>Total</td><td class="text-end"><?= array_sum(array_column($rows, 'total')) ?></td>
      <?php foreach (array_keys(CONTRACT_STATUSES) as $st): ?><td class="text-end"><?= $totals[$st] ?></td><?php endforeach; ?>
      <td class="text-end"><?= array_sum(array_column($rows, 'subs')) ?></td></tr></tfoot>
  </table></div>
  <?php endif; ?>

<?php elseif ($type === 'expiring' || $type === 'ended'):
    $rows = $type === 'expiring' ? report_expiring($days) : report_ended($year); ?>
  <p class="text-muted small"><?= $type === 'expiring' ? "Active contracts whose end date (or termination date) falls within the next $days days." : "Contracts whose end or termination date fell during $year (canceled contracts excluded)." ?></p>
  <?php if (!$rows): ?><?= empty_state('No contracts found for this report.', 'fa-calendar') ?><?php else: ?>
  <div class="<?= $print ? '' : 'table-card table-responsive' ?>"><table class="<?= $tableClass ?>">
    <thead><tr><th>Reference</th><th>Person</th><th>Emp. code</th><th>Contract</th><th>Function</th><th>From</th><th>End date</th><th><?= $type === 'expiring' ? 'Days left' : 'Status' ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td class="text-nowrap"><?= $print ? e(contract_ref($c['pco_id'])) : '<a class="text-mono" href="' . e(url('contracts', 'view', ['id' => $c['pco_id']])) . '">' . e(contract_ref($c['pco_id'])) . '</a>' ?></td>
        <td><?= e(person_name($c)) ?></td><td><?= e($c['per_codemp']) ?></td><td><?= e(contract_title($c)) ?></td><td><?= e($c['fonc_descr']) ?></td>
        <td class="text-nowrap"><?= fmt_date($c['pco_from']) ?></td><td class="text-nowrap"><?= fmt_date($c['end_date']) ?></td>
        <td><?= $type === 'expiring' ? days_until($c['end_date']) : e(CONTRACT_STATUSES[$c['status']][0]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="small text-muted mt-2"><?= count($rows) ?> contract<?= count($rows) === 1 ? '' : 's' ?>.</p>
  <?php endif; ?>

<?php else:
    $rows = report_pending_workflows($institution); ?>
  <p class="text-muted small">Workflow records that were sent and have not been returned yet, ordered by due date.</p>
  <?php if (!$rows): ?><?= empty_state('No pending workflow records.', 'fa-route') ?><?php else: ?>
  <div class="<?= $print ? '' : 'table-card table-responsive' ?>"><table class="<?= $tableClass ?>">
    <thead><tr><th>Contract</th><th>Person</th><th>Institution</th><th>Sent</th><th>Due</th><th>Days</th><th>State</th><th>Note</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $w): $left = days_until($w['cwo_due_date']); ?>
      <tr>
        <td class="text-nowrap"><?= $print ? e(contract_ref($w['cwo_pco_id'])) : '<a class="text-mono" href="' . e(url('workflows', 'view', ['id' => $w['cwo_id']])) . '">' . e(contract_ref($w['cwo_pco_id'])) . '</a>' ?></td>
        <td><?= e(person_name($w)) ?></td><td><?= e($w['inst_descr'] ?: $w['inst_abrev']) ?></td>
        <td class="text-nowrap"><?= fmt_date($w['cwo_sent_date']) ?></td><td class="text-nowrap"><?= fmt_date($w['cwo_due_date']) ?></td>
        <td><?= $left === null ? '—' : ($left < 0 ? abs($left) . ' overdue' : $left . ' left') ?></td>
        <td><?= $print ? e(WORKFLOW_STATES[$w['state']][0]) : workflow_badge($w['state']) ?></td><td><?= e($w['cwo_note']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="small text-muted mt-2"><?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?>.</p>
  <?php endif; ?>
<?php endif; ?>
