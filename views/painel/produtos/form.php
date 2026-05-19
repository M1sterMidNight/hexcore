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
              <label class="hx-label">Título *</label>
              <!-- ?? '' para não dar erro quando $produto é null (modo criação) -->
              <input type="text" name="titulo" class="hx-input" value="<?= htmlspecialchars($produto['titulo'] ?? '') ?>" required>
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label">SKU</label>
              <input type="text" name="sku" class="hx-input" value="<?= htmlspecialchars($produto['sku'] ?? '') ?>">
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label">Categoria</label>
              <select name="categoria_id" class="hx-input">
                <option value="">Sem categoria</option>
                <?php foreach ($categorias as $c): ?>
                <option value="<?=$c['id']?>" <?=($produto['categoria_id']??'')==$c['id']?'selected':''?>><?= htmlspecialchars($c['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label">Descrição</label>
              <textarea name="descricao" class="hx-input" rows="5" style="resize:vertical;"><?= htmlspecialchars($produto['descricao'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="pnl-card p-4">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Preço & Stock</h6>
        <div class="row g-3">
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label">Preço (€) *</label>
              <input type="number" step="0.01" name="preco" class="hx-input" value="<?= htmlspecialchars($produto['preco'] ?? '') ?>" required>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label">Preço promo (€)</label>
              <!-- só activo se as datas abaixo estiverem preenchidas; o _product_card.php faz essa verificação -->
              <input type="number" step="0.01" name="preco_promo" class="hx-input" value="<?= htmlspecialchars($produto['preco_promo'] ?? '') ?>">
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label">Stock</label>
              <input type="number" name="stock" class="hx-input" min="0" value="<?= htmlspecialchars($produto['stock'] ?? '0') ?>">
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="hx-form-group">
              <label class="hx-label">Stock mínimo</label>
              <!-- quando stock <= este valor dispara o alerta vermelho no painel/stock e no dashboard -->
              <input type="number" name="stock_minimo" class="hx-input" min="0" value="<?= htmlspecialchars($produto['stock_minimo'] ?? '5') ?>">
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label">Promo início</label>
              <input type="date" name="promo_inicio" class="hx-input" value="<?= htmlspecialchars($produto['promo_inicio'] ?? '') ?>">
            </div>
          </div>
          <div class="col-6">
            <div class="hx-form-group">
              <label class="hx-label">Promo fim</label>
              <input type="date" name="promo_fim" class="hx-input" value="<?= htmlspecialchars($produto['promo_fim'] ?? '') ?>">
            </div>
          </div>
        </div>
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
          <label class="hx-label">Disponibilidade</label>
          <select name="disponibilidade" class="hx-input" style="height:36px;font-size:.85rem;">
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
