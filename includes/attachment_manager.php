<?php
declare(strict_types=1);

/*
 * Universal attachment manager built on tb_attachments (polymorphic: att_tablename + att_tablekey).
 * Column usage:
 *   att_filepath  stored file, relative to the upload dir: YYYY/MM/<32 hex>.<ext> (server-generated)
 *   att_filetype  detected MIME type
 *   att_descr     original file name (shown and used for downloads)
 *   att_note      optional note entered at upload
 *   att_date      upload timestamp (Y-m-d H:i:s; the column is VARCHAR in the schema)
 * File size is read from disk, so no schema change is needed.
 */

const ATTACHABLE = [
    'tb_person'           => ['pk' => 'per_id', 'label' => 'Person',          'module' => 'persons'],
    'tb_contract_person'  => ['pk' => 'pco_id', 'label' => 'Contract',        'module' => 'contracts'],
    'tb_contrat_workflow' => ['pk' => 'cwo_id', 'label' => 'Workflow record', 'module' => 'workflows'],
    'tb_contract_details' => ['pk' => 'cde_id', 'label' => 'Contract detail', 'module' => 'details'],
    'tb_batches'          => ['pk' => 'bat_id', 'label' => 'Batch',           'module' => 'batches'],
];

function attachment_owner_url(string $table, int $key): string
{
    $def = ATTACHABLE[$table] ?? null;
    return $def ? url($def['module'], 'view', ['id' => $key]) : url('attachments');
}

function attachment_record_exists(string $table, int $key): bool
{
    $def = ATTACHABLE[$table] ?? null;
    return $def !== null && (bool)db_value('SELECT 1 FROM ' . db_ident($table) . ' WHERE ' . db_ident($def['pk']) . ' = ?', [$key]);
}

function attachments_for(string $table, int $key): array
{
    return attachments_decorate(db_all('SELECT * FROM tb_attachments WHERE att_tablename = ? AND att_tablekey = ? ORDER BY sys_date DESC, att_id DESC', [$table, $key]));
}

/** Attachments for many records at once: key => rows (avoids N+1 queries). */
function attachments_for_many(string $table, array $keys): array
{
    $keys = array_values(array_unique(array_map('intval', $keys)));
    if (!$keys) {
        return [];
    }
    $out = [];
    $rows = db_all('SELECT * FROM tb_attachments WHERE att_tablename = ? AND att_tablekey IN ' . db_in($keys) . ' ORDER BY sys_date DESC, att_id DESC', [$table, ...$keys]);
    foreach (attachments_decorate($rows) as $r) {
        $out[$r['att_tablekey']][] = $r;
    }
    return $out;
}

function attachment_find(int $id): ?array
{
    $r = db_one('SELECT * FROM tb_attachments WHERE att_id = ?', [$id]);
    return $r ? attachments_decorate([$r])[0] : null;
}

/** Add computed fields: name, ext, size, exists, previewable. */
function attachments_decorate(array $rows): array
{
    foreach ($rows as &$r) {
        $path = attachment_abs_path($r['att_filepath']);
        $name = trim((string)$r['att_descr']) !== '' ? (string)$r['att_descr'] : basename(str_replace('\\', '/', (string)$r['att_filepath']));
        $r['name'] = $name !== '' ? $name : 'attachment-' . $r['att_id'];
        $r['ext'] = strtolower(pathinfo((string)$r['att_filepath'], PATHINFO_EXTENSION));
        $r['exists'] = $path !== null;
        $r['size'] = $path !== null ? filesize($path) : null;
        $r['previewable'] = $path !== null && in_array($r['ext'], config('preview_types'), true);
    }
    return $rows;
}

function attachment_upload_root(): string
{
    $dir = (string)config('upload_dir');
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Upload directory cannot be created.');
    }
    return (string)realpath($dir);
}

/**
 * Resolve a stored relative path to an absolute path inside the upload dir.
 * Returns null for missing files, legacy/external paths or anything outside the upload dir.
 */
