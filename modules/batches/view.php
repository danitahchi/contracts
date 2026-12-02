<?php
$id = q_int('id') ?? 0;
$b = batch_find($id) ?? not_found('Batch');
$contracts = batch_contracts($id);
$byStatus = array_count_values(array_column($contracts, 'status'));

$pageTitle = 'Batch: ' . $b['bat_name'];
$breadcrumbs = [['Contracts', url('contracts')], ['Batches', url('batches')], [$b['bat_name'], null]];
$pageActions = '<a class="btn btn-primary" href="' . e(url('contracts', 'index', ['batch' => $id])) . '"><i class="fa-solid fa-plus me-1"></i>Add contracts</a>'
    . '<a class="btn btn-outline-secondary" href="' . e(url('batches', 'form', ['id' => $id])) . '"><i class="fa-solid fa-pen me-1"></i>Edit</a>'
    . '<a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="' . e(url('batches', 'print', ['id' => $id])) . '"><i class="fa-solid fa-print me-1"></i>Print</a>'
    . post_button(url('batches', 'delete'), 'Delete', 'fa-trash', 'btn btn-outline-danger', 'Delete this batch? The contracts themselves are kept.', ['id' => $id]);
?>
<div class="row g-3 mb-3">
  <div class="col-lg-4">
    <div class="card h-100"><div class="card-header"><i class="fa-solid fa-layer-group me-1"></i>Batch information</div>
      <div class="card-body"><dl class="details-list">
        <dt>Name</dt><dd class="fw-semibold"><?= e($b['bat_name']) ?></dd>
        <dt>Batch date</dt><dd><?= fmt_date($b['bat_date']) ?></dd>
        <dt>Contracts</dt><dd><span class="badge text-bg-primary"><?= count($contracts) ?></span>
          <?php foreach ($byStatus as $st => $n): ?> <?= status_badge($st) ?> <?= $n ?><?php endforeach; ?></dd>
        <dt>Description</dt><dd><?= $b['bat_descr'] ? nl2br(e($b['bat_descr'])) : '—' ?></dd>
        <dt>Created</dt><dd><?= fmt_datetime($b['sys_date']) ?> <span class="small text-muted"><?= e($b['sys_user']) ?></span></dd>
        <dt>Last modified</dt><dd><?= fmt_datetime($b['sys_modif']) ?></dd>
      </dl></div></div>
  </div>
  <div class="col-lg-8">
    <div class="card h-100"><div class="card-body" id="attachments"><?= attachments_panel('tb_batches', $id) ?></div></div>
  </div>
</div>
<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="fa-solid fa-file-contract me-1"></i>Contracts in this batch</span>
    <form method="post" action="<?= e(url('batches', 'add')) ?>" class="d-flex gap-2">
      <?= csrf_field() ?><input type="hidden" name="bat_id" value="<?= $id ?>">
      <input type="text" name="refs" class="form-control form-control-sm" placeholder="Add by reference, e.g. <?= e(contract_ref(12)) ?>, 15" aria-label="Contract references to add" style="min-width: 240px">
      <button class="btn btn-sm btn-outline-primary text-nowrap"><i class="fa-solid fa-plus me-1"></i>Add</button>
    </form>
  </div>
  <div class="card-body p-0">
  <?php if (!$contracts): ?>
    <div class="p-3"><?= empty_state('This batch has no contracts yet. Use “Add contracts” to select them from the contract list.', 'fa-file-contract') ?></div>
  <?php else: ?>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
      <thead><tr><th>Reference</th><th>Person</th><th>Contract</th><th>From</th><th>To</th><th>Status</th><th>Added</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($contracts as $c): $cid = (int)$c['pco_id']; ?>
        <tr>
          <td><a class="text-mono" href="<?= e(url('contracts', 'view', ['id' => $cid])) ?>"><?= e(contract_ref($cid)) ?></a></td>
          <td><?= e(person_name($c)) ?></td>
          <td><?= e(contract_title($c)) ?></td>
          <td class="text-nowrap"><?= fmt_date($c['pco_from']) ?></td>
          <td class="text-nowrap"><?= fmt_date($c['pco_to']) ?></td>
          <td><?= status_badge($c['status']) ?></td>
          <td class="small text-muted text-nowrap"><?= fmt_datetime($c['added_date']) ?></td>
          <td class="text-end text-nowrap">
            <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('contracts', 'view', ['id' => $cid])) ?>" title="View"><i class="fa-solid fa-eye"></i></a>
            <?= post_button(url('batches', 'remove'), 'Remove', 'fa-xmark', 'btn btn-sm btn-outline-danger', 'Remove ' . contract_ref($cid) . ' from this batch? The contract itself is not deleted.', ['bat_id' => $id, 'pco_id' => $cid]) ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
  </div>
</div>
