<?php
$id = q_int('id') ?? 0;
$d = detail_find($id) ?? not_found('Contract detail');
$c = contract_find((int)$d['cde_pco_id']);
$attachments = attachments_for('tb_contract_details', $id);
$layout = 'print';
$pageTitle = 'Contract detail #' . $id . ' — ' . contract_ref($d['cde_pco_id']);
$printSubtitle = 'Contract additional detail';
$printBack = url('details', 'view', ['id' => $id]);
?>
<section class="print-section">
  <h2>Contract</h2>
  <table class="kv">
    <tr><th>Reference</th><td><?= e(contract_ref($d['cde_pco_id'])) ?></td><th>Contract</th><td><?= $c ? e(contract_title($c)) : '—' ?></td></tr>
    <tr><th>Person</th><td><?= $c ? e(person_name($c)) : '—' ?></td><th>Period</th><td><?= $c ? fmt_date($c['pco_from']) . ' – ' . fmt_date($c['pco_to']) : '—' ?></td></tr>
  </table>
</section>
<section class="print-section">
  <h2>Detail</h2>
  <table class="kv">
    <tr><th>Detail type</th><td><?= e($d['code_descr'] ?: $d['code_abrev']) ?></td><th>Value</th><td><?= detail_display($d) ?></td></tr>
    <tr><th>Created</th><td><?= fmt_datetime($d['sys_date']) ?></td><th>Last modified</th><td><?= fmt_datetime($d['sys_modif']) ?></td></tr>
  </table>
</section>
<section class="print-section"><h2>Attachments</h2><?= attachments_print_list($attachments) ?></section>