function attachment_abs_path(?string $rel): ?string
{
    if ($rel === null || !preg_match('#^\d{4}/\d{2}/[a-f0-9]{32}\.[a-z0-9]{1,8}$#', $rel)) {
        return null;
    }
    $root = attachment_upload_root();
    $full = realpath($root . '/' . $rel);
    if ($full === false || !str_starts_with($full, $root . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return null;
    }
    return $full;
}

function attachment_upload_error(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'the file is larger than the server allows',
        UPLOAD_ERR_PARTIAL => 'the file was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'no file was sent',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'the server could not store the file',
        UPLOAD_ERR_EXTENSION => 'the upload was blocked by the server',
        default => 'unknown upload error',
    };
}

/** Normalise $_FILES['x'] (single or multiple) into a list. */
function attachment_files_list(?array $f): array
{
    if (!$f || !isset($f['name'])) {
        return [];
    }
    if (!is_array($f['name'])) {
        return [$f];
    }
    $list = [];
    foreach ($f['name'] as $i => $name) {
        $list[] = ['name' => $name, 'type' => $f['type'][$i] ?? '', 'tmp_name' => $f['tmp_name'][$i] ?? '', 'error' => $f['error'][$i] ?? UPLOAD_ERR_NO_FILE, 'size' => $f['size'][$i] ?? 0];
    }
    return $list;
}

/** Clean an original file name for display/download (no paths, control chars). */
function attachment_clean_name(string $name): string
{
    $name = basename(str_replace('\\', '/', $name));
    $name = preg_replace('/[\x00-\x1F\x7F"<>:\/\\\\|?*]+/u', '_', $name) ?? 'file';
    $name = trim($name, " .");
    if (mb_strlen($name) > 200) {
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $name = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 190) . ($ext !== '' ? ".$ext" : '');
    }
    return $name !== '' ? $name : 'file';
}

/**
 * Validate and store uploaded files for a record.
 * Returns ['saved' => int, 'errors' => string[]]. Files are moved first, then rows are
 * inserted in one transaction; on database failure the moved files are removed again.
 */
function attachment_upload(string $table, int $key, array $files, ?string $note): array
{
    if (!isset(ATTACHABLE[$table]) || !attachment_record_exists($table, $key)) {
        throw new HttpException(404, 'The record to attach files to was not found.');
    }
    $types = config('upload_types');
    $max = (int)config('upload_max_bytes');
    $root = attachment_upload_root();
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $errors = [];
    $stored = [];

    foreach ($files as $f) {
        $orig = attachment_clean_name((string)$f['name']);
        if ((int)$f['error'] !== UPLOAD_ERR_OK) {
            if ((int)$f['error'] !== UPLOAD_ERR_NO_FILE) {
                $errors[] = "$orig: " . attachment_upload_error((int)$f['error']) . '.';
            }
            continue;
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            $errors[] = "$orig: invalid upload.";
            continue;
        }
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!isset($types[$ext])) {
            $errors[] = "$orig: file type .$ext is not allowed. Allowed: " . implode(', ', array_keys($types)) . '.';
            continue;
        }
        $size = (int)filesize($f['tmp_name']);
        if ($size <= 0 || $size > $max) {
            $errors[] = "$orig: file must be between 1 byte and " . fmt_size($max) . '.';
            continue;
        }
        $mime = (string)$finfo->file($f['tmp_name']);
        if (!in_array($mime, $types[$ext], true)) {
            $errors[] = "$orig: content ($mime) does not match the .$ext extension.";
            continue;
        }
        $rel = date('Y') . '/' . date('m') . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        $dir = $root . '/' . dirname($rel);
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            $errors[] = "$orig: the server could not create the upload folder.";
            continue;
        }
        if (!move_uploaded_file($f['tmp_name'], $root . '/' . $rel)) {
            $errors[] = "$orig: the server could not store the file.";
            continue;
        }
        @chmod($root . '/' . $rel, 0640);
        $stored[] = ['rel' => $rel, 'mime' => $mime, 'name' => $orig];
    }

    if ($stored) {
        try {
            db_transaction(function () use ($stored, $table, $key, $note) {
                foreach ($stored as $s) {
                    db_insert('tb_attachments', [
                        'sys_user'      => config('sys_user'),
                        'att_tablename' => $table,
                        'att_tablekey'  => $key,
                        'att_filepath'  => $s['rel'],
                        'att_filetype'  => $s['mime'],
                        'att_descr'     => $s['name'],
                        'att_date'      => now(),
                        'att_note'      => $note !== null && $note !== '' ? mb_substr($note, 0, 255) : null,
                    ]);
                }
            });
        } catch (Throwable $e) {
            attachment_unlink_files(array_column($stored, 'rel'));
            throw $e;
        }
    }
    return ['saved' => count($stored), 'errors' => $errors];
}

