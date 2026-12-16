<?php
// ============================================================
// painel/reembolsos/detalhe.php — um pedido de reembolso e a decisão
// variáveis: $reembolso (com cliente/encomenda/pagamento), $itens, $situacao
// ============================================================
$pageTitle = 'Reembolso #' . $reembolso['id'];
[$estadoTexto, $estadoCor] = Reembolso::ESTADOS[$reembolso['status']];
$podeDecidir = temPermissao('reembolsos.aprovar') && in_array($reembolso['status'], ['pendente', 'falhou'], true);
$sugerido    = min(Reembolso::centimos($reembolso['valor_aprovado'] ?? $reembolso['valor_pedido']), $situacao['disponivel']);
// sugere repor o stock quando o produto não chegou a sair ou volta em condições de ser vendido
$sugereStock = in_array($reembolso['motivo'], ['arrependimento', 'cancelamento', 'produto_errado'], true);
$url         = BASE_URL . '/painel/reembolso/' . $reembolso['id'];
?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/reembolsos" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;" aria-label="Voltar"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title">Reembolso #<?= $reembolso['id'] ?></h1>
  <span class="hx-badge <?= $estadoCor ?>"><?= $estadoTexto ?></span>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-8">
    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Pedido</h5></div>
      <div class="p-3">
        <p class="hx-label mb-0">Motivo</p><p><?= Reembolso::MOTIVOS[$reembolso['motivo']] ?></p>
        <?php if ($reembolso['descricao']): ?>
        <p class="hx-label mb-0">Descrição</p><p><?= nl2br(htmlspecialchars($reembolso['descricao'])) ?></p>
        <?php endif; ?>
        <p class="hx-label mb-0">Pedido por</p>
        <p class="mb-0"><?= htmlspecialchars($reembolso['pedido_por_nome'] ?? 'Conta eliminada') ?>
          <?= $reembolso['origem'] === 'cliente' ? '(cliente)' : '(equipa)' ?>,
          <?= date('d/m/Y H:i', strtotime($reembolso['created_at'])) ?></p>
      </div>
      <?php if ($itens): ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>Produto</th><th>Preço unit.</th><th>Qtd.</th></tr></thead>
          <tbody>
            <?php foreach ($itens as $it): ?>
            <tr>
              <td><?= htmlspecialchars($it['titulo'] ?? 'Produto removido') ?></td>
              <td><?= number_format((float)$it['preco_unit'], 2, ',', '.') ?>€</td>
              <td><?= (int)$it['quantidade'] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <p class="text-muted px-3 pb-3 mb-0">Só valor, sem devolução de produtos.</p>
      <?php endif; ?>
    </div>

    <?php if ($reembolso['erro']): ?>
    <div class="pnl-card p-3 mb-3" style="border-color:var(--<?= $reembolso['status'] === 'falhou' ? 'danger' : 'warning' ?>);">
      <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($reembolso['erro']) ?>
    </div>
    <?php endif; ?>

    <?php if ($podeDecidir): ?>
    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title"><?= $reembolso['status'] === 'falhou' ? 'Tentar novamente' : 'Aprovar' ?></h5></div>
      <form method="POST" action="<?= $url ?>/aprovar" class="p-3" onsubmit="return confirm('Devolver este valor ao cliente? Não é possível desfazer.');">
        <?= csrfInput() ?>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="valor">Valor a devolver (€)</label>
          <input type="number" id="valor" name="valor" class="hx-input" style="max-width:180px;" step="0.01" min="0.01"
                 max="<?= Reembolso::decimal($situacao['disponivel']) ?>" value="<?= Reembolso::decimal($sugerido) ?>" required>
          <p class="text-muted mb-0" style="font-size:.8rem;">Pedido: <?= Reembolso::euros(Reembolso::centimos($reembolso['valor_pedido'])) ?>. Máximo: <?= Reembolso::euros($situacao['disponivel']) ?>.</p>
        </div>
        <?php if ($itens): ?>
        <label class="d-flex align-items-center gap-2 mb-3">
          <input type="checkbox" name="repor_stock" <?= $sugereStock ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Voltar a pôr os produtos em stock</span>
        </label>
        <?php endif; ?>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="notas-aprovar">Mensagem para o cliente (opcional)</label>
          <textarea id="notas-aprovar" name="notas" class="hx-input" rows="2" maxlength="1000"></textarea>
        </div>
        <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-check-lg"></i> Aprovar e reembolsar</button>
      </form>
    </div>

    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Rejeitar</h5></div>
      <form method="POST" action="<?= $url ?>/rejeitar" class="p-3" onsubmit="return confirm('Rejeitar este pedido?');">
        <?= csrfInput() ?>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="notas-rejeitar">Explicação para o cliente</label>
          <textarea id="notas-rejeitar" name="notas" class="hx-input" rows="2" maxlength="1000" required></textarea>
        </div>
        <button type="submit" class="btn-hex btn-hex-danger">Rejeitar pedido</button>
      </form>
    </div>
    <?php elseif ($reembolso['status'] === 'processando' && temPermissao('reembolsos.aprovar')): ?>
    <form method="POST" action="<?= $url ?>/verificar">
      <?= csrfInput() ?>
      <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-arrow-repeat"></i> Verificar no PayPal</button>
      <p class="text-muted mt-2 mb-0" style="font-size:.8rem;">É seguro repetir: o PayPal não devolve o dinheiro duas vezes.</p>
    </form>
    <?php elseif ($reembolso['status'] === 'pendente'): ?>
    <p class="text-muted">A aguardar aprovação de um responsável.</p>
    <?php endif; ?>
  </div>

  <div class="col-12 col-lg-4">
    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Encomenda</h5></div>
      <div class="p-3">
        <p class="hx-label mb-0">Número</p>
        <p>
          <?php if (temPermissao('encomendas.gerir')): ?>
          <a href="<?= BASE_URL ?>/painel/encomenda/<?= $reembolso['encomenda_id'] ?>">#<?= $reembolso['encomenda_id'] ?></a>
          <?php else: ?>#<?= $reembolso['encomenda_id'] ?><?php endif; ?>
          (<?= htmlspecialchars($reembolso['encomenda_status']) ?>)
        </p>
        <p class="hx-label mb-0">Cliente</p>
        <p><?= htmlspecialchars($reembolso['cliente_nome']) ?><br><a href="mailto:<?= htmlspecialchars($reembolso['cliente_email']) ?>"><?= htmlspecialchars($reembolso['cliente_email']) ?></a></p>
        <div class="d-flex justify-content-between"><span class="text-muted">Pago</span><span><?= Reembolso::euros($situacao['pago']) ?></span></div>
        <div class="d-flex justify-content-between"><span class="text-muted">Já devolvido</span><span><?= Reembolso::euros($situacao['reembolsado']) ?></span></div>
        <div class="d-flex justify-content-between" style="font-weight:700;"><span>Falta devolver</span><span><?= Reembolso::euros($situacao['disponivel']) ?></span></div>
      </div>
    </div>

    <?php if ($reembolso['decidido_em']): ?>
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Decisão</h5></div>
      <div class="p-3">
        <p class="hx-label mb-0">Por</p>
        <p><?= htmlspecialchars($reembolso['decidido_por_nome'] ?? 'Conta eliminada') ?>, <?= date('d/m/Y H:i', strtotime($reembolso['decidido_em'])) ?></p>
        <?php if ($reembolso['valor_aprovado'] !== null): ?>
        <p class="hx-label mb-0">Valor aprovado</p><p><?= Reembolso::euros(Reembolso::centimos($reembolso['valor_aprovado'])) ?></p>
        <?php endif; ?>
        <?php if ($reembolso['notas_decisao']): ?>
        <p class="hx-label mb-0">Mensagem</p><p><?= nl2br(htmlspecialchars($reembolso['notas_decisao'])) ?></p>
        <?php endif; ?>
        <?php if ($reembolso['status'] === 'concluido'): ?>
        <p class="hx-label mb-0">Stock reposto</p><p><?= $reembolso['repor_stock'] && $itens ? 'Sim' : 'Não' ?></p>
        <p class="hx-label mb-0">Concluído</p><p><?= date('d/m/Y H:i', strtotime($reembolso['concluido_em'])) ?></p>
        <?php endif; ?>
        <?php if ($reembolso['paypal_refund_id']): ?>
        <p class="hx-label mb-0">Referência PayPal</p><p class="mb-0" style="word-break:break-all;"><?= htmlspecialchars($reembolso['paypal_refund_id']) ?></p>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
