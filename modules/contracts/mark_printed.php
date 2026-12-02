<?php
require_post();
$id = p_int('id') ?? 0;
contract_find($id) ?? not_found('Contract');
contract_mark_printed($id);
flash('success', 'Contract ' . contract_ref($id) . ' marked as printed.');
redirect(safe_return($_POST['return'] ?? null, url('contracts', 'view', ['id' => $id])));
