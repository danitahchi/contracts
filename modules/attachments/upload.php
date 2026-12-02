<?php
require_post();
$table = (string)($_POST['table'] ?? '');
$key = p_int('key') ?? 0;
if (!isset(ATTACHABLE[$table])) {
    throw new HttpException(400, 'Invalid attachment target.');
}
$return = safe_return($_POST['return'] ?? null, attachment_owner_url($table, $key));
$files = attachment_files_list($_FILES['files'] ?? null);

// When post_max_size is exceeded PHP discards the whole body (and the CSRF token would fail first).
if (!$files) {
    flash('warning', 'Choose at least one file to upload.');
    redirect($return);
}
$result = attachment_upload($table, $key, $files, trim((string)($_POST['note'] ?? '')));
if ($result['saved']) {
    flash('success', $result['saved'] . ' file' . ($result['saved'] === 1 ? '' : 's') . ' uploaded.');
}
foreach ($result['errors'] as $err) {
    flash('danger', 'Not uploaded: ' . $err);
}
redirect($return);
