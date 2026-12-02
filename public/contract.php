<?php
require __DIR__ . '/../src/bootstrap.php';

$c = contract_find((int)($_GET['id'] ?? 0));
if (!$c) {
    http_response_code(404);
    header_html('Not found');
    echo '<p class="empty">Contract not found. <a href="index.php">Back to list</a></p>';
    footer_html();
    exit;
}
$left = days_until($c['end_date']);
header_html($c['title']);
?>
<div class="page-head">
  <div>
    <h1><?= e($c['title']) ?></h1>
    <p class="muted"><?= e($c['counterparty']) ?> <span class="badge b-<?= e($c['status']) ?>"><?= e(STATUSES[$c['status']]) ?></span></p>
  </div>
  <div class="actions">
    <a class="btn" href="edit.php?id=<?= (int)$c['id'] ?>">Edit</a>
    <form method="post" action="delete.php" onsubmit="return confirm('Delete this contract? This cannot be undone.');">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <button class="danger" type="submit">Delete</button>
    </form>
  </div>
</div>

<dl class="card details">
  <dt>Type</dt><dd><?= e($c['contract_type']) ?: '—' ?></dd>
  <dt>Owner</dt><dd><?= e($c['owner']) ?: '—' ?></dd>
  <dt>Value</dt><dd><?= money($c['value'], $c['currency']) ?></dd>
  <dt>Start date</dt><dd><?= fmt_date($c['start_date']) ?></dd>
  <dt>End date</dt><dd><?= fmt_date($c['end_date']) ?>
    <?php if ($left !== null && $c['status'] === 'active'): ?>
      <span class="muted">(<?= $left >= 0 ? "in $left days" : abs($left) . ' days ago' ?>)</span>
    <?php endif; ?></dd>
  <dt>Notice period</dt><dd><?= (int)$c['notice_days'] ?> days<?php if ($c['end_date']): ?>
    <span class="muted">— notice by <?= fmt_date(date('Y-m-d', strtotime($c['end_date'] . " -{$c['notice_days']} days"))) ?></span><?php endif; ?></dd>
  <dt>Auto-renew</dt><dd><?= $c['auto_renew'] ? 'Yes' : 'No' ?></dd>
  <dt>Notes</dt><dd class="notes"><?= $c['notes'] !== null && $c['notes'] !== '' ? nl2br(e($c['notes'])) : '—' ?></dd>
  <dt>Created</dt><dd><?= e($c['created_at']) ?></dd>
  <dt>Updated</dt><dd><?= e($c['updated_at']) ?></dd>
</dl>
<?php footer_html();
