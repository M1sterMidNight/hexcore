<?php
// ============================================================
// painel/slides/index.php — gestão dos slides da homepage
// variáveis vindas de PainelController::slides():
//   $slides — array de slides ordenados por 'ordem'
// ============================================================

$pageTitle = 'Slides';
?>
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <h1 class="pnl-page-title">Slides da Homepage</h1>
  <a href="<?= BASE_URL ?>/painel/slides/criar" class="btn-hex btn-hex-primary">
    <i class="bi bi-plus-lg"></i> Novo slide
  </a>
</div>

<div class="pnl-card">
  <div class="pnl-card-head">
    <h2 class="pnl-card-title">Slides ativos</h2>
    <span class="text-muted" style="font-size:.82rem;"><?= count($slides) ?> slide<?= count($slides) !== 1 ? 's' : '' ?> no total</span>
  </div>

  <?php if (empty($slides)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-images" style="font-size:2.5rem;display:block;margin-bottom:.5rem;color:var(--accent);opacity:.4;"></i>
      Nenhum slide criado. Adiciona o primeiro!
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover mb-0" style="font-size:.88rem;">
      <thead>
        <tr class="text-muted" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;">
          <th class="px-3 py-2" style="width:70px;">Ordem</th>
          <th class="px-3 py-2" style="width:100px;">Pré-visualização</th>
          <th class="px-3 py-2">Nome</th>
          <th class="px-3 py-2">Subtítulo</th>
          <th class="px-3 py-2">Link</th>
          <th class="px-3 py-2">Estado</th>
          <th class="px-3 py-2">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($slides as $s): ?>
        <tr>
          <td class="px-3 py-2 text-muted text-center"><?= $s['ordem'] ?></td>
          <td class="px-3 py-2">
            <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($s['imagem']) ?>"
                 alt="<?= htmlspecialchars($s['nome']) ?>"
                 style="width:80px;height:45px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
          </td>
          <td class="px-3 py-2">
            <strong><?= htmlspecialchars($s['nome']) ?></strong>
          </td>
          <td class="px-3 py-2 text-muted">
            <?= $s['subtitulo'] ? htmlspecialchars($s['subtitulo']) : '—' ?>
          </td>
          <td class="px-3 py-2 text-muted" style="font-size:.8rem;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
            <?= $s['link'] ? htmlspecialchars($s['link']) : '—' ?>
          </td>
          <td class="px-3 py-2">
            <?php if ($s['ativo']): ?>
              <span class="hx-badge hx-badge-success">Ativo</span>
            <?php else: ?>
              <span class="hx-badge hx-badge-muted">Inativo</span>
            <?php endif; ?>
          </td>
          <td class="px-3 py-2">
            <div class="d-flex gap-1 flex-wrap">
              <a href="<?= BASE_URL ?>/painel/slides/<?= $s['id'] ?>/editar"
                 class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;" title="Editar">
                <i class="bi bi-pencil"></i>
              </a>
              <form method="POST" action="<?= BASE_URL ?>/painel/slides/<?= $s['id'] ?>/toggle" style="display:inline;">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;"
                        title="<?= $s['ativo'] ? 'Desativar' : 'Ativar' ?>">
                  <i class="bi bi-<?= $s['ativo'] ? 'eye-slash' : 'eye' ?>"></i>
                </button>
              </form>
              <form method="POST" action="<?= BASE_URL ?>/painel/slides/<?= $s['id'] ?>/eliminar" style="display:inline;"
                    onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($s['nome'])) ?>', 'A imagem associada a este slide também será eliminada.')">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;color:var(--danger);" title="Eliminar">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<div class="pnl-card mt-4" style="padding:1rem 1.25rem;">
  <div class="d-flex align-items-center gap-2" style="font-size:.83rem;color:var(--text-muted);">
    <i class="bi bi-info-circle" style="color:var(--accent);"></i>
    Os slides são exibidos na homepage ordenados pelo campo <strong>Ordem</strong> (menor = primeiro). Apenas os slides <strong>ativos</strong> são visíveis no site.
  </div>
</div>
