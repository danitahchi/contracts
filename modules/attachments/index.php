<?php
$sortable = ['date' => 'a.sys_date', 'name' => 'a.att_descr', 'type' => 'a.att_filetype', 'record' => 'a.att_tablename, a.att_tablekey'];
$state = table_state($sortable, 'date', 'desc');
$filters = ['q' => q('q'), 'table' => q('table')];
$where = [];
$params = [];
if ($filters['q'] !== '') {
    $where[] = '(a.att_descr LIKE ? OR a.att_note LIKE ? OR a.att_filetype LIKE ?)';
    array_push($params, '%' . $filters['q'] . '%', '%' . $filters['q'] . '%', '%' . $filters['q'] . '%');
}
if (isset(ATTACHABLE[$filters['table']])) {
    $where[] = 'a.att_tablename = ?';
    $params[] = $filters['table'];
}
$w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total = (int)db_value('SELECT COUNT(*) FROM tb_attachments a' . $w, $params);
table_clamp($state, $total);
$rows = attachments_decorate(db_all('SELECT a.* FROM tb_attachments a' . $w . ' ORDER BY ' . $state['order'] . ', a.att_id DESC' . sql_limit($state), $params));

$pageTitle = 'All attachments';
$breadcrumbs = [['Reports', url('reports')], ['Attachments', null]];
$hasFilters = array_filter($filters) !== [];
?>
<form class="filter-card row g-2 align-items-end" method="get">
  <input type="hidden" name="m" value="attachments"><?= keep_params(['sort', 'dir']) ?>
  <div class="col-md-5"><label class="form-label small mb-1">Search</label>
    <input type="search" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="File name, note or type"></div>
  <div class="col-md-3"><label class="form-label small mb-1">Attached to</label>
    <select name="table" class="form-select form-select-sm"><option value="">All records</option>
      <?php foreach (ATTACHABLE as $t => $def): ?><option value="<?= e($t) ?>"<?= $filters['table'] === $t ? ' selected' : '' ?>><?= e($def['label']) ?></option><?php endforeach; ?>
    </select></div>
  <div class="col-md-auto d-flex gap-2">
    <button class="btn btn-sm btn-primary"><i class="fa-solid fa-filter me-1"></i>Filter</button>
    <?php if ($hasFilters): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('attachments')) ?>"><i class="fa-solid fa-xmark me-1"></i>Reset</a><?php endif; ?>
  </div>
  <div class="col-md-auto ms-md-auto"><?= per_page_select($state) ?></div>
</form>
<?php if (!$rows): ?>
  <?= empty_state($hasFilters ? 'No attachments match the current filters.' : 'No files have been attached yet.', 'fa-paperclip') ?>
<?php else: ?>
<div class="table-card table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr><?= sort_th('File name', 'name', $state) ?><?= sort_th('Type', 'type', $state) ?><th class="text-end">Size</th>
      <?= sort_th('Attached to', 'record', $state) ?><?= sort_th('Uploaded', 'date', $state) ?><th>Note</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $a): $tbl = (string)$a['att_tablename']; ?>
      <tr>
        <td class="text-break"><i class="fa-solid <?= attachment_icon($a['ext']) ?> fa-fw me-1"></i><?= e($a['name']) ?><?= $a['exists'] ? '' : ' <span class="badge text-bg-danger">file missing</span>' ?></td>
        <td class="small"><?= e(strtoupper($a['ext'])) ?></td>
        <td class="text-end small text-nowrap"><?= fmt_size($a['size']) ?></td>
        <td><?php if (isset(ATTACHABLE[$tbl])): ?><a href="<?= e(attachment_owner_url($tbl, (int)$a['att_tablekey'])) ?>"><?= e(ATTACHABLE[$tbl]['label']) ?> #<?= (int)$a['att_tablekey'] ?></a>
          <?php else: ?><span class="text-muted"><?= e($tbl) ?> #<?= e($a['att_tablekey']) ?></span><?php endif; ?></td>
        <td class="small text-nowrap"><?= fmt_datetime($a['att_date'] ?: $a['sys_date']) ?></td>
        <td class="small"><?= e($a['att_note']) ?></td>
        <td class="text-end text-nowrap">
          <?php if ($a['previewable']): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('attachments', 'preview', ['id' => $a['att_id']])) ?>" data-preview="<?= in_array($a['ext'], ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? 'image' : 'frame' ?>" data-title="<?= e($a['name']) ?>" title="Preview"><i class="fa-solid fa-eye"></i></a><?php endif; ?>
          <?php if ($a['exists']): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('attachments', 'download', ['id' => $a['att_id']])) ?>" title="Download"><i class="fa-solid fa-download"></i></a><?php endif; ?>
          <form method="post" action="<?= e(url('attachments', 'delete')) ?>" class="d-inline" data-confirm="Delete the attachment “<?= e($a['name']) ?>”?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$a['att_id'] ?>"><input type="hidden" name="return" value="<?= e(current_url()) ?>">
            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?= pagination($total, $state) ?>
