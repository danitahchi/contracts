<?php
$id = q_int('id') ?? p_int('id') ?? 0;
$c = contract_find($id) ?? not_found('Contract');
$errors = [];
$memberOf = array_column(batches_for_contract($id), 'bat_id');

if (is_post()) {
    $batId = p_int('bat_id');
    $newName = trim((string)($_POST['new_batch'] ?? ''));
    if ($newName !== '') {
        $v = batch_validate(['bat_name' => $newName, 'bat_date' => today()]);
        if ($v->ok()) {
            $batId = batch_save($v->data, null);
        } else {
            $errors['new_batch'] = $v->errors['bat_name'] ?? 'Invalid batch name.';
        }
    } elseif (!$batId || !batch_find($batId)) {
        $errors['bat_id'] = 'Choose a batch or enter a name for a new one.';
    }
    if (!$errors) {
        [$added] = batch_add_contracts($batId, [$id]);
        flash($added ? 'success' : 'info', $added ? 'Contract added to the batch.' : 'The contract is already in this batch.');
        redirect(url('batches', 'view', ['id' => $batId]));
    }
}

$pageTitle = 'Add ' . contract_ref($id) . ' to a batch';
$breadcrumbs = [['Contracts', url('contracts')], [contract_ref($id), url('contracts', 'view', ['id' => $id])], ['Add to batch', null]];
$options = [];
foreach (batch_options() as $bid => $label) {
    $options[$bid] = $label . (in_array($bid, $memberOf) ? ' — already contains this contract' : '');
}
?>
<div class="card" style="max-width: 720px">
  <div class="card-body">
    <p class="mb-3"><span class="text-mono fw-semibold"><?= e(contract_ref($id)) ?></span> · <?= e(contract_title($c)) ?> · <?= e(person_name($c)) ?></p>
    <form method="post" class="row g-3" novalidate>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <?= field_select('bat_id', 'Existing batch', $options, $_POST['bat_id'] ?? null, $errors, ['placeholder' => '— Choose batch —', 'col' => 'col-12']) ?>
      <div class="col-12 text-center text-muted small">— or —</div>
      <?= field_input('new_batch', 'Create a new batch named', $_POST['new_batch'] ?? '', $errors, ['col' => 'col-12', 'attrs' => ['maxlength' => 255]]) ?>
      <?= form_buttons(url('contracts', 'view', ['id' => $id]), 'Add to batch') ?>
    </form>
  </div>
</div>
