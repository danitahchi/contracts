<?php
require_post();
$att = attachment_delete(p_int('id') ?? 0) ?? not_found('Attachment');
flash('success', 'Attachment “' . ($att['att_descr'] ?: 'file') . '” deleted.');
redirect(safe_return($_POST['return'] ?? null, attachment_owner_url((string)$att['att_tablename'], (int)$att['att_tablekey'])));
