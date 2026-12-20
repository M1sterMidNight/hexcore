<?php
// ============================================================
// painel/restock/index.php — pedidos de reabastecimento de stock
// variáveis vindas de PainelController::restock():
//   $pedidos, $total, $totalPaginas, $p, $status
// fluxo: armazém cria → gerente aprova → armazém marca como recebido
// quando marcado como recebido o stock do produto sobe automaticamente
// ============================================================

$pageTitle = 'Restock';
?>
<?php if (isset($_GET['saved'])): ?>
<div class="hx-alert hx-alert-success mb-3">Pedido submetido. Aguarda aprovacao do gerente.</div>
<?php endif; ?>
<?php if (isset($_GET['aprovado'])): ?>
<div class="hx-alert hx-alert-success mb-3">Pedido aprovado com sucesso.</div>
<?php endif; ?>
<?php if (isset($_GET['rejeitado'])): ?>
<div class="hx-alert hx-alert-danger mb-3">Pedido rejeitado.</div>
<?php endif; ?>
<?php if (isset($_GET['fatura_ok'])): ?>
<div class="hx-alert hx-alert-success mb-3">Fatura anexada com sucesso.</div>
<?php endif; ?>
<?php if (isset($_GET['fatura_erro'])): ?>
<div class="hx-alert hx-alert-danger mb-3">Erro ao anexar fatura. Usa PDF, JPG ou PNG.</div>
<?php endif; ?>
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <h1 class="pnl-page-title">Reabastecimento</h1>
  <?php if (temPermissao('restock.pedir')): ?>
  <a href="<?= BASE_URL ?>/painel/restock/criar" class="btn-hex btn-hex-primary">
    <i class="bi bi-plus-lg"></i> Novo pedido
  </a>
  <?php endif; ?>
</div>

<!-- alertas de contexto: quantos produtos estão abaixo do stock mínimo -->
<?php
$baixo = getDB()->query("SELECT COUNT(*) FROM produtos WHERE stock <= stock_minimo AND ativo=1")->fetchColumn();
if ($baixo > 0):
?>
<div class="hx-alert hx-alert-warning mb-4">
  <i class="bi bi-exclamation-triangle-fill"></i>
  <strong><?= $baixo ?> produto<?= $baixo > 1 ? 's' : '' ?></strong> com stock abaixo do mínimo.
  <a href="<?= BASE_URL ?>/painel/stock?filtro=baixo" style="color:inherit;font-weight:600;margin-left:.3rem;">Ver stock</a>
</div>
<?php endif; ?>

