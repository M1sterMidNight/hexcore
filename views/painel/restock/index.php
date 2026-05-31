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
<div class="hx-alert hx-alert-success mb-3">
  <i class="bi bi-check-circle-fill"></i> Pedido submetido com sucesso.
</div>
<?php endif; ?>
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <h1 class="pnl-page-title">Reabastecimento</h1>
  <a href="<?= BASE_URL ?>/painel/restock/criar" class="btn-hex btn-hex-primary">
    <i class="bi bi-plus-lg"></i> Novo pedido
  </a>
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
      <?php foreach ([''=>'Todos','pendente'=>'Pendentes','aprovado'=>'Aprovados','recebido'=>'Recebidos','cancelado'=>'Cancelados'] as $val => $label): ?>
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
    <table class="table table-hover mb-0" style="font-size:.88rem;">
      <thead>
        <tr class="text-muted" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;">
          <th class="px-3 py-2">#</th>
          <th class="px-3 py-2">Produto</th>
          <th class="px-3 py-2">Qtd</th>
          <th class="px-3 py-2">Fornecedor</th>
          <th class="px-3 py-2">Total</th>
          <th class="px-3 py-2">Entrega est.</th>
          <th class="px-3 py-2">Estado</th>
          <th class="px-3 py-2">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pedidos as $r): ?>
        <?php
        // cor do badge conforme o estado do pedido
        $sc = match($r['status']) {
            'aprovado' => 'hx-badge-success',
            'recebido' => 'hx-badge-accent',
            'cancelado'=> 'hx-badge-danger',
            default    => 'hx-badge-warning',
        };
        ?>
        <tr>
          <td class="px-3 py-2 text-muted"><?= $r['id'] ?></td>
          <td class="px-3 py-2">
            <a href="<?= BASE_URL ?>/painel/produto/<?= $r['produto_id'] ?>/editar"
               style="font-weight:600;color:var(--text);">
              <?= htmlspecialchars($r['titulo']) ?>
            </a>
            <br><span class="text-muted" style="font-size:.75rem;">Stock atual: <?= $r['stock_atual'] ?></span>
          </td>
          <td class="px-3 py-2"><strong><?= $r['qt_pedida'] ?></strong></td>
          <td class="px-3 py-2"><?= htmlspecialchars($r['fornecedor'] ?? '—') ?></td>
          <td class="px-3 py-2">
            <?= $r['total'] ? number_format($r['total'], 2, ',', '.') . '€' : '—' ?>
          </td>
          <td class="px-3 py-2">
            <?= $r['data_entrega_estimada'] ? date('d/m/Y', strtotime($r['data_entrega_estimada'])) : '—' ?>
          </td>
          <td class="px-3 py-2">
            <span class="hx-badge <?= $sc ?>"><?= ucfirst($r['status']) ?></span>
          </td>
          <td class="px-3 py-2">
            <div class="d-flex gap-1">
              <?php
              $podeAprovar  = $r['status'] === 'pendente'  && (hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN) || (hasRole(ROLE_GERENTE) && hasDept(DEPT_ARMAZEM)));
              $podeReceber  = $r['status'] === 'aprovado'  && (hasDept(DEPT_ARMAZEM) || hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN));
              $podeCancelar = $r['status'] === 'pendente'  && (hasDept(DEPT_ARMAZEM) || hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN));
              ?>
              <!-- gerente do armazém / gerente_geral / admin aprovam -->
              <?php if ($podeAprovar): ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/aprovar">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-primary" style="padding:.2rem .5rem;font-size:.8rem;" title="Aprovar">
                  <i class="bi bi-check-lg"></i>
                </button>
              </form>
              <?php endif; ?>
              <!-- armazém / gerente_geral / admin marcam como recebido -->
              <?php if ($podeReceber): ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/receber">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-outline" style="padding:.2rem .5rem;font-size:.8rem;"
                        title="Marcar como recebido"
                        data-confirm="Confirmas que recebeste <?= $r['qt_pedida'] ?> unidades de '<?= htmlspecialchars($r['titulo']) ?>'? O stock será actualizado automaticamente.">
                  <i class="bi bi-box-arrow-in-down"></i>
                </button>
              </form>
              <?php endif; ?>
              <!-- armazém / gerente_geral / admin cancelam -->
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
