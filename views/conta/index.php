<?php
// ============================================================
// conta/index.php — dashboard da área privada do cliente
// mostra um resumo rápido: contagem + últimas 5 encomendas
// variáveis vindas do ContaController::index():
//   $encomendas, $reparacoes, $tickets
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">

    <!-- sidebar de navegação da conta -->
    <div class="col-12 col-md-3">
      <?php include BASE_PATH . '/views/conta/_sidebar.php'; ?>
    </div>

    <!-- conteúdo principal -->
    <div class="col-12 col-md-9">
      <h1 class="section-title mb-4">Olá, <?= htmlspecialchars(explode(' ', currentUser()['nome'])[0]) ?>!</h1>

      <?php if (!currentUser()['email_verificado']): ?>
      <div class="hx-alert hx-alert-warning mb-4" style="flex-wrap:wrap;gap:.7rem;">
        <div style="display:flex;align-items:center;gap:.6rem;flex:1;min-width:0;">
          <i class="bi bi-envelope-exclamation-fill" style="flex-shrink:0;"></i>
          <span>
            <strong>Confirma o teu email.</strong>
            Enviámos um link para <strong><?= htmlspecialchars(currentUser()['email']) ?></strong>.
            Verifica a caixa de entrada (e o spam).<br>
            <small style="opacity:.8;">Sem verificação não consegues fazer encomendas, pedidos de reparação ou abrir tickets de suporte.</small>
          </span>
        </div>
        <form method="POST" action="<?= BASE_URL ?>/reenviar-verificacao" style="flex-shrink:0;">
          <?= csrfInput() ?>
          <button type="submit" class="btn-hex btn-hex-ghost" style="font-size:.82rem;padding:.35rem .9rem;white-space:nowrap;">
            <i class="bi bi-send"></i> Reenviar email
          </button>
        </form>
      </div>
      <?php endif; ?>

      <!-- cards de resumo rápido -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
          <div class="hx-card p-3 text-center">
            <div style="font-size:2rem;font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);"><?= count($encomendas) ?></div>
            <p class="text-muted mb-0" style="font-size:.82rem;">Encomendas</p>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="hx-card p-3 text-center">
            <div style="font-size:2rem;font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--info);"><?= count($reparacoes) ?></div>
            <p class="text-muted mb-0" style="font-size:.82rem;">Reparações</p>
          </div>
        </div>
        <div class="col-6 col-lg-3">
          <div class="hx-card p-3 text-center">
            <div style="font-size:2rem;font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--warning);"><?= count($tickets) ?></div>
            <p class="text-muted mb-0" style="font-size:.82rem;">Tickets</p>
          </div>
        </div>
        <!-- wishlist como link directo -->
        <div class="col-6 col-lg-3">
          <a href="<?= BASE_URL ?>/conta/wishlist" class="hx-card p-3 text-center text-decoration-none d-block">
            <div style="font-size:2rem;color:var(--danger);"><i class="bi bi-heart-fill"></i></div>
            <p class="text-muted mb-0" style="font-size:.82rem;">Wishlist</p>
          </a>
        </div>
      </div>

      <!-- últimas 5 encomendas — ver todas em /conta/encomendas -->
      <?php if (!empty($encomendas)): ?>
      <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;">Últimas encomendas</h5>
      <div class="hx-card overflow-hidden mb-4">
        <?php foreach ($encomendas as $enc): ?>
        <div class="d-flex align-items-center gap-3 p-3" style="border-bottom:1px solid var(--border);">
          <div class="flex-grow-1">
            <p style="font-weight:600;margin:0;font-size:.9rem;">#<?= $enc['id'] ?></p>
            <p class="text-muted mb-0" style="font-size:.78rem;"><?= date('d/m/Y', strtotime($enc['created_at'])) ?></p>
          </div>
          <!-- cor do badge varia com o status da encomenda -->
          <span class="hx-badge <?= match($enc['status']) {
            'pago','entregue' => 'hx-badge-success',
            'cancelado','reembolsado' => 'hx-badge-danger',
            'enviado','processando' => 'hx-badge-accent',
            default => 'hx-badge-muted'
          } ?>"><?= ucfirst($enc['status']) ?></span>
          <span style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);"><?= number_format((float)$enc['total'],2,',','.') ?>€</span>
          <a href="<?= BASE_URL ?>/conta/encomenda/<?= $enc['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;font-size:.8rem;">Ver</a>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
