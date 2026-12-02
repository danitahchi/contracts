<?php
/** @var array $c contract row */
$cid = (int)$c['pco_id'];
echo actions_dropdown([
    ['label' => 'View', 'icon' => 'fa-eye', 'url' => url('contracts', 'view', ['id' => $cid])],
    ['label' => 'Edit', 'icon' => 'fa-pen', 'url' => url('contracts', 'form', ['id' => $cid])],
    ['label' => 'Print', 'icon' => 'fa-print', 'url' => url('contracts', 'print', ['id' => $cid]), 'blank' => true],
    ['label' => 'Add to Batch', 'icon' => 'fa-layer-group', 'url' => url('contracts', 'batch', ['id' => $cid])],
    '-',
    ['label' => 'Person', 'icon' => 'fa-user', 'url' => $c['pco_per_id'] ? url('persons', 'view', ['id' => $c['pco_per_id']]) : url('persons')],
    ['label' => 'Workflow', 'icon' => 'fa-route', 'url' => url('contracts', 'view', ['id' => $cid]) . '#tab-workflow'],
    ['label' => 'Details', 'icon' => 'fa-list-check', 'url' => url('contracts', 'view', ['id' => $cid]) . '#tab-details'],
    ['label' => 'Subcontracts', 'icon' => 'fa-sitemap', 'url' => url('contracts', 'view', ['id' => $cid]) . '#tab-subcontracts'],
    ['label' => 'Attachments', 'icon' => 'fa-paperclip', 'url' => url('contracts', 'view', ['id' => $cid]) . '#tab-attachments'],
    ['label' => 'Add subcontract', 'icon' => 'fa-diagram-project', 'url' => url('contracts', 'form', ['parent' => $cid])],
    '-',
    ['label' => 'Delete', 'icon' => 'fa-trash', 'danger' => true, 'post' => url('contracts', 'delete'), 'fields' => ['id' => $cid],
     'confirm' => 'Delete contract ' . contract_ref($cid) . '? Its workflow records, details, batch memberships and attachments will also be deleted. Contracts with subcontracts cannot be deleted.'],
]);
