<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <div>
    <div class="page-title mb-0"><?= esc($title) ?></div>
    <p class="page-subtitle"><?= esc($subtitle) ?></p>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($menu as $i => $m): ?>
    <div class="col-md-6 col-xl-4">
      <a href="<?= base_url($m['href']) ?>" class="text-decoration-none">
        <div class="card border-0 shadow-sm h-100 reporte-card" style="animation-delay:<?= ($i * 0.04) ?>s">
          <div class="card-body d-flex align-items-center gap-3">
            <span class="ui-rep-icon"><?= esc($m['icon']) ?></span>
            <div class="min-w-0">
              <div class="fw-700"><?= esc($m['label']) ?></div>
              <div class="small text-muted-2 text-truncate"><?= esc($m['desc']) ?></div>
            </div>
            <svg class="ui-rep-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
          </div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>
</div>
<?= $this->endSection() ?>