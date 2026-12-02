<?php
$id = q_int('id') ?? 0;
$c = contract_find($id) ?? not_found('Contract');
$ancestors = contract_ancestors($c);
$subtree = contract_subtree($id);
$children = $subtree[$id] ?? [];
$workflows = workflows_for_contract($id);
$details = details_for_contract($id);
$attachments = attachments_for('tb_contract_person', $id);
$detailAtt = attachments_for_many('tb_contract_details', array_column($details, 'cde_id'));
$wfAtt = attachments_for_many('tb_contrat_workflow', array_column($workflows, 'cwo_id'));
$batches = batches_for_contract($id);
$ref = contract_ref($id);
$isSub = $c['pco_pco_id'] !== null;
$self = url('contracts', 'view', ['id' => $id]);

$pageTitle = $ref;
$breadcrumbs = [['Contracts', url('contracts')]];
foreach ($ancestors as $a) {
    $breadcrumbs[] = [contract_ref($a['pco_id']), url('contracts', 'view', ['id' => $a['pco_id']])];
}
$breadcrumbs[] = [$ref, null];
$pageTitleHtml = '<span class="text-mono">' . e($ref) . '</span> <span class="badge ' . ($isSub ? 'badge-sub' : 'badge-main') . ' fs-6 align-middle">' . ($isSub ? 'Subcontract' : 'Main contract') . '</span>';
$pageActions =
    '<a class="btn btn-primary" href="' . e(url('contracts', 'form', ['id' => $id])) . '"><i class="fa-solid fa-pen me-1"></i>Edit Contract</a>'
  . '<a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="' . e(url('contracts', 'print', ['id' => $id])) . '"><i class="fa-solid fa-print me-1"></i>Print Contract</a>'
  . '<a class="btn btn-outline-secondary" href="' . e(url('contracts', 'form', ['parent' => $id])) . '"><i class="fa-solid fa-diagram-project me-1"></i>Add Subcontract</a>'
  . '<a class="btn btn-outline-secondary" href="' . e(url('workflows', 'form', ['contract' => $id])) . '"><i class="fa-solid fa-route me-1"></i>Add Workflow</a>'
  . '<a class="btn btn-outline-secondary" href="' . e(url('details', 'form', ['contract' => $id])) . '"><i class="fa-solid fa-list-check me-1"></i>Add Detail</a>'
  . '<a class="btn btn-outline-secondary" href="#tab-attachments" data-open-tab><i class="fa-solid fa-paperclip me-1"></i>Manage Attachments</a>'
  . actions_dropdown([
        ['label' => 'Add to Batch', 'icon' => 'fa-layer-group', 'url' => url('contracts', 'batch', ['id' => $id])],
        ['label' => 'Print workflow history', 'icon' => 'fa-route', 'url' => url('workflows', 'history', ['contract' => $id]), 'blank' => true],
        ['label' => 'Mark as printed', 'icon' => 'fa-check', 'post' => url('contracts', 'mark_printed'), 'fields' => ['id' => $id]],
        '-',
        ['label' => 'Delete contract', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('contracts', 'delete'), 'fields' => ['id' => $id],
         'confirm' => "Delete contract $ref? Its workflow records, details, batch memberships and attachments will also be deleted."],
    ], 'More', '');
