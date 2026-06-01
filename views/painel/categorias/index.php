<?php
// ============================================================
// painel/categorias/index.php — CRUD de categorias de produto
// variáveis: $categorias (array com total_produtos, id, titulo, slug, ativo, imagem)
// ============================================================
$pageTitle = 'Categorias'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Categorias</h1>
  <button class="btn-hex btn-hex-primary" id="btnNovaCategoria" onclick="abrirForm()"><i class="bi bi-plus"></i> Nova categoria</button>
</div>

<!-- formulário criar / editar — escondido até clicar -->
<div class="pnl-card mb-4" id="formCard" style="display:none;">
  <div style="padding:1.25rem;">
    <h2 class="pnl-section-title mb-3" id="formTitulo">Nova categoria</h2>
    <form method="POST" id="catForm" enctype="multipart/form-data">
      <?= csrfInput() ?>
      <div class="row g-3">
        <div class="col-md-5">
          <label class="hx-label" for="fTitulo">Título *</label>
          <input type="text" id="fTitulo" name="titulo" class="hx-input" autocomplete="off" required placeholder="Ex: Placas Gráficas">
        </div>
        <div class="col-md-4">
          <label class="hx-label">Imagem (opcional)</label>
          <input type="file" name="imagem" class="hx-input" accept="image/*">
        </div>
        <div class="col-md-3 d-flex align-items-end gap-3">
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
          <th>Categoria</th>
          <th>Slug</th>
          <th>Produtos</th>
          <th>Estado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($categorias)): ?>
        <tr><td colspan="5" class="text-center text-muted" style="padding:2rem;">Nenhuma categoria criada.</td></tr>
        <?php endif; ?>
        <?php foreach ($categorias as $c): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php if ($c['imagem']): ?>
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($c['imagem']) ?>" alt="" style="width:32px;height:32px;object-fit:cover;border-radius:4px;">
              <?php else: ?>
              <div style="width:32px;height:32px;border-radius:4px;background:var(--surface2);display:flex;align-items:center;justify-content:center;"><i class="bi bi-tag" style="font-size:.8rem;color:var(--text-muted);"></i></div>
              <?php endif; ?>
              <span style="font-weight:500;"><?= htmlspecialchars($c['titulo']) ?></span>
            </div>
          </td>
          <td class="text-muted" style="font-size:.82rem;font-family:monospace;"><?= htmlspecialchars($c['slug']) ?></td>
          <td>
            <a href="<?= BASE_URL ?>/painel/produtos?cat=<?= $c['id'] ?>" class="text-muted" style="font-size:.9rem;text-decoration:none;" title="Ver produtos desta categoria">
              <?= $c['total_produtos'] ?> <i class="bi bi-box-arrow-up-right" style="font-size:.7rem;"></i>
            </a>
          </td>
          <td><span class="hx-badge <?= $c['ativo'] ? 'hx-badge-success' : 'hx-badge-muted' ?>"><?= $c['ativo'] ? 'Ativa' : 'Inativa' ?></span></td>
          <td><div class="d-flex gap-1">
            <button type="button" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"
              onclick="editarCategoria(<?= $c['id'] ?>, <?= htmlspecialchars(json_encode($c['titulo'])) ?>, <?= $c['ativo'] ?>)">
              <i class="bi bi-pencil"></i>
            </button>
            <?php if (hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)): ?>
            <form method="POST" action="<?= BASE_URL ?>/painel/categoria/<?= $c['id'] ?>/eliminar"
                  onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($c['titulo'])) ?>', 'Todos os produtos desta categoria ficarão sem categoria associada.')">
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
var formCard  = document.getElementById('formCard');
var catForm   = document.getElementById('catForm');
var formTit   = document.getElementById('formTitulo');
var fTitulo   = document.getElementById('fTitulo');
var fAtivo    = document.getElementById('fAtivo');
var BASE      = window.BASE_URL;

function abrirForm() {
  catForm.action = BASE + '/painel/categoria/guardar';
  formTit.textContent = 'Nova categoria';
  fTitulo.value = '';
  fAtivo.checked = true;
  formCard.style.display = '';
  fTitulo.focus();
}

function editarCategoria(id, titulo, ativo) {
  catForm.action = BASE + '/painel/categoria/' + id + '/guardar';
  formTit.textContent = 'Editar categoria';
  fTitulo.value = titulo;
  fAtivo.checked = !!ativo;
  formCard.style.display = '';
  fTitulo.focus();
}

function fecharForm() {
  formCard.style.display = 'none';
}
</script>
