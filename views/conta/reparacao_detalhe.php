<?php
// ============================================================
// conta/reparacao_detalhe.php — detalhe de uma reparação
// o ContaController já verificou cliente_id == currentUserId()
// variáveis: $reparacao
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/conta/reparacoes" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
        <h1 class="section-title">Reparação #<?= $reparacao['id'] ?></h1>
      </div>
      <div class="hx-card p-4">
        <div class="row g-3">
          <div class="col-6 col-md-3"><p class="hx-label">Dispositivo</p><p><?= htmlspecialchars($reparacao['tipo_dispositivo']) ?></p></div>
          <div class="col-6 col-md-3"><p class="hx-label">Marca</p><p><?= htmlspecialchars($reparacao['marca']) ?></p></div>
          <div class="col-6 col-md-3"><p class="hx-label">Modelo</p><p><?= htmlspecialchars($reparacao['modelo']) ?></p></div>
          <div class="col-6 col-md-3"><p class="hx-label">Estado</p><p><?= ucfirst($reparacao['status']) ?></p></div>
          <!-- problema descrito pelo cliente no formulário -->
          <div class="col-12"><p class="hx-label">Problema descrito</p><p class="text-muted"><?= nl2br(htmlspecialchars($reparacao['problema_descrito'])) ?></p></div>
          <?php if ($reparacao['diagnostico']): ?>
          <!-- diagnóstico preenchido pelo técnico no painel interno -->
          <div class="col-12"><p class="hx-label">Diagnóstico técnico</p><p class="text-muted"><?= nl2br(htmlspecialchars($reparacao['diagnostico'])) ?></p></div>
          <?php endif; ?>
          <?php if ($reparacao['orcamento']): ?>
          <div class="col-6 col-md-3">
            <p class="hx-label">Orçamento</p>
            <p style="color:var(--accent);font-family:'Rajdhani',sans-serif;font-size:1.2rem;font-weight:700;">
              <?= number_format((float)$reparacao['orcamento'],2,',','.') ?>€
            </p>
          </div>
          <?php endif; ?>
          <?php if ($reparacao['tracking_devolucao']): ?>
          <!-- número de rastreio quando o dispositivo for devolvido -->
          <div class="col-12">
            <p class="hx-label">Tracking devolução</p>
            <p class="hx-badge hx-badge-accent"><?= htmlspecialchars($reparacao['tracking_devolucao']) ?></p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