<!-- filtro por estado do pedido -->
<div class="pnl-card mb-4">
  <div class="pnl-card-head">
    <h2 class="pnl-card-title">Pedidos</h2>
    <div class="d-flex gap-2 flex-wrap">
      <?php foreach ([''=>'Todos','pendente'=>'Pendentes','aprovado'=>'Aprovados','recebido'=>'Recebidos','rejeitado'=>'Rejeitados','cancelado'=>'Cancelados'] as $val => $label): ?>
        <a href="?status=<?= $val ?>"
           class="btn-hex <?= $status === $val ? 'btn-hex-primary' : 'btn-hex-ghost' ?>"
           style="padding:.25rem .6rem;font-size:.8rem;">
          <?= $label ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (empty($pedidos)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-inbox" style="font-size:2.5rem;display:block;margin-bottom:.5rem;"></i>
      Nenhum pedido encontrado.
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="hx-table" style="font-size:.88rem;">
      <thead>
        <tr style="font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;">
          <th class="px-3 py-2">#</th>
          <th class="px-3 py-2">Produto</th>
          <th class="px-3 py-2">Qtd</th>
          <th class="px-3 py-2">Fornecedor</th>
          <th class="px-3 py-2">Total</th>
          <th class="px-3 py-2">Entrega est.</th>
          <th class="px-3 py-2">Estado</th>
          <th class="px-3 py-2">Notas</th>
          <th class="px-3 py-2">Acoes</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pedidos as $r): ?>
        <?php
        // cor do badge conforme o estado do pedido
        $sc = match($r['status']) {
            'aprovado'  => 'hx-badge-success',
            'recebido'  => 'hx-badge-accent',
            'cancelado' => 'hx-badge-danger',
            'rejeitado' => 'hx-badge-danger',
            default     => 'hx-badge-warning',
        };
        ?>
        <tr>
          <td class="px-3 py-2 text-muted"><?= $r['id'] ?></td>
          <td class="px-3 py-2">
            <a href="<?= BASE_URL ?>/painel/produto/<?= $r['produto_id'] ?>/editar"
               style="font-weight:600;color:var(--text);">
              <?= htmlspecialchars($r['titulo']) ?>
            </a>
            <br><span class="text-muted" style="font-size:.75rem;">Stock atual: <?= $r['stock_atual'] ?>
              · Reservado: <?php if ($r['reservado_atual'] > 0): ?><strong style="color:var(--warning);" title="Já pagas, à espera de restock"><?= (int)$r['reservado_atual'] ?></strong><?php else: ?>0<?php endif; ?></span>
          </td>
          <td class="px-3 py-2"><strong><?= $r['qt_aprovada'] ?? $r['qt_pedida'] ?></strong></td>
          <td class="px-3 py-2"><?= htmlspecialchars($r['fornecedor'] ?? '—') ?></td>
          <td class="px-3 py-2">
            <?= $r['valor'] ? number_format((float)$r['valor'], 2, ',', '.') . '€' : '—' ?>
          </td>
          <td class="px-3 py-2">
            <?= $r['data_entrega_estimada'] ? date('d/m/Y', strtotime($r['data_entrega_estimada'])) : '—' ?>
          </td>
          <td class="px-3 py-2">
            <span class="hx-badge <?= $sc ?>"><?= ucfirst($r['status']) ?></span>
          </td>
          <td class="px-3 py-2">
            <?php
            // notas do gerente (aprovado ou rejeitado)
            if (!empty($r['notas_gerente'])): ?>
            <div style="font-size:.75rem;color:var(--text-muted);max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                 title="<?= htmlspecialchars($r['notas_gerente']) ?>">
              <i class="bi bi-chat-left-text"></i> <?= htmlspecialchars($r['notas_gerente']) ?>
            </div>
            <?php endif;
            // sugestao de preco do gerente
            if (!empty($r['sugestao_preco_venda'])): ?>
            <div style="font-size:.75rem;color:var(--accent);">
              <i class="bi bi-tag"></i> Sugestao preco: <?= number_format((float)$r['sugestao_preco_venda'],2,',','.') ?>€
            </div>
            <?php endif; ?>
          </td>
          <td class="px-3 py-2">
            <div class="d-flex gap-1 flex-wrap">
              <?php
              $podeRever    = $r['status'] === 'pendente'  && temPermissao('restock.aprovar');
              $podeReceber  = $r['status'] === 'aprovado'  && temPermissao('stock.gerir');
              $podeCancelar = $r['status'] === 'pendente'  && temPermissao('restock.pedir');
              ?>
              <?php if ($podeRever): ?>
              <!-- aprovacao direta — concorda com tudo -->
              <form method="POST" action="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/aprovar">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-primary" style="padding:.2rem .5rem;font-size:.8rem;"
                        title="Aprovar diretamente">
                  <i class="bi bi-check-lg"></i>
                </button>
              </form>
              <!-- modificar antes de aprovar -->
              <a href="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/rever"
                 class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;" title="Modificar e aprovar">
                <i class="bi bi-pencil"></i>
              </a>
              <?php endif; ?>
              <?php if ($podeReceber): ?>
              <?php $qtReal = $r['qt_aprovada'] ?? $r['qt_pedida']; ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/receber">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-outline" style="padding:.2rem .5rem;font-size:.8rem;"
                        title="Marcar como recebido (<?= $qtReal ?> unid.)"
                        data-confirm="Confirmas que recebeste <?= $qtReal ?> unidades de '<?= htmlspecialchars($r['titulo']) ?>'? O stock sera atualizado automaticamente.">
                  <i class="bi bi-box-arrow-in-down"></i>
                </button>
              </form>
              <?php endif; ?>
              <?php if ($r['status'] === 'recebido' && temPermissao('stock.gerir')): ?>
              <?php if (empty($r['fatura_path'])): ?>
              <button class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;color:var(--text-muted);"
                      title="Anexar fatura do distribuidor"
                      onclick="document.getElementById('faturaForm<?= $r['id'] ?>').style.display='block';this.style.display='none';">
                <i class="bi bi-paperclip"></i>
              </button>
              <form id="faturaForm<?= $r['id'] ?>" method="POST"
                    action="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/fatura"
                    enctype="multipart/form-data"
                    style="display:none;margin-top:.3rem;">
                <?= csrfInput() ?>
                <div class="d-flex gap-1 align-items-center">
                  <input type="file" name="fatura" accept=".pdf,.jpg,.jpeg,.png"
                         style="font-size:.72rem;max-width:140px;" required>
                  <button type="submit" class="btn-hex btn-hex-primary" style="padding:.15rem .4rem;font-size:.75rem;">
                    <i class="bi bi-upload"></i>
                  </button>
                </div>
              </form>
              <?php else: ?>
              <a href="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($r['fatura_path']) ?>"
                 target="_blank" class="btn-hex btn-hex-ghost"
                 style="padding:.2rem .5rem;font-size:.8rem;color:var(--accent);" title="Ver fatura">
                <i class="bi bi-file-earmark-pdf"></i>
              </a>
              <?php endif; ?>
              <?php endif; ?>
              <?php if ($podeCancelar): ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/cancelar">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;color:var(--danger);"
                        title="Cancelar" data-confirm="Cancelar este pedido?">
                  <i class="bi bi-x-lg"></i>
                </button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- paginação -->
  <?php if ($totalPaginas > 1): ?>
  <div class="d-flex justify-content-center py-3">
    <div class="hx-pagination">
      <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['p' => $i])) ?>"
           class="hx-page-btn <?= $i === $p ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
