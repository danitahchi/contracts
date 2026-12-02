<?php
$m = $GLOBALS['route_module'] ?? 'dashboard';
$active = fn(string ...$mods) => in_array($m, $mods, true) ? ' active' : '';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-app sticky-top shadow-sm no-print">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(url()) ?>">
      <img src="assets/images/logo.svg" alt="" width="30" height="30">
      <span class="fw-semibold"><?= e(config('short_name')) ?></span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link<?= $active('dashboard') ?>" href="<?= e(url()) ?>"><i class="fa-solid fa-gauge-high me-1"></i>Dashboard</a></li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle<?= $active('persons') ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-users me-1"></i>Persons</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= e(url('persons')) ?>"><i class="fa-solid fa-list fa-fw me-2"></i>All Persons</a></li>
            <li><a class="dropdown-item" href="<?= e(url('persons', 'form')) ?>"><i class="fa-solid fa-user-plus fa-fw me-2"></i>Add New Person</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle<?= $active('contracts', 'details', 'batches') ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-file-contract me-1"></i>Contracts</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= e(url('contracts')) ?>"><i class="fa-solid fa-list fa-fw me-2"></i>All Contracts</a></li>
            <li><a class="dropdown-item" href="<?= e(url('contracts', 'form')) ?>"><i class="fa-solid fa-file-circle-plus fa-fw me-2"></i>Add New Contract</a></li>
            <li><a class="dropdown-item" href="<?= e(url('contracts', 'index', ['kind' => 'sub'])) ?>"><i class="fa-solid fa-sitemap fa-fw me-2"></i>Subcontracts</a></li>
            <li><a class="dropdown-item" href="<?= e(url('contracts', 'index', ['expiring' => config('expiring_days')])) ?>"><i class="fa-regular fa-clock fa-fw me-2"></i>Expiring Soon</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url('batches')) ?>"><i class="fa-solid fa-layer-group fa-fw me-2"></i>Contract Batches</a></li>
            <li><a class="dropdown-item" href="<?= e(url('batches', 'form')) ?>"><i class="fa-solid fa-plus fa-fw me-2"></i>New Batch</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle<?= $active('workflows') ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-route me-1"></i>Workflows</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= e(url('workflows')) ?>"><i class="fa-solid fa-list fa-fw me-2"></i>All Workflow Records</a></li>
            <li><a class="dropdown-item" href="<?= e(url('workflows', 'index', ['state' => 'overdue'])) ?>"><i class="fa-solid fa-hourglass-end fa-fw me-2"></i>Overdue</a></li>
            <li><a class="dropdown-item" href="<?= e(url('workflows', 'index', ['state' => 'pending'])) ?>"><i class="fa-solid fa-hourglass-half fa-fw me-2"></i>Pending Return</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle<?= $active('reports', 'attachments') ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-chart-column me-1"></i>Reports</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= e(url('reports', 'index', ['type' => 'type'])) ?>"><i class="fa-solid fa-table fa-fw me-2"></i>Contracts by Type</a></li>
            <li><a class="dropdown-item" href="<?= e(url('reports', 'index', ['type' => 'institution'])) ?>"><i class="fa-solid fa-building-columns fa-fw me-2"></i>Contracts by Institution</a></li>
            <li><a class="dropdown-item" href="<?= e(url('reports', 'index', ['type' => 'fonction'])) ?>"><i class="fa-solid fa-user-tie fa-fw me-2"></i>Contracts by Function</a></li>
            <li><a class="dropdown-item" href="<?= e(url('reports', 'index', ['type' => 'expiring'])) ?>"><i class="fa-regular fa-clock fa-fw me-2"></i>Expiring Contracts</a></li>
            <li><a class="dropdown-item" href="<?= e(url('reports', 'index', ['type' => 'ended'])) ?>"><i class="fa-solid fa-calendar-xmark fa-fw me-2"></i>Ended Contracts</a></li>
            <li><a class="dropdown-item" href="<?= e(url('reports', 'index', ['type' => 'workflows'])) ?>"><i class="fa-solid fa-route fa-fw me-2"></i>Pending Workflows</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= e(url('attachments')) ?>"><i class="fa-solid fa-paperclip fa-fw me-2"></i>All Attachments</a></li>
          </ul>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle<?= $active('settings') ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-gear me-1"></i>Settings</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= e(url('settings')) ?>"><i class="fa-solid fa-sliders fa-fw me-2"></i>Overview</a></li>
            <li><hr class="dropdown-divider"></li>
            <?php foreach (LOOKUPS as $t => $def): ?>
              <li><a class="dropdown-item" href="<?= e(url('settings', 'lookup', ['table' => $t])) ?>"><i class="fa-solid <?= e($def['icon']) ?> fa-fw me-2"></i><?= e($def['title']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
      </ul>
      <form class="d-flex" role="search" method="get" action="index.php">
        <input type="hidden" name="m" value="contracts">
        <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Search contracts…" aria-label="Search contracts">
        <button class="btn btn-sm btn-light" type="submit" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
      </form>
    </div>
  </div>
</nav>
