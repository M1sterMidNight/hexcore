<?php
$pageTitle = $produto ? 'Editar Produto' : 'Novo Produto';
$isEdit    = !empty($produto['id']);
?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/produtos" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title"><?= $isEdit ? 'Editar: '.htmlspecialchars($produto['titulo']) : 'Novo Produto' ?></h1>
  <?php if ($isEdit && !empty($produto['slug'])): ?>
  <a href="<?= BASE_URL ?>/produto/<?= htmlspecialchars($produto['slug']) ?>" target="_blank" class="btn-hex btn-hex-ghost ms-auto" style="padding:.3rem .8rem;font-size:.85rem;">
    <i class="bi bi-box-arrow-up-right"></i> Ver produto
  </a>
  <?php endif; ?>
</div>

<?php foreach ($errors ?? [] as $e): ?>
<div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<form method="POST" action="<?= BASE_URL ?>/painel/produto/<?= $isEdit ? $produto['id'].'/guardar' : 'guardar' ?>" enctype="multipart/form-data">
  <?= csrfInput() ?>
  <?php if ($isEdit): ?>
  <input type="hidden" id="produto-id" value="<?= (int)$produto['id'] ?>">
  <?php endif; ?>
  <div class="row g-3">

    <!-- coluna principal -->
    <div class="col-12 col-lg-8">

      <!-- Informação básica -->
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Informação básica</h6>
        <div class="row g-3">
          <div class="col-12">
            <label class="hx-label" for="titulo">Título *</label>
            <input type="text" id="titulo" name="titulo" class="hx-input" maxlength="200" data-counter autocomplete="off" value="<?= htmlspecialchars($produto['titulo'] ?? '') ?>" required>
          </div>
          <div class="col-12 col-md-8">
            <label class="hx-label" for="prod-slug">Slug (URL) <small class="text-muted" style="font-weight:400;">deixar vazio = auto</small></label>
            <input type="text" id="prod-slug" name="slug" class="hx-input" maxlength="255" autocomplete="off" value="<?= htmlspecialchars($produto['slug'] ?? '') ?>" placeholder="gerado-automaticamente">
          </div>
          <div class="col-12 col-md-4">
            <label class="hx-label" for="sku">SKU <small class="text-muted" style="font-weight:400;">auto</small></label>
            <input type="text" id="sku" name="sku" class="hx-input" maxlength="50" autocomplete="off" value="<?= htmlspecialchars($produto['sku'] ?? '') ?>" placeholder="Auto-gerado">
          </div>
          <div class="col-12 col-md-6">
            <label class="hx-label" for="marca_id">Marca</label>
            <select id="marca_id" name="marca_id" class="hx-input">
              <option value="">Sem marca</option>
              <?php foreach ($marcas as $m): ?>
              <option value="<?= $m['id'] ?>" <?= ($produto['marca_id'] ?? '') == $m['id'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12 col-md-6">
            <label class="hx-label" for="categoria_id">Categoria</label>
            <select id="categoria_id" name="categoria_id" class="hx-input">
              <option value="">Todas as categorias</option>
              <?php foreach ($categorias as $c): ?>
              <option value="<?= $c['id'] ?>" <?= ($produto['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="hx-label" for="subcategoria_id">Subcategoria *</label>
            <select id="subcategoria_id" name="subcategoria_id" class="hx-input" required>
              <option value="">Selecionar…</option>
              <?php foreach ($subcategorias as $sc): ?>
              <option value="<?= $sc['id'] ?>"
                      data-cat="<?= $sc['categoria_id'] ?>"
                      data-limite="<?= $sc['limite_por_encomenda'] !== null ? (int)$sc['limite_por_encomenda'] : '' ?>"
                      <?= ($produto['subcategoria_id'] ?? '') == $sc['id'] ? 'selected' : '' ?>
                      <?= ($produto['categoria_id'] ?? '') && ($produto['categoria_id'] != $sc['categoria_id']) ? 'style="display:none"' : '' ?>>
                <?= htmlspecialchars($sc['titulo']) ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="hx-label">Descrição</label>
            <!-- o Quill põe a barra de ferramentas antes do #produto-quill-editor, por isso o estilo vai no invólucro -->
            <div class="produto-editor">
              <div id="produto-quill-editor"></div>
            </div>
            <input type="hidden" id="descricao" name="descricao" value="<?= htmlspecialchars($produto['descricao'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="hx-label">Mini-specs <small class="text-muted" style="font-weight:400;">clica + para adicionar; aparece como bullets na loja</small></label>
            <div id="minispecs-wrap" style="border:1px solid var(--border);border-radius:var(--radius);padding:.4rem .6rem;background:var(--surface2);min-height:42px;display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
              <input type="text" id="minispecs-input" placeholder="Adicionar spec e pressionar Enter…"
                     style="border:none;background:transparent;color:var(--text);outline:none;font-size:.88rem;min-width:180px;flex:1;padding:.15rem 0;">
            </div>
            <input type="hidden" id="especificacoes_mini" name="especificacoes_mini" value="<?= htmlspecialchars($produto['especificacoes_mini'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="hx-label">Keywords <small class="text-muted" style="font-weight:400;">SEO e pesquisa interna</small></label>
            <div id="keywords-wrap" style="border:1px solid var(--border);border-radius:var(--radius);padding:.4rem .6rem;background:var(--surface2);min-height:42px;display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
              <input type="text" id="keywords-input" placeholder="Escreve e prime Enter…"
                     style="border:none;background:transparent;color:var(--text);outline:none;font-size:.88rem;min-width:180px;flex:1;padding:.15rem 0;">
            </div>
            <input type="hidden" id="keywords" name="keywords" value="<?= htmlspecialchars($produto['keywords'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="hx-label">Conformidades</label>
            <div style="display:flex;flex-wrap:wrap;gap:.3rem;margin-bottom:.5rem;">
              <?php foreach (['CE','RoHS','WEEE','ErP','FCC','UL','Energy Star','REACH','IP54','IP67'] as $_conf): ?>
              <button type="button" class="conf-preset" data-val="<?= $_conf ?>"
                      style="font-size:.75rem;padding:.15rem .55rem;border:1px solid var(--border);border-radius:20px;background:var(--surface);color:var(--text-muted);cursor:pointer;transition:all .15s;">
                + <?= $_conf ?>
              </button>
              <?php endforeach; ?>
            </div>
            <div id="conf-wrap" style="border:1px solid var(--border);border-radius:var(--radius);padding:.4rem .6rem;background:var(--surface2);min-height:42px;display:flex;flex-wrap:wrap;gap:.35rem;align-items:center;">
              <input type="text" id="conf-input" placeholder="Escreve ou clica acima e prime Enter…"
                     style="border:none;background:transparent;color:var(--text);outline:none;font-size:.88rem;min-width:200px;flex:1;padding:.15rem 0;">
            </div>
            <input type="hidden" id="conformidades" name="conformidades" value="<?= htmlspecialchars($produto['conformidades'] ?? '') ?>">
          </div>
        </div>
      </div>

      <!-- Preço & Stock -->
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Preço & Stock</h6>
        <div class="row g-3">
          <div class="col-6 col-md-3">
            <label class="hx-label" for="preco">Preço (€) *</label>
            <input type="number" id="preco" step="0.01" min="0" name="preco" class="hx-input" autocomplete="off" value="<?= htmlspecialchars($produto['preco'] ?? '') ?>" required>
          </div>
          <div class="col-6 col-md-3">
            <label class="hx-label" for="preco_promo">
              Promo (€)
              <span id="promo-pct" style="font-size:.75rem;color:var(--success);font-weight:700;margin-left:.3rem;"></span>
            </label>
            <input type="number" id="preco_promo" step="0.01" min="0" name="preco_promo" class="hx-input" autocomplete="off" value="<?= htmlspecialchars($produto['preco_promo'] ?? '') ?>">
          </div>
          <div class="col-6 col-md-2">
            <label class="hx-label" for="stock">Stock</label>
            <input type="number" id="stock" name="stock" class="hx-input" min="0" autocomplete="off" value="<?= htmlspecialchars($produto['stock'] ?? '0') ?>">
          </div>
          <div class="col-6 col-md-2">
            <!-- só de leitura: unidades já pagas que o armazém não tinha; as próximas que entrarem vão para estas encomendas -->
            <?php $reservado = (int)($produto['stock_reservado'] ?? 0); ?>
            <label class="hx-label" for="stock_reservado" title="Unidades já pagas que o armazém não tinha. As próximas que entrarem (restock ou stock adicionado) vão primeiro para estas encomendas.">Reservado</label>
            <input type="number" id="stock_reservado" class="hx-input" value="<?= $reservado ?>" readonly tabindex="-1"
                   style="<?= $reservado > 0 ? 'color:var(--warning);font-weight:700;' : 'opacity:.7;' ?>cursor:default;">
            <small class="text-muted" style="font-size:.72rem;">pago, sem stock</small>
          </div>
          <div class="col-6 col-md-2">
            <label class="hx-label" for="stock_minimo">Stock mínimo</label>
            <input type="number" id="stock_minimo" name="stock_minimo" class="hx-input" min="0" autocomplete="off" value="<?= htmlspecialchars($produto['stock_minimo'] ?? '5') ?>">
          </div>
          <div class="col-6">
            <label class="hx-label" for="promo_inicio">Promo início</label>
            <input type="date" id="promo_inicio" name="promo_inicio" class="hx-input" value="<?= htmlspecialchars($produto['promo_inicio'] ?? '') ?>">
          </div>
          <div class="col-6">
            <label class="hx-label" for="promo_fim">Promo fim</label>
            <input type="date" id="promo_fim" name="promo_fim" class="hx-input" value="<?= htmlspecialchars($produto['promo_fim'] ?? '') ?>">
          </div>
        </div>
      </div>

      <!-- Especificações -->
      <div class="pnl-card p-4 mb-3">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin:0;">Especificações técnicas</h6>
          <button type="button" id="btn-add-spec" class="btn-hex btn-hex-ghost" style="padding:.25rem .7rem;font-size:.82rem;"><i class="bi bi-plus-lg"></i> Adicionar linha</button>
        </div>
        <div id="specs-groups"></div>
        <table class="w-100" id="tbl-specs" style="font-size:.85rem;border-collapse:collapse;">
          <thead>
            <tr style="color:var(--text-muted);border-bottom:1px solid var(--border);">
              <th style="padding:.3rem .5rem;font-weight:500;width:25%;">Grupo</th>
              <th style="padding:.3rem .5rem;font-weight:500;width:33%;">Característica</th>
              <th style="padding:.3rem .5rem;font-weight:500;">Valor</th>
              <th style="width:36px;"></th>
            </tr>
          </thead>
          <tbody id="specs-body">
            <?php foreach ($especificacoes ?? [] as $sp): ?>
            <tr class="spec-row" style="border-bottom:1px solid var(--border);">
              <td style="padding:.3rem .4rem;">
                <input type="text" name="spec_grupo[]" class="hx-input spec-grupo" list="spec-grupos-list" maxlength="50"
                       style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: CPU"
                       value="<?= htmlspecialchars($sp['grupo']) ?>">
              </td>
              <td style="padding:.3rem .4rem;">
                <input type="text" name="spec_chave[]" class="hx-input spec-chave" list="spec-chaves-dynamic" maxlength="100"
                       style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Frequência"
                       value="<?= htmlspecialchars($sp['chave']) ?>" required>
              </td>
              <td style="padding:.3rem .4rem;">
                <input type="text" name="spec_valor[]" class="hx-input" maxlength="200"
                       style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: 3.6 GHz"
                       value="<?= htmlspecialchars($sp['valor']) ?>" required>
              </td>
              <td style="padding:.3rem .4rem;">
                <button type="button" class="btn-hex btn-hex-ghost btn-rm-spec" style="padding:.2rem .5rem;color:var(--danger);border:none;">
                  <i class="bi bi-trash3"></i>
                </button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <datalist id="spec-grupos-list">
          <?php foreach (array_unique(array_column($especificacoes ?? [], 'grupo')) as $g): ?>
          <?php if ($g): ?><option value="<?= htmlspecialchars($g) ?>"><?php endif; ?>
          <?php endforeach; ?>
        </datalist>
        <datalist id="spec-chaves-dynamic"></datalist>
        <p id="specs-empty" class="text-muted" style="font-size:.83rem;margin:.5rem 0 0;<?= !empty($especificacoes) ? 'display:none;' : '' ?>">
          Sem especificações — adiciona características técnicas do produto.
        </p>
      </div>

      <!-- Variantes -->
      <div class="pnl-card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin:0;">Variantes <small class="text-muted" style="font-weight:400;font-size:.8rem;">ex: Cor Preto → preço base; Cor Branco → +5€</small></h6>
          <button type="button" id="btn-add-variante" class="btn-hex btn-hex-ghost" style="padding:.25rem .7rem;font-size:.82rem;"><i class="bi bi-plus-lg"></i> Adicionar</button>
        </div>
        <table class="w-100" id="tbl-variantes" style="font-size:.85rem;border-collapse:collapse;">
          <thead>
            <tr style="color:var(--text-muted);border-bottom:1px solid var(--border);">
              <th style="padding:.3rem .5rem;font-weight:500;">Tipo</th>
              <th style="padding:.3rem .5rem;font-weight:500;">Opção</th>
              <th style="padding:.3rem .5rem;font-weight:500;">Preço (€) <small style="font-weight:400;">vazio = base</small></th>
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

    </div><!-- /col-lg-8 -->

    <!-- coluna lateral -->
    <div class="col-12 col-lg-4">

      <!-- Visibilidade -->
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Visibilidade</h6>
        <?php if (!empty($produto['id']) && temPermissao('produtos.publicar')): ?>
        <label class="d-flex align-items-center gap-2 mb-2">
          <input type="checkbox" name="ativo" <?= ($produto['ativo'] ?? 1) ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Produto ativo / visível</span>
        </label>
        <?php elseif (empty($produto['id'])): ?>
        <p class="text-muted" style="font-size:.85rem;">Um produto novo fica inativo até ser ativado.</p>
        <?php endif; ?>
        <label class="d-flex align-items-center gap-2 mb-3">
          <input type="checkbox" name="destaque" <?= ($produto['destaque'] ?? 0) ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Em destaque na homepage</span>
        </label>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="disponibilidade">Disponibilidade</label>
          <select id="disponibilidade" name="disponibilidade" class="hx-input">
            <option value="">Automática (pelo stock e pelo restock a caminho)</option>
            <option value="por_encomenda" <?= ($produto['disponibilidade'] ?? '') === 'por_encomenda' ? 'selected' : '' ?>>Por encomenda (vende-se mesmo sem stock)</option>
          </select>
        </div>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="limite_por_encomenda">Limite por encomenda <small class="text-muted" style="font-weight:400;">vazio = o da subcategoria</small></label>
          <input type="number" id="limite_por_encomenda" name="limite_por_encomenda" class="hx-input" min="1" autocomplete="off"
                 placeholder="Sem limite" value="<?= htmlspecialchars((string)($produto['limite_por_encomenda'] ?? '')) ?>">
          <!-- preenchido pelo JS com o limite da subcategoria escolhida -->
          <small class="text-muted" id="limite-sub-info" style="font-size:.75rem;"></small>
        </div>
        <button type="submit" class="btn-hex btn-hex-primary w-100 mb-2"><i class="bi bi-floppy"></i> Guardar produto</button>
        <?php if ($isEdit && !empty($produto['slug'])): ?>
        <a href="<?= BASE_URL ?>/produto/<?= htmlspecialchars($produto['slug']) ?>" target="_blank"
           class="btn-hex btn-hex-ghost w-100" style="display:block;text-align:center;">
          <i class="bi bi-box-arrow-up-right"></i> Ver produto
        </a>
        <?php endif; ?>
      </div>

      <!-- Etiqueta energética -->
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:.25rem;">Etiqueta energética</h6>
        <p class="text-muted mb-3" style="font-size:.78rem;">Obrigatório em monitores, PSUs e outros equipamentos elétricos (Reg. UE 2021/341).</p>
        <div class="row g-2">
          <div class="col-6">
            <label class="hx-label" for="energia_classe">Classe</label>
            <select id="energia_classe" name="energia_classe" class="hx-input">
              <option value="">N/A</option>
              <?php foreach (['A','B','C','D','E','F','G'] as $cls): ?>
              <option value="<?= $cls ?>" <?= ($produto['energia_classe'] ?? '') === $cls ? 'selected' : '' ?>><?= $cls ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="hx-label" for="energia_kwh">kWh/1000h</label>
            <input type="number" id="energia_kwh" name="energia_kwh" step="0.1" min="0" class="hx-input"
                   value="<?= htmlspecialchars($produto['energia_kwh'] ?? '') ?>" placeholder="Ex: 51.0">
          </div>
        </div>
      </div>

      <!-- Imagens -->
      <div class="pnl-card p-4">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">
          Imagens <small class="text-muted" style="font-weight:400;font-size:.78rem;">mín. 3 recomendadas</small>
        </h6>
        <?php
        $imgFields = [
            ['key'=>'imagem_principal','name'=>'imagem', 'del'=>'del_imagem', 'label'=>'Principal *'],
            ['key'=>'imagem2','name'=>'imagem2','del'=>'del_imagem2','label'=>'Imagem 2'],
            ['key'=>'imagem3','name'=>'imagem3','del'=>'del_imagem3','label'=>'Imagem 3'],
            ['key'=>'imagem4','name'=>'imagem4','del'=>'del_imagem4','label'=>'Imagem 4'],
            ['key'=>'imagem5','name'=>'imagem5','del'=>'del_imagem5','label'=>'Imagem 5'],
        ];
        foreach ($imgFields as $imgF):
            $imgVal     = $produto[$imgF['key']] ?? null;
            $fileExists = $imgVal && file_exists(BASE_PATH . '/uploads/' . $imgVal);
        ?>
        <div class="mb-3">
          <label class="hx-label" style="font-size:.8rem;"><?= $imgF['label'] ?></label>
          <?php if ($imgVal): ?>
          <div class="mb-1" id="wrap_<?= $imgF['name'] ?>">
            <?php if ($fileExists): ?>
            <div style="position:relative;display:inline-block;">
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($imgVal) ?>" alt=""
                   id="thumb_<?= $imgF['name'] ?>"
                   style="width:72px;height:72px;object-fit:contain;border-radius:8px;background:var(--surface2);display:block;border:1px solid var(--border);">
              <button type="button"
                      onclick="removeImg('<?= $imgF['name'] ?>')"
                      style="position:absolute;top:-6px;right:-6px;width:20px;height:20px;border-radius:50%;background:var(--danger);border:none;color:#fff;font-size:.7rem;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1;padding:0;"
                      title="Remover imagem">
                <i class="bi bi-x"></i>
              </button>
            </div>
            <?php else: ?>
            <div style="display:inline-flex;align-items:center;gap:.5rem;background:var(--surface2);border:1px solid var(--warning);border-radius:8px;padding:.3rem .6rem;font-size:.78rem;color:var(--warning);">
              <i class="bi bi-exclamation-triangle"></i> Ficheiro em falta
              <button type="button" onclick="removeImg('<?= $imgF['name'] ?>')"
                      style="background:none;border:none;color:var(--danger);cursor:pointer;font-size:.8rem;padding:0;line-height:1;"
                      title="Limpar referência inválida">
                <i class="bi bi-x-circle"></i>
              </button>
            </div>
            <?php endif; ?>
            <input type="checkbox" name="<?= $imgF['del'] ?>" id="del_<?= $imgF['name'] ?>" value="1"
                   style="display:none;" <?= $fileExists ? '' : 'checked' ?>>
          </div>
          <?php endif; ?>
          <input type="file" name="<?= $imgF['name'] ?>" class="hx-input" accept="image/*" style="padding:.3rem;font-size:.82rem;" id="file_<?= $imgF['name'] ?>">
        </div>
        <?php endforeach; ?>
      </div>

    </div><!-- /col-lg-4 -->
  </div>
</form>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" integrity="sha384-cPa8kzsYWhqpAfWOLWYIw3V0BhPi/m3lrd8tBTPxr2NrYCHRVZ7xy1cEoRGOM/03" crossorigin="anonymous">
<style>
/* integrar Quill no tema dark do painel */
/* o Quill dá height:100% à caixa do texto; dentro de uma coluna do Bootstrap ela crescia por cima do campo seguinte */
.produto-editor .ql-toolbar { border-color: var(--border) !important; background: var(--surface); border-radius: var(--radius) var(--radius) 0 0; }
.produto-editor .ql-container { height: auto; background: var(--surface2); border-color: var(--border) !important; border-radius: 0 0 var(--radius) var(--radius); font-size: .9rem; }
.produto-editor .ql-editor { color: var(--text); min-height: 140px; }
.produto-editor .ql-editor.ql-blank::before { color: var(--text-dim); }
.produto-editor .ql-stroke { stroke: var(--text-muted) !important; }
.produto-editor .ql-fill { fill: var(--text-muted) !important; }
.produto-editor .ql-picker-label, .produto-editor .ql-picker-item { color: var(--text-muted) !important; }
.produto-editor .ql-picker-options { background: var(--surface) !important; border-color: var(--border) !important; }
</style>
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js" integrity="sha384-QUJ+ckWz1M+a7w0UfG1sEn4pPrbQwSxGm/1TIPyioqXBrwuT9l4f9gdHWLDLbVWI" crossorigin="anonymous"></script>
<script>
(function () {
  var quill = new Quill('#produto-quill-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ['bold', 'italic', 'underline'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['blockquote', 'link'],
        ['clean']
      ]
    }
  });
  var initial = document.getElementById('descricao').value;
  if (initial) quill.clipboard.dangerouslyPasteHTML(initial);
  document.getElementById('descricao').closest('form').addEventListener('submit', function () {
    document.getElementById('descricao').value = quill.root.innerHTML;
  });
  var MAX_P = 5000;
  var cntP = document.createElement('small');
  cntP.className = 'hx-char-counter'; cntP.style.display = 'none';
  document.getElementById('produto-quill-editor').insertAdjacentElement('afterend', cntP);
  function updP() { var l=Math.max(0,quill.getLength()-1); cntP.textContent=l+' / '+MAX_P; cntP.className='hx-char-counter'+(l>=MAX_P?' hx-counter-danger':l>=MAX_P*.8?' hx-counter-warn':''); cntP.style.display=l>0?'block':'none'; }
  quill.on('text-change', updP);
  quill.root.addEventListener('focus', updP);
  quill.root.addEventListener('blur', function(){ cntP.style.display='none'; });
})();
</script>

