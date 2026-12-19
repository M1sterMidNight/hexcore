<?php
// ============================================================
// conta/encomenda.php — detalhe de uma encomenda específica
// o ContaController::encomenda() já verificou que pertence ao user antes de chegar aqui
// variáveis: $encomenda, $items, $reembolsos (histórico), $sitReembolso (Reembolso::situacao)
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

          <!-- reembolsos — só aparece se houver pedidos ou se a encomenda puder ser reembolsada -->
          <?php if ($reembolsos || $sitReembolso['elegivel']): ?>
          <div class="hx-card p-3 mb-3" id="reembolso">
            <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:.8rem;">Reembolso</h6>
            <?php foreach ($reembolsos as $r): [$rTexto, $rCor] = Reembolso::ESTADOS[$r['status']]; ?>
            <div class="pb-3 mb-3" style="border-bottom:1px solid var(--border);">
              <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- uma falha do PayPal é tratada pela equipa; para o cliente o pedido continua em curso -->
                <?php if ($r['status'] === 'falhou') [$rTexto, $rCor] = Reembolso::ESTADOS['processando']; ?>
                <span class="hx-badge <?= $rCor ?>"><?= $rTexto ?></span>
                <span style="font-size:.85rem;"><?= Reembolso::MOTIVOS[$r['motivo']] ?></span>
                <span class="text-muted" style="font-size:.78rem;"><?= date('d/m/Y', strtotime($r['created_at'])) ?></span>
                <span class="ms-auto" style="font-weight:700;font-family:'Rajdhani',sans-serif;"><?= Reembolso::euros(Reembolso::centimos($r['valor_aprovado'] ?? $r['valor_pedido'])) ?></span>
              </div>
              <?php if ($r['notas_decisao'] && in_array($r['status'], ['concluido', 'rejeitado'], true)): ?>
              <p class="text-muted mt-2 mb-0" style="font-size:.85rem;"><?= nl2br(htmlspecialchars($r['notas_decisao'])) ?></p>
              <?php endif; ?>
              <?php if ($r['status'] === 'pendente' && $r['origem'] === 'cliente'): ?>
              <form method="POST" action="<?= BASE_URL ?>/conta/reembolso/<?= $r['id'] ?>/cancelar" class="mt-2" onsubmit="return confirm('Cancelar o pedido de reembolso?');">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.3rem .8rem;font-size:.82rem;">Cancelar pedido</button>
              </form>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <?php $itensReembolso = array_filter($sitReembolso['itens'], fn($i) => $i['quantidade_disponivel'] > 0); ?>
            <?php if ($sitReembolso['elegivel'] && $itensReembolso): ?>
            <!-- vindo da página das devoluções (?devolver=1) o formulário já aparece aberto -->
            <details<?= isset($_GET['devolver']) ? ' open' : '' ?>>
              <summary style="cursor:pointer;font-size:.9rem;color:var(--accent);">Pedir reembolso</summary>
              <form method="POST" action="<?= BASE_URL ?>/conta/encomenda/<?= $encomenda['id'] ?>/reembolso" class="mt-3">
                <?= csrfInput() ?>
                <p class="hx-label">Que produtos queres devolver?</p>
                <?php foreach ($itensReembolso as $itemId => $it): ?>
                <div class="d-flex align-items-center gap-2 mb-2">
                  <input type="number" id="item-<?= $itemId ?>" name="itens[<?= $itemId ?>]" class="hx-input" style="width:80px;" min="0" max="<?= $it['quantidade_disponivel'] ?>" value="<?= count($itensReembolso) === 1 ? $it['quantidade_disponivel'] : 0 ?>">
                  <label for="item-<?= $itemId ?>" style="font-size:.88rem;"><?= htmlspecialchars($it['titulo'] ?? 'Produto') ?> <small class="text-muted">(máx. <?= $it['quantidade_disponivel'] ?>)</small></label>
                </div>
                <?php endforeach; ?>
                <div class="hx-form-group my-3">
                  <label class="hx-label" for="motivo">Motivo</label>
                  <select id="motivo" name="motivo" class="hx-input" required>
                    <option value="">Selecionar...</option>
                    <?php foreach (Reembolso::MOTIVOS as $codigo => $texto): ?>
                    <option value="<?= $codigo ?>"><?= $texto ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="hx-form-group mb-3">
                  <label class="hx-label" for="descricao">Descrição (opcional)</label>
                  <textarea id="descricao" name="descricao" class="hx-input" rows="3" maxlength="1000"></textarea>
                </div>
                <button type="submit" class="btn-hex btn-hex-primary">Enviar pedido</button>
                <p class="text-muted mt-2 mb-0" style="font-size:.78rem;">O dinheiro volta para a conta PayPal com que pagaste, depois de o pedido ser aprovado.</p>
              </form>
            </details>
            <?php endif; ?>
          </div>
          <?php endif; ?>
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
            <a href="<?= BASE_URL ?>/conta/tickets?encomenda=<?= $encomenda['id'] ?>" class="btn-hex btn-hex-ghost" style="flex:1;justify-content:center;font-size:.82rem;">
              <i class="bi bi-headset"></i> Suporte
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
