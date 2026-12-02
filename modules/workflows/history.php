<?php
$contractId = q_int('contract') ?? 0;
$c = contract_find($contractId) ?? not_found('Contract');
$workflows = workflows_for_contract($contractId);
$wfAtt = attachments_for_many('tb_contrat_workflow', array_column($workflows, 'cwo_id'));
$layout = 'print';
$pageTitle = 'Workflow history — ' . contract_ref($contractId);
$printSubtitle = 'Chronological workflow history (newest first)';
$printBack = url('contracts', 'view', ['id' => $contractId]) . '#tab-workflow';
?>
<section class="print-section">
  <table class="kv">
    <tr><th>Contract</th><td><?= e(contract_ref($contractId)) ?> — <?= e(contract_title($c)) ?></td><th>Status</th><td><?= e(CONTRACT_STATUSES[$c['status']][0]) ?></td></tr>
    <tr><th>Person</th><td><?= e(person_name($c)) ?></td><th>Period</th><td><?= fmt_date($c['pco_from']) ?> – <?= fmt_date($c['pco_to']) ?></td></tr>
  </table>
</section>
<section class="print-section">
  <h2>Workflow records (<?= count($workflows) ?>)</h2>
  <?php if (!$workflows): ?><p class="text-muted">No workflow records.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>#</th><th>Date</th><th>Institution</th><th>Sent</th><th>Due</th><th>Returned</th><th>State</th><th>Note</th><th>Attachments</th></tr></thead>
    <tbody>
    <?php foreach ($workflows as $i => $w): ?>
      <tr><td><?= count($workflows) - $i ?></td><td><?= fmt_date($w['wf_date']) ?></td><td><?= e($w['inst_descr'] ?: $w['inst_abrev']) ?></td>
        <td><?= fmt_date($w['cwo_sent_date']) ?></td><td><?= fmt_date($w['cwo_due_date']) ?></td><td><?= fmt_date($w['cwo_returned_date']) ?></td>
        <td><?= e(WORKFLOW_STATES[$w['state']][0]) ?></td><td><?= e($w['cwo_note']) ?></td>
        <td><?= implode('<br>', array_map(fn($a) => e($a['name']), $wfAtt[$w['cwo_id']] ?? [])) ?: '—' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
