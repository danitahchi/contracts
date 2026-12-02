<?php
require_post();
$table = (string)($_POST['table'] ?? '');
$def = lookup_def($table);
$code = p_int('code') ?? 0;
lookup_find($table, $code) ?? not_found($def['single']);
$error = lookup_delete($table, $code);
flash($error ? 'danger' : 'success', $error ?? $def['single'] . ' deleted.');
redirect(url('settings', 'lookup', ['table' => $table]));
