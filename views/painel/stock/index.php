<?php
// ============================================================
// painel/stock/index.php — gestão de stock dos produtos
// filtra por texto ou por produtos com stock baixo ($filtro=baixo)
// variáveis: $produtos, $total, $totalPaginas, $p, $q, $filtro
// ============================================================
$pageTitle = 'Stock'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Gestão de Stock</h1>
  <span class="text-muted"><?= number_format($total) ?> produto(s)</span>
</div>

<!-- filtro GET — sem submit JS, recarrega a página normalmente -->
<div class="pnl-card mb-4">
  <form method="GET" class="d-flex flex-wrap gap-2 p-3">
    <input type="text" name="q" class="hx-input" placeholder="Título ou SKU..." value="<?= htmlspecialchars($q) ?>" style="max-width:220px;">
    <!-- o filtro "baixo" limita a query do controller a produtos onde stock <= stock_minimo -->
    <select name="filtro" class="hx-input" style="max-width:180px;">
      <option value="">Todos</option>
      <option value="baixo" <?= $filtro==='baixo'?'selected':'' ?>>Stock baixo</option>
    </select>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Filtrar</button>
  </form>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>Produto</th><th>SKU</th><th>Categoria</th><th>Stock</th><th title="Unidades já pagas à espera de restock">Reservado</th><th>Mínimo</th><th>Preço</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($produtos as $p): ?>
        <?php $baixo = $p['stock'] <= $p['stock_minimo']; ?>
        <!-- pnl-row-danger pinta a linha de vermelho subtil quando o stock está em alerta -->
        <tr class="<?= $baixo ? 'pnl-row-danger' : '' ?>">
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php if ($p['imagem_principal']): ?>
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($p['imagem_principal']) ?>" alt="" style="width:32px;height:32px;object-fit:contain;border-radius:4px;">
              <?php endif; ?>
              <span style="font-size:.9rem;"><?= htmlspecialchars($p['titulo']) ?></span>
            </div>
          </td>
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($p['sku'] ?? '—') ?></td>
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($p['cat'] ?? '—') ?></td>
          <td>
            <!-- id="stock-{id}" é usado pelo JS abaixo para actualizar o número sem recarregar a página -->
            <span class="pnl-stock-val <?= $baixo ? 'danger' : '' ?>" data-produto-id="<?= $p['id'] ?>" id="stock-<?= $p['id'] ?>">
              <?= $p['stock'] ?>
            </span>
          </td>
          <!-- unidades já pagas que o armazém não tinha — as próximas que entrarem vão para estas encomendas -->
          <td><span id="reservado-<?= $p['id'] ?>" title="Já pagas, à espera de restock"
                    style="<?= $p['stock_reservado'] > 0 ? 'color:var(--warning);font-weight:700;' : 'color:var(--text-muted);' ?>"><?= (int)$p['stock_reservado'] ?></span></td>
          <td class="text-muted" id="minimo-<?= $p['id'] ?>"><?= $p['stock_minimo'] ?></td>
          <td style="font-family:'Rajdhani',sans-serif;font-weight:700;"><?= number_format((float)$p['preco'],2,',','.') ?>€</td>
          <td>
            <button class="btn-hex btn-hex-ghost pnl-stock-btn"
                    data-id="<?= $p['id'] ?>"
                    data-minimo="<?= (int)$p['stock_minimo'] ?>"
                    style="padding:.2rem .6rem;font-size:.8rem;">
              <i class="bi bi-pencil"></i> Editar
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPaginas > 1): ?>
<!-- array_merge garante que os filtros (q, filtro) se mantêm ao mudar de página -->
<nav class="mt-3"><ul class="hx-pagination">
  <?php for($i=1;$i<=$totalPaginas;$i++): ?>
  <li class="<?=$i===$p?'active':''?>"><a href="?<?=http_build_query(array_merge($_GET,['p'=>$i]))?>"><?=$i?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>

<!-- modal para ajustar stock -->
<div class="hx-modal-backdrop" id="stockModal">
  <div class="hx-modal" style="max-width:360px;width:100%;">
    <div class="hx-modal-header">
      <span class="hx-modal-title">Editar Stock</span>
      <button class="hx-modal-close" onclick="closeModal('stockModal')"><i class="bi bi-x-lg"></i></button>
    </div>
    <form id="stockForm" class="hx-modal-body">
      <?= csrfInput() ?>
      <input type="hidden" name="produto_id" id="stockProdId">

      <div class="hx-form-group mb-4">
        <label class="hx-label" for="stock-minimo">Mínimo de alerta</label>
        <input type="number" id="stock-minimo" name="stock_minimo" class="hx-input" min="0" autocomplete="off">
        <p class="text-muted mt-1" style="font-size:.75rem;">A linha fica vermelha quando o stock atingir este valor.</p>
      </div>

      <hr style="border-color:var(--border);margin:0 0 1rem;">
      <p class="text-muted mb-2" style="font-size:.8rem;">Alterar quantidade <span style="opacity:.6;">(opcional — deixa em 0 se só quiseres mudar o mínimo)</span></p>

      <div class="hx-form-group mb-3">
        <label class="hx-label" for="stock-tipo">Tipo</label>
        <select id="stock-tipo" name="tipo" class="hx-input">
          <option value="add">Adicionar ao stock actual</option>
          <option value="set">Definir stock exacto</option>
        </select>
      </div>

      <div class="hx-form-group mb-4">
        <label class="hx-label" for="stock-quantidade">Quantidade</label>
        <input type="number" id="stock-quantidade" name="quantidade" class="hx-input" min="0" value="0" autocomplete="off">
      </div>

      <button type="submit" class="btn-hex btn-hex-primary w-100">Guardar</button>
    </form>
  </div>
</div>

<?php $extraJs[] = "
document.querySelectorAll('.pnl-stock-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.getElementById('stockProdId').value   = btn.dataset.id;
    document.getElementById('stock-minimo').value  = btn.dataset.minimo ?? 0;
    document.getElementById('stock-quantidade').value = 1;
    openModal('stockModal');
  });
});

document.getElementById('stockForm').addEventListener('submit', async e=>{
  e.preventDefault();
  const fd  = new FormData(e.target);
  const res = await fetch('".BASE_URL."/painel/stock/atualizar',{method:'POST',body:fd});
  const j   = await res.json();
  if(j.ok){
    const pid = fd.get('produto_id');
    const stockEl  = document.getElementById('stock-'+pid);
    const btn      = document.querySelector('.pnl-stock-btn[data-id=\"'+pid+'\"]');
    if(stockEl) stockEl.textContent = j.stock;
    const resEl = document.getElementById('reservado-'+pid);
    if(resEl){
      resEl.textContent = j.reservado;
      resEl.style.color      = j.reservado > 0 ? 'var(--warning)' : 'var(--text-muted)';
      resEl.style.fontWeight = j.reservado > 0 ? '700' : '';
    }
    if(btn)     btn.dataset.minimo  = j.minimo;
    // actualiza a coluna Mínimo na linha da tabela
    if(btn){
      const row = btn.closest('tr');
      if(row){
        const minimoCell = document.getElementById('minimo-'+pid);
        if(minimoCell) minimoCell.textContent = j.minimo;
        // re-avalia cor de alerta
        const baixo = j.stock <= j.minimo;
        row.classList.toggle('pnl-row-danger', baixo);
        if(stockEl) stockEl.classList.toggle('danger', baixo);
      }
    }
    closeModal('stockModal');
    showToast('Stock actualizado!','success');
  } else {
    showToast('Erro ao actualizar.','error');
  }
});
"; ?>