<style>
.minispecs-tag {
  display: inline-flex; align-items: center; gap: .3rem;
  background: var(--surface); border: 1px solid var(--border);
  border-radius: 20px; padding: .15rem .55rem; font-size: .8rem;
  color: var(--text); white-space: nowrap;
}
.minispecs-tag button {
  background: none; border: none; color: var(--text-dim);
  cursor: pointer; padding: 0; font-size: .9rem; line-height: 1;
}
.minispecs-tag button:hover { color: var(--danger); }
</style>

<script>
// remove imagem via AJAX — apaga imediatamente sem precisar de guardar o formulário
function removeImg(name) {
  const wrap = document.getElementById('wrap_' + name);
  const btn  = wrap ? wrap.querySelector('button') : null;
  if (btn) btn.disabled = true;

  const prodId = document.getElementById('produto-id')?.value;
  const csrf   = document.querySelector('[name="csrf_token"]')?.value;

  // mapa nome → campo BD
  const campoMap = {
    'imagem':  'imagem_principal',
    'imagem2': 'imagem2',
    'imagem3': 'imagem3',
    'imagem4': 'imagem4',
    'imagem5': 'imagem5'
  };
  const campo = campoMap[name] || name;

  if (!prodId || !csrf) {
    // fallback: comportamento antigo (checkbox para apagar no guardar)
    const cb = document.getElementById('del_' + name);
    if (cb) cb.checked = true;
    const thumb = document.getElementById('thumb_' + name);
    if (thumb) { thumb.style.opacity = '.25'; thumb.style.filter = 'grayscale(1)'; }
    return;
  }

  const fd = new FormData();
  fd.append('csrf_token', csrf);
  fd.append('campo', campo);

  fetch(`${window.BASE_URL || ''}/painel/produto/${prodId}/remover-imagem`, {
    method: 'POST', body: fd
  })
  .then(r => r.json())
  .then(d => {
    if (d.ok) {
      if (wrap) wrap.remove();
    } else {
      if (btn) btn.disabled = false;
      alert(d.erro || 'Erro ao remover imagem');
    }
  })
  .catch(() => {
    if (btn) btn.disabled = false;
    alert('Erro de rede ao remover imagem');
  });
}

