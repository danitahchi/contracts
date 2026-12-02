<?php
/** @var string $pageTitle @var array $breadcrumbs @var string $pageActions */
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? '') ?> · <?= e(config('name')) ?></title>
  <link rel="icon" href="assets/images/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="assets/css/app.css?v=<?= e(config('version')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">
<?php require __DIR__ . '/navigation.php'; ?>
<main class="flex-grow-1 py-3">
  <div class="container-fluid app-container">
    <?php if (!empty($breadcrumbs)): ?>
    <nav aria-label="breadcrumb" class="no-print">
      <ol class="breadcrumb small mb-2">
        <li class="breadcrumb-item"><a href="<?= e(url()) ?>"><i class="fa-solid fa-house"></i><span class="visually-hidden">Dashboard</span></a></li>
        <?php foreach ($breadcrumbs as $i => [$label, $href]): ?>
          <?php if ($href !== null && $i < count($breadcrumbs) - 1): ?>
            <li class="breadcrumb-item"><a href="<?= e($href) ?>"><?= e($label) ?></a></li>
          <?php else: ?>
            <li class="breadcrumb-item active" aria-current="page"><?= e($label) ?></li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ol>
    </nav>
    <?php endif; ?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 page-header">
      <h1 class="h3 mb-0"><?= $pageTitleHtml ?? e($pageTitle ?? '') ?></h1>
      <?php if (!empty($pageActions)): ?><div class="d-flex flex-wrap gap-2 no-print"><?= $pageActions ?></div><?php endif; ?>
    </div>
    <?php foreach (flashes() as [$type, $msg]): ?>
      <div class="alert alert-<?= e($type) ?> alert-dismissible fade show" role="alert">
        <i class="fa-solid <?= $type === 'success' ? 'fa-circle-check' : ($type === 'danger' ? 'fa-circle-exclamation' : 'fa-circle-info') ?> me-2"></i><?= e($msg) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endforeach; ?>
