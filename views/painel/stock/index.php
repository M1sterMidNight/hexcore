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
      <thead><tr><th>Produto</th><th>SKU</th><th>Categoria</th><th>Stock</th><th>Mínimo</th><th>Preço</th><th></th></tr></thead>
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
          <td class="text-muted"><?= $p['stock_minimo'] ?></td>
          <td style="font-family:'Rajdhani',sans-serif;font-weight:700;"><?= number_format((float)$p['preco'],2,',','.') ?>€</td>
          <td>
            <!-- data-id passa o ID do produto para o JS que abre o modal de restabelecer stock -->
            <button class="btn-hex btn-hex-ghost pnl-stock-btn" data-id="<?= $p['id'] ?>" style="padding:.2rem .6rem;font-size:.8rem;">
              <i class="bi bi-plus-circle"></i> Restabelecer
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

<!-- modal para ajustar stock — oculto por CSS, aberto pelo openModal('stockModal') no JS abaixo -->
<div class="hx-modal" id="stockModal">
  <div class="hx-modal-content" style="max-width:340px;">
    <div class="hx-modal-header"><h5>Atualizar Stock</h5><button onclick="closeModal('stockModal')"><i class="bi bi-x-lg"></i></button></div>
    <form id="stockForm" class="p-3">
      <?= csrfInput() ?>
      <!-- campo hidden preenchido pelo JS com o data-id do botão clicado -->
      <input type="hidden" name="produto_id" id="stockProdId">
      <div class="hx-form-group mb-3">
        <label class="hx-label" for="stock-tipo">Tipo</label>
        <!-- "add" soma ao stock actual; "set" substitui o valor completamente -->
        <select id="stock-tipo" name="tipo" class="hx-input">
          <option value="add">Adicionar ao stock</option>
          <option value="set">Definir stock exacto</option>
        </select>
      </div>
      <div class="hx-form-group mb-3">
        <label class="hx-label" for="stock-quantidade">Quantidade</label>
        <input type="number" id="stock-quantidade" name="quantidade" class="hx-input" min="0" value="1" autocomplete="off" required>
      </div>
      <button type="submit" class="btn-hex btn-hex-primary w-100">Guardar</button>
    </form>
  </div>
</div>

<?php $extraJs[] = "
// ao clicar em 'Restabelecer', preenche o campo hidden com o ID e abre o modal
document.querySelectorAll('.pnl-stock-btn').forEach(btn=>{
  btn.addEventListener('click',()=>{
    document.getElementById('stockProdId').value = btn.dataset.id;
    openModal('stockModal');
  });
});

// submit do formulário via fetch para não recarregar a página;
// depois de guardar, actualiza o número de stock na tabela em tempo real
document.getElementById('stockForm').addEventListener('submit',async e=>{
  e.preventDefault();
  const fd = new FormData(e.target);
  const res = await fetch('".BASE_URL."/painel/stock/atualizar',{method:'POST',body:fd});
  const j = await res.json();
  if(j.ok){
    // o controller devolve j.stock com o valor actualizado — meto-o directamente no span
    const el = document.getElementById('stock-'+fd.get('produto_id'));
    if(el) el.textContent = j.stock;
    closeModal('stockModal');
    showToast('Stock atualizado!','success');
  }
});
"; ?>
