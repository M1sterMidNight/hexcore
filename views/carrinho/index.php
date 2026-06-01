<?php
// ============================================================
// carrinho/index.php — página do carrinho de compras
// variáveis vindas do CarrinhoController::index():
//   $items — array de itens do carrinho (guest ou user, já resolvido no controller)
//   $total — soma de preco_final * qt de todos os itens
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <h1 class="section-title mb-4">Carrinho</h1>

  <?php if (empty($items)): ?>
    <!-- estado vazio — sem itens no carrinho -->
    <div class="hx-card d-flex flex-column align-items-center justify-content-center text-center p-5" style="min-height:300px;">
      <i class="bi bi-bag" style="font-size:3rem;color:var(--text-dim);"></i>
      <h4 class="mt-3">O teu carrinho está vazio</h4>
      <p class="text-muted">Adiciona produtos para continuar.</p>
      <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-primary mt-2"><i class="bi bi-grid"></i> Ir para a loja</a>
    </div>
  <?php else: ?>
  <div class="row g-4">

    <!-- lista de itens -->
    <div class="col-12 col-lg-8">
      <div class="hx-card overflow-hidden" id="cart-items">
        <?php foreach ($items as $item): ?>
        <!-- cada item tem id="item-X" para o JS conseguir remover do DOM sem reload -->
        <div class="d-flex align-items-center gap-3 p-3 cart-item" id="item-<?= $item['id'] ?>"
             data-stock="<?= (int)$item['stock'] ?>"
             style="border-bottom:1px solid var(--border);">
          <a href="<?= BASE_URL ?>/produto/<?= $item['produto_slug'] ?>">
            <img src="<?= $item['imagem_principal'] ? BASE_URL.'/uploads/'.htmlspecialchars($item['imagem_principal']) : BASE_URL.'/assets/imagens/placeholder.png' ?>"
                 alt="" style="width:70px;height:70px;object-fit:contain;border-radius:var(--radius-sm);background:var(--surface2);">
          </a>
          <div class="flex-grow-1 min-w-0">
            <a href="<?= BASE_URL ?>/produto/<?= $item['produto_slug'] ?>"
               style="font-family:'Rajdhani',sans-serif;font-weight:600;color:var(--text);font-size:.95rem;">
              <?= htmlspecialchars($item['titulo']) ?>
            </a>
            <?php if ($item['var_nome']): ?>
              <!-- variante seleccionada — ex: "Cor: Preto" -->
              <p class="text-muted mb-0" style="font-size:.78rem;"><?= htmlspecialchars($item['var_nome']) ?>: <?= htmlspecialchars($item['var_valor']) ?></p>
            <?php endif; ?>
            <p style="color:var(--accent);font-family:'Rajdhani',sans-serif;font-weight:700;margin:0;">
              <?= number_format((float)$item['preco_final'], 2, ',', '.') ?>€
            </p>
          </div>
          <!-- selector de quantidade — usa changeQty() que lê o valor actual do DOM -->
          <div class="d-flex align-items-center" style="border:1px solid var(--border);border-radius:var(--radius-sm);overflow:hidden;">
            <button class="btn-hex btn-hex-ghost" style="border:none;border-radius:0;padding:.5rem .8rem;min-width:44px;min-height:44px;"
                    onclick="changeQty(<?= $item['id'] ?>, -1)">−</button>
            <span id="qty-<?= $item['id'] ?>" style="padding:0 .6rem;font-size:.88rem;min-width:32px;text-align:center;"><?= $item['qt'] ?></span>
            <button class="btn-hex btn-hex-ghost" style="border:none;border-radius:0;padding:.5rem .8rem;min-width:44px;min-height:44px;"
                    onclick="changeQty(<?= $item['id'] ?>, +1)">+</button>
          </div>
          <!-- subtotal do item (preço * quantidade) — id para JS actualizar sem reload -->
          <span id="itotal-<?= $item['id'] ?>" style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1rem;min-width:70px;text-align:right;">
            <?= number_format($item['preco_final'] * $item['qt'], 2, ',', '.') ?>€
          </span>
          <!-- botão remover -->
          <button onclick="removeItem(<?= $item['id'] ?>)"
                  style="background:none;border:none;color:var(--text-dim);cursor:pointer;padding:.2rem;"
                  title="Remover">
            <i class="bi bi-trash" style="font-size:1rem;"></i>
          </button>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="d-flex justify-content-between mt-3">
        <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-ghost"><i class="bi bi-arrow-left"></i> Continuar a comprar</a>
      </div>
    </div>

    <!-- resumo e checkout -->
    <div class="col-12 col-lg-4">
      <div class="hx-card p-4 sticky-top" style="top:calc(var(--nav-h)+1rem);">
        <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1.2rem;">Resumo</h5>

        <div class="d-flex justify-content-between mb-2" style="font-size:.9rem;">
          <span class="text-muted">Subtotal</span>
          <span id="subtotal-val"><?= number_format($subtotal, 2, ',', '.') ?>€</span>
        </div>
        <div class="d-flex justify-content-between mb-2" style="font-size:.9rem;">
          <span class="text-muted">Envio</span>
          <span class="text-success">Calculado no checkout</span>
        </div>

        <div id="desconto-linha" style="display:<?= ($desconto > 0 && $codigo) ? 'flex' : 'none' ?>;justify-content:space-between;align-items:center;margin-bottom:.5rem;font-size:.9rem;">
          <span class="text-muted">Desconto
            <span id="desconto-badge" style="display:inline-flex;align-items:center;gap:.3rem;background:rgba(0,229,255,.1);border:1px solid var(--accent-dim);border-radius:20px;padding:.1rem .5rem;font-size:.75rem;color:var(--accent);font-weight:600;">
              <span id="desconto-codigo"><?= htmlspecialchars($codigo) ?></span>
              <button onclick="removerDesconto()" style="background:none;border:none;color:var(--accent);cursor:pointer;padding:0;line-height:1;font-size:.85rem;" title="Remover">✕</button>
            </span>
          </span>
          <span id="desconto-valor" style="color:var(--success);">−<?= number_format($desconto, 2, ',', '.') ?>€</span>
        </div>

        <!-- campo de código de desconto -->
        <div class="hx-divider my-3"></div>
        <div id="desconto-form" <?= $codigo ? 'style="display:none;"' : '' ?>>
          <div class="hx-form-group">
            <label class="hx-label">Código de desconto</label>
            <div class="d-flex gap-2">
              <input type="text" id="desconto-input" class="hx-input" placeholder="HEXCORE20" style="height:36px;">
              <button class="btn-hex btn-hex-outline" style="height:36px;white-space:nowrap;" onclick="aplicarDesconto()">Aplicar</button>
            </div>
            <p id="desconto-msg" class="mt-1" style="font-size:.78rem;"></p>
          </div>
          <div class="hx-divider my-3"></div>
        </div>

        <div class="d-flex justify-content-between" style="font-family:'Rajdhani',sans-serif;font-size:1.2rem;font-weight:700;">
          <span>Total</span>
          <span id="total-val" style="color:var(--accent);"><?= number_format($total, 2, ',', '.') ?>€</span>
        </div>

        <a href="<?= BASE_URL ?>/checkout" class="btn-hex btn-hex-primary w-100 justify-content-center mt-3" style="font-size:1rem;">
          <i class="bi bi-lock"></i> Finalizar compra
        </a>
        <p class="text-muted text-center mt-2" style="font-size:.75rem;">
          <i class="bi bi-shield-check"></i> Pagamento seguro via PayPal
        </p>
      </div>
    </div>

  </div>
  <?php endif; ?>
