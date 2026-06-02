<?php
// ============================================================
// conta/tickets.php — lista de tickets do cliente + form para criar novo
// o modal de novo ticket usa o sistema de modais do main.js (openModal)
// variáveis: $tickets
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="section-title">Tickets / Suporte</h1>
        <!-- abre o modal de criar novo ticket -->
        <button class="btn-hex btn-hex-primary" onclick="openModal('modal-ticket')">
          <i class="bi bi-plus"></i> Novo ticket
        </button>
      </div>

      <?php if (empty($tickets)): ?>
        <div class="hx-card p-5 text-center">
          <i class="bi bi-headset" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Sem tickets abertos</h4>
          <p class="text-muted">Precisas de ajuda? Abre um ticket.</p>
        </div>
      <?php else: ?>
        <div class="hx-card overflow-hidden">
          <?php foreach ($tickets as $t): ?>
          <div class="d-flex flex-wrap align-items-center gap-3 p-3" style="border-bottom:1px solid var(--border);">
            <div class="flex-grow-1">
              <p style="font-weight:600;margin:0;font-size:.9rem;"><?= htmlspecialchars($t['assunto']) ?></p>
              <p class="text-muted mb-0" style="font-size:.75rem;">
                <?= ucfirst($t['tipo']) ?> · <?= date('d/m/Y', strtotime($t['created_at'])) ?>
              </p>
            </div>
            <!-- badge: verde se resolvido, azul se em análise, amarelo se aberto -->
            <span class="hx-badge <?= match($t['status']) {
              'resolvido','fechado' => 'hx-badge-success',
              'em_analise' => 'hx-badge-accent',
              default => 'hx-badge-warning'
            } ?>"><?= str_replace('_',' ',ucfirst($t['status'])) ?></span>
            <a href="<?= BASE_URL ?>/conta/ticket/<?= $t['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;font-size:.8rem;">Ver</a>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- modal de criação de novo ticket — o submit vai para ContaController::criarTicket() -->
<div class="hx-modal-backdrop" id="modal-ticket">
  <div class="hx-modal">
    <div class="hx-modal-header">
      <span class="hx-modal-title">Novo ticket</span>
      <button class="hx-modal-close" data-close-modal="modal-ticket">&times;</button>
    </div>
    <div class="hx-modal-body">
      <form method="POST" action="<?= BASE_URL ?>/conta/ticket">
        <?= csrfInput() ?>
        <div class="hx-form-group">
          <label class="hx-label">Tipo</label>
          <select name="tipo" class="hx-input">
            <option value="suporte">Suporte</option>
            <option value="reclamacao">Reclamação</option>
            <option value="devolucao">Devolução</option>
          </select>
        </div>
        <div class="hx-form-group">
          <label class="hx-label">Assunto *</label>
          <input type="text" name="assunto" class="hx-input" maxlength="255" data-counter placeholder="Descreve brevemente..." required>
        </div>
        <div class="hx-form-group">
          <label class="hx-label">Descrição *</label>
          <textarea name="descricao" class="hx-input" rows="4" maxlength="2000" data-counter required placeholder="Explica a situação..."></textarea>
        </div>
        <div class="hx-modal-footer" style="padding:0;border:none;margin-top:1rem;">
          <button type="button" class="btn-hex btn-hex-ghost" data-close-modal="modal-ticket">Cancelar</button>
          <button type="submit" class="btn-hex btn-hex-primary">Enviar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
