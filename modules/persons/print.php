<?php
$id = q_int('id') ?? 0;
$person = person_find($id) ?? not_found('Person');
$contracts = contracts_for_person($id);
$attachments = attachments_for('tb_person', $id);

$layout = 'print';
$pageTitle = 'Person: ' . person_name($person);
$printSubtitle = 'Person record and contract list';
$printBack = url('persons', 'view', ['id' => $id]);
?>
<section class="print-section">
  <h2>Personal information</h2>
  <table class="kv">
    <tr><th>Person ID</th><td><?= $id ?></td><th>Employee code</th><td><?= e($person['per_codemp']) ?: '—' ?></td></tr>
    <tr><th>Last name</th><td><?= e($person['per_lastname']) ?></td><th>First name</th><td><?= e($person['per_firstname']) ?></td></tr>
    <tr><th>Father's name</th><td><?= e($person['per_pathername']) ?: '—' ?></td><th>Date of birth</th><td><?= fmt_date($person['per_dob']) ?></td></tr>
    <tr><th>LDAP ID</th><td><?= e($person['per_ldap']) ?: '—' ?></td><th>Nationality code</th><td><?= e($person['per_code_nation']) ?: '—' ?></td></tr>
  </table>
</section>
<section class="print-section">
  <h2>Contracts (<?= count($contracts) ?>)</h2>
  <?php if (!$contracts): ?><p class="text-muted">No contracts.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>Reference</th><th>Contract</th><th>Function</th><th>Hours</th><th>From</th><th>To</th><th>Termination</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($contracts as $c): ?>
      <tr>
        <td><?= e(contract_ref($c['pco_id'])) ?><?= $c['pco_pco_id'] ? '<br><small>sub of ' . e(contract_ref($c['pco_pco_id'])) . '</small>' : '' ?></td>
        <td><?= e(contract_title($c)) ?></td>
        <td><?= e($c['fonc_descr']) ?></td>
        <td><?= fmt_number($c['pco_horaire']) ?></td>
        <td><?= fmt_date($c['pco_from']) ?></td>
        <td><?= fmt_date($c['pco_to']) ?></td>
        <td><?= fmt_date($c['pco_termination_date']) ?></td>
        <td><?= e(CONTRACT_STATUSES[$c['status']][0]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<section class="print-section">
  <h2>Attachments</h2>
  <?= attachments_print_list($attachments) ?>
</section>
