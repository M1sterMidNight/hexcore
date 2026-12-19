<?php
// ============================================================
// conta/ticket_detalhe.php — detalhe de um ticket de suporte
// o ContaController já verificou user_id == currentUserId()
// variáveis: $ticket, $respostas (sem as notas internas)
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <div class="d-flex align-items-center gap-3 mb-4">
        <a href="<?= BASE_URL ?>/conta/tickets" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
        <h1 class="section-title">Ticket #<?= $ticket['id'] ?></h1>
        <span class="hx-badge ms-auto <?= match($ticket['status']) {
          'resolvido','fechado' => 'hx-badge-success',
          'em_analise' => 'hx-badge-accent',
          default => 'hx-badge-warning'
        } ?>"><?= str_replace('_',' ',ucfirst($ticket['status'])) ?></span>
      </div>

      <!-- o que o cliente escreveu -->
      <div class="hx-card p-4 mb-3">
        <p class="hx-label">Assunto</p><h5><?= htmlspecialchars($ticket['assunto']) ?></h5>
        <p class="hx-label mt-3">Descrição</p>
        <p class="text-muted"><?= nl2br(htmlspecialchars($ticket['descricao'])) ?></p>
        <?php if ($ticket['encomenda_id']): ?>
        <p class="hx-label mt-3">Encomenda</p>
        <p class="mb-0"><a href="<?= BASE_URL ?>/conta/encomenda/<?= (int)$ticket['encomenda_id'] ?>" style="color:var(--accent);">#<?= (int)$ticket['encomenda_id'] ?></a></p>
        <?php endif; ?>
      </div>

      <!-- respostas da equipa — escritas no painel admin pelo trabalhador/gerente -->
      <?php foreach ($respostas as $resp): ?>
      <div class="hx-card p-4 mb-3" style="border-left:3px solid var(--accent);">
        <p class="hx-label"><i class="bi bi-headset"></i> Resposta da equipa HEXCORE · <?= date('d/m/Y H:i', strtotime($resp['created_at'])) ?></p>
        <div style="font-size:.9rem;line-height:1.7;"><?= $resp['mensagem'] ?></div>
      </div>
      <?php endforeach; ?>
      <?php if (!$respostas): ?>
        <div class="hx-alert hx-alert-info"><i class="bi bi-clock"></i> A aguardar resposta da nossa equipa.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
