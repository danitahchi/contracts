<?php
$id = q_int('id') ?? 0;
$person = person_find($id) ?? not_found('Person');
$contracts = contracts_for_person($id);
$name = person_name($person);

$pageTitle = $name;
$breadcrumbs = [['Persons', url('persons')], [$name, null]];
$pageActions = '<a class="btn btn-primary" href="' . e(url('contracts', 'form', ['person' => $id])) . '"><i class="fa-solid fa-file-circle-plus me-1"></i>Add contract</a>'
    . '<a class="btn btn-outline-secondary" href="' . e(url('persons', 'form', ['id' => $id])) . '"><i class="fa-solid fa-pen me-1"></i>Edit</a>'
    . '<a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="' . e(url('persons', 'print', ['id' => $id])) . '"><i class="fa-solid fa-print me-1"></i>Print</a>'
    . post_button(url('persons', 'delete'), 'Delete', 'fa-trash', 'btn btn-outline-danger', "Delete $name? Persons with contracts cannot be deleted.", ['id' => $id]);
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header"><i class="fa-solid fa-id-card me-1"></i>Person details</div>
      <div class="card-body">
        <dl class="details-list">
          <dt>Person ID</dt><dd><?= $id ?></dd>
          <dt>Last name</dt><dd><?= e($person['per_lastname']) ?: '—' ?></dd>
          <dt>First name</dt><dd><?= e($person['per_firstname']) ?: '—' ?></dd>
          <dt>Father's name</dt><dd><?= e($person['per_pathername']) ?: '—' ?></dd>
          <dt>Date of birth</dt><dd><?= fmt_date($person['per_dob']) ?><?php if ($person['per_dob']): ?> <span class="text-muted small">(<?= (new DateTime($person['per_dob']))->diff(new DateTime())->y ?> yrs)</span><?php endif; ?></dd>
          <dt>Employee code</dt><dd><?= e($person['per_codemp']) ?: '—' ?></dd>
          <dt>LDAP ID</dt><dd><?= e($person['per_ldap']) ?: '—' ?></dd>
          <dt>Nationality code</dt><dd><?= e($person['per_code_nation']) ?: '—' ?></dd>
          <dt>Contracts</dt><dd><?= (int)$person['contract_count'] ?></dd>
          <dt>Created</dt><dd><?= fmt_datetime($person['sys_date']) ?> <span class="text-muted small"><?= e($person['sys_user']) ?></span></dd>
          <dt>Last modified</dt><dd><?= fmt_datetime($person['sys_modif']) ?></dd>
        </dl>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card h-100" id="contracts">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fa-solid fa-file-contract me-1"></i>Contracts <span class="badge text-bg-light border"><?= count($contracts) ?></span></span>
        <span class="d-flex gap-2">
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= e(url('persons', 'print', ['id' => $id])) ?>"><i class="fa-solid fa-print me-1"></i>Print list</a>
          <a class="btn btn-sm btn-primary" href="<?= e(url('contracts', 'form', ['person' => $id])) ?>"><i class="fa-solid fa-plus me-1"></i>New contract</a>
        </span>
      </div>
      <div class="card-body p-0">
        <?php if (!$contracts): ?>
          <div class="p-3"><?= empty_state('This person has no contracts yet.', 'fa-file-contract') ?></div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Reference</th><th>Contract</th><th>Function</th><th>From</th><th>To</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($contracts as $c): $cid = (int)$c['pco_id']; ?>
              <tr>
                <td class="text-mono"><a href="<?= e(url('contracts', 'view', ['id' => $cid])) ?>"><?= e(contract_ref($cid)) ?></a></td>
                <td><?= e(contract_title($c)) ?>
                  <?php if ($c['pco_pco_id']): ?><div class="small"><span class="badge badge-sub">Subcontract of <?= e(contract_ref($c['pco_pco_id'])) ?></span></div><?php endif; ?></td>
                <td><?= e($c['fonc_descr']) ?: '—' ?></td>
                <td class="text-nowrap"><?= fmt_date($c['pco_from']) ?></td>
                <td class="text-nowrap"><?= fmt_date($c['pco_to']) ?></td>
                <td><?= status_badge($c['status']) . expiry_badge($c['status'], $c['end_date']) ?></td>
                <td class="text-end"><?= actions_dropdown([
                    ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('contracts', 'view', ['id' => $cid])],
                    ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('contracts', 'form', ['id' => $cid])],
                    ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('contracts', 'print', ['id' => $cid]), 'blank' => true],
                ]) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="col-12">
    <div class="card"><div class="card-body" id="attachments"><?= attachments_panel('tb_person', $id) ?></div></div>
  </div>
</div>
