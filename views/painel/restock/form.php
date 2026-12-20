<?php
// ============================================================
// painel/restock/form.php — formulário para criar pedido de restock
// variáveis vindas de PainelController::criarRestockForm():
//   $produtos  — lista de produtos activos para o select
//   $fornecedores — nomes já existentes, sugeridos ao escrever (um nome novo cria o fornecedor)
//   $errors    — mensagens de validação se o POST falhar
// ============================================================

$pageTitle = 'Novo pedido de restock';
?>
<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/restock" class="btn-hex btn-hex-ghost" style="padding:.3rem .6rem;">
    <i class="bi bi-arrow-left"></i>
  </a>
  <h1 class="pnl-page-title mb-0">Novo pedido de reabastecimento</h1>
</div>

<?php foreach ($errors ?? [] as $e): ?>
  <div class="hx-alert hx-alert-danger mb-3">
    <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?>
  </div>
<?php endforeach; ?>

<div class="pnl-card" style="max-width:640px;">
  <div class="p-4">
    <form method="POST" action="<?= BASE_URL ?>/painel/restock/guardar">
      <?= csrfInput() ?>

      <div class="row g-3">
        <!-- cascading: categoria → subcategoria → produto -->
        <div class="col-12 col-md-4">
          <div class="hx-form-group">
            <label class="hx-label" for="sel_categoria">Categoria</label>
            <select id="sel_categoria" class="hx-input" style="height:40px;">
              <option value="">Todas as categorias</option>
              <?php foreach ($categorias as $cat): ?>
              <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['titulo']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="hx-form-group">
            <label class="hx-label" for="sel_subcategoria">Subcategoria</label>
            <select id="sel_subcategoria" class="hx-input" style="height:40px;">
              <option value="">Todas</option>
            </select>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="hx-form-group">
            <label class="hx-label" for="produto_id">Produto *</label>
            <select id="produto_id" name="produto_id" class="hx-input" required style="height:40px;">
              <option value="">Selecionar produto...</option>
            </select>
          </div>
        </div>
        <div id="stockInfo" style="display:none;" class="col-12">
          <div style="font-size:.83rem;padding:.3rem .5rem;background:rgba(0,229,255,.07);border-radius:6px;border:1px solid rgba(0,229,255,.15);">
            Stock atual: <strong id="stockAtual">—</strong> &nbsp;|&nbsp; Reservado: <strong id="stockReservado" title="Já pagas, à espera deste restock">—</strong> &nbsp;|&nbsp; Minimo: <strong id="stockMin">—</strong>
            <span id="stockAlerta" style="color:var(--danger);display:none;"> Abaixo do minimo!</span>
          </div>
        </div>

        <div class="col-6">
          <div class="hx-form-group">
            <label class="hx-label" for="qt_pedida">Quantidade pedida *</label>
            <input type="number" id="qt_pedida" name="qt_pedida" class="hx-input" autocomplete="off"
                   value="<?= htmlspecialchars($_POST['qt_pedida'] ?? '') ?>"
                   min="1" required placeholder="ex: 50">
          </div>
        </div>

        <div class="col-6">
          <div class="hx-form-group">
            <label class="hx-label" for="preco_unitario">Preço unitário (€)</label>
            <input type="number" id="preco_unitario" name="preco_unitario" class="hx-input" step="0.01" min="0" autocomplete="off"
                   value="<?= htmlspecialchars($_POST['preco_unitario'] ?? '') ?>"
                   placeholder="ex: 12.50">
            <small style="color:var(--text-muted);font-size:.75rem;">Preco cobrado pelo fornecedor por unidade</small>
          </div>
        </div>

        <div class="col-12">
          <div class="hx-form-group">
            <label class="hx-label" for="fornecedor">Fornecedor</label>
            <input type="text" id="fornecedor" name="fornecedor" class="hx-input" maxlength="100" data-counter autocomplete="off"
                   list="listaFornecedores"
                   value="<?= htmlspecialchars($_POST['fornecedor'] ?? '') ?>"
                   placeholder="Nome do fornecedor">
            <datalist id="listaFornecedores">
              <?php foreach ($fornecedores as $nomeForn): ?><option value="<?= htmlspecialchars($nomeForn) ?>"><?php endforeach; ?>
            </datalist>
          </div>
        </div>

        <div class="col-6">
          <div class="hx-form-group">
            <label class="hx-label" for="data_entrega_estimada">Data de entrega estimada</label>
            <input type="date" id="data_entrega_estimada" name="data_entrega_estimada" class="hx-input"
                   value="<?= htmlspecialchars($_POST['data_entrega_estimada'] ?? '') ?>"
                   min="<?= date('Y-m-d') ?>">
            <small style="color:var(--text-muted);font-size:.75rem;">Data indicada pelo fornecedor para a entrega</small>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn-hex btn-hex-primary">
          <i class="bi bi-send"></i> Submeter pedido
        </button>
        <a href="<?= BASE_URL ?>/painel/restock" class="btn-hex btn-hex-ghost">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<script>
