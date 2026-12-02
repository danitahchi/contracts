<?php
require __DIR__ . '/../src/bootstrap.php';

$q      = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$sort   = (string)($_GET['sort'] ?? 'end_date');

$stats     = contract_stats();
$attention = contract_attention(30);
$rows      = contract_search($q, $status, $sort);

header_html('Dashboard');
?>
<section class="stats">
  <div class="stat"><span><?= $stats['total'] ?></span>Total contracts</div>
  <div class="stat"><span><?= $stats['active'] ?></span>Active</div>
  <div class="stat"><span><?= $stats['ending_90'] ?></span>Ending in 90 days</div>
  <div class="stat <?= $stats['overdue'] ? 'warn' : '' ?>"><span><?= $stats['overdue'] ?></span>Active but past end date</div>
</section>

<?php if ($attention): ?>
<section class="card attention">
  <h2>Needs attention</h2>
  <p class="muted">Active contracts whose renewal/termination notice deadline is within the next 30 days or already passed.</p>
  <ul>
  <?php foreach ($attention as $c):
      $deadline = date('Y-m-d', strtotime($c['end_date'] . " -{$c['notice_days']} days"));
      $left = days_until($deadline); ?>
    <li>
      <a href="contract.php?id=<?= (int)$c['id'] ?>"><?= e($c['title']) ?></a> — <?= e($c['counterparty']) ?>
      <span class="muted">· ends <?= fmt_date($c['end_date']) ?> · notice by <?= fmt_date($deadline) ?></span>
      <span class="badge <?= $left < 0 ? 'b-terminated' : 'b-draft' ?>"><?= $left < 0 ? abs($left) . ' days overdue' : ($left === 0 ? 'today' : "$left days left") ?></span>
      <?= $c['auto_renew'] ? '<span class="badge b-active">auto-renews</span>' : '' ?>
    </li>
  <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<form class="filters" method="get">
  <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, counterparty, owner, type…">
  <select name="status">
    <option value="">All statuses</option>
    <?php foreach (STATUSES as $k => $label): ?>
      <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?>
  </select>
  <select name="sort">
    <?php foreach (['end_date' => 'Sort: end date', 'title' => 'Sort: title', 'value' => 'Sort: value', 'updated' => 'Sort: recently updated'] as $k => $label): ?>
      <option value="<?= $k ?>" <?= $sort === $k ? 'selected' : '' ?>><?= $label ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit">Filter</button>
  <?php if ($q !== '' || $status !== ''): ?><a href="index.php">Clear</a><?php endif; ?>
</form>

<?php if (!$rows): ?>
  <p class="empty">No contracts found. <a href="edit.php">Add one</a>.</p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Title</th><th>Counterparty</th><th>Type</th><th>Value</th><th>Start</th><th>End</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $c): ?>
    <tr>
      <td><a href="contract.php?id=<?= (int)$c['id'] ?>"><?= e($c['title']) ?></a></td>
      <td><?= e($c['counterparty']) ?></td>
      <td><?= e($c['contract_type']) ?: '—' ?></td>
      <td class="num"><?= money($c['value'], $c['currency']) ?></td>
      <td><?= fmt_date($c['start_date']) ?></td>
      <td><?= fmt_date($c['end_date']) ?></td>
      <td><span class="badge b-<?= e($c['status']) ?>"><?= e(STATUSES[$c['status']]) ?></span></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif;
footer_html();
