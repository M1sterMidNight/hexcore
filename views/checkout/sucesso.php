<?php
// ============================================================
// checkout/sucesso.php — página de confirmação de pagamento
// o utilizador chega aqui depois do PayPal redirecionar de volta
// o CheckoutController::sucesso() já processou tudo antes de mostrar esta view
// variável opcional:
//   $encomenda — row da encomenda (se disponível na sessão)
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5 text-center" style="max-width:600px;">
  <div style="font-size:4rem;color:var(--success);">✓</div>
  <h1 style="font-family:'Rajdhani',sans-serif;font-size:2rem;margin:.5rem 0;">Encomenda confirmada!</h1>
  <p class="text-muted">Obrigado pela tua compra. Receberás um email de confirmação.</p>
  <?php if (isset($encomenda)): ?>
  <!-- detalhes da encomenda — aparece se o controller passou o $encomenda -->
  <div class="hx-card p-3 mt-4 text-start">
    <p style="font-size:.88rem;"><strong>Nº Encomenda:</strong> #<?= $encomenda['id'] ?></p>
    <p style="font-size:.88rem;"><strong>Total:</strong> <?= number_format((float)$encomenda['total'],2,',','.') ?>€</p>
    <p style="font-size:.88rem;margin:0;"><strong>Estado:</strong> <span class="hx-badge hx-badge-success">Pago</span></p>
  </div>
  <?php endif; ?>
  <div class="d-flex gap-3 justify-content-center mt-4">
    <a href="<?= BASE_URL ?>/conta/encomendas" class="btn-hex btn-hex-outline"><i class="bi bi-box-seam"></i> Ver encomendas</a>
    <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-primary"><i class="bi bi-grid"></i> Continuar a comprar</a>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
