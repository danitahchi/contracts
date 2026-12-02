<?php
require_post();
$id = p_int('id') ?? 0;
$w = workflow_find($id) ?? not_found('Workflow record');
workflow_delete($id);
flash('success', 'Workflow record deleted.');
$fallback = $w['cwo_pco_id'] ? url('contracts', 'view', ['id' => $w['cwo_pco_id']]) . '#tab-workflow' : url('workflows');
$return = safe_return($_POST['return'] ?? null, $fallback);
redirect(preg_match('/[?&]m=workflows&a=(?:view|form)&id=' . $id . '(?:[&#]|$)/', $return) ? $fallback : $return);