/** Delete attachment rows for records (inside the caller's transaction). Returns stored paths to unlink after commit. */
function attachments_delete_for(string $table, array $keys): array
{
    $keys = array_values(array_unique(array_map('intval', $keys)));
    if (!$keys) {
        return [];
    }
    $paths = array_column(db_all('SELECT att_filepath FROM tb_attachments WHERE att_tablename = ? AND att_tablekey IN ' . db_in($keys), [$table, ...$keys]), 'att_filepath');
    db_exec('DELETE FROM tb_attachments WHERE att_tablename = ? AND att_tablekey IN ' . db_in($keys), [$table, ...$keys]);
    return $paths;
}

function attachment_delete(int $id): ?array
{
    $att = db_one('SELECT * FROM tb_attachments WHERE att_id = ?', [$id]);
    if (!$att) {
        return null;
    }
    db_exec('DELETE FROM tb_attachments WHERE att_id = ?', [$id]);
    attachment_unlink_files([$att['att_filepath']]);
    return $att;
}

/** Remove stored files; only paths that resolve inside the upload directory are touched. */
function attachment_unlink_files(array $relPaths): void
{
    foreach ($relPaths as $rel) {
        $abs = attachment_abs_path(is_string($rel) ? $rel : null);
        if ($abs !== null) {
            @unlink($abs);
        }
    }
}

/** Stream a file to the browser. $inline only for whitelisted preview types. */
function attachment_send(array $att, bool $inline): never
{
    $path = attachment_abs_path($att['att_filepath']);
    if ($path === null) {
        throw new HttpException(404, 'The file for this attachment is missing on the server.');
    }
    $inline = $inline && in_array($att['ext'], config('preview_types'), true);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $name = $att['name'];
    $ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?: 'download';
    $mime = $inline ? ($att['ext'] === 'csv' ? 'text/plain' : (string)$att['att_filetype']) : 'application/octet-stream';
    header('Content-Type: ' . $mime . (str_starts_with($mime, 'text/') ? '; charset=utf-8' : ''));
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('X-Content-Type-Options: nosniff');
    // Sandbox everything except PDFs (browsers refuse to render PDFs in a sandboxed document).
    header($att['ext'] === 'pdf' && $inline
        ? "Content-Security-Policy: default-src 'none'; object-src 'self'"
        : "Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox");
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

function attachment_icon(string $ext): string
{
    return match (true) {
        $ext === 'pdf' => 'fa-file-pdf text-danger',
        in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) => 'fa-file-image text-info',
        in_array($ext, ['doc', 'docx', 'odt', 'rtf'], true) => 'fa-file-word text-primary',
        in_array($ext, ['xls', 'xlsx', 'ods', 'csv'], true) => 'fa-file-excel text-success',
        in_array($ext, ['ppt', 'pptx'], true) => 'fa-file-powerpoint text-warning',
        $ext === 'zip' => 'fa-file-zipper text-secondary',
        $ext === 'txt' => 'fa-file-lines text-secondary',
        default => 'fa-file text-secondary',
    };
}

/** Reusable attachments panel (list + upload form) for any record. */
function attachments_panel(string $table, int $key, array $opts = []): string
{
    return partial('attachments_panel', [
        'table'   => $table,
        'key'     => $key,
        'items'   => $opts['items'] ?? attachments_for($table, $key),
        'compact' => $opts['compact'] ?? false,
        'return'  => $opts['return'] ?? current_url(),
        'title'   => $opts['title'] ?? 'Attachments',
    ]);
}

/** Print-friendly list of attachment references. */
function attachments_print_list(array $items): string
{
    if (!$items) {
        return '<p class="text-muted small mb-0">No attachments.</p>';
    }
    $h = '<ul class="small mb-0">';
    foreach ($items as $a) {
        $h .= '<li>' . e($a['name']) . ' <span class="text-muted">(' . e(strtoupper($a['ext'])) . ', ' . fmt_size($a['size'])
            . ', ' . fmt_datetime($a['att_date'] ?: $a['sys_date']) . ')' . ($a['att_note'] ? ' — ' . e($a['att_note']) : '') . '</span></li>';
    }
    return $h . '</ul>';
}
