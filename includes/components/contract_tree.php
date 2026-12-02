<?php
/** @var array $tree parent_id => children @var int $parentId @var int $currentId */
if (empty($tree[$parentId])) {
    return;
}
?>
<ul>
<?php foreach ($tree[$parentId] as $c): $cid = (int)$c['pco_id']; ?>
  <li class="<?= $cid === $currentId ? 'current' : '' ?>">
    <span class="tree-node">
      <a class="text-mono" href="<?= e(url('contracts', 'view', ['id' => $cid])) ?>"><?= e(contract_ref($cid)) ?></a>
      <span class="small"><?= e(contract_title($c)) ?> · <?= fmt_date($c['pco_from']) ?> – <?= fmt_date($c['pco_to']) ?></span>
      <?= status_badge($c['status']) ?>
    </span>
    <?= partial('contract_tree', ['tree' => $tree, 'parentId' => $cid, 'currentId' => $currentId]) ?>
  </li>
<?php endforeach; ?>
</ul>
