<?php
// ============================================================
// conta/encomendas.php — listagem paginada das encomendas do cliente
// variáveis vindas do ContaController::encomendas():
//   $encomendas, $page, $totalPages
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <h1 class="section-title mb-4">As minhas encomendas</h1>
      <?php if (empty($encomendas)): ?>
        <!-- estado vazio — nunca fez encomendas -->
        <div class="hx-card p-5 text-center">
          <i class="bi bi-box-seam" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Ainda sem encomendas</h4>
          <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-primary mt-3">Ir às compras</a>
        </div>
      <?php else: ?>
        <div class="hx-card overflow-hidden">
          <?php foreach ($encomendas as $enc): ?>
          <div class="d-flex flex-wrap align-items-center gap-3 p-3" style="border-bottom:1px solid var(--border);">
            <div style="min-width:80px;">
              <p style="font-weight:700;margin:0;font-family:'Rajdhani',sans-serif;">#<?= $enc['id'] ?></p>
              <p class="text-muted mb-0" style="font-size:.75rem;"><?= date('d/m/Y', strtotime($enc['created_at'])) ?></p>
            </div>
            <!-- badge de status com cor adequada -->
            <span class="hx-badge <?= match($enc['status']) {
              'pago','entregue' => 'hx-badge-success',
              'cancelado','reembolsado' => 'hx-badge-danger',
              'enviado','processando' => 'hx-badge-accent',
              default => 'hx-badge-muted'
            } ?>"><?= ucfirst($enc['status']) ?></span>
            <span class="ms-auto" style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);">
              <?= number_format((float)$enc['total'],2,',','.') ?>€
            </span>
            <div class="d-flex gap-2">
              <a href="<?= BASE_URL ?>/conta/encomenda/<?= $enc['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.3rem .8rem;font-size:.82rem;">
                <i class="bi bi-eye"></i> Ver
              </a>
              <?php if ($enc['fatura_nr']): ?>
              <!-- botão de fatura só aparece se a fatura já foi gerada -->
              <a href="<?= BASE_URL ?>/conta/fatura/<?= $enc['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.3rem .8rem;font-size:.82rem;">
                <i class="bi bi-file-text"></i> Fatura
              </a>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- paginação — 10 encomendas por página -->
        <?php if (($totalPages ?? 1) > 1): ?>
        <div class="d-flex justify-content-center mt-3">
          <div class="hx-pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <a href="?p=<?= $i ?>" class="hx-page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>
          </div>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
