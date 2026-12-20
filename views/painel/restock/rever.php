<?php
// painel/restock/rever.php — gerente revê, modifica e aprova/rejeita um pedido
// variaveis: $pedido, $errors
$pageTitle = 'Rever Pedido #' . $pedido['id'];
$precoVenda = (float)$pedido['preco_venda'];
?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/restock" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;">
    <i class="bi bi-arrow-left"></i>
  </a>
  <h1 class="pnl-page-title mb-0">Rever Pedido #<?= $pedido['id'] ?></h1>
</div>

<?php if ($errors): ?>
<div class="hx-alert hx-alert-danger mb-3">
  <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-4">

  <!-- coluna esquerda: info do pedido e produto -->
  <div class="col-12 col-lg-5">

    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Produto</h5></div>
      <div class="p-3">
        <p style="font-size:1.05rem;font-weight:700;margin-bottom:.5rem;"><?= htmlspecialchars($pedido['titulo']) ?></p>
        <div class="d-flex gap-3 flex-wrap" style="font-size:.88rem;">
          <div>
            <span style="color:var(--text-muted);">Stock atual</span><br>
            <strong><?= $pedido['stock'] ?> unid.</strong>
          </div>
          <div title="Unidades já pagas que o armazém não tinha; as primeiras que este restock trouxer vão para estas encomendas">
            <span style="color:var(--text-muted);">Reservado</span><br>
            <strong style="<?= $pedido['stock_reservado'] > 0 ? 'color:var(--warning);' : '' ?>"><?= (int)$pedido['stock_reservado'] ?> unid.</strong>
          </div>
          <div>
            <span style="color:var(--text-muted);">Preco de venda</span><br>
            <strong id="precoVendaDisplay"><?= number_format($precoVenda, 2, ',', '.') ?>€</strong>
          </div>
          <div>
            <span style="color:var(--text-muted);">Pedido por</span><br>
            <strong><?= htmlspecialchars($pedido['criado_por_nome']) ?></strong>
          </div>
        </div>
      </div>
    </div>

    <div class="pnl-card mb-3">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Pedido original</h5></div>
      <div class="p-3" style="font-size:.88rem;">
        <div class="row g-2">
          <div class="col-6"><span style="color:var(--text-muted);">Quantidade</span><br><strong><?= $pedido['qt_pedida'] ?> unid.</strong></div>
          <div class="col-6"><span style="color:var(--text-muted);">Preco unitario</span><br><strong><?= $pedido['preco_unitario'] ? number_format((float)$pedido['preco_unitario'],2,',','.') . '€' : '—' ?></strong></div>
          <div class="col-6"><span style="color:var(--text-muted);">Fornecedor</span><br><strong><?= htmlspecialchars($pedido['fornecedor'] ?? '—') ?></strong></div>
          <div class="col-6"><span style="color:var(--text-muted);">Entrega est.</span><br><strong><?= $pedido['data_entrega_estimada'] ? date('d/m/Y', strtotime($pedido['data_entrega_estimada'])) : '—' ?></strong></div>
        </div>
      </div>
    </div>

    <!-- margem calculada em tempo real -->
    <div class="pnl-card" style="border:1px solid rgba(0,229,255,.2);">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Analise de margem</h5></div>
      <div class="p-3">
        <div class="row g-2 text-center" style="font-size:.88rem;">
          <div class="col-4">
            <div style="color:var(--text-muted);font-size:.75rem;">Custo unit.</div>
            <div id="mCusto" style="font-size:1.1rem;font-weight:700;">—</div>
          </div>
          <div class="col-4">
            <div style="color:var(--text-muted);font-size:.75rem;">Preco venda</div>
            <div id="mVenda" style="font-size:1.1rem;font-weight:700;color:var(--accent);"><?= number_format($precoVenda,2,',','.') ?>€</div>
          </div>
          <div class="col-4">
            <div style="color:var(--text-muted);font-size:.75rem;">Margem</div>
            <div id="mMargem" style="font-size:1.1rem;font-weight:700;">—</div>
          </div>
        </div>
        <div id="mBarra" style="height:6px;background:var(--border);border-radius:3px;margin-top:.75rem;overflow:hidden;">
          <div id="mBarraFill" style="height:100%;width:0%;background:var(--accent);border-radius:3px;transition:width .3s;"></div>
        </div>
      </div>
    </div>

  </div>

  <!-- coluna direita: formulario de aprovacao -->
  <div class="col-12 col-lg-7">
    <form method="POST" action="<?= BASE_URL ?>/painel/restock/<?= $pedido['id'] ?>/rever">
      <?= csrfInput() ?>

      <div class="pnl-card mb-3">
        <div class="pnl-card-head"><h5 class="pnl-card-title">Aprovacao</h5></div>
        <div class="p-3 d-flex flex-column gap-3">

          <div class="row g-3">
            <div class="col-6">
              <label class="form-label" style="font-size:.85rem;">Quantidade aprovada</label>
              <input type="number" name="qt_aprovada" id="qtAprovada" class="form-control hx-input"
                     value="<?= $pedido['qt_pedida'] ?>" min="1" required>
            </div>
            <div class="col-6">
              <label class="form-label" style="font-size:.85rem;">Preco unitario aprovado (€)</label>
              <input type="text" name="preco_aprovado" id="precoAprovado" class="form-control hx-input"
                     value="<?= $pedido['preco_unitario'] ? number_format((float)$pedido['preco_unitario'],2,',','.') : '' ?>"
                     placeholder="Ex: 45,00">
            </div>
          </div>

          <div>
            <label class="form-label" style="font-size:.85rem;">Total aprovado</label>
            <div id="totalAprovado" style="font-size:1.1rem;font-weight:700;color:var(--accent);padding:.4rem 0;">—</div>
          </div>

          <div>
            <label class="form-label" style="font-size:.85rem;">Notas para o trabalhador <span style="color:var(--text-muted);">(opcional)</span></label>
            <textarea name="notas_gerente" class="form-control hx-input" rows="3" maxlength="1000" data-counter
                      placeholder="Ex: Negociado desconto de 10% se pedirmos 50 unidades. Confirma stock fisico antes de avançar."><?= htmlspecialchars($pedido['notas_gerente'] ?? '') ?></textarea>
          </div>

        </div>
      </div>

      <div class="pnl-card mb-4">
        <div class="pnl-card-head">
          <h5 class="pnl-card-title">Sugestao de ajuste de preco</h5>
          <span style="font-size:.75rem;color:var(--text-muted);">opcional</span>
        </div>
        <div class="p-3 d-flex flex-column gap-2">
          <p style="font-size:.82rem;color:var(--text-muted);margin:0;">
            Se o custo aprovado permitir uma melhor margem ou uma promocao, sugere aqui o novo preco de venda para o admin atualizar.
          </p>
          <div class="row g-3 align-items-end">
            <div class="col-6">
              <label class="form-label" style="font-size:.85rem;">Sugestao de preco venda (€)</label>
              <input type="text" name="sugestao_preco_venda" id="sugestaoPreco" class="form-control hx-input"
                     value="<?= $pedido['sugestao_preco_venda'] ? number_format((float)$pedido['sugestao_preco_venda'],2,',','.') : '' ?>"
                     placeholder="Ex: 89,99">
            </div>
            <div class="col-6">
              <div style="font-size:.82rem;color:var(--text-muted);">Margem com sugestao:</div>
              <div id="mMargemSugestao" style="font-size:1rem;font-weight:700;">—</div>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex gap-2 justify-content-end">
        <a href="<?= BASE_URL ?>/painel/restock" class="btn-hex btn-hex-ghost">Cancelar</a>
        <button type="submit" class="btn-hex btn-hex-primary">
          <i class="bi bi-check-lg"></i> Aprovar pedido
        </button>
      </div>
    </form>

    <!-- formulario de rejeicao separado -->
    <div class="pnl-card mt-3" style="border:1px solid rgba(255,107,107,.2);">
      <div class="pnl-card-head"><h5 class="pnl-card-title" style="color:var(--danger);">Rejeitar pedido</h5></div>
      <form method="POST" action="<?= BASE_URL ?>/painel/restock/<?= $pedido['id'] ?>/rejeitar" class="p-3 d-flex flex-column gap-3">
        <?= csrfInput() ?>
        <div>
          <label class="form-label" style="font-size:.85rem;">Motivo da rejeicao <span style="color:var(--text-muted);">(opcional)</span></label>
          <textarea name="notas_gerente" class="form-control hx-input" rows="2" maxlength="1000" data-counter
                    placeholder="Ex: Margem insuficiente. Negoceia melhor preco com o fornecedor."></textarea>
        </div>
        <div class="d-flex justify-content-end">
          <button type="submit" class="btn-hex btn-hex-ghost" style="color:var(--danger);"
                  data-confirm="Tens a certeza que queres rejeitar este pedido?">
            <i class="bi bi-x-circle"></i> Rejeitar
          </button>
        </div>
      </form>
    </div>

  </div>