// ── Mapa de grupos → características predefinidas ─────────────────────────
const SPEC_MAP = {
  'Cor':           ['Cor Principal','Cor Especial','Acabamento'],
  'Dimensões':     ['Comprimento','Largura','Altura','Peso','Profundidade'],
  'Sensor':        ['Tipo de Sensor','Modelo do Sensor','DPI Mínimo','DPI Máximo','IPS Máximo','Aceleração','Distância de Elevação'],
  'Teclas':        ['Número de Botões','Tipo de Switch','Vida Útil do Switch','Distância de Actuação','Força de Actuação'],
  'Conectividade': ['Tipo de Ligação','Com Fios / Wireless','Comprimento do Cabo','Wi-Fi','Bluetooth','USB','Padrão'],
  'Ecrã':          ['Tamanho','Resolução','Tipo de Painel','Taxa de Atualização','Tempo de Resposta','Brilho','Contraste','Cobertura sRGB','HDR'],
  'Processador':   ['Modelo','Frequência Base','Frequência Boost','Núcleos','Threads','Cache L3','TDP','Socket'],
  'Memória':       ['Capacidade','Tipo','Frequência','Latência (CL)','Canais'],
  'Armazenamento': ['Capacidade','Tipo','Interface','Velocidade de Leitura','Velocidade de Escrita','NAND'],
  'Placa Gráfica': ['Modelo','VRAM','Tipo de VRAM','Frequência Base','Frequência Boost','Interface PCIe','TDP','Saídas de Vídeo'],
  'Áudio':         ['Canais','Impedância','Resposta de Frequência','Microfone','Drivers','THD'],
  'Rede':          ['Interface Ethernet','Velocidade','Wi-Fi','Bluetooth','Norma Wi-Fi'],
  'Materiais':     ['Material do Chassis','Material da Superfície','Material dos Botões','Revestimento'],
  'Iluminação':    ['RGB','Número de Zonas','Tipo de LED','Software de Controlo'],
  'Energia':       ['Consumo Máximo','Tensão de Entrada','Certificação 80 Plus','Eficiência','Modular'],
  'Bateria':       ['Capacidade (mAh)','Tipo','Autonomia','Carga Rápida','Potência de Carga'],
  'Câmara':        ['Resolução Principal','Resolução Frontal','Abertura','Estabilização','Vídeo Máximo'],
  'Garantia':      ['Duração','Tipo','Cobertura'],
  'Geral':         ['Peso','Dimensões','Cor','Material','Origem'],
};

