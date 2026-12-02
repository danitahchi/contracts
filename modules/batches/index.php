<?php
$state = table_state(batch_sortable(), 'created', 'desc');
$filters = ['q' => q('q'), 'year' => q('year')];
[$rows, $total] = batch_search($filters, $state);

$pageTitle = 'Contract batches';
$breadcrumbs = [['Contracts', url('contracts')], ['Batches', null]];
$pageActions = '<a class="btn btn-primary" href="' . e(url('batches', 'form')) . '"><i class="fa-solid fa-plus me-1"></i>New batch</a>';
$hasFilters = array_filter($filters) !== [];
?>
<form class="filter-card row g-2 align-items-end" method="get">
  <input type="hidden" name="m" value="batches"><?= keep_params(['sort', 'dir']) ?>
  <div class="col-md-5"><label class="form-label small mb-1">Search</label>
    <input type="search" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="Batch name or description"></div>
  <div class="col-6 col-md-2"><label class="form-label small mb-1">Year</label>
    <input type="number" name="year" min="1900" max="2200" class="form-control form-control-sm" value="<?= e($filters['year']) ?>"></div>
  <div class="col-md-auto d-flex gap-2">
    <button class="btn btn-sm btn-primary"><i class="fa-solid fa-filter me-1"></i>Filter</button>
    <?php if ($hasFilters): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('batches')) ?>"><i class="fa-solid fa-xmark me-1"></i>Reset</a><?php endif; ?>
  </div>
  <div class="col-md-auto ms-md-auto"><?= per_page_select($state) ?></div>
</form>
<?php if (!$rows): ?>
  <?= empty_state($hasFilters ? 'No batches match the current filters.' : 'No batches yet. Create one, then add contracts from the contract list.', 'fa-layer-group') ?>
<?php else: ?>
<div class="table-card table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr><?= sort_th('ID', 'id', $state) ?><?= sort_th('Name', 'name', $state) ?><th>Description</th><?= sort_th('Batch date', 'date', $state) ?>
      <?= sort_th('Contracts', 'count', $state, 'text-center') ?><?= sort_th('Created', 'created', $state) ?><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $b): $bid = (int)$b['bat_id']; ?>
      <tr>
        <td class="text-muted"><?= $bid ?></td>
        <td class="fw-semibold"><a href="<?= e(url('batches', 'view', ['id' => $bid])) ?>"><?= e($b['bat_name']) ?></a></td>
        <td class="small text-muted"><?= e(mb_strimwidth((string)$b['bat_descr'], 0, 90, '…')) ?></td>
        <td><?= fmt_date($b['bat_date']) ?></td>
        <td class="text-center"><span class="badge rounded-pill text-bg-primary"><?= (int)$b['contract_count'] ?></span></td>
        <td class="small text-muted"><?= fmt_date($b['sys_date']) ?></td>
        <td class="text-end"><?= actions_dropdown([
            ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('batches', 'view', ['id' => $bid])],
            ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('batches', 'form', ['id' => $bid])],
            ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('batches', 'print', ['id' => $bid]), 'blank' => true],
            ['label' => 'Add contracts', 'icon' => 'fa-plus', 'url' => url('contracts', 'index', ['batch' => $bid])],
            '-',
            ['label' => 'Delete', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('batches', 'delete'), 'fields' => ['id' => $bid],
             'confirm' => 'Delete batch “' . $b['bat_name'] . '”? The contracts themselves are kept; only the batch and its attachments are removed.'],
        ]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?= pagination($total, $state) ?>
