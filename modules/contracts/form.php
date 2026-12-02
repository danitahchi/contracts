<?php
$id = q_int('id');
$contract = $id ? contract_find($id) : null;
if ($id && !$contract) {
    not_found('Contract');
}
$parentId = $id ? ($contract['pco_pco_id'] !== null ? (int)$contract['pco_pco_id'] : null) : q_int('parent');
$parent = $parentId ? contract_find($parentId) : null;
if (!$id && q_int('parent') && !$parent) {
    not_found('Parent contract');
}

$errors = [];
if ($contract) {
    $data = $contract;
} else {
    // Defaults for a new (sub)contract: inherit person, institution, type and function from the parent.
    $data = ['pco_per_id' => q_int('person') ?? ($parent['pco_per_id'] ?? null), 'pco_pco_id' => $parentId, 'pco_from' => today()];
    if ($parent) {
        foreach (['pco_code_institution', 'pco_code_contracttype', 'pco_code_fonction', 'pco_horaire'] as $k) {
            $data[$k] = $parent[$k];
        }
    }
}

if (is_post()) {
    $v = contract_validate($_POST, $id);
    $data = $v->data;
    $errors = $v->errors;
    if ($v->ok()) {
        $newId = contract_save($v->data, $id);
        flash('success', ($id ? 'Contract updated: ' : 'Contract created: ') . contract_ref($newId));
        redirect(url('contracts', 'view', ['id' => $newId]));
    }
}

$isSub = !empty($data['pco_pco_id']);
$pageTitle = $id ? 'Edit contract ' . contract_ref($id) : ($parent ? 'New subcontract of ' . contract_ref($parentId) : 'Add new contract');
$breadcrumbs = [['Contracts', url('contracts')]];
if ($parent && !$id) {
    $breadcrumbs[] = [contract_ref($parentId), url('contracts', 'view', ['id' => $parentId])];
}
if ($id) {
    $breadcrumbs[] = [contract_ref($id), url('contracts', 'view', ['id' => $id])];
}
$breadcrumbs[] = [$id ? 'Edit' : ($parent ? 'New subcontract' : 'Add'), null];
$cancel = $id ? url('contracts', 'view', ['id' => $id]) : ($parent ? url('contracts', 'view', ['id' => $parentId]) : url('contracts'));

$typeOptions = [];
foreach (lookup_rows('code_contracttype') as $r) {
    $typeOptions[$r['code']] = ['label' => lookup_text($r), 'data' => ['psgens' => (string)$r['psgens']]];
}
$exclude = $id ? [$id, ...contract_descendant_ids($id)] : [];
?>
<?php if ($parent): ?>
<div class="alert alert-light border d-flex align-items-center gap-2 py-2">
  <i class="fa-solid fa-sitemap text-primary"></i>
  <span><?= $id ? 'Subcontract of' : 'This subcontract will be linked to' ?> <a class="fw-semibold" href="<?= e(url('contracts', 'view', ['id' => $parentId])) ?>"><?= e(contract_ref($parentId)) ?></a>
    — <?= e(contract_title($parent)) ?> · <?= e(person_name($parent)) ?> · <?= fmt_date($parent['pco_from']) ?> – <?= fmt_date($parent['pco_to']) ?></span>
</div>
<?php endif; ?>
<?= form_errors_alert($errors) ?>
<form method="post" class="card" novalidate>
  <?= csrf_field() ?>
  <div class="card-body">
    <h2 class="h6 text-uppercase text-muted mb-3">Parties &amp; classification</h2>
    <div class="row g-3">
      <?= field_select('pco_per_id', 'Person', person_options(), $data['pco_per_id'] ?? null, $errors, ['required' => true, 'placeholder' => '— Select person —', 'filter' => true, 'col' => 'col-md-6']) ?>
      <?= field_select('pco_pco_id', 'Parent contract (for subcontracts)', contract_options($exclude), $data['pco_pco_id'] ?? null, $errors,
          ['placeholder' => '— None (main contract) —', 'filter' => true, 'col' => 'col-md-6', 'help' => 'Leave empty for a main contract.']) ?>
      <?= field_select('pco_code_contracttype', 'Contract type', $typeOptions, $data['pco_code_contracttype'] ?? null, $errors, ['required' => true, 'placeholder' => '— Select type —', 'col' => 'col-md-4']) ?>
      <?= field_select('pco_code_institution', 'Institution', lookup_options('code_institution'), $data['pco_code_institution'] ?? null, $errors, ['placeholder' => '— None —', 'col' => 'col-md-4']) ?>
      <?= field_select('pco_code_fonction', 'Function / role', lookup_options('code_fonction'), $data['pco_code_fonction'] ?? null, $errors, ['placeholder' => '— None —', 'col' => 'col-md-4']) ?>
      <?= field_input('pco_psgens', 'PSGENS', $data['pco_psgens'] ?? '', $errors, ['col' => 'col-md-8', 'attrs' => ['maxlength' => 255], 'help' => 'Reference field from the original database; defaults from the contract type.']) ?>
      <?= field_input('pco_horaire', 'Working hours', $data['pco_horaire'] ?? '', $errors, ['type' => 'number', 'col' => 'col-md-4', 'attrs' => ['step' => 'any', 'min' => 0]]) ?>
    </div>
    <h2 class="h6 text-uppercase text-muted mt-4 mb-3">Dates</h2>
    <div class="row g-3">
      <?= field_input('pco_from', 'From date', $data['pco_from'] ?? '', $errors, ['type' => 'date', 'required' => true, 'col' => 'col-md-4']) ?>
      <?= field_input('pco_to', 'To date', $data['pco_to'] ?? '', $errors, ['type' => 'date', 'col' => 'col-md-4', 'help' => 'Leave empty for an open-ended contract.']) ?>
      <?= field_input('pco_termination_date', 'Termination date', $data['pco_termination_date'] ?? '', $errors, ['type' => 'date', 'col' => 'col-md-4', 'help' => 'Early end of the contract, if any.']) ?>
    </div>
    <h2 class="h6 text-uppercase text-muted mt-4 mb-3">Status flags</h2>
    <div class="row g-3">
      <?= field_check('pco_printed', 'Contract printed', !empty($data['pco_printed']), ['col' => 'col-md-3', 'attrs' => ['data-toggles' => '#f_pco_printed_date']]) ?>
      <?= field_input('pco_printed_date', 'Printed on', dt_local($data['pco_printed_date'] ?? null), $errors, ['type' => 'datetime-local', 'col' => 'col-md-3', 'help' => 'Defaults to now when left empty.']) ?>
      <?= field_check('pco_canceled', 'Contract canceled', !empty($data['pco_canceled']), ['col' => 'col-md-3', 'attrs' => ['data-toggles' => '#f_pco_canceled_date']]) ?>
      <?= field_input('pco_canceled_date', 'Canceled on', dt_local($data['pco_canceled_date'] ?? null), $errors, ['type' => 'datetime-local', 'col' => 'col-md-3', 'help' => 'Defaults to now when left empty.']) ?>
    </div>
    <h2 class="h6 text-uppercase text-muted mt-4 mb-3">Notes</h2>
    <div class="row g-3">
      <?= field_textarea('pco_observations', 'Observations', $data['pco_observations'] ?? '', $errors, ['rows' => 5]) ?>
      <?= form_buttons($cancel, $id ? 'Save changes' : ($isSub ? 'Create subcontract' : 'Create contract')) ?>
    </div>
  </div>
</form>
