<?php
// ============================================================
// errors/403.php — acesso negado
// incluído directamente pelo requireRole() / requirePainel() em auth.php
// não segue o padrão require header/footer — é incluído directamente
// ============================================================
$pageTitle = 'Acesso negado';
require BASE_PATH . '/views/layouts/header.php';
?>
<div class="container d-flex flex-column align-items-center justify-content-center text-center" style="min-height:60vh;gap:1.5rem;">
  <div style="font-size:6rem;font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--danger);line-height:1;">403</div>
  <h2>Acesso negado</h2>
  <p class="text-muted">Não tens permissão para aceder a esta página.</p>
  <a href="<?= BASE_URL ?>/" class="btn-hex btn-hex-primary"><i class="bi bi-house"></i> Voltar ao início</a>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
