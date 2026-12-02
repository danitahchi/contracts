<?php
$id = q_int('id') ?? 0;
$w = workflow_find($id) ?? not_found('Workflow record');
$attachments = attachments_for('tb_contrat_workflow', $id);
$layout = 'print';
$pageTitle = 'Workflow record #' . $id . ($w['pco_id'] ? ' — ' . contract_ref($w['pco_id']) : '');
$printSubtitle = 'Contract workflow record';
$printBack = url('workflows', 'view', ['id' => $id]);
?>
<section class="print-section">
  <h2>Contract</h2>
  <table class="kv">
    <tr><th>Reference</th><td><?= e(contract_ref($w['cwo_pco_id'])) ?></td><th>Contract type</th><td><?= e($w['type_descr']) ?: '—' ?></td></tr>
    <tr><th>Person</th><td><?= e(person_name($w)) ?></td><th>Contract period</th><td><?= fmt_date($w['pco_from']) ?> – <?= fmt_date($w['pco_to']) ?></td></tr>
  </table>
</section>
<section class="print-section">
  <h2>Workflow</h2>
  <table class="kv">
    <tr><th>Institution</th><td><?= e($w['inst_descr'] ?: $w['inst_abrev']) ?: '—' ?></td><th>State</th><td><?= e(WORKFLOW_STATES[$w['state']][0]) ?></td></tr>
    <tr><th>Sent date</th><td><?= fmt_date($w['cwo_sent_date']) ?></td><th>Due date</th><td><?= fmt_date($w['cwo_due_date']) ?></td></tr>
    <tr><th>Returned date</th><td><?= fmt_date($w['cwo_returned_date']) ?></td><th>Created</th><td><?= fmt_datetime($w['sys_date']) ?></td></tr>
    <tr><th>Note</th><td colspan="3"><?= e($w['cwo_note']) ?: '—' ?></td></tr>
  </table>
</section>
<section class="print-section"><h2>Attachments</h2><?= attachments_print_list($attachments) ?></section>