// Popula spec-grupos-list com grupos predefinidos
(function () {
  const dl = document.getElementById('spec-grupos-list');
  Object.keys(SPEC_MAP).forEach(g => {
    if (!dl.querySelector(`option[value="${g}"]`)) {
      const o = document.createElement('option'); o.value = g; dl.appendChild(o);
    }
  });
})();

// ── Mini-specs tag input ──────────────────────────────────────────────────
(function () {
  const wrap    = document.getElementById('minispecs-wrap');
  const inputEl = document.getElementById('minispecs-input');
  const hidden  = document.getElementById('especificacoes_mini');

  function updateHidden() {
    const tags = Array.from(wrap.querySelectorAll('.minispecs-tag'))
      .map(t => t.dataset.val);
    hidden.value = tags.join(' · ');
  }

  function addTag(text) {
    text = text.trim();
    if (!text) return;
    const tag = document.createElement('span');
    tag.className = 'minispecs-tag';
    tag.dataset.val = text;
    tag.innerHTML = `${text} <button type="button" title="Remover">×</button>`;
    tag.querySelector('button').addEventListener('click', () => { tag.remove(); updateHidden(); });
    wrap.insertBefore(tag, inputEl);
    updateHidden();
  }

  // inicializa com valor existente
  (hidden.value || '').split('·').forEach(s => { if (s.trim()) addTag(s.trim()); });

  inputEl.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === 'Tab') {
      e.preventDefault();
      addTag(inputEl.value);
      inputEl.value = '';
    }
  });

  // clicar fora do wrap foca o input
  wrap.addEventListener('click', () => inputEl.focus());
})();