(function(){
  const SUBCATS  = <?= json_encode(array_values($subcategorias), JSON_UNESCAPED_UNICODE) ?>;
  const PRODUTOS = <?= json_encode(array_values($produtos), JSON_UNESCAPED_UNICODE) ?>;

  const selCat    = document.getElementById('sel_categoria');
  const selSub    = document.getElementById('sel_subcategoria');
  const selProd   = document.getElementById('produto_id');
  const stockInfo = document.getElementById('stockInfo');

  function fillSubcats(){
    const catId = parseInt(selCat.value) || 0;
    selSub.innerHTML = '<option value="">Todas</option>';
    SUBCATS.filter(s => !catId || s.categoria_id == catId).forEach(s => {
      const o = document.createElement('option');
      o.value = s.id; o.textContent = s.titulo;
      selSub.appendChild(o);
    });
    selSub.disabled = selSub.options.length <= 1;
    fillProdutos();
  }

  function fillProdutos(){
    const catId = parseInt(selCat.value) || 0;
    const subId = parseInt(selSub.value) || 0;
    selProd.innerHTML = '<option value="">Selecionar produto...</option>';
    PRODUTOS.filter(p => {
      if (catId && p.categoria_id != catId) return false;
      if (subId && p.subcategoria_id != subId) return false;
      return true;
    }).forEach(p => {
      const o = document.createElement('option');
      o.value = p.id;
      o.textContent = p.titulo + ' (stock: ' + p.stock + (p.stock_reservado > 0 ? ', reservado: ' + p.stock_reservado : '') + ')' + (p.stock <= p.stock_minimo ? ' ! baixo' : '');
      if (p.stock <= p.stock_minimo) o.style.color = 'var(--danger)';
      selProd.appendChild(o);
    });
    atualizarStock();
  }

  function atualizarStock(){
    const pid = parseInt(selProd.value) || 0;
    const prod = PRODUTOS.find(p => p.id == pid);
    if (prod) {
      document.getElementById('stockAtual').textContent = prod.stock;
      const resEl = document.getElementById('stockReservado');
      resEl.textContent = prod.stock_reservado;
      resEl.style.color = prod.stock_reservado > 0 ? 'var(--warning)' : '';
      document.getElementById('stockMin').textContent   = prod.stock_minimo;
      const alerta = document.getElementById('stockAlerta');
      alerta.style.display = prod.stock <= prod.stock_minimo ? 'inline' : 'none';
      stockInfo.style.display = 'block';
    } else {
      stockInfo.style.display = 'none';
    }
  }

  selCat.addEventListener('change', fillSubcats);
  selSub.addEventListener('change', fillProdutos);
  selProd.addEventListener('change', atualizarStock);
  fillSubcats();

  // calcula total ao preencher qtd e preco
  const qtInput    = document.querySelector('[name="qt_pedida"]');
  const precoInput = document.querySelector('[name="preco_unitario"]');
  function calcTotal(){
    const qt = parseFloat(qtInput.value)||0, pc = parseFloat(precoInput.value)||0;
    precoInput.title = qt && pc ? 'Total estimado: ' + (qt*pc).toFixed(2).replace('.',',') + '€' : '';
  }
  qtInput?.addEventListener('input', calcTotal);
  precoInput?.addEventListener('input', calcTotal);
})();
</script>