?>
<div class="contract-header p-3 mb-3<?= $isSub ? ' is-sub' : '' ?>">
  <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <div>
      <div class="h4 mb-1"><?= e(contract_title($c)) ?></div>
      <div class="text-muted">
        <i class="fa-solid fa-user me-1"></i>
        <?php if ($c['per_id']): ?><a href="<?= e(url('persons', 'view', ['id' => $c['per_id']])) ?>" class="fw-semibold"><?= e(person_name($c)) ?></a>
          <?= $c['per_codemp'] !== null ? '<span class="small">(#' . e($c['per_codemp']) . ')</span>' : '' ?>
        <?php else: ?>No person linked<?php endif; ?>
      </div>
    </div>
    <div class="text-end">
      <div class="fs-5"><?= status_badge($c['status']) . expiry_badge($c['status'], $c['end_date']) ?></div>
      <?php if ($c['pco_printed']): ?><div class="small text-muted"><i class="fa-solid fa-print me-1"></i>Printed <?= fmt_datetime($c['pco_printed_date']) ?></div><?php endif; ?>
      <?php if ($c['pco_canceled']): ?><div class="small text-danger"><i class="fa-solid fa-ban me-1"></i>Canceled <?= fmt_datetime($c['pco_canceled_date']) ?></div><?php endif; ?>
    </div>
  </div>
  <div class="meta-grid">
    <div><div class="meta-label">Reference</div><div class="meta-value text-mono"><?= e($ref) ?></div></div>
    <div><div class="meta-label">From date</div><div class="meta-value"><?= fmt_date($c['pco_from']) ?></div></div>
    <div><div class="meta-label">To date</div><div class="meta-value"><?= fmt_date($c['pco_to']) ?></div></div>
    <div><div class="meta-label">Termination date</div><div class="meta-value"><?= fmt_date($c['pco_termination_date']) ?></div></div>
    <div><div class="meta-label">Contract type</div><div class="meta-value"><?= e(lookup_text(['code' => $c['pco_code_contracttype'], 'descr' => $c['type_descr'], 'abrev' => $c['type_abrev']])) ?></div></div>
    <div><div class="meta-label">Institution</div><div class="meta-value"><?= $c['pco_code_institution'] ? e(lookup_text(['code' => $c['pco_code_institution'], 'descr' => $c['inst_descr'], 'abrev' => $c['inst_abrev']])) : '—' ?></div></div>
    <div><div class="meta-label">Function</div><div class="meta-value"><?= e($c['fonc_descr']) ?: '—' ?></div></div>
    <div><div class="meta-label">Working hours</div><div class="meta-value"><?= fmt_number($c['pco_horaire']) ?></div></div>
    <div><div class="meta-label">PSGENS</div><div class="meta-value"><?= e($c['pco_psgens']) ?: '—' ?></div></div>
    <div><div class="meta-label">Parent contract</div><div class="meta-value"><?= $isSub ? '<a class="text-mono" href="' . e(url('contracts', 'view', ['id' => $c['pco_pco_id']])) . '">' . e(contract_ref($c['pco_pco_id'])) . '</a>' : '—' ?></div></div>
    <div><div class="meta-label">Created</div><div class="meta-value"><?= fmt_datetime($c['sys_date']) ?> <span class="small text-muted"><?= e($c['sys_user']) ?></span></div></div>
    <div><div class="meta-label">Last modified</div><div class="meta-value"><?= fmt_datetime($c['sys_modif']) ?></div></div>
    <div><div class="meta-label">Batches</div><div class="meta-value"><?php if (!$batches): ?>—<?php else: foreach ($batches as $b): ?>
      <a class="badge text-bg-light border text-decoration-none" href="<?= e(url('batches', 'view', ['id' => $b['bat_id']])) ?>"><?= e($b['bat_name']) ?></a>
    <?php endforeach; endif; ?></div></div>
  </div>
  <?php if ($c['pco_observations']): ?>
    <div class="mt-3 pt-2 border-top"><div class="meta-label small text-muted text-uppercase">Observations</div><div><?= nl2br(e($c['pco_observations'])) ?></div></div>
  <?php endif; ?>
</div>

<?php if ($ancestors || $children): ?>
<div class="card mb-3">
  <div class="card-header"><i class="fa-solid fa-sitemap me-1"></i>Contract hierarchy</div>
  <div class="card-body small">
    <ul class="tree">
      <?php
      // Render from the root ancestor (or this contract) down; ancestors shown as a chain, this contract's subtree in full.
      $chain = $ancestors;
      $depthOpen = 0;
      foreach ($chain as $a): $depthOpen++; ?>
        <li><span class="tree-node"><a class="text-mono" href="<?= e(url('contracts', 'view', ['id' => $a['pco_id']])) ?>"><?= e(contract_ref($a['pco_id'])) ?></a>
          <span><?= e(contract_title($a)) ?> · <?= fmt_date($a['pco_from']) ?> – <?= fmt_date($a['pco_to']) ?></span></span><ul>
      <?php endforeach; ?>
      <li class="current"><span class="tree-node"><span class="text-mono fw-bold"><?= e($ref) ?></span> <span><?= e(contract_title($c)) ?> · <?= fmt_date($c['pco_from']) ?> – <?= fmt_date($c['pco_to']) ?></span> <?= status_badge($c['status']) ?></span>
        <?= partial('contract_tree', ['tree' => $subtree, 'parentId' => $id, 'currentId' => $id]) ?>
      </li>
      <?= str_repeat('</ul></li>', $depthOpen) ?>
    </ul>
  </div>
