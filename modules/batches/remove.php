<?php
require_post();
$batId = p_int('bat_id') ?? 0;
$pcoId = p_int('pco_id') ?? 0;
batch_find($batId) ?? not_found('Batch');
$n = batch_remove_contract($batId, $pcoId);
flash($n ? 'success' : 'warning', $n ? contract_ref($pcoId) . ' removed from the batch.' : 'The contract was not in this batch.');
redirect(url('batches', 'view', ['id' => $batId]));
