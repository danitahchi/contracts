<?php
/** @var string $table @var int $key @var array $items @var bool $compact @var string $return @var string $title */
$formId = 'up_' . substr(md5($table . $key), 0, 8);
$accept = '.' . implode(',.', array_keys(config('upload_types')));
?>
<div class="attachments-panel">
  <?php if (!$compact): ?>
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h3 class="h6 mb-0"><i class="fa-solid fa-paperclip me-1"></i><?= e($title) ?> <span class="badge text-bg-light border"><?= count($items) ?></span></h3>
  </div>
  <?php endif; ?>
  <?php if ($items): ?>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
      <thead><tr><th>File name</th><th>Type</th><th class="text-end">Size</th><th>Uploaded</th><th>Note</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($items as $a): ?>
        <tr>
          <td class="text-break"><i class="fa-solid <?= attachment_icon($a['ext']) ?> fa-fw me-1"></i><?= e($a['name']) ?>
            <?php if (!$a['exists']): ?><span class="badge text-bg-danger ms-1" title="Stored path: <?= e($a['att_filepath']) ?>">file missing</span><?php endif; ?></td>
          <td class="text-nowrap small"><?= e(strtoupper($a['ext']) ?: '—') ?><div class="text-muted"><?= e($a['att_filetype']) ?></div></td>
          <td class="text-end text-nowrap small"><?= fmt_size($a['size']) ?></td>
          <td class="text-nowrap small"><?= fmt_datetime($a['att_date'] ?: $a['sys_date']) ?></td>
          <td class="small"><?= e($a['att_note']) ?></td>
          <td class="text-end text-nowrap">
            <?php if ($a['previewable']): ?>
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('attachments', 'preview', ['id' => $a['att_id']])) ?>"
                 data-preview="<?= in_array($a['ext'], ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? 'image' : 'frame' ?>" data-title="<?= e($a['name']) ?>" title="Preview"><i class="fa-solid fa-eye"></i></a>
            <?php endif; ?>
            <?php if ($a['exists']): ?>
              <a class="btn btn-sm btn-outline-primary" href="<?= e(url('attachments', 'download', ['id' => $a['att_id']])) ?>" title="Download"><i class="fa-solid fa-download"></i></a>
            <?php endif; ?>
            <form method="post" action="<?= e(url('attachments', 'delete')) ?>" class="d-inline" data-confirm="Delete the attachment &quot;<?= e($a['name']) ?>&quot;? The file will be removed permanently.">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['att_id'] ?>"><input type="hidden" name="return" value="<?= e($return) ?>">
              <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
    <p class="text-muted small mb-2">No files attached yet.</p>
  <?php endif; ?>
  <form method="post" action="<?= e(url('attachments', 'upload')) ?>" enctype="multipart/form-data" class="row g-2 align-items-end upload-form no-print" id="<?= $formId ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="key" value="<?= (int)$key ?>"><input type="hidden" name="return" value="<?= e($return) ?>">
    <div class="col-md-5"><input type="file" name="files[]" class="form-control form-control-sm" multiple required accept="<?= e($accept) ?>" aria-label="Choose files"></div>
    <div class="col-md-4"><input type="text" name="note" class="form-control form-control-sm" maxlength="255" placeholder="Note (optional)" aria-label="Note"></div>
    <div class="col-md-3"><button class="btn btn-sm btn-primary w-100"><i class="fa-solid fa-upload me-1"></i>Upload</button></div>
    <div class="col-12 form-text mt-0">Up to <?= fmt_size((int)config('upload_max_bytes')) ?> per file. Allowed: <?= e(implode(', ', array_keys(config('upload_types')))) ?>.</div>
  </form>
</div>
