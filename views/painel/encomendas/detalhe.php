<?php
// ============================================================
// painel/encomendas/detalhe.php — detalhe de uma encomenda
// mostra os itens, dados do cliente, resumo e formulário de estado
// variáveis: $encomenda (row + dados do cliente), $itens (array de produtos)
//   $reembolsos (histórico), $sitReembolso (Reembolso::situacao)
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
                  <?php if (!empty($it['slug'])): // produto apagado entretanto: fica só o nome ?>
                  <a href="<?= BASE_URL ?>/produto/<?= htmlspecialchars($it['slug']) ?>"><?= htmlspecialchars($it['titulo']) ?></a>
                  <?php else: ?>
                  <?= htmlspecialchars($it['titulo']) ?>
                  <?php endif; ?>
                </div>
              </td>
              <td><?= number_format((float)$it['preco_unit'],2,',','.') ?>€</td>
              <td><?= $it['quantidade'] ?><?php if ($qr = (int)($sitReembolso['itens'][$it['id']]['quantidade_reembolsada'] ?? 0)): ?> <small class="text-muted">(<?= $qr ?> reembolsado<?= $qr > 1 ? 's' : '' ?>)</small><?php endif; ?></td>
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
      <?php if ($encomenda['status'] === 'reembolsado'): ?>
      <p class="text-muted p-3 mb-0">Esta encomenda foi reembolsada e o estado já não pode ser alterado.</p>
      <?php else: ?>
      <form method="POST" action="<?= BASE_URL ?>/painel/encomenda/<?= $encomenda['id'] ?>/atualizar" class="p-3">
        <?= csrfInput() ?>
        <div class="row g-2">
          <div class="col-12 col-md-8">
            <label class="hx-label" for="status">Estado</label>
            <!-- 'reembolsado' não aparece: só é atribuído quando o dinheiro é mesmo devolvido -->
            <select id="status" name="status" class="hx-input">
              <?php foreach (['pendente','pago','processando','enviado','entregue','cancelado'] as $s): ?>
              <option value="<?=$s?>" <?= $encomenda['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-4 d-flex align-items-end">
            <button type="submit" class="btn-hex btn-hex-primary w-100">Guardar</button>
          </div>
        </div>
      </form>
      <?php endif; ?>
    </div>

    <!-- reembolsos — histórico e registo de um novo pedido -->
    <div class="pnl-card mt-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Reembolsos</h5></div>
      <?php if ($reembolsos): ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>#</th><th>Motivo</th><th>Valor</th><th>Estado</th><th>Data</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($reembolsos as $r): [$rTexto, $rCor] = Reembolso::ESTADOS[$r['status']]; ?>
            <tr>
              <td>#<?= $r['id'] ?></td>
              <td><?= Reembolso::MOTIVOS[$r['motivo']] ?></td>
              <td><?= Reembolso::euros(Reembolso::centimos($r['valor_aprovado'] ?? $r['valor_pedido'])) ?></td>
              <td><span class="hx-badge <?= $rCor ?>"><?= $rTexto ?></span></td>
              <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
              <td><?php if (temPermissao('reembolsos.gerir', 'reembolsos.aprovar')): ?><a href="<?= BASE_URL ?>/painel/reembolso/<?= $r['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;">Ver</a><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <?php if (!$sitReembolso['elegivel']): ?>
      <p class="text-muted p-3 mb-0"><?= htmlspecialchars($sitReembolso['bloqueio']) ?></p>
      <?php elseif (temPermissao('reembolsos.gerir')): ?>
      <form method="POST" action="<?= BASE_URL ?>/painel/encomenda/<?= $encomenda['id'] ?>/reembolso" class="p-3">
        <?= csrfInput() ?>
        <p class="hx-label">Registar novo pedido — até <?= Reembolso::euros($sitReembolso['disponivel']) ?></p>
        <?php foreach ($sitReembolso['itens'] as $itemId => $it): if (!$it['quantidade_disponivel']) continue; ?>
        <div class="d-flex align-items-center gap-2 mb-2">
          <input type="number" id="item-<?= $itemId ?>" name="itens[<?= $itemId ?>]" class="hx-input" style="width:80px;" min="0" max="<?= $it['quantidade_disponivel'] ?>" value="0">
          <label for="item-<?= $itemId ?>"><?= htmlspecialchars($it['titulo'] ?? 'Produto removido') ?> <small class="text-muted">(máx. <?= $it['quantidade_disponivel'] ?>)</small></label>
        </div>
        <?php endforeach; ?>
        <div class="row g-2 mt-1">
          <div class="col-12 col-md-6">
            <label class="hx-label" for="motivo">Motivo</label>
            <select id="motivo" name="motivo" class="hx-input" required>
              <option value="">Selecionar...</option>
              <?php foreach (Reembolso::MOTIVOS as $codigo => $texto): ?>
              <option value="<?= $codigo ?>"><?= $texto ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label class="hx-label" for="valor">Valor (€)</label>
            <input type="number" id="valor" name="valor" class="hx-input" step="0.01" min="0.01" max="<?= Reembolso::decimal($sitReembolso['disponivel']) ?>" placeholder="Calcular pelos produtos">
          </div>
          <div class="col-12">
            <label class="hx-label" for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" class="hx-input" rows="2" maxlength="1000"></textarea>
          </div>
        </div>
        <p class="text-muted my-2" style="font-size:.8rem;">Para devolver só dinheiro, deixa as quantidades a zero e indica o valor.</p>
        <button type="submit" class="btn-hex btn-hex-outline"><i class="bi bi-arrow-counterclockwise"></i> Registar pedido</button>
      </form>
      <?php elseif (!$reembolsos): ?>
      <p class="text-muted p-3 mb-0">Sem reembolsos.</p>
      <?php endif; ?>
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
        <?php if (temPermissao('faturas.ver') && $encomenda['status'] === 'pago'): ?>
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