// ── Slug auto-gerado ─────────────────────────────────────────────────────
(function () {
  const tituloEl = document.getElementById('titulo');
  const slugEl   = document.getElementById('prod-slug');
  tituloEl.addEventListener('input', function () {
    if (!slugEl.dataset.manual) {
      slugEl.value = this.value.toLowerCase()
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }
  });
  slugEl.addEventListener('input', function () { this.dataset.manual = '1'; });
})();

// ── Subcategoria cascading ────────────────────────────────────────────────
(function () {
  const catSel    = document.getElementById('categoria_id');
  const subcatSel = document.getElementById('subcategoria_id');
  const opts      = Array.from(subcatSel.querySelectorAll('option[data-cat]'));

  function filter() {
    const catId = catSel.value;
    opts.forEach(o => { o.style.display = (!catId || o.dataset.cat === catId) ? '' : 'none'; });
    const sel = subcatSel.querySelector('option[data-cat]:checked');
    if (sel && catId && sel.dataset.cat !== catId) subcatSel.value = '';
  }
  catSel.addEventListener('change', filter);
})();

// ── Limite por encomenda: mostra o da subcategoria quando o produto não tem um próprio ──
(function () {
  const subcatSel = document.getElementById('subcategoria_id');
  const limiteEl  = document.getElementById('limite_por_encomenda');
  const infoEl    = document.getElementById('limite-sub-info');
  if (!subcatSel || !limiteEl || !infoEl) return;
  function mostrar() {
    const opt = subcatSel.options[subcatSel.selectedIndex];
    const lim = opt && opt.dataset.limite ? opt.dataset.limite : '';
    limiteEl.placeholder = lim ? 'Subcategoria: ' + lim : 'Sem limite';
    infoEl.textContent   = lim ? 'Se ficar vazio, vale o máximo da subcategoria (' + lim + ' por encomenda).' : '';
  }
  subcatSel.addEventListener('change', mostrar);
  mostrar();
})();