</div>
<?php endif; ?>

<ul class="nav nav-tabs" role="tablist">
  <li class="nav-item" role="presentation"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-subcontracts" type="button" role="tab"><i class="fa-solid fa-sitemap me-1"></i>Subcontracts <span class="badge text-bg-light border"><?= count($children) ?></span></button></li>
  <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-workflow" type="button" role="tab"><i class="fa-solid fa-route me-1"></i>Workflow <span class="badge text-bg-light border"><?= count($workflows) ?></span></button></li>
  <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-details" type="button" role="tab"><i class="fa-solid fa-list-check me-1"></i>Contract Details <span class="badge text-bg-light border"><?= count($details) ?></span></button></li>
  <li class="nav-item" role="presentation"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-attachments" type="button" role="tab"><i class="fa-solid fa-paperclip me-1"></i>Attachments <span class="badge text-bg-light border"><?= count($attachments) ?></span></button></li>
</ul>
<div class="tab-content card border-top-0 rounded-top-0 mb-3">
  <!-- Tab 1: Subcontracts -->
  <div class="tab-pane fade show active card-body" id="tab-subcontracts" role="tabpanel">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="text-muted small">Direct subcontracts, newest start date first<?= count($subtree) > 1 ? ' — see the hierarchy above for deeper levels' : '' ?>.</span>
      <a class="btn btn-sm btn-primary" href="<?= e(url('contracts', 'form', ['parent' => $id])) ?>"><i class="fa-solid fa-plus me-1"></i>New subcontract</a>
    </div>
    <?php if (!$children): ?><?= empty_state('No subcontracts for this contract.', 'fa-sitemap') ?><?php else: ?>
    <div class="table-responsive"><table class="table table-hover align-middle">
      <thead><tr><th>Reference</th><th>Contract</th><th>Person</th><th>From</th><th>To</th><th>Status</th><th>Sub-levels</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($children as $s): $sid = (int)$s['pco_id']; ?>
        <tr>
          <td><a class="text-mono" href="<?= e(url('contracts', 'view', ['id' => $sid])) ?>"><?= e(contract_ref($sid)) ?></a></td>
          <td><?= e(contract_title($s)) ?></td>
          <td><?= e(person_name($s)) ?></td>
          <td class="text-nowrap"><?= fmt_date($s['pco_from']) ?></td>
          <td class="text-nowrap"><?= fmt_date($s['pco_to']) ?></td>
          <td><?= status_badge($s['status']) ?></td>
          <td><?= $s['sub_count'] ? '<span class="badge badge-main">' . (int)$s['sub_count'] . '</span>' : '—' ?></td>
          <td class="text-end"><?= actions_dropdown([
              ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('contracts', 'view', ['id' => $sid])],
              ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('contracts', 'form', ['id' => $sid])],
              ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('contracts', 'print', ['id' => $sid]), 'blank' => true],
              ['label' => 'Add subcontract', 'icon' => 'fa-diagram-project', 'url' => url('contracts', 'form', ['parent' => $sid])],
              '-',
              ['label' => 'Delete', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('contracts', 'delete'), 'fields' => ['id' => $sid, 'return' => $self . '#tab-subcontracts'],
               'confirm' => 'Delete subcontract ' . contract_ref($sid) . ' with its workflow, details and attachments?'],
          ]) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <!-- Tab 2: Workflow -->
  <div class="tab-pane fade card-body" id="tab-workflow" role="tabpanel">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <span class="text-muted small">Workflow history, newest first.</span>
      <span class="d-flex gap-2">
        <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="<?= e(url('workflows', 'history', ['contract' => $id])) ?>"><i class="fa-solid fa-print me-1"></i>Print history</a>
        <a class="btn btn-sm btn-primary" href="<?= e(url('workflows', 'form', ['contract' => $id])) ?>"><i class="fa-solid fa-plus me-1"></i>Add workflow record</a>
      </span>
    </div>
    <?php if (!$workflows): ?><?= empty_state('No workflow records for this contract.', 'fa-route') ?><?php else: ?>
    <ul class="timeline">
      <?php foreach ($workflows as $w): $wid = (int)$w['cwo_id']; $files = $wfAtt[$wid] ?? []; ?>
      <li class="state-<?= e($w['state']) ?>">
        <div class="card"><div class="card-body py-2">
          <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
              <span class="fw-semibold"><?= fmt_date($w['wf_date']) ?></span> · <?= e($w['inst_descr'] ?: $w['inst_abrev'] ?: 'No institution') ?> <?= workflow_badge($w['state']) ?>
              <div class="small text-muted">Sent <?= fmt_date($w['cwo_sent_date']) ?> · Due <?= fmt_date($w['cwo_due_date']) ?> · Returned <?= fmt_date($w['cwo_returned_date']) ?>
                <?= $files ? ' · <i class="fa-solid fa-paperclip"></i> ' . count($files) : '' ?></div>
              <?php if ($w['cwo_note']): ?><div class="mt-1"><?= e($w['cwo_note']) ?></div><?php endif; ?>
            </div>
            <div><?= actions_dropdown([
                ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('workflows', 'view', ['id' => $wid])],
                ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('workflows', 'form', ['id' => $wid])],
                ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('workflows', 'print', ['id' => $wid]), 'blank' => true],
                ['label' => 'Attachments', 'icon' => 'fa-paperclip', 'url' => url('workflows', 'view', ['id' => $wid]) . '#attachments'],
                '-',
                ['label' => 'Delete', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('workflows', 'delete'), 'fields' => ['id' => $wid, 'return' => $self . '#tab-workflow'],
                 'confirm' => 'Delete this workflow record and its attachments?'],
            ]) ?></div>
          </div>
        </div></div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>

  <!-- Tab 3: Contract details -->
  <div class="tab-pane fade card-body" id="tab-details" role="tabpanel">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <span class="text-muted small">Additional details, most recently created first.</span>
      <a class="btn btn-sm btn-primary" href="<?= e(url('details', 'form', ['contract' => $id])) ?>"><i class="fa-solid fa-plus me-1"></i>Add detail</a>
    </div>
    <?php if (!$details): ?><?= empty_state('No additional details for this contract.', 'fa-list-check') ?><?php else: ?>
    <div class="table-responsive"><table class="table table-hover align-middle">
      <thead><tr><th>Detail</th><th>Value</th><th>Created</th><th>Modified</th><th>Files</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($details as $d): $did = (int)$d['cde_id']; $files = $detailAtt[$did] ?? []; ?>
        <tr>
          <td class="fw-semibold"><?= e(lookup_text(['code' => $d['cde_code_details'], 'descr' => $d['code_descr'], 'abrev' => $d['code_abrev']])) ?></td>
          <td><?= detail_display($d) ?></td>
          <td class="small text-nowrap"><?= fmt_datetime($d['sys_date']) ?></td>
          <td class="small text-nowrap"><?= fmt_datetime($d['sys_modif']) ?></td>
          <td><?php if ($files): ?><a href="<?= e(url('details', 'view', ['id' => $did])) ?>#attachments" class="badge text-bg-light border text-decoration-none"><i class="fa-solid fa-paperclip me-1"></i><?= count($files) ?></a><?php else: ?>—<?php endif; ?></td>
          <td class="text-end"><?= actions_dropdown([
              ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('details', 'view', ['id' => $did])],
              ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('details', 'form', ['id' => $did])],
              ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('details', 'print', ['id' => $did]), 'blank' => true],
              ['label' => 'Attachments', 'icon' => 'fa-paperclip', 'url' => url('details', 'view', ['id' => $did]) . '#attachments'],
              '-',
              ['label' => 'Delete', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('details', 'delete'), 'fields' => ['id' => $did, 'return' => $self . '#tab-details'],
               'confirm' => 'Delete this detail record and its attachments?'],
          ]) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <!-- Tab 4: Attachments -->
  <div class="tab-pane fade card-body" id="tab-attachments" role="tabpanel">
    <?= attachments_panel('tb_contract_person', $id, ['items' => $attachments, 'return' => $self . '#tab-attachments', 'title' => 'Files attached to this contract']) ?>
  </div>
</div>
