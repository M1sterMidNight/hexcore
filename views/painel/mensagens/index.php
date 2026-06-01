<?php
$pageTitle = 'Mensagens de Contacto';
require BASE_PATH . '/views/painel/layout/header.php'; ?>

<div class="pnl-page-header d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
  <div>
    <h1 class="pnl-page-title">Mensagens</h1>
    <p class="pnl-page-sub">Formulário de contacto do site</p>
  </div>
  <?php if ($totalNovas > 0): ?>
  <span class="hx-badge hx-badge-danger" style="font-size:.85rem;padding:.35rem .8rem;"><?= $totalNovas ?> nova<?= $totalNovas > 1 ? 's' : '' ?></span>
  <?php endif; ?>
</div>

<?php foreach (getFlashMessages() as $f): ?>
  <div class="hx-alert hx-alert-<?= $f['type'] ?> mb-3"><?= $f['msg'] ?></div>
<?php endforeach; ?>

<div class="pnl-card overflow-hidden">
  <?php if (empty($mensagens)): ?>
    <div class="p-4 text-center text-muted" style="font-size:.9rem;">Nenhuma mensagem recebida.</div>
  <?php else: ?>
    <?php foreach ($mensagens as $m): ?>
    <a href="<?= BASE_URL ?>/painel/mensagens/<?= $m['id'] ?>" class="d-flex align-items-center gap-3 p-3 text-decoration-none"
       style="border-bottom:1px solid var(--border);transition:background .15s;<?= $m['status'] === 'nova' ? 'background:rgba(0,229,255,.04);' : '' ?>">
      <div style="width:8px;height:8px;border-radius:50%;flex-shrink:0;background:<?= $m['status'] === 'nova' ? 'var(--accent)' : 'var(--border)' ?>;"></div>
      <div class="flex-grow-1" style="min-width:0;">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span style="font-weight:600;font-size:.9rem;color:var(--text);"><?= htmlspecialchars($m['nome']) ?></span>
          <span style="font-size:.78rem;color:var(--text-muted);"><?= htmlspecialchars($m['email']) ?></span>
          <?php if ($m['user_id']): ?>
            <span class="hx-badge hx-badge-accent" style="font-size:.7rem;">Com conta</span>
          <?php endif; ?>
        </div>
        <p style="margin:0;font-size:.83rem;color:var(--text-dim);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
          <strong><?= htmlspecialchars($m['assunto']) ?></strong> — <?= htmlspecialchars(mb_substr($m['mensagem'], 0, 80)) ?>…
        </p>
      </div>
      <div class="text-end flex-shrink-0">
        <span class="hx-badge <?= $m['status'] === 'nova' ? 'hx-badge-accent' : 'hx-badge-success' ?>"><?= $m['status'] === 'nova' ? 'Nova' : 'Respondida' ?></span>
        <p style="margin:.3rem 0 0;font-size:.75rem;color:var(--text-muted);"><?= date('d/m/Y H:i', strtotime($m['created_at'])) ?></p>
      </div>
    </a>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php require BASE_PATH . '/views/painel/layout/footer.php'; ?>
