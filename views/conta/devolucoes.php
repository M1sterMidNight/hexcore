<?php
// ============================================================
// conta/devolucoes.php — devoluções e reembolsos do cliente, todos juntos
// variáveis vindas do ContaController::devolucoes():
//   $pedidos     — Reembolso::doCliente(), cada um com os seus produtos em 'itens'
//   $porDevolver — Reembolso::encomendasPorDevolver()
// o pedido em si faz-se no formulário da página da encomenda; aqui só se lista e se cancela
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <h1 class="section-title mb-2">Devoluções e reembolsos</h1>
      <p class="text-muted mb-4" style="font-size:.88rem;">
        Tens 14 dias depois de receberes a encomenda para devolver um produto
        (vê os <a href="<?= BASE_URL ?>/termos" style="color:var(--accent);">Termos e Condições</a>).
        O dinheiro volta para a conta PayPal com que pagaste, depois de o pedido ser aprovado.
      </p>

      <?php if (!$pedidos && !$porDevolver): ?>
        <!-- estado vazio — nunca pediu nada e não tem encomendas que possa devolver -->
        <div class="hx-card p-5 text-center">
          <i class="bi bi-arrow-counterclockwise" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Sem devoluções</h4>
          <p class="text-muted mb-0">As encomendas pagas que ainda podes devolver aparecem aqui.</p>
          <a href="<?= BASE_URL ?>/conta/encomendas" class="btn-hex btn-hex-ghost mt-3">Ver encomendas</a>
        </div>
      <?php endif; ?>

      <?php if ($pedidos): ?>
      <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:.8rem;">Os meus pedidos</h6>
      <div class="hx-card overflow-hidden mb-4">
        <?php foreach ($pedidos as $r):
          // uma falha do PayPal é tratada pela equipa; para o cliente o pedido continua em curso
          [$rTexto, $rCor] = Reembolso::ESTADOS[$r['status'] === 'falhou' ? 'processando' : $r['status']]; ?>
        <div class="p-3" style="border-bottom:1px solid var(--border);">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="<?= BASE_URL ?>/conta/encomenda/<?= $r['encomenda_id'] ?>#reembolso"
               style="font-weight:700;font-family:'Rajdhani',sans-serif;color:var(--accent);text-decoration:none;">Encomenda #<?= $r['encomenda_id'] ?></a>
            <span class="hx-badge <?= $rCor ?>"><?= $rTexto ?></span>
            <span style="font-size:.85rem;"><?= Reembolso::MOTIVOS[$r['motivo']] ?></span>
            <span class="text-muted" style="font-size:.78rem;"><?= date('d/m/Y', strtotime($r['created_at'])) ?></span>
            <span class="ms-auto" style="font-weight:700;font-family:'Rajdhani',sans-serif;"><?= Reembolso::euros(Reembolso::centimos($r['valor_aprovado'] ?? $r['valor_pedido'])) ?></span>
          </div>
          <?php if ($r['itens']): ?>
          <p class="text-muted mt-2 mb-0" style="font-size:.82rem;">
            <?= implode(' · ', array_map(fn($it) => $it['quantidade'] . '× ' . htmlspecialchars($it['titulo'] ?? 'Produto'), $r['itens'])) ?>
          </p>
          <?php endif; ?>
          <?php if ($r['notas_decisao'] && in_array($r['status'], ['concluido', 'rejeitado'], true)): ?>
          <p class="text-muted mt-2 mb-0" style="font-size:.85rem;"><?= nl2br(htmlspecialchars($r['notas_decisao'])) ?></p>
          <?php endif; ?>
          <?php if ($r['status'] === 'pendente' && $r['origem'] === 'cliente'): ?>
          <form method="POST" action="<?= BASE_URL ?>/conta/reembolso/<?= $r['id'] ?>/cancelar" class="mt-2" onsubmit="return confirm('Cancelar o pedido de reembolso?');">
            <?= csrfInput() ?>
            <input type="hidden" name="voltar" value="devolucoes">
            <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.3rem .8rem;font-size:.82rem;">Cancelar pedido</button>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if ($porDevolver): ?>
      <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:.8rem;">Encomendas que podes devolver</h6>
      <div class="hx-card overflow-hidden">
        <?php foreach ($porDevolver as $enc): ?>
        <div class="d-flex flex-wrap align-items-center gap-3 p-3" style="border-bottom:1px solid var(--border);">
          <div style="min-width:80px;">
            <p style="font-weight:700;margin:0;font-family:'Rajdhani',sans-serif;">#<?= $enc['id'] ?></p>
            <p class="text-muted mb-0" style="font-size:.75rem;"><?= date('d/m/Y', strtotime($enc['created_at'])) ?></p>
          </div>
          <span class="hx-badge <?= match($enc['status']) {
            'pago','entregue' => 'hx-badge-success',
            'cancelado','reembolsado' => 'hx-badge-danger',
            'enviado','processando' => 'hx-badge-accent',
            default => 'hx-badge-muted'
          } ?>"><?= ucfirst($enc['status']) ?></span>
          <span class="text-muted" style="font-size:.82rem;"><?= $enc['artigos'] ?> <?= $enc['artigos'] === 1 ? 'artigo' : 'artigos' ?></span>
          <span class="ms-auto" style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);">
            <?= number_format((float)$enc['total'], 2, ',', '.') ?>€
          </span>
          <!-- ?devolver=1 abre logo o formulário na página da encomenda -->
          <a href="<?= BASE_URL ?>/conta/encomenda/<?= $enc['id'] ?>?devolver=1#reembolso" class="btn-hex btn-hex-ghost" style="padding:.3rem .8rem;font-size:.82rem;">
            <i class="bi bi-arrow-counterclockwise"></i> Pedir devolução
          </a>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
