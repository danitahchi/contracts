<?php
$state = table_state(contract_sortable(), 'from', 'desc');
$filters = [];
foreach (['q', 'person', 'status', 'type', 'institution', 'fonction', 'from', 'to', 'year', 'expiring', 'kind', 'parent', 'printed'] as $k) {
    $filters[$k] = q($k);
}
[$rows, $total] = contract_search($filters, $state);
$batchTarget = q_int('batch');
$batchOptions = batch_options();

$person = $filters['person'] !== '' && ctype_digit($filters['person']) ? person_find((int)$filters['person']) : null;
$pageTitle = match (true) {
    $person !== null => 'Contracts of ' . person_name($person),
    $filters['kind'] === 'sub' => 'Subcontracts',
    $filters['expiring'] !== '' => 'Contracts expiring within ' . (int)$filters['expiring'] . ' days',
    default => 'Contracts',
};
$breadcrumbs = [['Contracts', url('contracts')]];
if ($person) {
    $breadcrumbs = [['Persons', url('persons')], [person_name($person), url('persons', 'view', ['id' => $person['per_id']])], ['Contracts', null]];
} elseif ($pageTitle !== 'Contracts') {
    $breadcrumbs[] = [$pageTitle, null];
}
$pageActions = '<a class="btn btn-primary" href="' . e(url('contracts', 'form', ['person' => $person['per_id'] ?? null])) . '"><i class="fa-solid fa-file-circle-plus me-1"></i>Add New Contract</a>';
$hasFilters = array_filter($filters, fn($v) => $v !== '') !== [];
$years = contract_years();
$sel = fn(string $key, $val) => (string)$filters[$key] === (string)$val ? ' selected' : '';
?>
<form class="filter-card row g-2 align-items-end" method="get">
  <input type="hidden" name="m" value="contracts"><?= keep_params(['sort', 'dir', 'batch', 'parent']) ?>
  <div class="col-md-4 col-xl-3"><label class="form-label small mb-1">Search</label>
    <input type="search" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="Reference, person, type, institution, notes"></div>
  <div class="col-6 col-md-4 col-xl-2"><label class="form-label small mb-1">Person</label>
    <select name="person" class="form-select form-select-sm"><option value="">All persons</option>
      <?php foreach (person_options() as $pid => $pl): ?><option value="<?= $pid ?>"<?= $sel('person', $pid) ?>><?= e($pl) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-4 col-xl-1"><label class="form-label small mb-1">Status</label>
    <select name="status" class="form-select form-select-sm"><option value="">All</option>
      <?php foreach (CONTRACT_STATUSES as $k => [$l]): ?><option value="<?= $k ?>"<?= $sel('status', $k) ?>><?= $l ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-4 col-xl-2"><label class="form-label small mb-1">Contract type</label>
    <select name="type" class="form-select form-select-sm"><option value="">All types</option>
      <?php foreach (lookup_options('code_contracttype') as $k => $l): ?><option value="<?= $k ?>"<?= $sel('type', $k) ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-4 col-xl-2"><label class="form-label small mb-1">Institution</label>
    <select name="institution" class="form-select form-select-sm"><option value="">All institutions</option>
      <?php foreach (lookup_options('code_institution') as $k => $l): ?><option value="<?= $k ?>"<?= $sel('institution', $k) ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-4 col-xl-2"><label class="form-label small mb-1">Function</label>
    <select name="fonction" class="form-select form-select-sm"><option value="">All functions</option>
      <?php foreach (lookup_options('code_fonction') as $k => $l): ?><option value="<?= $k ?>"<?= $sel('fonction', $k) ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-3 col-xl-2"><label class="form-label small mb-1">From date ≥</label>
    <input type="date" name="from" class="form-control form-control-sm" value="<?= e($filters['from']) ?>"></div>
  <div class="col-6 col-md-3 col-xl-2"><label class="form-label small mb-1">To date ≤</label>
    <input type="date" name="to" class="form-control form-control-sm" value="<?= e($filters['to']) ?>"></div>
  <div class="col-6 col-md-3 col-xl-1"><label class="form-label small mb-1">In force in</label>
    <select name="year" class="form-select form-select-sm"><option value="">Any year</option>
      <?php foreach ($years as $y): ?><option value="<?= $y ?>"<?= $sel('year', $y) ?>><?= $y ?><?= $y === (int)date('Y') ? ' (current)' : '' ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-3 col-xl-2"><label class="form-label small mb-1">Expiring within</label>
    <select name="expiring" class="form-select form-select-sm"><option value="">—</option>
      <?php foreach ([30, 60, 90, 180, 365] as $d): ?><option value="<?= $d ?>"<?= $sel('expiring', $d) ?>><?= $d ?> days</option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-3 col-xl-1"><label class="form-label small mb-1">Kind</label>
    <select name="kind" class="form-select form-select-sm">
      <option value="">All</option><option value="main"<?= $sel('kind', 'main') ?>>Main</option><option value="sub"<?= $sel('kind', 'sub') ?>>Subcontracts</option>
    </select></div>
  <div class="col-6 col-md-3 col-xl-1"><label class="form-label small mb-1">Printed</label>
    <select name="printed" class="form-select form-select-sm">
      <option value="">All</option><option value="yes"<?= $sel('printed', 'yes') ?>>Printed</option><option value="no"<?= $sel('printed', 'no') ?>>Not printed</option>
    </select></div>
  <div class="col-md-auto d-flex gap-2">
    <button class="btn btn-sm btn-primary"><i class="fa-solid fa-filter me-1"></i>Filter</button>
    <?php if ($hasFilters): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('contracts', 'index', ['batch' => $batchTarget])) ?>"><i class="fa-solid fa-xmark me-1"></i>Reset</a><?php endif; ?>
  </div>
  <div class="col-md-auto ms-md-auto"><?= per_page_select($state) ?></div>
