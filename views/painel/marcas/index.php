<?php $pageTitle = 'Marcas'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Marcas</h1>
  <a href="<?= BASE_URL ?>/painel/marca/criar" class="btn-hex btn-hex-primary"><i class="bi bi-plus"></i> Nova marca</a>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>Logo</th><th>Nome</th><th>Website</th><th>Produtos</th><th>Estado</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($marcas as $m): ?>
        <tr>
          <td style="width:56px;">
            <?php if ($m['logo']): ?>
            <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($m['logo']) ?>" alt="" style="width:40px;height:40px;object-fit:contain;border-radius:4px;background:var(--surface2);">
            <?php else: ?>
            <div style="width:40px;height:40px;background:var(--surface2);border-radius:4px;display:flex;align-items:center;justify-content:center;"><i class="bi bi-award" style="color:var(--text-dim);"></i></div>
            <?php endif; ?>
          </td>
          <td style="font-weight:600;"><?= htmlspecialchars($m['nome']) ?></td>
          <td class="text-muted" style="font-size:.85rem;">
            <?php if ($m['website']): ?>
            <a href="<?= htmlspecialchars($m['website']) ?>" target="_blank" rel="noopener" style="color:var(--accent);"><?= htmlspecialchars($m['website']) ?></a>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td><span class="hx-badge hx-badge-muted"><?= (int)$m['total_produtos'] ?></span></td>
          <td><span class="hx-badge <?= $m['ativo'] ? 'hx-badge-success' : 'hx-badge-muted' ?>"><?= $m['ativo'] ? 'Ativa' : 'Inativa' ?></span></td>
          <td><div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/painel/marca/<?= $m['id'] ?>/editar" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"><i class="bi bi-pencil"></i></a>
            <?php if (hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)): ?>
            <form method="POST" action="<?= BASE_URL ?>/painel/marca/<?= $m['id'] ?>/eliminar"
                  onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($m['nome'])) ?>', 'Todos os produtos desta marca ficarao sem marca associada.')">
              <?= csrfInput() ?>
              <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;color:var(--danger);" title="Eliminar"><i class="bi bi-trash"></i></button>
            </form>
            <?php endif; ?>
          </div></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($marcas)): ?>
        <tr><td colspan="6" class="text-center text-muted" style="padding:2rem;">Sem marcas — cria a primeira.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
