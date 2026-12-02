<?php
$id = q_int('id') ?? 0;
$b = batch_find($id) ?? not_found('Batch');
$contracts = batch_contracts($id);
$attachments = attachments_for('tb_batches', $id);
$layout = 'print';
$pageTitle = 'Batch: ' . $b['bat_name'];
$printSubtitle = 'Contract batch';
$printBack = url('batches', 'view', ['id' => $id]);
?>
<section class="print-section">
  <table class="kv">
    <tr><th>Batch</th><td><?= e($b['bat_name']) ?> (#<?= $id ?>)</td><th>Batch date</th><td><?= fmt_date($b['bat_date']) ?></td></tr>
    <tr><th>Contracts</th><td><?= count($contracts) ?></td><th>Created</th><td><?= fmt_datetime($b['sys_date']) ?></td></tr>
    <?php if ($b['bat_descr']): ?><tr><th>Description</th><td colspan="3"><?= nl2br(e($b['bat_descr'])) ?></td></tr><?php endif; ?>
  </table>
</section>
<section class="print-section">
  <h2>Contracts</h2>
  <?php if (!$contracts): ?><p class="text-muted">No contracts in this batch.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>#</th><th>Reference</th><th>Person</th><th>Emp. code</th><th>Contract</th><th>Function</th><th>From</th><th>To</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($contracts as $i => $c): ?>
      <tr><td><?= $i + 1 ?></td><td><?= e(contract_ref($c['pco_id'])) ?></td><td><?= e(person_name($c)) ?></td><td><?= e($c['per_codemp']) ?></td>
        <td><?= e(contract_title($c)) ?></td><td><?= e($c['fonc_descr']) ?></td><td><?= fmt_date($c['pco_from']) ?></td><td><?= fmt_date($c['pco_to']) ?></td>
        <td><?= e(CONTRACT_STATUSES[$c['status']][0]) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<section class="print-section"><h2>Attachments</h2><?= attachments_print_list($attachments) ?></section>
