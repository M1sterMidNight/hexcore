<?php
// ============================================================
// conta/avaliacoes.php — histórico de avaliações do cliente
// inclui aprovadas E pendentes de moderação
// variáveis: $avaliacoes (com produto_titulo e produto_img)
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <h1 class="section-title mb-4">As minhas avaliações</h1>
      <?php if (empty($avaliacoes)): ?>
        <div class="hx-card p-5 text-center">
          <i class="bi bi-star" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Ainda sem avaliações</h4>
          <p class="text-muted">Compra e avalia produtos para partilhar a tua experiência.</p>
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-3">
          <?php foreach ($avaliacoes as $av): ?>
          <div class="hx-card p-3 d-flex gap-3 align-items-start">
            <img src="<?= $av['produto_img'] ? BASE_URL.'/uploads/'.htmlspecialchars($av['produto_img']) : '' ?>"
                 alt="" style="width:56px;height:56px;object-fit:contain;background:var(--surface2);border-radius:6px;flex-shrink:0;">
            <div class="flex-grow-1">
              <a href="<?= BASE_URL ?>/produto/<?= $av['produto_slug'] ?>" style="font-weight:600;font-size:.9rem;">
                <?= htmlspecialchars($av['produto_titulo']) ?>
              </a>
              <!-- estrelas da avaliação -->
              <div style="color:var(--warning);font-size:.9rem;margin:.2rem 0;">
                <?php for ($s=1;$s<=5;$s++): ?><i class="bi bi-star<?= $s<=$av['rating']?'-fill':'' ?>"></i><?php endfor; ?>
              </div>
              <?php if ($av['comentario']): ?><p class="text-muted mb-0" style="font-size:.85rem;"><?= htmlspecialchars($av['comentario']) ?></p><?php endif; ?>
            </div>
            <!-- badge indica se já foi aprovada pelo painel ou ainda está pendente -->
            <span class="hx-badge <?= $av['aprovado'] ? 'hx-badge-success' : 'hx-badge-warning' ?>" style="white-space:nowrap;flex-shrink:0;">
              <?= $av['aprovado'] ? 'Aprovada' : 'Pendente' ?>
            </span>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
