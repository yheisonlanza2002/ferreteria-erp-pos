<!DOCTYPE html>
<html lang="es" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>Página no encontrada · <?= esc($empresa['name'] ?? 'Ferretería') ?></title>
  <link rel="shortcut icon" href="<?= base_url('assets/images/favicon.ico') ?>" />
  <style>
    :root {
      --ui-primary: #3a57e8;
      --ui-bg: #f5f6fb;
      --ui-card-bg: #ffffff;
      --ui-border: #e6e8f0;
      --ui-text: #152238;
      --ui-muted: #7a8399;
    }
    @media (prefers-color-scheme: dark) {
      :root {
        --ui-bg: #0f172a;
        --ui-card-bg: #16203a;
        --ui-border: #26324d;
        --ui-text: #cbd5e1;
        --ui-muted: #8ea0bd;
      }
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
      background: var(--ui-bg);
      font-family: "Inter", "Segoe UI", system-ui, -apple-system, sans-serif;
      color: var(--ui-text);
      padding: 1.5rem;
    }
    .ui-state {
      max-width: 460px;
      text-align: center;
      background: var(--ui-card-bg);
      border: 1px solid var(--ui-border);
      border-radius: 18px;
      padding: 2.5rem 2rem;
      box-shadow: 0 12px 30px rgba(15,23,42,.08);
    }
    .ui-state-icon {
      width: 88px; height: 88px;
      border-radius: 22px;
      margin: 0 auto 1.5rem;
      display: flex; align-items: center; justify-content: center;
      background: linear-gradient(135deg, var(--ui-primary), #6f42c1);
      color: #fff;
    }
    .ui-code {
      font-size: 4.5rem; font-weight: 800; line-height: 1;
      background: linear-gradient(135deg, var(--ui-primary), #6f42c1);
      -webkit-background-clip: text; background-clip: text;
      -webkit-text-fill-color: transparent;
      margin-bottom: .5rem;
    }
    .ui-state h1 { font-size: 1.35rem; font-weight: 800; margin: 0 0 .6rem; }
    .ui-state p { color: var(--ui-muted); margin: 0 0 1.6rem; font-size: .92rem; line-height: 1.55; }
    .ui-state a {
      display: inline-flex; align-items: center; gap: .45rem;
      padding: .6rem 1.3rem;
      background: var(--ui-primary); color: #fff;
      text-decoration: none; border-radius: 10px;
      font-weight: 700; font-size: .9rem;
      transition: transform .15s ease, box-shadow .2s ease;
    }
    .ui-state a:hover { transform: translateY(-2px); box-shadow: 0 10px 22px rgba(58,87,232,.35); }
    .ui-links { margin-top: 1rem; font-size: .82rem; color: var(--ui-muted); }
    .ui-links a { background: none; color: var(--ui-primary); padding: 0; font-weight: 600; }
    .ui-links a:hover { text-decoration: underline; box-shadow: none; transform: none; }
  </style>
</head>
<body>
  <div class="ui-state">
    <div class="ui-state-icon">
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="8" x2="8" y2="8"/><line x1="11" y1="14" x2="11" y2="11"/></svg>
    </div>
    <div class="ui-code">404</div>
    <h1>Página no encontrada</h1>
    <p>
      <?php if (ENVIRONMENT !== 'production') : ?>
        <?= nl2br(esc($message)) ?>
      <?php else : ?>
        Lo sentimos, no encontramos lo que buscabas. La página puede haber sido movida o no existe.
      <?php endif; ?>
    </p>
    <a href="<?= base_url('/') ?>">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      Volver al inicio
    </a>
  </div>
</body>
</html>