</div>

<script>
// lê sempre o token actual do meta — necessário porque o servidor roda o token após cada uso
function getCSRF() { return document.querySelector('meta[name="csrf-token"]')?.content; }
function setCSRF(t) { const m = document.querySelector('meta[name="csrf-token"]'); if (m && t) m.content = t; }

// formata número para pt-PT com 2 casas decimais e símbolo €
function fmt(v) {
  return parseFloat(v).toLocaleString('pt-PT', {minimumFractionDigits:2, maximumFractionDigits:2}) + '€';
}

// actualiza os totais visíveis no resumo lateral
function applyTotals(subtotal, count, descontoRemovido) {
  document.getElementById('subtotal-val').textContent = fmt(subtotal);
  // se há desconto activo e não foi removido, recalcula total com desconto
  const linhaDesc = document.getElementById('desconto-linha');
  const temDesconto = linhaDesc && linhaDesc.style.display !== 'none';
  if (descontoRemovido) {
    if (linhaDesc) linhaDesc.style.display = 'none';
    const form = document.getElementById('desconto-form');
    if (form) form.style.display = '';
    document.getElementById('total-val').textContent = fmt(subtotal);
  } else if (temDesconto) {
    const valorDesc = parseFloat(document.getElementById('desconto-valor')?.textContent.replace('−','').replace(',','.').replace('€','')) || 0;
    document.getElementById('total-val').textContent = fmt(Math.max(0, subtotal - valorDesc));
  } else {
    document.getElementById('total-val').textContent = fmt(subtotal);
  }
  if (typeof updateCartCount === 'function') updateCartCount(count);
}

