<?php
$id = q_int('id') ?? 0;
$c = contract_find($id) ?? not_found('Contract');
$ancestors = contract_ancestors($c);
$children = contract_children($id);
$workflows = workflows_for_contract($id);
$details = details_for_contract($id);
$attachments = attachments_for('tb_contract_person', $id);
$detailAtt = attachments_for_many('tb_contract_details', array_column($details, 'cde_id'));
$wfAtt = attachments_for_many('tb_contrat_workflow', array_column($workflows, 'cwo_id'));
$isSub = $c['pco_pco_id'] !== null;

$layout = 'print';
$pageTitle = ($isSub ? 'Subcontract ' : 'Contract ') . contract_ref($id) . ' — ' . contract_title($c);
$printSubtitle = $isSub ? 'Subcontract record' : 'Contract record';
$printBack = url('contracts', 'view', ['id' => $id]);
$printExtra = $c['pco_printed'] ? '<span class="small text-muted align-self-center">Printed ' . e(fmt_datetime($c['pco_printed_date'])) . '</span>'
    : post_button(url('contracts', 'mark_printed'), 'Mark as printed', 'fa-check', 'btn btn-outline-success btn-sm', null,
        ['id' => $id, 'return' => url('contracts', 'print', ['id' => $id])]);
?>
<section class="print-section">
  <h2>Contract</h2>
  <table class="kv">
    <tr><th>Reference</th><td><?= e(contract_ref($id)) ?></td><th>Status</th><td><?= e(CONTRACT_STATUSES[$c['status']][0]) ?></td></tr>
    <tr><th>Person</th><td><?= e(person_name($c)) ?><?= $c['per_codemp'] !== null ? ' (#' . e($c['per_codemp']) . ')' : '' ?></td><th>Contract type</th><td><?= e($c['type_descr'] ?: $c['type_abrev']) ?: '—' ?></td></tr>
    <tr><th>Institution</th><td><?= e($c['inst_descr'] ?: $c['inst_abrev']) ?: '—' ?></td><th>Function</th><td><?= e($c['fonc_descr']) ?: '—' ?></td></tr>
    <tr><th>From date</th><td><?= fmt_date($c['pco_from']) ?></td><th>To date</th><td><?= fmt_date($c['pco_to']) ?></td></tr>
    <tr><th>Termination date</th><td><?= fmt_date($c['pco_termination_date']) ?></td><th>Working hours</th><td><?= fmt_number($c['pco_horaire']) ?></td></tr>
    <tr><th>PSGENS</th><td><?= e($c['pco_psgens']) ?: '—' ?></td><th>Parent contract</th><td><?= $isSub ? e(contract_ref($c['pco_pco_id'])) : '— (main contract)' ?></td></tr>
    <tr><th>Printed</th><td><?= $c['pco_printed'] ? 'Yes, ' . fmt_datetime($c['pco_printed_date']) : 'No' ?></td><th>Canceled</th><td><?= $c['pco_canceled'] ? 'Yes, ' . fmt_datetime($c['pco_canceled_date']) : 'No' ?></td></tr>
    <tr><th>Created</th><td><?= fmt_datetime($c['sys_date']) ?> <?= e($c['sys_user']) ?></td><th>Last modified</th><td><?= fmt_datetime($c['sys_modif']) ?></td></tr>
    <?php if ($c['pco_observations']): ?><tr><th>Observations</th><td colspan="3"><?= nl2br(e($c['pco_observations'])) ?></td></tr><?php endif; ?>
  </table>
  <?php if ($ancestors): ?>
    <p class="small mt-2 mb-0"><strong>Hierarchy:</strong>
      <?php foreach ($ancestors as $a): ?><?= e(contract_ref($a['pco_id'])) ?> › <?php endforeach; ?><?= e(contract_ref($id)) ?></p>
  <?php endif; ?>
</section>

<section class="print-section">
  <h2>Subcontracts (<?= count($children) ?>)</h2>
  <?php if (!$children): ?><p class="text-muted small">None.</p><?php else: ?>
  <table class="grid"><thead><tr><th>Reference</th><th>Contract</th><th>Person</th><th>From</th><th>To</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($children as $s): ?>
    <tr><td><?= e(contract_ref($s['pco_id'])) ?></td><td><?= e(contract_title($s)) ?></td><td><?= e(person_name($s)) ?></td>
      <td><?= fmt_date($s['pco_from']) ?></td><td><?= fmt_date($s['pco_to']) ?></td><td><?= e(CONTRACT_STATUSES[$s['status']][0]) ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
</section>

<section class="print-section">
  <h2>Contract details (<?= count($details) ?>)</h2>
  <?php if (!$details): ?><p class="text-muted small">None.</p><?php else: ?>
  <table class="grid"><thead><tr><th>Detail</th><th>Value</th><th>Created</th><th>Attachments</th></tr></thead><tbody>
  <?php foreach ($details as $d): ?>
    <tr><td><?= e($d['code_descr'] ?: $d['code_abrev']) ?></td><td><?= detail_display($d) ?></td><td><?= fmt_date($d['sys_date']) ?></td>
      <td><?= implode('<br>', array_map(fn($a) => e($a['name']), $detailAtt[$d['cde_id']] ?? [])) ?: '—' ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
</section>

<section class="print-section">
  <h2>Workflow history (<?= count($workflows) ?>)</h2>
  <?php if (!$workflows): ?><p class="text-muted small">None.</p><?php else: ?>
  <table class="grid"><thead><tr><th>Date</th><th>Institution</th><th>Sent</th><th>Due</th><th>Returned</th><th>State</th><th>Note</th><th>Attachments</th></tr></thead><tbody>
  <?php foreach ($workflows as $w): ?>
    <tr><td><?= fmt_date($w['wf_date']) ?></td><td><?= e($w['inst_descr'] ?: $w['inst_abrev']) ?></td><td><?= fmt_date($w['cwo_sent_date']) ?></td>
      <td><?= fmt_date($w['cwo_due_date']) ?></td><td><?= fmt_date($w['cwo_returned_date']) ?></td><td><?= e(WORKFLOW_STATES[$w['state']][0]) ?></td>
      <td><?= e($w['cwo_note']) ?></td><td><?= implode('<br>', array_map(fn($a) => e($a['name']), $wfAtt[$w['cwo_id']] ?? [])) ?: '—' ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php endif; ?>
</section>

<section class="print-section">
  <h2>Attachments</h2>
  <?= attachments_print_list($attachments) ?>
</section>

<div class="signature-row"><div>Prepared by</div><div>Approved by</div><div>Person</div></div>
