<?php
// ============================================================
// painel/encomendas/detalhe.php — detalhe de uma encomenda
// mostra os itens, dados do cliente, resumo e formulário de estado
// variáveis: $encomenda (row + dados do cliente), $itens (array de produtos)
// ============================================================
$pageTitle = 'Encomenda #'.$encomenda['id']; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/encomendas" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title">Encomenda #<?= $encomenda['id'] ?></h1>
</div>

<div class="row g-3">
  <!-- coluna principal — itens + formulário de estado -->
  <div class="col-12 col-lg-8">
    <!-- tabela com os produtos comprados; subtotal calculado aqui na view porque não vem pré-calculado da DB -->
    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Itens</h5></div>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>Produto</th><th>Preço unit.</th><th>Qty</th><th>Subtotal</th></tr></thead>
          <tbody>
            <?php foreach ($itens as $it): ?>
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <?php if ($it['imagem_principal']): ?>
                  <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($it['imagem_principal']) ?>" alt="" style="width:40px;height:40px;object-fit:contain;border-radius:4px;background:var(--surface2);">
                  <?php endif; ?>
                  <a href="<?= BASE_URL ?>/produto/<?= $it['produto_id'] ?>"><?= htmlspecialchars($it['titulo']) ?></a>
                </div>
              </td>
              <td><?= number_format((float)$it['preco_unit'],2,',','.') ?>€</td>
              <td><?= $it['quantidade'] ?></td>
              <!-- preco_unit × quantidade — não existe coluna subtotal na DB, calcula-se aqui -->
              <td style="font-weight:600;"><?= number_format((float)$it['preco_unit']*$it['quantidade'],2,',','.') ?>€</td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- formulário para mudar o estado da encomenda — POST para PainelController::atualizarEncomenda() -->
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Atualizar estado</h5></div>
      <form method="POST" action="<?= BASE_URL ?>/painel/encomenda/<?= $encomenda['id'] ?>/atualizar" class="p-3">
        <?= csrfInput() ?>
        <div class="row g-2">
          <div class="col-12 col-md-8">
            <label class="hx-label">Estado</label>
            <!-- o estado actual vem seleccionado pelo controller via $encomenda['status'] -->
            <select name="status" class="hx-input">
              <?php foreach (['pendente','pago','processando','enviado','entregue','cancelado','reembolsado'] as $s): ?>
              <option value="<?=$s?>" <?= $encomenda['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-4 d-flex align-items-end">
            <button type="submit" class="btn-hex btn-hex-primary w-100">Guardar</button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- coluna lateral — cliente + resumo financeiro -->
  <div class="col-12 col-lg-4">
    <!-- dados do cliente — join com a tabela utilizadores feito no controller -->
    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Cliente</h5></div>
      <div class="p-3">
        <p class="hx-label mb-0">Nome</p><p><?= htmlspecialchars($encomenda['nome']) ?></p>
        <p class="hx-label mb-0">Email</p><p><a href="mailto:<?= htmlspecialchars($encomenda['email']) ?>"><?= htmlspecialchars($encomenda['email']) ?></a></p>
        <?php if ($encomenda['contacto']): ?><p class="hx-label mb-0">Telefone</p><p><?= htmlspecialchars($encomenda['contacto']) ?></p><?php endif; ?>
        <p class="hx-label mb-0">Morada entrega</p>
        <!-- nl2br porque a morada pode ter múltiplas linhas guardadas com \n -->
        <p class="text-muted" style="font-size:.85rem;"><?= nl2br(htmlspecialchars($encomenda['morada_entrega'])) ?></p>
      </div>
    </div>

    <!-- resumo — desconto e total; o desconto só aparece se existir (campo nullable na DB) -->
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Resumo</h5></div>
      <div class="p-3">
        <?php if ($encomenda['desconto']): ?>
        <div class="d-flex justify-content-between mb-2"><span class="text-muted">Desconto</span><span style="color:var(--success);">-<?= number_format((float)$encomenda['desconto'],2,',','.') ?>€</span></div>
        <?php endif; ?>
        <div class="d-flex justify-content-between" style="font-weight:700;font-size:1.1rem;font-family:'Rajdhani',sans-serif;">
          <span>Total</span><span style="color:var(--accent);"><?= number_format((float)$encomenda['total'],2,',','.') ?>€</span>
        </div>
        <p class="text-muted mt-2 mb-0" style="font-size:.8rem;">Registada: <?= date('d/m/Y H:i',strtotime($encomenda['created_at'])) ?></p>
        <!-- link para a fatura — abre numa tab nova, é uma página de impressão standalone (conta/fatura.php) -->
        <a href="<?= BASE_URL ?>/conta/fatura/<?= $encomenda['id'] ?>" target="_blank" class="btn-hex btn-hex-ghost mt-3 w-100" style="text-align:center;"><i class="bi bi-printer"></i> Imprimir fatura</a>
        <?php if (hasRole(ROLE_GERENTE, ROLE_GERENTE_GERAL, ROLE_ADMIN) && $encomenda['status'] === 'pago'): ?>
        <form method="POST" action="<?= BASE_URL ?>/painel/encomenda/<?= $encomenda['id'] ?>/reenviar-fatura" class="mt-2">
          <?= csrfInput() ?>
          <button type="submit" class="btn-hex btn-hex-ghost w-100" style="text-align:center;font-size:.85rem;">
            <i class="bi bi-envelope-arrow-up"></i> Reenviar fatura por email
          </button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
