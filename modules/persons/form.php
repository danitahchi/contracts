<?php
$id = q_int('id');
$person = $id ? person_find($id) : null;
if ($id && !$person) {
    not_found('Person');
}
$errors = [];
$data = $person ?? [];

if (is_post()) {
    $v = person_validate($_POST);
    $data = $v->data;
    $errors = $v->errors;
    if ($v->ok()) {
        $newId = person_save($v->data, $id);
        flash('success', $id ? 'Person updated.' : 'Person created.');
        redirect(url('persons', 'view', ['id' => $newId]));
    }
}

$pageTitle = $id ? 'Edit person' : 'Add new person';
$breadcrumbs = [['Persons', url('persons')]];
if ($person) {
    $breadcrumbs[] = [person_name($person), url('persons', 'view', ['id' => $id])];
}
$breadcrumbs[] = [$id ? 'Edit' : 'Add', null];
$cancel = $id ? url('persons', 'view', ['id' => $id]) : url('persons');
?>
<?= form_errors_alert($errors) ?>
<form method="post" class="card" novalidate>
  <div class="card-body row g-3">
    <?= csrf_field() ?>
    <?= field_input('per_lastname', 'Last name', $data['per_lastname'] ?? '', $errors, ['required' => true, 'col' => 'col-md-4', 'attrs' => ['maxlength' => 40, 'autofocus' => true]]) ?>
    <?= field_input('per_firstname', 'First name', $data['per_firstname'] ?? '', $errors, ['required' => true, 'col' => 'col-md-4', 'attrs' => ['maxlength' => 40]]) ?>
    <?= field_input('per_pathername', "Father's name", $data['per_pathername'] ?? '', $errors, ['col' => 'col-md-4', 'attrs' => ['maxlength' => 50]]) ?>
    <?= field_input('per_dob', 'Date of birth', $data['per_dob'] ?? '', $errors, ['type' => 'date', 'col' => 'col-md-3']) ?>
    <?= field_input('per_codemp', 'Employee code', $data['per_codemp'] ?? '', $errors, ['type' => 'number', 'col' => 'col-md-3', 'attrs' => ['min' => -32768, 'max' => 32767]]) ?>
    <?= field_input('per_ldap', 'LDAP ID', $data['per_ldap'] ?? '', $errors, ['type' => 'number', 'col' => 'col-md-3']) ?>
    <?= field_input('per_code_nation', 'Nationality code', $data['per_code_nation'] ?? '', $errors, ['type' => 'number', 'col' => 'col-md-3']) ?>
    <?= form_buttons($cancel, $id ? 'Save changes' : 'Create person') ?>
  </div>
</form>
