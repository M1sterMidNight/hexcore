<?php
// ============================================================
// checkout/index.php — formulário de morada de entrega
// o submit deste form vai para CheckoutController::processar()
// que cria a encomenda e faz auto-submit do form PayPal
// variáveis vindas do CheckoutController::index():
//   $items, $subtotal, $desconto, $codigoDesconto, $total, $userData
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-4" style="max-width:900px;">
  <h1 class="section-title mb-4">Finalizar Compra</h1>

  <!-- indicador de passos do checkout: Carrinho → Entrega → Pagamento -->
  <div class="d-flex align-items-center gap-2 mb-4" style="font-size:.82rem;">
    <span class="hx-badge hx-badge-muted"><i class="bi bi-bag-check"></i> Carrinho</span>
    <i class="bi bi-chevron-right text-muted"></i>
    <span class="hx-badge hx-badge-accent"><i class="bi bi-geo-alt"></i> Entrega</span>
    <i class="bi bi-chevron-right text-muted"></i>
    <span class="text-muted"><i class="bi bi-paypal"></i> Pagamento</span>
  </div>

  <div class="row g-4">
    <!-- formulário de entrega -->
    <div class="col-12 col-lg-7">
      <div class="hx-card p-4">
        <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1.2rem;">Morada de entrega</h5>
        <!-- submit → CheckoutController::processar() → cria encomenda → redireciona para PayPal -->
        <form method="POST" action="<?= BASE_URL ?>/checkout" novalidate>
          <?= csrfInput() ?>

          <div class="hx-form-group">
            <label class="hx-label">Morada *</label>
            <!-- pré-preenchido com os dados do perfil do utilizador se existirem -->
            <input type="text" name="morada" class="hx-input"
                   value="<?= htmlspecialchars($userData['morada'] ?? '') ?>"
                   placeholder="Rua, número, andar..." required>
          </div>
          <div class="row g-3">
            <div class="col-7">
              <div class="hx-form-group">
                <label class="hx-label">Cidade *</label>
                <input type="text" name="cidade" class="hx-input"
                       value="<?= htmlspecialchars($userData['cidade'] ?? '') ?>"
                       placeholder="Aveiro" required>
              </div>
            </div>
            <div class="col-5">
              <div class="hx-form-group">
                <label class="hx-label">País</label>
                <input type="text" name="pais" class="hx-input"
                       value="<?= htmlspecialchars($userData['pais'] ?? 'Portugal') ?>">
              </div>
            </div>
          </div>
          <div class="hx-form-group">
            <label class="hx-label">Contacto telefónico</label>
            <input type="tel" name="contacto" class="hx-input"
                   value="<?= htmlspecialchars($userData['contacto'] ?? '') ?>"
                   placeholder="+351 900 000 000">
          </div>
          <div class="hx-form-group">
            <label class="hx-label">Notas (opcional)</label>
            <textarea name="notas" class="hx-input" rows="2" placeholder="Instruções especiais..."></textarea>
          </div>

          <div class="hx-divider my-3"></div>

          <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-paypal" style="font-size:1.5rem;color:#003087;"></i>
            <span style="font-size:.88rem;color:var(--text-muted);">Pagamento seguro via PayPal Sandbox</span>
          </div>

          <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center" style="font-size:1rem;">
            <i class="bi bi-lock"></i> Pagar <?= number_format($total, 2, ',', '.') ?>€
          </button>
        </form>
      </div>
    </div>

    <!-- resumo da encomenda (lado direito) -->
    <div class="col-12 col-lg-5">
      <div class="hx-card p-3">
        <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;font-size:.85rem;letter-spacing:.06em;text-transform:uppercase;color:var(--text-muted);">
          Resumo da encomenda
        </h6>
        <?php foreach ($items as $item): ?>
        <div class="d-flex gap-2 mb-2 align-items-center">
          <img src="<?= $item['imagem_principal'] ? BASE_URL.'/uploads/'.htmlspecialchars($item['imagem_principal']) : '' ?>"
               alt="" style="width:44px;height:44px;object-fit:contain;background:var(--surface2);border-radius:6px;">
          <div class="flex-grow-1 min-w-0">
            <p style="font-size:.82rem;margin:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              <?= htmlspecialchars($item['titulo']) ?>
            </p>
            <p class="text-muted" style="font-size:.75rem;margin:0;">x<?= $item['qt'] ?></p>
          </div>
          <span style="font-size:.88rem;font-weight:600;white-space:nowrap;">
            <?= number_format($item['preco_final'] * $item['qt'], 2, ',', '.') ?>€
          </span>
        </div>
        <?php endforeach; ?>

        <div class="hx-divider my-2"></div>
        <div class="d-flex justify-content-between" style="font-size:.85rem;"><span class="text-muted">Subtotal</span><span><?= number_format($subtotal, 2, ',', '.') ?>€</span></div>
        <?php if ($desconto > 0): ?>
        <!-- desconto aplicado via código — guardado na sessão pelo CheckoutController -->
        <div class="d-flex justify-content-between" style="font-size:.85rem;color:var(--success);">
          <span>Desconto (<?= htmlspecialchars($codigoDesconto) ?>)</span>
          <span>-<?= number_format($desconto, 2, ',', '.') ?>€</span>
        </div>
        <?php endif; ?>
        <div class="hx-divider my-2"></div>
        <div class="d-flex justify-content-between" style="font-family:'Rajdhani',sans-serif;font-size:1.1rem;font-weight:700;">
          <span>Total</span>
          <span style="color:var(--accent);"><?= number_format($total, 2, ',', '.') ?>€</span>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
