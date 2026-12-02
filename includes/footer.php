  </div>
</main>
<footer class="app-footer border-top py-3 mt-auto no-print">
  <div class="container-fluid app-container d-flex flex-wrap justify-content-between gap-2 small text-muted">
    <span><i class="fa-solid fa-file-contract me-1"></i><?= e(config('name')) ?> · v<?= e(config('version')) ?></span>
    <span>Administrative use only · <?= date('Y') ?></span>
  </div>
</footer>

<!-- Confirmation dialog for destructive actions -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h2 class="modal-title fs-5" id="confirmModalTitle"><i class="fa-solid fa-triangle-exclamation text-danger me-2"></i>Please confirm</h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body" id="confirmModalBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" id="confirmModalOk">Confirm</button>
      </div>
    </div>
  </div>
</div>

<!-- Attachment preview -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h2 class="modal-title fs-6 text-truncate" id="previewModalTitle">Preview</h2>
        <a class="btn btn-sm btn-outline-secondary ms-auto me-2" id="previewModalOpen" target="_blank" rel="noopener"><i class="fa-solid fa-up-right-from-square me-1"></i>Open</a>
        <button type="button" class="btn-close ms-0" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body p-0 text-center bg-body-tertiary" id="previewModalBody"></div>
    </div>
  </div>
</div>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($useCharts)): ?>
<script src="assets/vendor/chartjs/chart.umd.js"></script>
<?php endif; ?>
<script src="assets/js/app.js?v=<?= e(config('version')) ?>"></script>
</body>
</html>
