<?php
require_post();
$batId = p_int('bat_id') ?? 0;
$batch = batch_find($batId);
$return = safe_return($_POST['return'] ?? null, url('batches', 'view', ['id' => $batId]));
if (!$batch) {
    flash('danger', 'Choose a batch to add the contracts to.');
    redirect($return);
}
$ids = [];
foreach ((array)($_POST['pco_ids'] ?? []) as $v) {
    if (is_string($v) && ctype_digit($v)) {
        $ids[] = (int)$v;
    }
}
// Free-text references ("CT-00012, 15")
$prefix = preg_quote((string)config('contract_ref_prefix'), '/');
foreach (preg_split('/[\s,;]+/', (string)($_POST['refs'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $ref) {
    if (preg_match('/^(?:' . $prefix . ')?0*(\d+)$/i', $ref, $m)) {
        $ids[] = (int)$m[1];
    }
}
if (!$ids) {
    flash('warning', 'No contracts were selected.');
    redirect($return);
}
[$added, $skipped] = batch_add_contracts($batId, $ids);
$msg = "$added contract" . ($added === 1 ? '' : 's') . ' added to “' . $batch['bat_name'] . '”.';
if ($skipped) {
    $msg .= " $skipped skipped (already in the batch or not found).";
}
flash($added ? 'success' : 'warning', $msg);
redirect(url('batches', 'view', ['id' => $batId]));