</div>

<script>
(function(){
  const precoVenda = <?= $precoVenda ?>;
  const qtInput    = document.getElementById('qtAprovada');
  const pcInput    = document.getElementById('precoAprovado');
  const sgInput    = document.getElementById('sugestaoPreco');

  function parseNum(s){ return parseFloat(String(s).replace(',','.')) || 0; }
  function fmt(n){ return n.toFixed(2).replace('.',',') + '€'; }

  function atualizar(){
    const qt    = parseInt(qtInput.value) || 0;
    const custo = parseNum(pcInput.value);
    const total = qt * custo;

    document.getElementById('totalAprovado').textContent = custo > 0 && qt > 0 ? fmt(total) : '—';
    document.getElementById('mCusto').textContent = custo > 0 ? fmt(custo) : '—';

    if (custo > 0 && precoVenda > 0) {
      const margem = ((precoVenda - custo) / precoVenda) * 100;
      const el = document.getElementById('mMargem');
      el.textContent = margem.toFixed(1) + '%';
      el.style.color = margem >= 30 ? 'var(--success, #82cc7c)' : margem >= 15 ? 'var(--warning)' : 'var(--danger)';
      document.getElementById('mBarraFill').style.width = Math.min(Math.max(margem, 0), 100) + '%';
      document.getElementById('mBarraFill').style.background = margem >= 30 ? '#82cc7c' : margem >= 15 ? 'var(--warning)' : 'var(--danger)';
    } else {
      document.getElementById('mMargem').textContent = '—';
      document.getElementById('mBarraFill').style.width = '0%';
    }

    // margem com sugestao
    const sg = parseNum(sgInput.value);
    if (custo > 0 && sg > 0) {
      const ms = ((sg - custo) / sg) * 100;
      const el2 = document.getElementById('mMargemSugestao');
      el2.textContent = ms.toFixed(1) + '% (custo ' + fmt(custo) + ')';
      el2.style.color = ms >= 30 ? 'var(--success, #82cc7c)' : ms >= 15 ? 'var(--warning)' : 'var(--danger)';
    } else {
      document.getElementById('mMargemSugestao').textContent = '—';
    }
  }

  qtInput.addEventListener('input', atualizar);
  pcInput.addEventListener('input', atualizar);
  sgInput.addEventListener('input', atualizar);
  atualizar();
})();
</script>
