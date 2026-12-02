<?php
$table = q('table');
$def = lookup_def($table);
$editCode = q_int('edit');
$editing = $editCode ? lookup_find($table, $editCode) : null;
if ($editCode && !$editing) {
    not_found($def['single']);
}
$errors = [];
$data = $editing ?? [];
if (is_post()) {
    $code = p_int('code');
    $v = lookup_validate($table, $_POST);
    $data = $v->data;
    $errors = $v->errors;
    $editCode = $code;
    if ($v->ok()) {
        lookup_save($table, $v->data, $code);
        flash('success', $def['single'] . ($code ? ' updated.' : ' added.'));
        redirect(url('settings', 'lookup', ['table' => $table]));
    }
}
$rows = lookup_rows($table);
$usage = lookup_usage_counts($table);
$q = mb_strtolower(q('q'));
if ($q !== '') {
    $rows = array_values(array_filter($rows, fn($r) => str_contains(mb_strtolower(implode(' ', array_map('strval', $r))), $q)));
}

$pageTitle = $def['title'];
$breadcrumbs = [['Settings', url('settings')], [$def['title'], null]];
?>
<div class="row g-3">
  <div class="col-lg-4 order-lg-2">
    <div class="card" id="lookupForm">
      <div class="card-header"><?= $editCode ? 'Edit ' . e(mb_strtolower($def['single'])) . ' #' . $editCode : 'Add ' . e(mb_strtolower($def['single'])) ?></div>
      <div class="card-body">
        <?= form_errors_alert($errors) ?>
        <form method="post" action="<?= e(url('settings', 'lookup', ['table' => $table])) ?>" class="row g-3" novalidate>
          <?= csrf_field() ?><?php if ($editCode): ?><input type="hidden" name="code" value="<?= $editCode ?>"><?php endif; ?>
          <?php foreach ($def['fields'] as $col => $f):
              if (isset($f['lookup'])) {
                  echo field_select($col, $f['label'], lookup_options($f['lookup']), $data[$col] ?? null, $errors, ['placeholder' => '— None —', 'col' => 'col-12']);
              } else {
                  $attrs = ['maxlength' => $f['max']];
                  if (isset($f['datalist'])) {
                      $attrs['list'] = 'dl_' . $col;
                  }
                  echo field_input($col, $f['label'], $data[$col] ?? '', $errors, ['required' => !empty($f['required']), 'col' => 'col-12', 'attrs' => $attrs, 'help' => $f['help'] ?? null]);
                  if (isset($f['datalist'])) {
                      echo '<datalist id="dl_' . e($col) . '">' . implode('', array_map(fn($o) => '<option value="' . e($o) . '">', $f['datalist'])) . '</datalist>';
                  }
              }
          endforeach; ?>
          <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i><?= $editCode ? 'Save changes' : 'Add' ?></button>
            <?php if ($editCode): ?><a class="btn btn-outline-secondary" href="<?= e(url('settings', 'lookup', ['table' => $table])) ?>">Cancel</a><?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8 order-lg-1">
    <form class="filter-card d-flex gap-2" method="get">
      <input type="hidden" name="m" value="settings"><input type="hidden" name="a" value="lookup"><input type="hidden" name="table" value="<?= e($table) ?>">
      <input type="search" name="q" class="form-control form-control-sm" value="<?= e(q('q')) ?>" placeholder="Search <?= e(mb_strtolower($def['title'])) ?>">
      <button class="btn btn-sm btn-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
      <?php if ($q !== ''): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('settings', 'lookup', ['table' => $table])) ?>">Reset</a><?php endif; ?>
    </form>
    <?php if (!$rows): ?><?= empty_state($q !== '' ? 'No entries match your search.' : 'No entries yet. Add the first one with the form.', $def['icon']) ?><?php else: ?>
    <div class="table-card table-responsive">
      <table class="table table-hover align-middle">
        <thead><tr><th>Code</th><?php foreach ($def['fields'] as $f): ?><th><?= e($f['label']) ?></th><?php endforeach; ?><th class="text-center">In use</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $code = (int)$r['code']; $used = $usage[$code] ?? 0; ?>
          <tr<?= $code === $editCode ? ' class="table-warning"' : '' ?>>
            <td class="text-muted"><?= $code ?></td>
            <?php foreach ($def['fields'] as $col => $f): ?>
              <td><?= isset($f['lookup']) ? ($r[$col] ? e(lookup_text(lookup_find($f['lookup'], (int)$r[$col]))) : '—') : (e($r[$col]) ?: '<span class="text-muted">—</span>') ?></td>
            <?php endforeach; ?>
            <td class="text-center"><span class="badge text-bg-<?= $used ? 'primary' : 'light border' ?>"><?= $used ?></span></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('settings', 'lookup', ['table' => $table, 'edit' => $code])) ?>#lookupForm" title="Edit"><i class="fa-solid fa-pen"></i></a>
              <?php if (!$used): ?>
                <?= post_button(url('settings', 'lookup_delete'), '', 'fa-trash', 'btn btn-sm btn-outline-danger', 'Delete “' . lookup_text($r) . '”?', ['table' => $table, 'code' => $code]) ?>
              <?php else: ?>
                <button class="btn btn-sm btn-outline-secondary" disabled title="In use — cannot be deleted"><i class="fa-solid fa-lock"></i></button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="small text-muted mt-2"><?= count($rows) ?> entr<?= count($rows) === 1 ? 'y' : 'ies' ?>.</p>
    <?php endif; ?>
  </div>
</div>
