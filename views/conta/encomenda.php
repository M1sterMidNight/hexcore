<?php
// ============================================================
// conta/encomenda.php — detalhe de uma encomenda específica
// o ContaController::encomenda() já verificou que pertence ao user antes de chegar aqui
// variáveis: $encomenda, $items
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/conta/encomendas" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
        <h1 class="section-title">Encomenda #<?= $encomenda['id'] ?></h1>
        <!-- badge de status no topo -->
        <span class="hx-badge ms-auto <?= match($encomenda['status']) {
          'pago','entregue' => 'hx-badge-success',
          'cancelado','reembolsado' => 'hx-badge-danger',
          'enviado' => 'hx-badge-accent',
          default => 'hx-badge-muted'
        } ?>"><?= ucfirst($encomenda['status']) ?></span>
      </div>
      <div class="row g-3">
        <!-- lista de produtos da encomenda -->
        <div class="col-12 col-lg-8">
          <div class="hx-card overflow-hidden mb-3">
            <?php foreach ($items as $item): ?>
            <div class="d-flex gap-3 p-3 align-items-center" style="border-bottom:1px solid var(--border);">
              <img src="<?= $item['imagem_principal'] ? BASE_URL.'/uploads/'.htmlspecialchars($item['imagem_principal']) : '' ?>"
                   alt="" style="width:56px;height:56px;object-fit:contain;background:var(--surface2);border-radius:6px;">
              <div class="flex-grow-1">
                <p style="margin:0;font-size:.9rem;"><?= htmlspecialchars($item['titulo']) ?></p>
                <p class="text-muted mb-0" style="font-size:.78rem;">x<?= $item['quantidade'] ?> × <?= number_format((float)$item['preco_unit'],2,',','.') ?>€</p>
              </div>
              <span style="font-weight:700;font-family:'Rajdhani',sans-serif;">
                <?= number_format($item['preco_unit']*$item['quantidade'],2,',','.') ?>€
              </span>
            </div>
            <?php endforeach; ?>
            <div class="p-3 d-flex justify-content-between">
              <span class="text-muted">Total</span>
              <span style="font-family:'Rajdhani',sans-serif;font-size:1.1rem;font-weight:700;color:var(--accent);">
                <?= number_format((float)$encomenda['total'],2,',','.') ?>€
              </span>
            </div>
          </div>
        </div>
        <!-- info de entrega + acções -->
        <div class="col-12 col-lg-4">
          <div class="hx-card p-3 mb-3">
            <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:.8rem;">Entrega</h6>
            <p class="text-muted mb-1" style="font-size:.85rem;"><?= htmlspecialchars($encomenda['morada_entrega']) ?></p>
            <p class="text-muted mb-1" style="font-size:.85rem;"><?= htmlspecialchars($encomenda['cidade']) ?>, <?= htmlspecialchars($encomenda['pais']) ?></p>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <?php if ($encomenda['fatura_nr']): ?>
            <a href="<?= BASE_URL ?>/conta/fatura/<?= $encomenda['id'] ?>" class="btn-hex btn-hex-outline" style="flex:1;justify-content:center;">
              <i class="bi bi-file-text"></i> Fatura
            </a>
            <?php endif; ?>
            <!-- abrir ticket de suporte para esta encomenda -->
            <a href="<?= BASE_URL ?>/conta/tickets" class="btn-hex btn-hex-ghost" style="flex:1;justify-content:center;font-size:.82rem;">
              <i class="bi bi-headset"></i> Suporte
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
