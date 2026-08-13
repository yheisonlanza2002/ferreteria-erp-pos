<?php
    $flashSuccess = session()->getFlashdata('flash-success');
    $flashError   = session()->getFlashdata('flash-error');
    $flashInfo    = session()->getFlashdata('flash-info');

    $ico = function (string $kind): string {
        $paths = [
            'success' => '<polyline points="20 6 9 17 4 12"/>',
            'danger'  => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
            'info'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        ];
        return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="me-2">' . $paths[$kind] . '</svg>';
    };
?>
<?php if ($flashSuccess): ?>
  <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
    <?= $ico('success') ?>
    <div><?= esc($flashSuccess) ?></div>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>
<?php if ($flashError): ?>
  <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
    <?= $ico('danger') ?>
    <div><?= esc($flashError) ?></div>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>
<?php if ($flashInfo): ?>
  <div class="alert alert-info alert-dismissible fade show d-flex align-items-center" role="alert">
    <?= $ico('info') ?>
    <div><?= esc($flashInfo) ?></div>
    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
<?php endif; ?>