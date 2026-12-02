<?php
$id = q_int('id');
$wf = $id ? workflow_find($id) : null;
if ($id && !$wf) {
    not_found('Workflow record');
}
$errors = [];
$data = $wf ?? ['cwo_pco_id' => q_int('contract'), 'cwo_sent_date' => today()];
$contractId = $data['cwo_pco_id'] ?? null;
$contract = $contractId ? contract_find((int)$contractId) : null;
if (!$id && q_int('contract') && !$contract) {
    not_found('Contract');
}

if (is_post()) {
    $v = workflow_validate($_POST);
    $data = $v->data;
    $errors = $v->errors;
    if ($v->ok()) {
        $newId = workflow_save($v->data, $id);
        flash('success', $id ? 'Workflow record updated.' : 'Workflow record added.');
        redirect(q('return') === 'view' || $id ? url('workflows', 'view', ['id' => $newId]) : url('contracts', 'view', ['id' => $v->data['cwo_pco_id']]) . '#tab-workflow');
    }
}

$pageTitle = $id ? 'Edit workflow record' : 'Add workflow record';
$breadcrumbs = [['Contracts', url('contracts')]];
if ($contract) {
    $breadcrumbs[] = [contract_ref($contract['pco_id']), url('contracts', 'view', ['id' => $contract['pco_id']]) . '#tab-workflow'];
} else {
    $breadcrumbs = [['Workflows', url('workflows')]];
}
$breadcrumbs[] = [$pageTitle, null];
$cancel = $id ? url('workflows', 'view', ['id' => $id]) : ($contract ? url('contracts', 'view', ['id' => $contract['pco_id']]) . '#tab-workflow' : url('workflows'));
?>
<?php if ($contract): ?>
<div class="alert alert-light border py-2"><i class="fa-solid fa-file-contract text-primary me-1"></i>
  Contract <a class="text-mono fw-semibold" href="<?= e(url('contracts', 'view', ['id' => $contract['pco_id']])) ?>"><?= e(contract_ref($contract['pco_id'])) ?></a>
  — <?= e(contract_title($contract)) ?> · <?= e(person_name($contract)) ?></div>
<?php endif; ?>
<?= form_errors_alert($errors) ?>
<form method="post" class="card" novalidate>
  <div class="card-body row g-3">
    <?= csrf_field() ?>
    <?php if ($contract && !$id): ?>
      <input type="hidden" name="cwo_pco_id" value="<?= (int)$contract['pco_id'] ?>">
    <?php else: ?>
      <?= field_select('cwo_pco_id', 'Contract', contract_options(), $data['cwo_pco_id'] ?? null, $errors, ['required' => true, 'placeholder' => '— Select contract —', 'filter' => true, 'col' => 'col-12']) ?>
    <?php endif; ?>
    <?= field_select('cwo_code_institution', 'Institution', lookup_options('code_institution'), $data['cwo_code_institution'] ?? null, $errors, ['placeholder' => '— None —', 'col' => 'col-md-6']) ?>
    <?= field_input('cwo_note', 'Note', $data['cwo_note'] ?? '', $errors, ['col' => 'col-md-6', 'attrs' => ['maxlength' => 50], 'help' => 'Short description (max. 50 characters).']) ?>
    <?= field_input('cwo_sent_date', 'Sent date', $data['cwo_sent_date'] ?? '', $errors, ['type' => 'date', 'col' => 'col-md-4']) ?>
    <?= field_input('cwo_due_date', 'Due date', $data['cwo_due_date'] ?? '', $errors, ['type' => 'date', 'col' => 'col-md-4']) ?>
    <?= field_input('cwo_returned_date', 'Returned date', $data['cwo_returned_date'] ?? '', $errors, ['type' => 'date', 'col' => 'col-md-4']) ?>
    <div class="col-12 form-text">Attachments can be added after saving, from the workflow record page.</div>
    <?= form_buttons($cancel, $id ? 'Save changes' : 'Add workflow record') ?>
  </div>
</form>
