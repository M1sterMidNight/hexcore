<?php
// ============================================================
// painel/restock/form.php — formulário para criar pedido de restock
// variáveis vindas de PainelController::criarRestockForm():
//   $produtos  — lista de produtos activos para o select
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
        <div class="col-12">
          <div class="hx-form-group">
            <label class="hx-label" for="produto_id">Produto *</label>
            <select id="produto_id" name="produto_id" class="hx-input" required style="height:40px;">
              <option value="">Selecionar produto...</option>
              <?php
              $catAtual = null;
              foreach ($produtos as $prod):
                if ($prod['cat_titulo'] !== $catAtual):
                  if ($catAtual !== null) echo '</optgroup>';
                  $catAtual = $prod['cat_titulo'];
                  echo '<optgroup label="' . htmlspecialchars($catAtual ?? 'Sem categoria') . '">';
                endif;
              ?>
              <option value="<?= $prod['id'] ?>"
                <?= (($_POST['produto_id'] ?? '') == $prod['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($prod['titulo']) ?>
                (stock: <?= $prod['stock'] ?>)<?= $prod['stock'] <= $prod['stock_minimo'] ? ' ! baixo' : '' ?>
              </option>
              <?php endforeach; if ($catAtual !== null) echo '</optgroup>'; ?>
            </select>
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
                   value="<?= htmlspecialchars($_POST['fornecedor'] ?? '') ?>"
                   placeholder="Nome ou referência do fornecedor">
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
// calcula o total automaticamente ao preencher qtd e preço unitário
const qtInput    = document.querySelector('[name="qt_pedida"]');
const precoInput = document.querySelector('[name="preco_unitario"]');

function calcTotal() {
  const qt    = parseFloat(qtInput.value) || 0;
  const preco = parseFloat(precoInput.value) || 0;
  if (qt && preco) {
    const total = (qt * preco).toFixed(2).replace('.', ',');
    precoInput.title = `Total estimado: ${total}€`;
  }
}

qtInput?.addEventListener('input', calcTotal);
precoInput?.addEventListener('input', calcTotal);
</script>
