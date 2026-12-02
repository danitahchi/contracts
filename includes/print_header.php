<?php /** @var string $pageTitle */ ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle ?? 'Print') ?> · <?= e(config('name')) ?></title>
  <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/fontawesome/css/all.min.css">
  <link rel="stylesheet" href="assets/css/print.css?v=<?= e(config('version')) ?>">
</head>
<body class="print-body">
<div class="print-toolbar no-print">
  <button type="button" class="btn btn-primary btn-sm" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
  <a class="btn btn-outline-secondary btn-sm" href="<?= e($printBack ?? url()) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back</a>
  <?= $printExtra ?? '' ?>
</div>
<div class="sheet">
  <header class="print-head d-flex justify-content-between align-items-start">
    <div class="d-flex align-items-center gap-2">
      <img src="assets/images/logo.svg" alt="" width="34" height="34">
      <div><div class="fw-semibold"><?= e(config('name')) ?></div><div class="small text-muted"><?= e($printSubtitle ?? '') ?></div></div>
    </div>
    <div class="text-end small text-muted">Printed <?= date((string)config('datetime_format')) ?></div>
  </header>
  <h1 class="print-title"><?= e($pageTitle ?? '') ?></h1>
