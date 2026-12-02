<?php
$id = q_int('id');
$batch = $id ? batch_find($id) : null;
if ($id && !$batch) {
    not_found('Batch');
}
$errors = [];
$data = $batch ?? ['bat_date' => today()];
if (is_post()) {
    $v = batch_validate($_POST);
    $data = $v->data;
    $errors = $v->errors;
    if ($v->ok()) {
        $newId = batch_save($v->data, $id);
        flash('success', $id ? 'Batch updated.' : 'Batch created. Add contracts from the contract list.');
        redirect(url('batches', 'view', ['id' => $newId]));
    }
}
$pageTitle = $id ? 'Edit batch' : 'New batch';
$breadcrumbs = [['Contracts', url('contracts')], ['Batches', url('batches')]];
if ($batch) {
    $breadcrumbs[] = [$batch['bat_name'], url('batches', 'view', ['id' => $id])];
}
$breadcrumbs[] = [$id ? 'Edit' : 'New', null];
?>
<?= form_errors_alert($errors) ?>
<form method="post" class="card" novalidate style="max-width: 900px">
  <div class="card-body row g-3">
    <?= csrf_field() ?>
    <?= field_input('bat_name', 'Batch name', $data['bat_name'] ?? '', $errors, ['required' => true, 'col' => 'col-md-8', 'attrs' => ['maxlength' => 255, 'autofocus' => true]]) ?>
    <?= field_input('bat_date', 'Batch date', $data['bat_date'] ?? '', $errors, ['type' => 'date', 'col' => 'col-md-4']) ?>
    <?= field_textarea('bat_descr', 'Description', $data['bat_descr'] ?? '', $errors) ?>
    <?= form_buttons($id ? url('batches', 'view', ['id' => $id]) : url('batches'), $id ? 'Save changes' : 'Create batch') ?>
  </div>
</form>
