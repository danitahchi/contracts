<?php
require_post();
$id = p_int('id') ?? 0;
$c = contract_find($id) ?? not_found('Contract');
$error = contract_delete($id);
if ($error) {
    flash('danger', $error);
    redirect(url('contracts', 'view', ['id' => $id]) . '#tab-subcontracts');
}
flash('success', 'Contract ' . contract_ref($id) . ' deleted.');
$fallback = $c['pco_pco_id'] ? url('contracts', 'view', ['id' => $c['pco_pco_id']]) . '#tab-subcontracts' : url('contracts');
$return = safe_return($_POST['return'] ?? null, $fallback);
// Never return to the deleted contract's own page.
if (preg_match('/[?&]m=contracts&a=(?:view|form)&id=' . $id . '(?:[&#]|$)/', $return)) {
    $return = $fallback;
}
redirect($return);