// ── Calculadora % desconto ────────────────────────────────────────────────
(function () {
  const precoEl = document.getElementById('preco');
  const promoEl = document.getElementById('preco_promo');
  const pctEl   = document.getElementById('promo-pct');
  function calc() {
    const p = parseFloat(precoEl.value), pr = parseFloat(promoEl.value);
    pctEl.textContent = (p > 0 && pr > 0 && pr < p) ? '-' + Math.round((1 - pr/p)*100) + '%' : '';
  }
  precoEl.addEventListener('input', calc);
  promoEl.addEventListener('input', calc);
  calc();
})();

// ── Editor de especificações ─────────────────────────────────────────────
(function () {
  const body  = document.getElementById('specs-body');
  const empty = document.getElementById('specs-empty');

  function newRow(grupo) {
    const tr = document.createElement('tr');
    tr.className = 'spec-row';
    tr.style.borderBottom = '1px solid var(--border)';
    tr.innerHTML = `
      <td style="padding:.3rem .4rem;"><input type="text" name="spec_grupo[]" class="hx-input spec-grupo" list="spec-grupos-list" maxlength="50" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: Sensor" value="${grupo||''}"></td>
      <td style="padding:.3rem .4rem;"><input type="text" name="spec_chave[]" class="hx-input spec-chave" list="spec-chaves-dynamic" maxlength="100" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: DPI Máximo" required></td>
      <td style="padding:.3rem .4rem;"><input type="text" name="spec_valor[]" class="hx-input" maxlength="200" style="font-size:.83rem;padding:.25rem .5rem;" placeholder="ex: 25600" required></td>
      <td style="padding:.3rem .4rem;"><button type="button" class="btn-hex btn-hex-ghost btn-rm-spec" style="padding:.2rem .5rem;color:var(--danger);border:none;"><i class="bi bi-trash3"></i></button></td>`;
    return tr;
  }

  function syncEmpty() {
    empty.style.display = body.querySelectorAll('.spec-row').length > 0 ? 'none' : '';
  }

  document.getElementById('btn-add-spec').addEventListener('click', () => {
    // repete o último grupo usado para facilitar adicionar várias linhas do mesmo grupo
    const lastGrupo = body.querySelector('.spec-row:last-child .spec-grupo')?.value || '';
    body.appendChild(newRow(lastGrupo));
    syncEmpty();
    body.lastElementChild.querySelector('input').focus();
  });

  body.addEventListener('click', e => {
    if (e.target.closest('.btn-rm-spec')) { e.target.closest('tr').remove(); syncEmpty(); }
  });
})();

