<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5" style="max-width:540px;">
  <div class="hx-card p-5 text-center">
    <?php if ($cancelado): ?>
      <i class="bi bi-check-circle-fill" style="font-size:2.5rem;color:var(--success);"></i>
      <h2 class="mt-3" style="font-family:'Rajdhani',sans-serif;">Subscrição cancelada</h2>
      <p class="text-muted mt-2">Removemos o teu endereço de email da nossa newsletter. Não receberás mais emails de marketing da HEXCORE.</p>
    <?php else: ?>
      <i class="bi bi-x-circle-fill" style="font-size:2.5rem;color:var(--danger);"></i>
      <h2 class="mt-3" style="font-family:'Rajdhani',sans-serif;">Link inválido</h2>
      <p class="text-muted mt-2">Este link de cancelamento já foi utilizado ou não é válido.</p>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/" class="btn-hex btn-hex-outline mt-4">
      <i class="bi bi-arrow-left"></i> Voltar à loja
    </a>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
