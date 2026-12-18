<?php
// ============================================================
// painel/reparacoes/catalogo.php — gestão admin de tipos, marcas e modelos
// variáveis: $tipos, $marcas, $modelos, $activeTipoId, $activeMarcaId
// ============================================================
$pageTitle = 'Catálogo de Reparações'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title mb-0">Catálogo de Reparações</h1>
  <p class="text-muted mb-0" style="font-size:.85rem;">Tipos de dispositivo, marcas e modelos disponíveis no formulário público.</p>
</div>

<div class="row g-3">

  <!-- ── Tipos ─────────────────────────────────────────────── -->
  <div class="col-12 col-md-4">
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Tipos de dispositivo</h5></div>
      <div class="p-3">
        <ul class="list-unstyled mb-3" style="max-height:400px;overflow-y:auto;">
          <?php foreach ($tipos as $t): ?>
          <li class="d-flex align-items-center justify-content-between py-2 px-2 rounded mb-1"
              style="<?= $activeTipoId === (int)$t['id'] ? 'background:var(--surface2);' : '' ?>">
            <a href="<?= BASE_URL ?>/painel/reparacoes/catalogo?tipo_id=<?= $t['id'] ?>"
               class="text-decoration-none flex-grow-1" style="color:var(--text);font-size:.9rem;">
              <?= htmlspecialchars($t['nome']) ?>
            </a>
            <div class="d-flex gap-1">
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1"
                      onclick="openEditModal('tipo',<?= $t['id'] ?>,<?= htmlspecialchars(json_encode($t['nome'])) ?>)">
                <i class="bi bi-pencil"></i>
              </button>
              <form method="POST" action="<?= BASE_URL ?>/painel/reparacoes/catalogo/tipo/eliminar"
                    onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($t['nome'])) ?>', 'Os modelos deste tipo são eliminados. Só é possível se ainda não houver reparações deste tipo.')">
                <?= csrfInput() ?>
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <form method="POST" action="<?= BASE_URL ?>/painel/reparacoes/catalogo/tipo/adicionar" class="d-flex gap-2">
          <?= csrfInput() ?>
          <input type="text" name="nome" class="hx-input" maxlength="100" placeholder="Novo tipo..." required style="font-size:.85rem;">
          <button type="submit" class="btn-hex btn-hex-primary px-3"><i class="bi bi-plus-lg"></i></button>
        </form>
      </div>
    </div>
  </div>

  <!-- ── Marcas ────────────────────────────────────────────── -->
  <div class="col-12 col-md-4">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Marcas<?php
          if ($activeTipoId) {
            $tipoNome = array_values(array_filter($tipos, fn($t) => (int)$t['id'] === $activeTipoId));
            echo $tipoNome ? ' — ' . htmlspecialchars($tipoNome[0]['nome']) : '';
          }
        ?></h5>
      </div>
      <div class="p-3">
        <?php if (!$activeTipoId): ?>
          <p class="text-muted" style="font-size:.85rem;">Selecciona um tipo para ver as marcas.</p>
        <?php else: ?>
        <ul class="list-unstyled mb-3" style="max-height:400px;overflow-y:auto;">
          <?php foreach ($marcas as $m): ?>
          <li class="d-flex align-items-center justify-content-between py-2 px-2 rounded mb-1"
              style="<?= $activeMarcaId === (int)$m['id'] ? 'background:var(--surface2);' : '' ?>">
            <a href="<?= BASE_URL ?>/painel/reparacoes/catalogo?tipo_id=<?= $activeTipoId ?>&marca_id=<?= $m['id'] ?>"
               class="text-decoration-none flex-grow-1" style="color:var(--text);font-size:.9rem;">
              <?= htmlspecialchars($m['nome']) ?>
            </a>
            <div class="d-flex gap-1">
              <?php if (!$m['ativo']): // marcas visíveis na loja editam-se em /painel/marcas ?>
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1"
                      onclick="openEditModal('marca',<?= $m['id'] ?>,<?= htmlspecialchars(json_encode($m['nome'])) ?>,<?= $activeTipoId ?>)">
                <i class="bi bi-pencil"></i>
              </button>
              <?php endif; ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/reparacoes/catalogo/marca/eliminar"
                    onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($m['nome'])) ?>', 'A marca deixa de aparecer neste tipo e os modelos dela neste tipo são eliminados.')">
                <?= csrfInput() ?>
                <input type="hidden" name="id"      value="<?= $m['id'] ?>">
                <input type="hidden" name="tipo_id" value="<?= $activeTipoId ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <form method="POST" action="<?= BASE_URL ?>/painel/reparacoes/catalogo/marca/adicionar" class="d-flex gap-2">
          <?= csrfInput() ?>
          <input type="hidden" name="tipo_id" value="<?= $activeTipoId ?>">
          <input type="text" name="nome" class="hx-input" maxlength="100" placeholder="Nova marca..." required style="font-size:.85rem;">
          <button type="submit" class="btn-hex btn-hex-primary px-3"><i class="bi bi-plus-lg"></i></button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ── Modelos ───────────────────────────────────────────── -->
  <div class="col-12 col-md-4">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Modelos<?php
          if ($activeMarcaId) {
            $marcaNome = array_values(array_filter($marcas, fn($m) => (int)$m['id'] === $activeMarcaId));
            echo $marcaNome ? ' — ' . htmlspecialchars($marcaNome[0]['nome']) : '';
          }
        ?></h5>
      </div>
      <div class="p-3">
        <?php if (!$activeMarcaId): ?>
          <p class="text-muted" style="font-size:.85rem;">Selecciona uma marca para ver os modelos.</p>
        <?php else: ?>
        <ul class="list-unstyled mb-3" style="max-height:400px;overflow-y:auto;">
          <?php foreach ($modelos as $mo): ?>
          <li class="d-flex align-items-center justify-content-between py-2 px-2 rounded mb-1">
            <span class="flex-grow-1" style="font-size:.9rem;"><?= htmlspecialchars($mo['nome']) ?></span>
            <div class="d-flex gap-1">
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1"
                      onclick="openEditModal('modelo',<?= $mo['id'] ?>,<?= htmlspecialchars(json_encode($mo['nome'])) ?>,<?= $activeTipoId ?>,<?= $activeMarcaId ?>)">
                <i class="bi bi-pencil"></i>
              </button>
              <form method="POST" action="<?= BASE_URL ?>/painel/reparacoes/catalogo/modelo/eliminar"
                    onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($mo['nome'])) ?>', 'Este modelo será removido do catálogo de reparações.')">
                <?= csrfInput() ?>
                <input type="hidden" name="id"       value="<?= $mo['id'] ?>">
                <input type="hidden" name="marca_id" value="<?= $activeMarcaId ?>">
                <input type="hidden" name="tipo_id"  value="<?= $activeTipoId ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <form method="POST" action="<?= BASE_URL ?>/painel/reparacoes/catalogo/modelo/adicionar" class="d-flex gap-2">
          <?= csrfInput() ?>
          <input type="hidden" name="marca_id" value="<?= $activeMarcaId ?>">
          <input type="hidden" name="tipo_id"  value="<?= $activeTipoId ?>">
          <input type="text" name="nome" class="hx-input" maxlength="100" placeholder="Novo modelo..." required style="font-size:.85rem;">
          <button type="submit" class="btn-hex btn-hex-primary px-3"><i class="bi bi-plus-lg"></i></button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

