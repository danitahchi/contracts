<?php
$id = q_int('id') ?? 0;
$d = detail_find($id) ?? not_found('Contract detail');
$c = contract_find((int)$d['cde_pco_id']);
$label = lookup_text(['code' => $d['cde_code_details'], 'descr' => $d['code_descr'], 'abrev' => $d['code_abrev']]);
$back = $c ? url('contracts', 'view', ['id' => $c['pco_id']]) . '#tab-details' : url('contracts');

$pageTitle = 'Detail: ' . $label;
$breadcrumbs = [['Contracts', url('contracts')]];
if ($c) {
    $breadcrumbs[] = [contract_ref($c['pco_id']), $back];
}
$breadcrumbs[] = ['Detail #' . $id, null];
$pageActions = '<a class="btn btn-primary" href="' . e(url('details', 'form', ['id' => $id])) . '"><i class="fa-solid fa-pen me-1"></i>Edit</a>'
    . '<a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="' . e(url('details', 'print', ['id' => $id])) . '"><i class="fa-solid fa-print me-1"></i>Print</a>'
    . post_button(url('details', 'delete'), 'Delete', 'fa-trash', 'btn btn-outline-danger', 'Delete this detail record and its attachments?', ['id' => $id, 'return' => $back]);
?>
<div class="row g-3">
  <div class="col-lg-5">
    <div class="card h-100"><div class="card-header"><i class="fa-solid fa-list-check me-1"></i>Contract detail</div>
      <div class="card-body"><dl class="details-list">
        <dt>Contract</dt><dd><?= $c ? '<a class="text-mono" href="' . e(url('contracts', 'view', ['id' => $c['pco_id']])) . '">' . e(contract_ref($c['pco_id'])) . '</a> · ' . e(contract_title($c)) : '<span class="text-danger">Missing contract #' . e($d['cde_pco_id']) . '</span>' ?></dd>
        <dt>Person</dt><dd><?= $c ? e(person_name($c)) : '—' ?></dd>
        <dt>Detail type</dt><dd><?= e($label) ?></dd>
        <dt>Data type</dt><dd><?= e($d['cde_datatype']) ?: '—' ?></dd>
        <dt>Value</dt><dd class="fw-semibold"><?= detail_display($d) ?></dd>
        <dt>Created</dt><dd><?= fmt_datetime($d['sys_date']) ?> <span class="small text-muted"><?= e($d['sys_user']) ?></span></dd>
        <dt>Last modified</dt><dd><?= fmt_datetime($d['sys_modif']) ?></dd>
      </dl></div></div>
  </div>
  <div class="col-lg-7">
    <div class="card h-100"><div class="card-body" id="attachments"><?= attachments_panel('tb_contract_details', $id) ?></div></div>
  </div>
</div>
