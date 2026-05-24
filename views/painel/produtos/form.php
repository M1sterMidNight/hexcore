<?php
// ============================================================
// painel/produtos/form.php — formulário de criar/editar produto
// o mesmo ficheiro serve para criar (produto=null) e editar (produto=array)
// variáveis: $produto (null ou row), $categorias, $errors (se houve erros)
// ============================================================
$pageTitle = $produto ? 'Editar Produto' : 'Novo Produto'; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/produtos" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <!-- título dinâmico consoante se é criação ou edição -->
  <h1 class="pnl-page-title"><?= $produto ? 'Editar: '.htmlspecialchars($produto['titulo']) : 'Novo Produto' ?></h1>
</div>

<!-- erros de validação — injectados pelo controller se o POST falhar -->
<?php foreach ($errors ?? [] as $e): ?>
<div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<!-- enctype multipart porque pode ter upload de imagem;
     action diferente consoante criar vs editar — o controller trata de ambos na mesma função guardar() -->
<form method="POST" action="<?= BASE_URL ?>/painel/produto/<?= $produto ? $produto['id'].'/guardar' : 'guardar' ?>" enctype="multipart/form-data">
  <?= csrfInput() ?>
  <div class="row g-3">
    <!-- coluna principal — info + preço/stock -->
    <div class="col-12 col-lg-8">
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Informação básica</h6>
        <div class="row g-3">
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" for="titulo">Título *</label>
              <!-- ?? '' para não dar erro quando $produto é null (modo criação) -->
              <input type="text" id="titulo" name="titulo" class="hx-input" maxlength="200" data-counter autocomplete="off" value="<?= htmlspecialchars($produto['titulo'] ?? '') ?>" required>
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label" for="sku">SKU <small class="text-muted" style="font-weight:400;">(deixar vazio = auto)</small></label>
              <input type="text" id="sku" name="sku" class="hx-input" maxlength="50" autocomplete="off" value="<?= htmlspecialchars($produto['sku'] ?? '') ?>" placeholder="Auto-gerado ao guardar">
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label" for="categoria_id">Categoria</label>
              <select id="categoria_id" name="categoria_id" class="hx-input">
                <option value="">Sem categoria</option>
                <?php foreach ($categorias as $c): ?>
                <option value="<?=$c['id']?>" <?=($produto['categoria_id']??'')==$c['id']?'selected':''?>><?= htmlspecialchars($c['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" for="descricao">Descrição</label>
              <textarea id="descricao" name="descricao" class="hx-input" rows="5" maxlength="5000" data-counter style="resize:vertical;"><?= htmlspecialchars($produto['descricao'] ?? '') ?></textarea>
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" for="conformidades">Conformidades <small class="text-muted" style="font-weight:400;">(CE, RoHS, WEEE…)</small></label>
              <textarea id="conformidades" name="conformidades" class="hx-input" rows="3" maxlength="2000" data-counter style="resize:vertical;" placeholder="Ex: CE, RoHS 2011/65/UE, WEEE 2012/19/UE"><?= htmlspecialchars($produto['conformidades'] ?? '') ?></textarea>
            </div>
          </div>
          <div class="col-md-4">
            <div class="hx-form-group">
              <label class="hx-label" for="marca">Marca</label>
              <input type="text" id="marca" name="marca" class="hx-input" maxlength="100" data-counter autocomplete="off" value="<?= htmlspecialchars($produto['marca'] ?? '') ?>" placeholder="Ex: ASUS, AMD, Intel">
            </div>
          </div>
          <div class="col-md-8">
            <div class="hx-form-group">
              <label class="hx-label" for="especificacoes_mini">Mini-specs <small class="text-muted" style="font-weight:400;">separadas por |</small></label>
              <input type="text" id="especificacoes_mini" name="especificacoes_mini" class="hx-input" maxlength="300" data-counter autocomplete="off" value="<?= htmlspecialchars($produto['especificacoes_mini'] ?? '') ?>" placeholder="Ex: 32GB RAM | Wi-Fi 6 | USB-C">
            </div>
          </div>
        </div>
      </div>

      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Preço & Stock</h6>
        <div class="row g-3">
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label" for="preco">Preço (€) *</label>
              <input type="number" id="preco" step="0.01" name="preco" class="hx-input" autocomplete="off" value="<?= htmlspecialchars($produto['preco'] ?? '') ?>" required>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label" for="preco_promo">Preço promo (€)</label>
              <!-- só activo se as datas abaixo estiverem preenchidas; o _product_card.php faz essa verificação -->
              <input type="number" id="preco_promo" step="0.01" name="preco_promo" class="hx-input" autocomplete="off" value="<?= htmlspecialchars($produto['preco_promo'] ?? '') ?>">
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label" for="stock">Stock</label>
              <input type="number" id="stock" name="stock" class="hx-input" min="0" autocomplete="off" value="<?= htmlspecialchars($produto['stock'] ?? '0') ?>">
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label" for="stock_minimo">Stock mínimo</label>
              <!-- quando stock <= este valor dispara o alerta vermelho no painel/stock e no dashboard -->
              <input type="number" id="stock_minimo" name="stock_minimo" class="hx-input" min="0" autocomplete="off" value="<?= htmlspecialchars($produto['stock_minimo'] ?? '5') ?>">
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label" for="promo_inicio">Promo início</label>
              <input type="date" id="promo_inicio" name="promo_inicio" class="hx-input" value="<?= htmlspecialchars($produto['promo_inicio'] ?? '') ?>">
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label" for="promo_fim">Promo fim</label>
              <input type="date" id="promo_fim" name="promo_fim" class="hx-input" value="<?= htmlspecialchars($produto['promo_fim'] ?? '') ?>">
            </div>
          </div>
        </div>
      </div>
    </div>

      <div class="pnl-card p-4 mb-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin:0;">Especificações <small class="text-muted" style="font-weight:400;font-size:.8rem;">ex: CPU → Frequência → 3.6 GHz</small></h6>
          <button type="button" id="btn-add-spec" class="btn-hex btn-hex-ghost" style="padding:.25rem .7rem;font-size:.82rem;"><i class="bi bi-plus-lg"></i> Adicionar</button>
        </div>
        <table class="w-100" id="tbl-specs" style="font-size:.85rem;border-collapse:collapse;">
          <thead>
            <tr style="color:var(--text-muted);border-bottom:1px solid var(--border);">
              <th style="padding:.3rem .5rem;font-weight:500;">Grupo</th>
              <th style="padding:.3rem .5rem;font-weight:500;">Característica</th>
              <th style="padding:.3rem .5rem;font-weight:500;">Valor</th>
              <th style="width:36px;"></th>
            </tr>
          </thead>
          <tbody id="specs-body">
            <?php foreach ($especificacoes ?? [] as $sp): ?>
            <tr class="spec-row" style="border-bottom:1px solid var(--border);">
              <td style="padding:.3rem .4rem;"><input type="text" name="spec_grupo[]" class="hx-input" maxlength="50" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: CPU" value="<?= htmlspecialchars($sp['grupo']) ?>"></td>
              <td style="padding:.3rem .4rem;"><input type="text" name="spec_chave[]" class="hx-input" maxlength="100" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Frequência" value="<?= htmlspecialchars($sp['chave']) ?>" required></td>
              <td style="padding:.3rem .4rem;"><input type="text" name="spec_valor[]" class="hx-input" maxlength="200" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: 3.6 GHz" value="<?= htmlspecialchars($sp['valor']) ?>" required></td>
              <td style="padding:.3rem .4rem;"><button type="button" class="btn-hex btn-hex-ghost btn-rm-spec" style="padding:.2rem .5rem;color:var(--danger);border:none;"><i class="bi bi-trash3"></i></button></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p id="specs-empty" class="text-muted" style="font-size:.83rem;margin:.5rem 0 0;<?= !empty($especificacoes) ? 'display:none;' : '' ?>">Sem especificações — adiciona características técnicas do produto.</p>
      </div>

      <div class="pnl-card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin:0;">Variantes <small class="text-muted" style="font-weight:400;font-size:.8rem;">ex: Cor, Tamanho, Capacidade</small></h6>
          <button type="button" id="btn-add-variante" class="btn-hex btn-hex-ghost" style="padding:.25rem .7rem;font-size:.82rem;"><i class="bi bi-plus-lg"></i> Adicionar</button>
        </div>
        <table class="w-100" id="tbl-variantes" style="font-size:.85rem;border-collapse:collapse;">
          <thead>
            <tr style="color:var(--text-muted);border-bottom:1px solid var(--border);">
              <th style="padding:.3rem .5rem;font-weight:500;">Tipo</th>
              <th style="padding:.3rem .5rem;font-weight:500;">Opção</th>
              <th style="padding:.3rem .5rem;font-weight:500;">Preço (€)</th>
              <th style="width:36px;"></th>
            </tr>
          </thead>
          <tbody id="variantes-body">
            <?php foreach ($variantes ?? [] as $v): ?>
            <tr class="variante-row" style="border-bottom:1px solid var(--border);">
              <td style="padding:.3rem .4rem;"><input type="text" name="var_nome[]" class="hx-input" maxlength="50" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Cor" value="<?= htmlspecialchars($v['nome']) ?>" required></td>
              <td style="padding:.3rem .4rem;"><input type="text" name="var_valor[]" class="hx-input" maxlength="100" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Preto" value="<?= htmlspecialchars($v['valor']) ?>" required></td>
              <td style="padding:.3rem .4rem;"><input type="number" step="0.01" min="0" name="var_preco[]" class="hx-input" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="base" value="<?= $v['preco'] !== null ? htmlspecialchars($v['preco']) : '' ?>"></td>
              <td style="padding:.3rem .4rem;"><button type="button" class="btn-hex btn-hex-ghost btn-rm-variante" style="padding:.2rem .5rem;color:var(--danger);border:none;"><i class="bi bi-trash3"></i></button></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p id="variantes-empty" class="text-muted" style="font-size:.83rem;margin:.5rem 0 0;<?= !empty($variantes) ? 'display:none;' : '' ?>">Sem variantes — este produto tem apenas uma versão.</p>
      </div>
    </div>

    <!-- coluna lateral — visibilidade + imagens -->
    <div class="col-12 col-lg-4">
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Visibilidade</h6>
        <label class="d-flex align-items-center gap-2 mb-2">
          <input type="checkbox" name="ativo" <?= ($produto['ativo'] ?? 1) ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Produto ativo / visível</span>
        </label>
        <label class="d-flex align-items-center gap-2 mb-3">
          <input type="checkbox" name="destaque" <?= ($produto['destaque'] ?? 0) ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Em destaque na homepage</span>
        </label>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="disponibilidade">Disponibilidade</label>
          <select id="disponibilidade" name="disponibilidade" class="hx-input" style="height:36px;font-size:.85rem;">
            <option value="em_stock"      <?= ($produto['disponibilidade'] ?? 'em_stock') === 'em_stock'      ? 'selected' : '' ?>>Em stock</option>
            <option value="3_5_dias"      <?= ($produto['disponibilidade'] ?? '') === '3_5_dias'      ? 'selected' : '' ?>>3-5 dias úteis</option>
            <option value="por_encomenda" <?= ($produto['disponibilidade'] ?? '') === 'por_encomenda' ? 'selected' : '' ?>>Por encomenda</option>
            <option value="em_transito"   <?= ($produto['disponibilidade'] ?? '') === 'em_transito'   ? 'selected' : '' ?>>Em trânsito</option>
            <option value="esgotado"      <?= ($produto['disponibilidade'] ?? '') === 'esgotado'      ? 'selected' : '' ?>>Esgotado</option>
          </select>
        </div>
        <button type="submit" class="btn-hex btn-hex-primary w-100"><i class="bi bi-floppy"></i> Guardar produto</button>
      </div>

      <!-- galeria de imagens — principal obrigatória + até 4 adicionais -->
      <div class="pnl-card p-4">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Imagens do produto <small class="text-muted" style="font-weight:400;font-size:.8rem;">(mín. 3 recomendadas)</small></h6>

        <?php
        $imgFields = [
            ['key'=>'imagem_principal', 'name'=>'imagem',  'label'=>'Imagem principal *'],
            ['key'=>'imagem2',          'name'=>'imagem2', 'label'=>'Imagem 2'],
            ['key'=>'imagem3',          'name'=>'imagem3', 'label'=>'Imagem 3'],
            ['key'=>'imagem4',          'name'=>'imagem4', 'label'=>'Imagem 4'],
            ['key'=>'imagem5',          'name'=>'imagem5', 'label'=>'Imagem 5'],
        ];
        foreach ($imgFields as $imgF): ?>
        <div class="mb-3">
          <label class="hx-label" style="font-size:.8rem;"><?= $imgF['label'] ?></label>
          <?php if (!empty($produto[$imgF['key']])): ?>
          <div class="position-relative mb-1">
            <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($produto[$imgF['key']]) ?>" alt=""
                 style="width:100%;height:90px;object-fit:contain;border-radius:6px;background:var(--surface2);">
          </div>
          <?php endif; ?>
          <input type="file" name="<?= $imgF['name'] ?>" class="hx-input" accept="image/*" style="padding:.3rem;font-size:.82rem;">
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</form>

<script>
// editor de especificações
(function () {
  const specBody  = document.getElementById('specs-body');
  const specEmpty = document.getElementById('specs-empty');

  function newSpecRow() {
    const tr = document.createElement('tr');
    tr.className = 'spec-row';
    tr.style.borderBottom = '1px solid var(--border)';
    tr.innerHTML = `
      <td style="padding:.3rem .4rem;"><input type="text" name="spec_grupo[]" class="hx-input" maxlength="50" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: CPU"></td>
      <td style="padding:.3rem .4rem;"><input type="text" name="spec_chave[]" class="hx-input" maxlength="100" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Frequência" required></td>
      <td style="padding:.3rem .4rem;"><input type="text" name="spec_valor[]" class="hx-input" maxlength="200" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: 3.6 GHz" required></td>
      <td style="padding:.3rem .4rem;"><button type="button" class="btn-hex btn-hex-ghost btn-rm-spec" style="padding:.2rem .5rem;color:var(--danger);border:none;"><i class="bi bi-trash3"></i></button></td>`;
    return tr;
  }

  function syncSpecEmpty() {
    specEmpty.style.display = specBody.querySelectorAll('.spec-row').length > 0 ? 'none' : '';
  }

  document.getElementById('btn-add-spec').addEventListener('click', () => {
    specBody.appendChild(newSpecRow());
    syncSpecEmpty();
    specBody.lastElementChild.querySelector('input').focus();
  });

  specBody.addEventListener('click', e => {
    const btn = e.target.closest('.btn-rm-spec');
    if (btn) { btn.closest('tr').remove(); syncSpecEmpty(); }
  });
})();

// editor de variantes
(function () {
  const body  = document.getElementById('variantes-body');
  const empty = document.getElementById('variantes-empty');

  function newRow() {
    const tr = document.createElement('tr');
    tr.className = 'variante-row';
    tr.style.borderBottom = '1px solid var(--border)';
    tr.innerHTML = `
      <td style="padding:.3rem .4rem;"><input type="text" name="var_nome[]" class="hx-input" maxlength="50" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Cor" required></td>
      <td style="padding:.3rem .4rem;"><input type="text" name="var_valor[]" class="hx-input" maxlength="100" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Preto" required></td>
      <td style="padding:.3rem .4rem;"><input type="number" step="0.01" min="0" name="var_preco[]" class="hx-input" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="base"></td>
      <td style="padding:.3rem .4rem;"><button type="button" class="btn-hex btn-hex-ghost btn-rm-variante" style="padding:.2rem .5rem;color:var(--danger);border:none;"><i class="bi bi-trash3"></i></button></td>`;
    return tr;
  }

  function syncEmpty() {
    const has = body.querySelectorAll('.variante-row').length > 0;
    empty.style.display = has ? 'none' : '';
  }

  document.getElementById('btn-add-variante').addEventListener('click', () => {
    body.appendChild(newRow());
    syncEmpty();
    body.lastElementChild.querySelector('input').focus();
  });

  body.addEventListener('click', e => {
    const btn = e.target.closest('.btn-rm-variante');
    if (btn) { btn.closest('tr').remove(); syncEmpty(); }
  });
})();
</script>