</div>

<!-- Modal de edição genérico -->
<div id="edit-modal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content" style="background:var(--surface);border:1px solid var(--border);">
      <div class="modal-header border-0 pb-1">
        <h6 class="modal-title" id="edit-modal-title">Editar</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="edit-form" method="POST">
        <div class="modal-body">
          <?= csrfInput() ?>
          <input type="hidden" name="id"       id="edit-id">
          <input type="hidden" name="tipo_id"  id="edit-tipo-id">
          <input type="hidden" name="marca_id" id="edit-marca-id">
          <input type="text" name="nome" id="edit-nome" class="hx-input" maxlength="100" required>
        </div>
        <div class="modal-footer border-0 pt-1">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn-hex btn-hex-primary btn-sm">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openEditModal(tipo, id, nome, tipoId = 0, marcaId = 0) {
  const urls = {
    tipo:   '<?= BASE_URL ?>/painel/reparacoes/catalogo/tipo/editar',
    marca:  '<?= BASE_URL ?>/painel/reparacoes/catalogo/marca/editar',
    modelo: '<?= BASE_URL ?>/painel/reparacoes/catalogo/modelo/editar',
  };
  document.getElementById('edit-form').action    = urls[tipo];
  document.getElementById('edit-modal-title').textContent = 'Editar ' + tipo;
  document.getElementById('edit-id').value       = id;
  document.getElementById('edit-nome').value     = nome;
  document.getElementById('edit-tipo-id').value  = tipoId;
  document.getElementById('edit-marca-id').value = marcaId;
  new bootstrap.Modal(document.getElementById('edit-modal')).show();
}
</script>
