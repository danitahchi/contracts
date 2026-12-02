<?php
$pageTitle = 'Settings';
$breadcrumbs = [['Settings', null]];
$counts = [];
foreach (LOOKUPS as $t => $def) {
    $counts[$t] = (int)db_value('SELECT COUNT(*) FROM ' . db_ident($t));
}
$c = require APP_ROOT . '/config/database.php';
?>
<p class="text-muted">Manage the lookup lists used in contract and workflow forms. Application options are set in <code>config/app.php</code>.</p>
<div class="row g-3 mb-4">
  <?php foreach (LOOKUPS as $t => $def): ?>
  <div class="col-md-6 col-xl-4">
    <a class="card stat-card h-100" href="<?= e(url('settings', 'lookup', ['table' => $t])) ?>">
      <div class="card-body d-flex align-items-center gap-3">
        <div class="stat-icon bg-primary-subtle text-primary-emphasis"><i class="fa-solid <?= e($def['icon']) ?>"></i></div>
        <div><div class="fw-semibold"><?= e($def['title']) ?></div><div class="small text-muted"><?= $counts[$t] ?> entr<?= $counts[$t] === 1 ? 'y' : 'ies' ?> · <code><?= e($t) ?></code></div></div>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>
<div class="card" style="max-width: 900px">
  <div class="card-header"><i class="fa-solid fa-circle-info me-1"></i>System information</div>
  <div class="card-body"><dl class="details-list">
    <dt>Application</dt><dd><?= e(config('name')) ?> v<?= e(config('version')) ?></dd>
    <dt>Database</dt><dd><?= e($c['name']) ?> on <?= e($c['host']) ?> (MySQL <?= e(db_value('SELECT VERSION()')) ?>)</dd>
    <dt>PHP</dt><dd><?= e(PHP_VERSION) ?></dd>
    <dt>Upload limit</dt><dd><?= fmt_size((int)config('upload_max_bytes')) ?> per file (PHP: upload_max_filesize <?= e(ini_get('upload_max_filesize')) ?>, post_max_size <?= e(ini_get('post_max_size')) ?>)</dd>
    <dt>Upload folder</dt><dd><?= is_writable(attachment_upload_root()) ? '<span class="text-success"><i class="fa-solid fa-check me-1"></i>writable</span>' : '<span class="text-danger"><i class="fa-solid fa-xmark me-1"></i>not writable</span>' ?></dd>
    <dt>Expiring-soon window</dt><dd><?= (int)config('expiring_days') ?> days</dd>
    <dt>Recorded user (sys_user)</dt><dd><?= e(config('sys_user')) ?></dd>
  </dl></div>
</div>
