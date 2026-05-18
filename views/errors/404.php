<?php
// ============================================================
// errors/404.php — página não encontrada
// chamado pelo router em index.php quando nenhuma rota bate com o URL
// ============================================================
$pageTitle = 'Página não encontrada';
require BASE_PATH . '/views/layouts/header.php';
?>
<div class="container d-flex flex-column align-items-center justify-content-center text-center" style="min-height:60vh;gap:1.5rem;">
  <div style="font-size:6rem;font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);line-height:1;text-shadow:0 0 40px var(--accent-glow)">404</div>
  <h2>Página não encontrada</h2>
  <p class="text-muted">A página que procuras não existe ou foi movida.</p>
  <a href="<?= BASE_URL ?>/" class="btn-hex btn-hex-primary"><i class="bi bi-house"></i> Voltar ao início</a>
</div>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
