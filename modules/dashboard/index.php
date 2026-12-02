<?php
$years = contract_years();
$year = (int)q('year', date('Y'));
if (!in_array($year, $years, true)) {
    $year = (int)date('Y');
}
$status = isset(CONTRACT_STATUSES[q('status')]) ? q('status') : '';
$expDays = (int)config('expiring_days');

$t = dashboard_totals();
$y = dashboard_year($year, $status);
$buckets = dashboard_expiration_buckets();
$recent = dashboard_recent_contracts($status);
$modified = dashboard_modified_contracts($status);
$expiring = dashboard_expiring_contracts($expDays);
$persons = dashboard_recent_persons();
$wfs = dashboard_recent_workflows();

$pageTitle = 'Dashboard';
$useCharts = true;
$isCurrent = $year === (int)date('Y');

$cards = [
    ['Total persons', $t['persons'], 'fa-users', 'primary', url('persons')],
    ['Total contracts', $t['contracts'], 'fa-file-contract', 'primary', url('contracts')],
    ['Active contracts', $t['active'], 'fa-circle-check', 'success', url('contracts', 'index', ['status' => 'active'])],
    ['Expired contracts', $t['expired'], 'fa-calendar-xmark', 'secondary', url('contracts', 'index', ['status' => 'expired'])],
    ["Expiring in $expDays days", $t['expiring'], 'fa-hourglass-half', 'warning', url('contracts', 'index', ['expiring' => $expDays])],
    ['Created in ' . date('Y'), $t['created_year'], 'fa-calendar-plus', 'info', url('contracts', 'index', ['sort' => 'created', 'dir' => 'desc'])],
    ['Subcontracts', $t['subcontracts'], 'fa-sitemap', 'purple', url('contracts', 'index', ['kind' => 'sub'])],
    ['Workflow records', $t['workflows'], 'fa-route', 'danger', url('workflows')],
];
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$statusColors = ['active' => '#198754', 'upcoming' => '#0dcaf0', 'expired' => '#6c757d', 'terminated' => '#ffc107', 'canceled' => '#dc3545'];