// ── Editor de variantes ──────────────────────────────────────────────────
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
    empty.style.display = body.querySelectorAll('.variante-row').length > 0 ? 'none' : '';
  }

  document.getElementById('btn-add-variante').addEventListener('click', () => {
    body.appendChild(newRow()); syncEmpty();
    body.lastElementChild.querySelector('input').focus();
  });

  body.addEventListener('click', e => {
    if (e.target.closest('.btn-rm-variante')) { e.target.closest('tr').remove(); syncEmpty(); }
  });
})();

// ── Spec grupos → sugestões de características ────────────────────────────
(function () {
  const dl   = document.getElementById('spec-chaves-dynamic');
  const body = document.getElementById('specs-body');

  function updateChaves(grupo) {
    const chars = SPEC_MAP[grupo.trim()] || [];
    dl.innerHTML = chars.map(c => `<option value="${c}">`).join('');
  }

  body.addEventListener('input', e => {
    if (e.target.classList.contains('spec-grupo')) updateChaves(e.target.value);
  });
  body.addEventListener('focus', e => {
    if (e.target.classList.contains('spec-chave')) {
      const g = e.target.closest('tr')?.querySelector('.spec-grupo')?.value || '';
      updateChaves(g);
    }
  }, true);
})();

// ── Keywords tag input ────────────────────────────────────────────────────
(function () {
  const wrap    = document.getElementById('keywords-wrap');
  const inputEl = document.getElementById('keywords-input');
  const hidden  = document.getElementById('keywords');

  function updateHidden() {
    hidden.value = Array.from(wrap.querySelectorAll('.minispecs-tag')).map(t => t.dataset.val).join(', ');
  }

  function addTag(text) {
    text = text.trim();
    if (!text) return;
    if (Array.from(wrap.querySelectorAll('.minispecs-tag')).some(t => t.dataset.val === text)) return;
    const tag = document.createElement('span');
    tag.className = 'minispecs-tag'; tag.dataset.val = text;
    tag.innerHTML = `${text} <button type="button" title="Remover">×</button>`;
    tag.querySelector('button').addEventListener('click', () => { tag.remove(); updateHidden(); });
    wrap.insertBefore(tag, inputEl);
    updateHidden();
  }

  (hidden.value || '').split(',').forEach(s => { if (s.trim()) addTag(s.trim()); });

  inputEl.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      addTag(inputEl.value.replace(/,/g, ''));
      inputEl.value = '';
    }
  });
  wrap.addEventListener('click', () => inputEl.focus());
})();

