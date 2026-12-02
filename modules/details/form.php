<?php
$id = q_int('id');
$detail = $id ? detail_find($id) : null;
if ($id && !$detail) {
    not_found('Contract detail');
}
$contractId = (int)($detail['cde_pco_id'] ?? q_int('contract') ?? p_int('cde_pco_id') ?? 0);
$contract = contract_find($contractId) ?? not_found('Contract');
$errors = [];
$data = $detail ?? ['cde_pco_id' => $contractId];

if (is_post()) {
    $_POST['cde_pco_id'] = (string)$contractId;
    $v = detail_validate($_POST);
    $data = $v->data;
    $errors = $v->errors;
    if ($v->ok()) {
        $newId = detail_save($v->data, $id);
        flash('success', $id ? 'Detail updated.' : 'Detail added. You can now attach files to it.');
        redirect($id ? url('contracts', 'view', ['id' => $contractId]) . '#tab-details' : url('details', 'view', ['id' => $newId]));
    }
}

$pageTitle = $id ? 'Edit contract detail' : 'Add contract detail';
$breadcrumbs = [['Contracts', url('contracts')], [contract_ref($contractId), url('contracts', 'view', ['id' => $contractId]) . '#tab-details'], [$pageTitle, null]];
$cancel = url('contracts', 'view', ['id' => $contractId]) . '#tab-details';
$hasTypes = lookup_rows('code_details') !== [];
?>
<div class="alert alert-light border py-2"><i class="fa-solid fa-file-contract text-primary me-1"></i>
  Contract <a class="text-mono fw-semibold" href="<?= e(url('contracts', 'view', ['id' => $contractId])) ?>"><?= e(contract_ref($contractId)) ?></a>
  — <?= e(contract_title($contract)) ?> · <?= e(person_name($contract)) ?></div>
<?php if (!$hasTypes): ?>
  <div class="alert alert-warning">No detail types are defined yet. <a href="<?= e(url('settings', 'lookup', ['table' => 'code_details'])) ?>">Add detail types in Settings</a> first.</div>
<?php endif; ?>
<?= form_errors_alert($errors) ?>
<form method="post" class="card" novalidate>
  <div class="card-body row g-3">
    <?= csrf_field() ?>
    <?= field_select('cde_code_details', 'Detail type', detail_type_options(), $data['cde_code_details'] ?? null, $errors, ['required' => true, 'placeholder' => '— Select detail type —', 'col' => 'col-md-6']) ?>
    <div class="col-md-6" id="detail-value-wrap">
      <label class="form-label" for="f_cde_value">Value</label>
      <div class="value-holder"><input type="text" class="form-control<?= isset($errors['cde_value']) ? ' is-invalid' : '' ?>" id="f_cde_value" name="cde_value" maxlength="255" value="<?= e($data['cde_value'] ?? '') ?>"></div>
      <div class="form-text value-hint"></div>
      <?= field_error($errors, 'cde_value') ?>
    </div>
    <?= form_buttons($cancel, $id ? 'Save changes' : 'Add detail') ?>
  </div>
</form>
