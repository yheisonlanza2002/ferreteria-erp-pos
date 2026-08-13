<?= $this->extend('layouts/dashboard') ?>
<?= $this->section('content') ?>
<div class="card border-0 shadow-sm ui-state-page">
  <div class="card-body text-center py-5">
    <div class="ui-state-icon ui-state-icon--building mx-auto mb-4">
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
        <path d="M2 22h20"/><path d="M4 22V6a2 2 0 0 1 2-2h7a2 2 0 0 1 2 2v16"/><path d="M15 22V10a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v12"/>
        <path d="M8 8h.01M8 12h.01M8 16h.01M11 8h.01M11 12h.01M11 16h.01"/>
      </svg>
    </div>
    <h2 class="fw-800 mb-2">Módulo en construcción</h2>
    <p class="text-muted-2 mb-4 mx-auto" style="max-width:480px">
      El módulo <b><?= esc($seccion ?? '') ?></b> formará parte de la fase correspondiente del proyecto.<br>
      Próximamente disponible.
    </p>
    <div class="ui-progress-ui mx-auto mb-4" aria-hidden="true">
      <span></span><span></span><span></span>
    </div>
    <a href="<?= base_url('/') ?>" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-2">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      Volver al dashboard
    </a>
  </div>
</div>
<?= $this->endSection() ?>
