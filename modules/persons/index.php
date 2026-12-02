<?php
$state = table_state(person_sortable(), 'lastname');
$filters = ['q' => q('q'), 'contracts' => q('contracts'), 'nation' => q('nation')];
[$rows, $total] = person_search($filters, $state);

$pageTitle = 'Persons';
$breadcrumbs = [['Persons', null]];
$pageActions = '<a class="btn btn-primary" href="' . e(url('persons', 'form')) . '"><i class="fa-solid fa-user-plus me-1"></i>Add New Person</a>';
$hasFilters = array_filter($filters) !== [];
?>
<form class="filter-card row g-2 align-items-end" method="get">
  <input type="hidden" name="m" value="persons"><?= keep_params(['sort', 'dir']) ?>
  <div class="col-md-5 col-lg-4"><label class="form-label small mb-1">Search</label>
    <input type="search" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>" placeholder="Name, employee code, LDAP or ID"></div>
  <div class="col-6 col-md-3 col-lg-2"><label class="form-label small mb-1">Contracts</label>
    <select name="contracts" class="form-select form-select-sm">
      <?php foreach (['' => 'All persons', 'with' => 'With contracts', 'active' => 'With an active contract', 'without' => 'Without contracts'] as $k => $l): ?>
        <option value="<?= $k ?>"<?= $filters['contracts'] === $k ? ' selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select></div>
  <div class="col-6 col-md-2"><label class="form-label small mb-1">Nationality code</label>
    <input type="number" name="nation" class="form-control form-control-sm" value="<?= e($filters['nation']) ?>"></div>
  <div class="col-md-auto d-flex gap-2">
    <button class="btn btn-sm btn-primary"><i class="fa-solid fa-filter me-1"></i>Filter</button>
    <?php if ($hasFilters): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('persons')) ?>"><i class="fa-solid fa-xmark me-1"></i>Reset</a><?php endif; ?>
  </div>
  <div class="col-md-auto ms-md-auto"><?= per_page_select($state) ?></div>
</form>

<?php if (!$rows): ?>
  <?= empty_state($hasFilters ? 'No persons match the current filters.' : 'No persons yet. Use “Add New Person” to create one.', 'fa-users') ?>
<?php else: ?>
<div class="table-card table-responsive">
  <table class="table table-hover align-middle">
    <thead><tr>
      <?= sort_th('ID', 'id', $state) ?><?= sort_th('Emp. code', 'codemp', $state) ?><?= sort_th('Last name', 'lastname', $state) ?>
      <?= sort_th('First name', 'firstname', $state) ?><?= sort_th("Father's name", 'father', $state) ?><?= sort_th('Date of birth', 'dob', $state) ?>
      <?= sort_th('Nationality', 'nation', $state) ?><?= sort_th('Contracts', 'contracts', $state, 'text-center') ?><?= sort_th('Created', 'created', $state) ?>
      <th class="text-end">Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $id = (int)$r['per_id']; ?>
      <tr>
        <td class="text-muted"><?= $id ?></td>
        <td><?= e($r['per_codemp']) ?></td>
        <td class="fw-semibold"><a href="<?= e(url('persons', 'view', ['id' => $id])) ?>"><?= e($r['per_lastname']) ?: '—' ?></a></td>
        <td><?= e($r['per_firstname']) ?></td>
        <td><?= e($r['per_pathername']) ?></td>
        <td><?= fmt_date($r['per_dob']) ?></td>
        <td><?= e($r['per_code_nation']) ?></td>
        <td class="text-center"><a class="badge rounded-pill text-bg-<?= $r['contract_count'] ? 'primary' : 'light border' ?> text-decoration-none" href="<?= e(url('contracts', 'index', ['person' => $id])) ?>"><?= (int)$r['contract_count'] ?></a></td>
        <td class="small text-muted"><?= fmt_date($r['sys_date']) ?></td>
        <td class="text-end"><?= actions_dropdown([
            ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('persons', 'view', ['id' => $id])],
            ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('persons', 'form', ['id' => $id])],
            ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('persons', 'print', ['id' => $id]), 'blank' => true],
            ['label' => 'Contracts', 'icon' => 'fa-file-contract', 'url' => url('contracts', 'index', ['person' => $id])],
            ['label' => 'Add contract', 'icon' => 'fa-file-circle-plus', 'url' => url('contracts', 'form', ['person' => $id])],
            '-',
            ['label' => 'Delete', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('persons', 'delete'), 'fields' => ['id' => $id],
             'confirm' => 'Delete ' . person_name($r) . '? Their attachments will be deleted too. Persons with contracts cannot be deleted.'],
        ]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?= pagination($total, $state) ?>
