<?php
// ============================================================
// painel/subcategorias/index.php — CRUD de subcategorias
// variáveis: $subcategorias (com categoria_nome), $categorias
// ============================================================
$pageTitle = 'Subcategorias'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Subcategorias</h1>
  <button class="btn-hex btn-hex-primary" onclick="abrirForm()"><i class="bi bi-plus"></i> Nova subcategoria</button>
</div>

<!-- formulário criar / editar -->
<div class="pnl-card mb-4" id="formCard" style="display:none;">
  <div style="padding:1.25rem;">
    <h2 class="pnl-section-title mb-3" id="formTitulo">Nova subcategoria</h2>
    <form method="POST" id="subForm">
      <?= csrfInput() ?>
      <div class="row g-3">
        <div class="col-md-3">
          <label class="hx-label" for="fTitulo">Título *</label>
          <input type="text" id="fTitulo" name="titulo" class="hx-input" autocomplete="off" required placeholder="Ex: Placas Gráficas">
        </div>
        <div class="col-md-3">
          <label class="hx-label" for="fCategoria">Categoria pai *</label>
          <select id="fCategoria" name="categoria_id" class="hx-input" required>
            <option value="">Selecionar...</option>
            <?php foreach ($categorias as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['titulo']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <label class="hx-label" for="fOrdem">Ordem</label>
          <input type="number" id="fOrdem" name="ordem" class="hx-input" value="0" min="0" style="max-width:100px;">
        </div>
        <div class="col-md-2">
          <!-- máximo de unidades de cada produto desta subcategoria num carrinho; um produto com limite próprio usa o seu -->
          <label class="hx-label" for="fLimite" title="Máximo de unidades de cada produto desta subcategoria numa encomenda. Se o produto tiver um limite próprio, conta o do produto.">Máx. por encomenda</label>
          <input type="number" id="fLimite" name="limite_por_encomenda" class="hx-input" min="1" placeholder="Sem limite" autocomplete="off" style="max-width:120px;">
        </div>
        <div class="col-md-2 d-flex align-items-end gap-3">
          <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;">
            <input type="checkbox" name="ativo" id="fAtivo" value="1" checked style="width:16px;height:16px;">
            <span style="font-size:.9rem;">Ativa</span>
          </label>
        </div>
      </div>
      <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-floppy"></i> Guardar</button>
        <button type="button" class="btn-hex btn-hex-ghost" onclick="fecharForm()">Cancelar</button>
      </div>
    </form>
  </div>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead>
        <tr>
          <th>Subcategoria</th>
          <th>Categoria pai</th>
          <th>Slug</th>
          <th>Ordem</th>
          <th>Máx. / encomenda</th>
          <th>Produtos</th>
          <th>Estado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($subcategorias)): ?>
        <tr><td colspan="8" class="text-center text-muted" style="padding:2rem;">Nenhuma subcategoria criada.</td></tr>
        <?php endif; ?>
        <?php foreach ($subcategorias as $s): ?>
        <tr>
          <td style="font-weight:500;"><?= htmlspecialchars($s['titulo']) ?></td>
          <td>
            <a href="<?= BASE_URL ?>/painel/categorias" class="text-muted" style="font-size:.85rem;text-decoration:none;">
              <i class="bi bi-tag" style="font-size:.75rem;"></i> <?= htmlspecialchars($s['categoria_nome']) ?>
            </a>
          </td>
          <td class="text-muted" style="font-size:.82rem;font-family:monospace;"><?= htmlspecialchars($s['slug']) ?></td>
          <td class="text-muted" style="font-size:.85rem;"><?= $s['ordem'] ?></td>
          <td class="text-muted" style="font-size:.85rem;"><?= $s['limite_por_encomenda'] !== null ? (int)$s['limite_por_encomenda'] : '—' ?></td>
          <td>
            <a href="<?= BASE_URL ?>/painel/produtos?subcat=<?= $s['id'] ?>" class="text-muted" style="font-size:.9rem;text-decoration:none;" title="Ver produtos desta subcategoria">
              <?= $s['total_produtos'] ?> <i class="bi bi-box-arrow-up-right" style="font-size:.7rem;"></i>
            </a>
          </td>
          <td><span class="hx-badge <?= $s['ativo'] ? 'hx-badge-success' : 'hx-badge-muted' ?>"><?= $s['ativo'] ? 'Ativa' : 'Inativa' ?></span></td>
          <td><div class="d-flex gap-1">
            <button type="button" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"
              onclick="editarSub(<?= $s['id'] ?>, <?= htmlspecialchars(json_encode($s['titulo'])) ?>, <?= $s['categoria_id'] ?>, <?= $s['ordem'] ?>, <?= $s['ativo'] ?>, <?= $s['limite_por_encomenda'] !== null ? (int)$s['limite_por_encomenda'] : 'null' ?>)">
              <i class="bi bi-pencil"></i>
            </button>
            <?php if (temPermissao('categorias.gerir')): ?>
            <form method="POST" action="<?= BASE_URL ?>/painel/subcategoria/<?= $s['id'] ?>/eliminar"
                  onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($s['titulo'])) ?>', 'Os produtos associados a esta subcategoria perderão a associação.')">
              <?= csrfInput() ?>
              <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;color:var(--danger);" title="Eliminar">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php endif; ?>
          </div></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
var formCard = document.getElementById('formCard');
var subForm  = document.getElementById('subForm');
var BASE     = window.BASE_URL;

function abrirForm() {
  subForm.action = BASE + '/painel/subcategoria/guardar';
  document.getElementById('formTitulo').textContent = 'Nova subcategoria';
  document.getElementById('fTitulo').value   = '';
  document.getElementById('fCategoria').value = '';
  document.getElementById('fOrdem').value    = '0';
  document.getElementById('fLimite').value   = '';
  document.getElementById('fAtivo').checked  = true;
  formCard.style.display = '';
  document.getElementById('fTitulo').focus();
}

function editarSub(id, titulo, catId, ordem, ativo, limite) {
  subForm.action = BASE + '/painel/subcategoria/' + id + '/guardar';
  document.getElementById('formTitulo').textContent = 'Editar subcategoria';
  document.getElementById('fTitulo').value    = titulo;
  document.getElementById('fCategoria').value = catId;
  document.getElementById('fOrdem').value     = ordem;
  document.getElementById('fLimite').value    = limite === null ? '' : limite;
  document.getElementById('fAtivo').checked   = !!ativo;
  formCard.style.display = '';
  document.getElementById('fTitulo').focus();
}

function fecharForm() {
  formCard.style.display = 'none';
}
</script>
