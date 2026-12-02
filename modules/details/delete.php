<?php
require_post();
$id = p_int('id') ?? 0;
$d = detail_find($id) ?? not_found('Contract detail');
detail_delete($id);
flash('success', 'Detail deleted.');
$fallback = url('contracts', 'view', ['id' => $d['cde_pco_id']]) . '#tab-details';
$return = safe_return($_POST['return'] ?? null, $fallback);
redirect(preg_match('/[?&]m=details&a=(?:view|form)&id=' . $id . '(?:[&#]|$)/', $return) ? $fallback : $return);