$chartMonthly = ['type' => 'bar', 'data' => ['labels' => $months, 'datasets' => [
    ['label' => 'Created (record date)', 'data' => array_values(array_column($y['monthly'], 'created')), 'backgroundColor' => '#1f4e8c'],
    ['label' => 'Starting (from date)', 'data' => array_values(array_column($y['monthly'], 'started')), 'backgroundColor' => '#6ea8fe'],
]], 'options' => ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]], 'plugins' => ['legend' => ['position' => 'bottom']]]];
$chartStatus = ['type' => 'doughnut', 'data' => [
    'labels' => array_map(fn($s) => $s[0], array_values(CONTRACT_STATUSES)),
    'datasets' => [['data' => array_values($y['byStatus']), 'backgroundColor' => array_values($statusColors)]],
], 'options' => ['plugins' => ['legend' => ['position' => 'bottom']], 'cutout' => '60%']];
$chartExpiry = ['type' => 'line', 'data' => ['labels' => $months, 'datasets' => [
    ['label' => 'Contracts ending', 'data' => array_values(array_column($y['monthly'], 'ending')), 'borderColor' => '#dc3545', 'backgroundColor' => 'rgba(220,53,69,.15)', 'fill' => true, 'cubicInterpolationMode' => 'monotone'],
]], 'options' => ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]], 'plugins' => ['legend' => ['display' => false]]]];
$chartType = ['type' => 'bar', 'data' => ['labels' => array_column($y['byType'], 'label'), 'datasets' => [
    ['label' => 'Contracts', 'data' => array_map('intval', array_column($y['byType'], 'n')), 'backgroundColor' => '#2f9e6e'],
]], 'options' => ['indexAxis' => 'y', 'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]], 'plugins' => ['legend' => ['display' => false]]]];
$json = fn(array $cfg) => json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$pageActions = '<form method="get" class="d-flex gap-2 align-items-center">'
    . '<input type="hidden" name="m" value="dashboard">'
    . '<label class="small text-muted" for="dashYear">Year</label><select id="dashYear" name="year" class="form-select form-select-sm w-auto" onchange="this.form.submit()">'
    . implode('', array_map(fn($yr) => '<option value="' . $yr . '"' . ($yr === $year ? ' selected' : '') . '>' . $yr . '</option>', $years)) . '</select>'
    . '<label class="small text-muted" for="dashStatus">Status</label><select id="dashStatus" name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()"><option value="">All</option>'
    . implode('', array_map(fn($k) => '<option value="' . $k . '"' . ($k === $status ? ' selected' : '') . '>' . CONTRACT_STATUSES[$k][0] . '</option>', array_keys(CONTRACT_STATUSES))) . '</select>'
    . '<noscript><button class="btn btn-sm btn-primary">Apply</button></noscript></form>';
?>
<div class="row g-3 mb-3">
  <?php foreach ($cards as [$label, $value, $icon, $color, $href]): ?>
  <div class="col-6 col-md-4 col-xl-3">
    <a class="card stat-card h-100" href="<?= e($href) ?>">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon <?= $color === 'purple' ? '' : 'bg-' . $color . '-subtle text-' . $color . '-emphasis' ?>"<?= $color === 'purple' ? ' style="background:#efe7fb;color:#5a32a3"' : '' ?>><i class="fa-solid <?= $icon ?>"></i></div>
        <div><div class="stat-value"><?= number_format($value) ?></div><div class="stat-label"><?= e($label) ?></div></div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<h2 class="h5 mb-2"><?= $year ?> overview<?= $isCurrent ? ' <span class="badge text-bg-primary align-middle">current year</span>' : '' ?><?= $status ? ' · ' . status_badge($status) : '' ?></h2>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <div class="stat-label text-muted small">Created in <?= $year ?></div><div class="fs-3 fw-bold"><?= number_format($y['createdYear']) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <div class="stat-label text-muted small">Starting in <?= $year ?></div><div class="fs-3 fw-bold"><?= number_format($y['startedYear']) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <div class="stat-label text-muted small">Active vs expired (in force during <?= $year ?>)</div>
    <div class="fs-3 fw-bold"><span class="text-success"><?= $y['byStatus']['active'] ?></span> <span class="text-muted fs-5">/</span> <span class="text-secondary"><?= $y['byStatus']['expired'] ?></span></div>
    <?php $sum = $y['byStatus']['active'] + $y['byStatus']['expired']; if ($sum): ?>
      <div class="progress mt-1" style="height:6px" role="progressbar" aria-label="Active share"><div class="progress-bar bg-success" style="width: <?= round(100 * $y['byStatus']['active'] / $sum) ?>%"></div></div>
    <?php endif; ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
    <div class="stat-label text-muted small">Ending in <?= $year ?></div><div class="fs-3 fw-bold"><?= number_format(array_sum(array_column($y['monthly'], 'ending'))) ?></div></div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8"><div class="card h-100"><div class="card-header">Contracts per month — <?= $year ?></div>
    <div class="card-body"><div class="chart-box"><canvas id="chMonthly" aria-label="Contracts per month"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header">Contracts by status — in force during <?= $year ?></div>
    <div class="card-body"><div class="chart-box"><canvas id="chStatus" aria-label="Contracts by status"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header">Expiration overview (today)</div>
    <div class="card-body p-0"><ul class="list-group list-group-flush">
      <?php foreach ([
          ['Ending within 30 days', $buckets['d30'], 'danger', ['expiring' => 30]],
          ['Ending in 31–60 days', $buckets['d60'], 'warning', ['expiring' => 60]],
          ['Ending in 61–90 days', $buckets['d90'], 'info', ['expiring' => 90]],
          ['Ending after 90 days', $buckets['later'], 'success', ['status' => 'active']],
          ['Open-ended (no end date)', $buckets['open_ended'], 'secondary', ['status' => 'active']],
          ['Already expired', $buckets['expired'], 'dark', ['status' => 'expired']],
      ] as [$l, $n, $c, $p]): ?>
        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= e(url('contracts', 'index', $p)) ?>">
          <span><i class="fa-solid fa-circle text-<?= $c ?> small me-2"></i><?= $l ?></span><span class="badge text-bg-light border"><?= number_format($n) ?></span></a>
      <?php endforeach; ?>
    </ul></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header">Contracts ending per month — <?= $year ?></div>
    <div class="card-body"><div class="chart-box"><canvas id="chExpiry" aria-label="Contracts ending per month"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-header">Top contract types — <?= $year ?></div>
    <div class="card-body"><?php if ($y['byType']): ?><div class="chart-box"><canvas id="chType" aria-label="Contracts by type"></canvas></div><?php else: ?><?= empty_state('No contracts in force this year.', 'fa-chart-bar') ?><?php endif; ?></div></div></div>
</div>

<div class="row g-3">
  <div class="col-xl-6"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span><i class="fa-regular fa-clock me-1 text-warning"></i>Contracts approaching expiration (<?= $expDays ?> days)</span>
    <a class="small" href="<?= e(url('contracts', 'index', ['expiring' => $expDays, 'sort' => 'to', 'dir' => 'asc'])) ?>">View all</a></div>
    <div class="card-body p-0"><?php if (!$expiring): ?><p class="text-muted small p-3 mb-0">No active contracts end in the next <?= $expDays ?> days.</p><?php else: ?>
      <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Reference</th><th>Person</th><th>Contract</th><th>Ends</th><th>Days left</th></tr></thead><tbody>
      <?php foreach ($expiring as $c): $left = days_until($c['end_date']); ?>
        <tr><td><a class="text-mono" href="<?= e(url('contracts', 'view', ['id' => $c['pco_id']])) ?>"><?= e(contract_ref($c['pco_id'])) ?></a></td><td><?= e(person_name($c)) ?></td>
          <td class="small"><?= e(contract_title($c)) ?></td><td class="text-nowrap"><?= fmt_date($c['end_date']) ?></td>
          <td><span class="badge text-bg-<?= $left <= 7 ? 'danger' : 'warning' ?>"><?= $left ?></span></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?></div></div></div>

  <div class="col-xl-6"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span><i class="fa-solid fa-route me-1"></i>Latest workflow activity</span><a class="small" href="<?= e(url('workflows')) ?>">View all</a></div>
    <div class="card-body p-0"><?php if (!$wfs): ?><p class="text-muted small p-3 mb-0">No workflow records yet.</p><?php else: ?>
      <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Date</th><th>Contract</th><th>Person</th><th>Institution</th><th>State</th></tr></thead><tbody>
      <?php foreach ($wfs as $w): ?>
        <tr><td class="text-nowrap"><a href="<?= e(url('workflows', 'view', ['id' => $w['cwo_id']])) ?>"><?= fmt_date($w['wf_date']) ?></a></td>
          <td><a class="text-mono" href="<?= e(url('contracts', 'view', ['id' => $w['cwo_pco_id']])) ?>#tab-workflow"><?= e(contract_ref($w['cwo_pco_id'])) ?></a></td>
          <td><?= e(person_name($w)) ?></td><td class="small"><?= e($w['inst_abrev'] ?: $w['inst_descr']) ?></td><td><?= workflow_badge($w['state']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?></div></div></div>

  <div class="col-xl-4"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span><i class="fa-solid fa-file-circle-plus me-1"></i>Recently added contracts</span><a class="small" href="<?= e(url('contracts', 'index', ['sort' => 'created', 'dir' => 'desc', 'status' => $status])) ?>">View all</a></div>
    <ul class="list-group list-group-flush list-compact">
      <?php if (!$recent): ?><li class="list-group-item text-muted">No contracts yet.</li><?php endif; ?>
      <?php foreach ($recent as $c): ?>
        <a class="list-group-item list-group-item-action" href="<?= e(url('contracts', 'view', ['id' => $c['pco_id']])) ?>">
          <div class="d-flex justify-content-between"><span class="text-mono fw-semibold"><?= e(contract_ref($c['pco_id'])) ?></span><?= status_badge($c['status']) ?></div>
          <div class="small text-muted"><?= e(person_name($c)) ?> · <?= e(contract_title($c)) ?> · <?= fmt_date($c['sys_date']) ?></div></a>
      <?php endforeach; ?>
    </ul></div></div>
  <div class="col-xl-4"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span><i class="fa-solid fa-pen-to-square me-1"></i>Recently modified contracts</span><a class="small" href="<?= e(url('contracts', 'index', ['sort' => 'modified', 'dir' => 'desc', 'status' => $status])) ?>">View all</a></div>
    <ul class="list-group list-group-flush list-compact">
      <?php if (!$modified): ?><li class="list-group-item text-muted">No contracts have been modified yet.</li><?php endif; ?>
      <?php foreach ($modified as $c): ?>
        <a class="list-group-item list-group-item-action" href="<?= e(url('contracts', 'view', ['id' => $c['pco_id']])) ?>">
          <div class="d-flex justify-content-between"><span class="text-mono fw-semibold"><?= e(contract_ref($c['pco_id'])) ?></span><span class="small text-muted"><?= fmt_datetime($c['sys_modif']) ?></span></div>
          <div class="small text-muted"><?= e(person_name($c)) ?> · <?= e(contract_title($c)) ?></div></a>
      <?php endforeach; ?>
    </ul></div></div>
  <div class="col-xl-4"><div class="card h-100"><div class="card-header d-flex justify-content-between"><span><i class="fa-solid fa-user-plus me-1"></i>Recently added persons</span><a class="small" href="<?= e(url('persons', 'index', ['sort' => 'created', 'dir' => 'desc'])) ?>">View all</a></div>
    <ul class="list-group list-group-flush list-compact">
      <?php if (!$persons): ?><li class="list-group-item text-muted">No persons yet.</li><?php endif; ?>
      <?php foreach ($persons as $p): ?>
        <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= e(url('persons', 'view', ['id' => $p['per_id']])) ?>">
          <span><?= e(person_name($p)) ?><?= $p['per_codemp'] !== null ? ' <span class="small text-muted">#' . e($p['per_codemp']) . '</span>' : '' ?></span><span class="small text-muted"><?= fmt_date($p['sys_date']) ?></span></a>
      <?php endforeach; ?>
    </ul></div></div>
</div>

<script type="application/json" data-chart="chMonthly"><?= $json($chartMonthly) ?></script>
<script type="application/json" data-chart="chStatus"><?= $json($chartStatus) ?></script>
<script type="application/json" data-chart="chExpiry"><?= $json($chartExpiry) ?></script>
<script type="application/json" data-chart="chType"><?= $json($chartType) ?></script>
