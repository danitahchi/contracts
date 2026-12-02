<?php
$id = q_int('id') ?? 0;
$w = workflow_find($id) ?? not_found('Workflow record');

$pageTitle = 'Workflow record #' . $id;
$breadcrumbs = [['Contracts', url('contracts')]];
if ($w['pco_id']) {
    $breadcrumbs[] = [contract_ref($w['pco_id']), url('contracts', 'view', ['id' => $w['pco_id']]) . '#tab-workflow'];
}
$breadcrumbs[] = ['Workflow #' . $id, null];
$back = $w['pco_id'] ? url('contracts', 'view', ['id' => $w['pco_id']]) . '#tab-workflow' : url('workflows');
$pageActions = '<a class="btn btn-primary" href="' . e(url('workflows', 'form', ['id' => $id])) . '"><i class="fa-solid fa-pen me-1"></i>Edit</a>'
    . '<a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="' . e(url('workflows', 'print', ['id' => $id])) . '"><i class="fa-solid fa-print me-1"></i>Print</a>'
    . post_button(url('workflows', 'delete'), 'Delete', 'fa-trash', 'btn btn-outline-danger', 'Delete this workflow record and its attachments?', ['id' => $id, 'return' => $back]);
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-header"><i class="fa-solid fa-route me-1"></i>Workflow record</div>
      <div class="card-body"><dl class="details-list">
        <dt>State</dt><dd><?= workflow_badge($w['state']) ?></dd>
        <dt>Contract</dt><dd><?= $w['pco_id'] ? '<a class="text-mono" href="' . e(url('contracts', 'view', ['id' => $w['pco_id']])) . '">' . e(contract_ref($w['pco_id'])) . '</a> · ' . e($w['type_descr']) : '—' ?></dd>
        <dt>Person</dt><dd><?= $w['per_id'] ? '<a href="' . e(url('persons', 'view', ['id' => $w['per_id']])) . '">' . e(person_name($w)) . '</a>' : '—' ?></dd>
        <dt>Institution</dt><dd><?= e($w['inst_descr'] ?: $w['inst_abrev']) ?: '—' ?></dd>
        <dt>Sent date</dt><dd><?= fmt_date($w['cwo_sent_date']) ?></dd>
        <dt>Due date</dt><dd><?= fmt_date($w['cwo_due_date']) ?><?php
          $left = $w['state'] !== 'returned' ? days_until($w['cwo_due_date']) : null;
          if ($left !== null) echo ' <span class="small ' . ($left < 0 ? 'text-danger' : 'text-muted') . '">(' . ($left < 0 ? abs($left) . ' days overdue' : "in $left days") . ')</span>'; ?></dd>
        <dt>Returned date</dt><dd><?= fmt_date($w['cwo_returned_date']) ?></dd>
        <dt>Note</dt><dd><?= e($w['cwo_note']) ?: '—' ?></dd>
        <dt>Created</dt><dd><?= fmt_datetime($w['sys_date']) ?> <span class="small text-muted"><?= e($w['sys_user']) ?></span></dd>
        <dt>Last modified</dt><dd><?= fmt_datetime($w['sys_modif']) ?></dd>
      </dl></div></div>
  </div>
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body" id="attachments"><?= attachments_panel('tb_contrat_workflow', $id) ?></div></div>
  </div>
</div>