// ── Conformidades tag input ───────────────────────────────────────────────
(function () {
  const wrap    = document.getElementById('conf-wrap');
  const inputEl = document.getElementById('conf-input');
  const hidden  = document.getElementById('conformidades');

  function updateHidden() {
    hidden.value = Array.from(wrap.querySelectorAll('.minispecs-tag')).map(t => t.dataset.val).join(', ');
  }

  function addTag(text) {
    text = text.trim();
    if (!text) return;
    if (Array.from(wrap.querySelectorAll('.minispecs-tag')).some(t => t.dataset.val === text)) return;
    const tag = document.createElement('span');
    tag.className = 'minispecs-tag'; tag.dataset.val = text;
    tag.innerHTML = `${text} <button type="button" title="Remover">×</button>`;
    tag.querySelector('button').addEventListener('click', () => { tag.remove(); updateHidden(); });
    wrap.insertBefore(tag, inputEl);
    updateHidden();
  }

  (hidden.value || '').split(',').forEach(s => { if (s.trim()) addTag(s.trim()); });

  inputEl.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      addTag(inputEl.value.replace(/,/g, ''));
      inputEl.value = '';
    }
  });
  wrap.addEventListener('click', () => inputEl.focus());

  document.querySelectorAll('.conf-preset').forEach(btn => {
    btn.addEventListener('click', () => {
      addTag(btn.dataset.val);
      btn.style.opacity = Array.from(wrap.querySelectorAll('.minispecs-tag')).some(t => t.dataset.val === btn.dataset.val) ? '.4' : '1';
    });
  });

  // sincroniza opacidade dos botões preset com tags existentes
  function syncPresets() {
    const ativos = new Set(Array.from(wrap.querySelectorAll('.minispecs-tag')).map(t => t.dataset.val));
    document.querySelectorAll('.conf-preset').forEach(b => { b.style.opacity = ativos.has(b.dataset.val) ? '.4' : '1'; });
  }
  wrap.addEventListener('click', syncPresets);
  syncPresets();
})();
</script>
