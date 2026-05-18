<?php
// ============================================================
// checkout/cancelado.php — o utilizador clicou "Cancelar" no PayPal
// o carrinho é mantido intacto para poder tentar de novo
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5 text-center" style="max-width:600px;">
  <div style="font-size:4rem;color:var(--warning);">!</div>
  <h1 style="font-family:'Rajdhani',sans-serif;font-size:2rem;margin:.5rem 0;">Pagamento cancelado</h1>
  <p class="text-muted">O pagamento foi cancelado. O teu carrinho foi mantido.</p>
  <div class="d-flex gap-3 justify-content-center mt-4">
    <a href="<?= BASE_URL ?>/carrinho" class="btn-hex btn-hex-outline"><i class="bi bi-bag"></i> Voltar ao carrinho</a>
    <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-ghost"><i class="bi bi-grid"></i> Continuar a comprar</a>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
