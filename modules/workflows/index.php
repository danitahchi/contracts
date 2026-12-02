<?php
$state = table_state(workflow_sortable(), 'date', 'desc');
$filters = [];
foreach (['q', 'institution', 'contract', 'state', 'from', 'to'] as $k) {
    $filters[$k] = q($k);
}
[$rows, $total] = workflow_search($filters, $state);
$attCounts = attachments_for_many('tb_contrat_workflow', array_column($rows, 'cwo_id'));

$pageTitle = 'Workflow records';
$breadcrumbs = [['Workflows', null]];
$pageActions = '<a class="btn btn-primary" href="' . e(url('workflows', 'form', ['contract' => $filters['contract']])) . '"><i class="fa-solid fa-plus me-1"></i>Add workflow record</a>';
$hasFilters = array_filter($filters, fn($v) => $v !== '') !== [];
$sel = fn(string $key, $val) => (string)$filters[$key] === (string)$val ? ' selected' : '';
?>
<form class="filter-card row g-2 align-items-end" method="get">
  <input type="hidden" name="m" value="workflows"><?= keep_params(['sort', 'dir', 'contract']) ?>
  <div class="col-md-4 col-xl-3"><label class="form-label small mb-1">Search</label>
    <input type="search" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="Note, institution, person or contract ref."></div>
  <div class="col-6 col-md-3 col-xl-2"><label class="form-label small mb-1">Institution</label>
    <select name="institution" class="form-select form-select-sm"><option value="">All institutions</option>
      <?php foreach (lookup_options('code_institution') as $k => $l): ?><option value="<?= $k ?>"<?= $sel('institution', $k) ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-2"><label class="form-label small mb-1">State</label>
    <select name="state" class="form-select form-select-sm"><option value="">All</option>
      <?php foreach (WORKFLOW_STATES as $k => [$l]): ?><option value="<?= $k ?>"<?= $sel('state', $k) ?>><?= $l ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-2"><label class="form-label small mb-1">Date from</label><input type="date" name="from" class="form-control form-control-sm" value="<?= e($filters['from']) ?>"></div>
  <div class="col-6 col-md-2"><label class="form-label small mb-1">Date to</label><input type="date" name="to" class="form-control form-control-sm" value="<?= e($filters['to']) ?>"></div>
  <div class="col-md-auto d-flex gap-2">
    <button class="btn btn-sm btn-primary"><i class="fa-solid fa-filter me-1"></i>Filter</button>
    <?php if ($hasFilters): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('workflows')) ?>"><i class="fa-solid fa-xmark me-1"></i>Reset</a><?php endif; ?>
  </div>
  <div class="col-md-auto ms-md-auto"><?= per_page_select($state) ?></div>
</form>
<?php if ($filters['contract'] !== ''): ?>
  <div class="alert alert-info py-2 small">Showing workflow of contract <a href="<?= e(url('contracts', 'view', ['id' => $filters['contract']])) ?>"><?= e(contract_ref($filters['contract'])) ?></a>. <a href="<?= e(query_url(['contract' => null])) ?>">Show all</a></div>
<?php endif; ?>

<?php if (!$rows): ?>
  <?= empty_state($hasFilters ? 'No workflow records match the current filters.' : 'No workflow records yet. Add one from a contract page.', 'fa-route') ?>
<?php else: ?>
<div class="table-card table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr>
      <?= sort_th('Date', 'date', $state) ?><?= sort_th('Contract', 'contract', $state) ?><?= sort_th('Person', 'person', $state) ?>
      <?= sort_th('Institution', 'institution', $state) ?><?= sort_th('Sent', 'sent', $state) ?><?= sort_th('Due', 'due', $state) ?>
      <?= sort_th('Returned', 'returned', $state) ?><?= sort_th('State', 'state', $state) ?><th>Note</th><th class="text-center">Files</th><th class="text-end">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $w): $wid = (int)$w['cwo_id']; ?>
      <tr>
        <td class="text-nowrap fw-semibold"><?= fmt_date($w['wf_date']) ?></td>
        <td class="text-nowrap"><?php if ($w['pco_id']): ?><a class="text-mono" href="<?= e(url('contracts', 'view', ['id' => $w['pco_id']])) ?>#tab-workflow"><?= e(contract_ref($w['pco_id'])) ?></a>
          <div class="small text-muted"><?= e($w['type_descr']) ?></div><?php else: ?><span class="text-danger small">Missing contract #<?= e($w['cwo_pco_id']) ?></span><?php endif; ?></td>
        <td><?= $w['per_id'] ? '<a href="' . e(url('persons', 'view', ['id' => $w['per_id']])) . '">' . e(person_name($w)) . '</a>' : '—' ?></td>
        <td><?= e($w['inst_abrev'] ?: $w['inst_descr']) ?: '—' ?></td>
        <td class="text-nowrap"><?= fmt_date($w['cwo_sent_date']) ?></td>
        <td class="text-nowrap"><?= fmt_date($w['cwo_due_date']) ?></td>
        <td class="text-nowrap"><?= fmt_date($w['cwo_returned_date']) ?></td>
        <td><?= workflow_badge($w['state']) ?></td>
        <td class="small"><?= e($w['cwo_note']) ?></td>
        <td class="text-center"><?= isset($attCounts[$wid]) ? '<span class="badge text-bg-light border"><i class="fa-solid fa-paperclip me-1"></i>' . count($attCounts[$wid]) . '</span>' : '—' ?></td>
        <td class="text-end"><?= actions_dropdown([
            ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('workflows', 'view', ['id' => $wid])],
            ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('workflows', 'form', ['id' => $wid])],
            ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('workflows', 'print', ['id' => $wid]), 'blank' => true],
            ['label' => 'Contract workflow history', 'icon' => 'fa-clock-rotate-left', 'url' => url('workflows', 'history', ['contract' => $w['cwo_pco_id']]), 'blank' => true],
            '-',
            ['label' => 'Delete', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('workflows', 'delete'), 'fields' => ['id' => $wid, 'return' => current_url()],
             'confirm' => 'Delete this workflow record and its attachments?'],
        ]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?= pagination($total, $state) ?>