// lê a quantidade actual do DOM e soma o delta (+1 ou -1)
async function changeQty(itemId, delta) {
  const qtyEl  = document.getElementById('qty-' + itemId);
  const row    = document.getElementById('item-' + itemId);
  const stock  = parseInt(row?.dataset.stock ?? 9999);
  const curQt  = parseInt(qtyEl.textContent);
  const newQt  = curQt + delta;

  if (newQt < 1) { removeItem(itemId); return; }

  // avisa antes de enviar — evita pedido desnecessário ao servidor
  if (newQt > stock) {
    showToast('Não é possível adicionar mais unidades deste produto.', 'warning');
    return;
  }

  const r = await fetch('<?= BASE_URL ?>/carrinho/atualizar', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCSRF() },
    body: JSON.stringify({ item_id: itemId, qt: newQt })
  }).then(r => r.json()).catch(() => ({ success: false }));

  if (r.success) {
    setCSRF(r.csrf);
    qtyEl.textContent = r.qt;
    if (row) row.dataset.stock = r.stock;
    document.getElementById('itotal-' + itemId).textContent = fmt(r.item_total);
    applyTotals(r.subtotal, r.count, r.desconto_removido);
    if (r.at_max) {
      showToast('Não é possível adicionar mais unidades deste produto.', 'warning');
    } else {
      showToast(delta > 0 ? 'Unidade adicionada.' : 'Unidade removida.', 'info');
    }
  } else {
    showToast('Erro ao atualizar.', 'error');
  }
}

async function removeItem(itemId) {
  const r = await fetch('<?= BASE_URL ?>/carrinho/remover', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCSRF() },
    body: JSON.stringify({ item_id: itemId })
  }).then(r => r.json()).catch(() => ({ success: false }));

  if (r.success) {
    setCSRF(r.csrf);
    document.getElementById('item-' + itemId)?.remove();
    applyTotals(r.subtotal, r.count, r.desconto_removido);
    showToast('Item removido do carrinho.', 'info');

    // se ficou sem itens, mostra estado vazio sem recarregar a página
    const remaining = document.querySelectorAll('#cart-items .cart-item');
    if (remaining.length === 0) {
      document.querySelector('.container-xxl').innerHTML =
        '<h1 class="section-title mb-4">Carrinho</h1>' +
        '<div class="hx-card d-flex flex-column align-items-center justify-content-center text-center p-5" style="min-height:300px;">' +
        '<i class="bi bi-bag" style="font-size:3rem;color:var(--text-dim);"></i>' +
        '<h4 class="mt-3">O teu carrinho está vazio</h4>' +
        '<p class="text-muted">Adiciona produtos para continuar.</p>' +
        '<a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-primary mt-2"><i class="bi bi-grid"></i> Ir para a loja</a>' +
        '</div>';
    }
  } else {
    showToast('Erro ao remover.', 'error');
  }
}

async function aplicarDesconto() {
  const input = document.getElementById('desconto-input');
  const code  = input.value.trim();
  if (!code) return;
  const r = await fetch('<?= BASE_URL ?>/checkout/aplicar-desconto', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCSRF() },
    body: JSON.stringify({ codigo: code })
  }).then(r => r.json()).catch(() => ({ success: false }));

  if (r.success) {
    const subtotal = parseFloat('<?= $subtotal ?>');
    const desconto = parseFloat(r.desconto);
    const fmt = v => v.toFixed(2).replace('.', ',') + '€';

    document.getElementById('desconto-codigo').textContent = code.toUpperCase();
    document.getElementById('desconto-valor').textContent  = '−' + fmt(desconto);
    document.getElementById('desconto-linha').style.display = 'flex';
    document.getElementById('desconto-form').style.display  = 'none';
    document.getElementById('total-val').textContent = fmt(Math.max(0, subtotal - desconto));
    showToast(r.message || 'Desconto aplicado!', 'success');
  } else {
    const msg = document.getElementById('desconto-msg');
    msg.style.color = 'var(--danger)';
    msg.textContent = r.message || 'Código inválido.';
  }
}

async function removerDesconto() {
  await fetch('<?= BASE_URL ?>/carrinho/remover-desconto', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': getCSRF() }
  });
  const subtotal = parseFloat('<?= $subtotal ?>');
  document.getElementById('desconto-linha').style.display = 'none';
  document.getElementById('desconto-form').style.display  = '';
  document.getElementById('desconto-input').value         = '';
  document.getElementById('total-val').textContent        = subtotal.toFixed(2).replace('.', ',') + '€';
  showToast('Código removido.', 'info');
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