</form>

<?php if ($filters['parent'] !== ''): ?>
  <div class="alert alert-info py-2 small">Showing subcontracts of <a href="<?= e(url('contracts', 'view', ['id' => $filters['parent']])) ?>"><?= e(contract_ref($filters['parent'])) ?></a>. <a href="<?= e(query_url(['parent' => null])) ?>">Show all</a></div>
<?php endif; ?>

<?php if (!$rows): ?>
  <?= empty_state($hasFilters ? 'No contracts match the current filters.' : 'No contracts yet. Use “Add New Contract” to create one.', 'fa-file-contract') ?>
<?php else: ?>
<form method="post" action="<?= e(url('batches', 'add')) ?>" id="bulkForm" class="d-flex flex-wrap gap-2 align-items-center mb-2">
  <?= csrf_field() ?><input type="hidden" name="return" value="<?= e(current_url()) ?>">
  <span class="small text-muted"><i class="fa-solid fa-layer-group me-1"></i>Add selected contracts to batch:</span>
  <select name="bat_id" class="form-select form-select-sm w-auto" required>
    <option value="">— Choose batch —</option>
    <?php foreach ($batchOptions as $bid => $bl): ?><option value="<?= $bid ?>"<?= $batchTarget === $bid ? ' selected' : '' ?>><?= e($bl) ?></option><?php endforeach; ?>
  </select>
  <button class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-plus me-1"></i>Add selected</button>
  <a class="small" href="<?= e(url('batches', 'form')) ?>">New batch…</a>
</form>
<div class="table-card table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr>
      <th class="no-print"><input type="checkbox" class="form-check-input" data-check-all=".bulk-check" aria-label="Select all"></th>
      <?= sort_th('Reference', 'ref', $state) ?><?= sort_th('Person', 'person', $state) ?><?= sort_th('Type', 'type', $state) ?>
      <?= sort_th('Institution', 'institution', $state) ?><?= sort_th('Function', 'fonction', $state) ?><?= sort_th('From', 'from', $state) ?>
      <?= sort_th('To', 'to', $state) ?><?= sort_th('Status', 'status', $state) ?><th class="text-end">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $c): $cid = (int)$c['pco_id']; ?>
      <tr>
        <td class="no-print"><input type="checkbox" class="form-check-input bulk-check" name="pco_ids[]" value="<?= $cid ?>" form="bulkForm" aria-label="Select <?= e(contract_ref($cid)) ?>"></td>
        <td class="text-nowrap"><a class="text-mono fw-semibold" href="<?= e(url('contracts', 'view', ['id' => $cid])) ?>"><?= e(contract_ref($cid)) ?></a>
          <?php if ($c['pco_pco_id']): ?><div><span class="badge badge-sub" title="Subcontract of <?= e(contract_ref($c['pco_pco_id'])) ?>"><i class="fa-solid fa-turn-up fa-rotate-90 me-1"></i><?= e(contract_ref($c['pco_pco_id'])) ?></span></div><?php endif; ?>
          <?php if ($c['sub_count']): ?><div><span class="badge badge-main"><i class="fa-solid fa-sitemap me-1"></i><?= (int)$c['sub_count'] ?> sub</span></div><?php endif; ?></td>
        <td><?php if ($c['per_id']): ?><a href="<?= e(url('persons', 'view', ['id' => $c['per_id']])) ?>"><?= e(person_name($c)) ?></a><?php else: ?>—<?php endif; ?></td>
        <td><?= e($c['type_descr'] ?? $c['type_abrev']) ?: '—' ?></td>
        <td><?= e($c['inst_abrev'] ?: $c['inst_descr']) ?: '—' ?></td>
        <td><?= e($c['fonc_descr']) ?: '—' ?></td>
        <td class="text-nowrap"><?= fmt_date($c['pco_from']) ?></td>
        <td class="text-nowrap"><?= fmt_date($c['pco_to']) ?><?= $c['pco_termination_date'] ? '<div class="small text-warning-emphasis">term. ' . fmt_date($c['pco_termination_date']) . '</div>' : '' ?></td>
        <td><?= status_badge($c['status']) . expiry_badge($c['status'], $c['end_date']) ?><?= $c['pco_printed'] ? ' <i class="fa-solid fa-print text-muted small" title="Printed ' . e(fmt_datetime($c['pco_printed_date'])) . '"></i>' : '' ?></td>
        <td class="text-end"><?= partial('contract_actions', ['c' => $c]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?= pagination($total, $state) ?>
