<?php
// ============================================================
// painel/social/index.php — gestão de posts para redes sociais
// variáveis vindas de PainelController::socialPosts():
//   $posts, $total, $totalPaginas, $p, $plataforma
// plataformas suportadas: instagram, tiktok, x, facebook
// estados: rascunho → programado → publicado
// ============================================================

$pageTitle = 'Social Media';
?>
<?php if (isset($_GET['saved'])): ?>
<div class="hx-alert hx-alert-success mb-3">
  <i class="bi bi-check-circle-fill"></i> Post guardado com sucesso.
</div>
<?php endif; ?>
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
  <h1 class="pnl-page-title">Redes Sociais</h1>
  <div class="d-flex gap-2">
    <form method="POST" action="<?= BASE_URL ?>/painel/social/sincronizar-todos">
      <?= csrfInput() ?>
      <button type="submit" class="btn-hex btn-hex-ghost" title="Sincronizar todos os posts programados cuja data já passou">
        <i class="bi bi-arrow-repeat"></i> Sincronizar
      </button>
    </form>
    <a href="<?= BASE_URL ?>/painel/social/criar" class="btn-hex btn-hex-primary">
      <i class="bi bi-plus-lg"></i> Novo post
    </a>
  </div>
</div>

<!-- filtro por plataforma -->
<div class="pnl-card mb-4">
  <div class="pnl-card-head">
    <h2 class="pnl-card-title">Posts</h2>
    <div class="d-flex gap-2 flex-wrap">
      <?php
      $plataformas = [
          ''          => ['Todos',     'bi-grid'],
          'instagram' => ['Instagram', 'bi-instagram'],
          'tiktok'    => ['TikTok',    'bi-tiktok'],
          'x'         => ['X',         'bi-twitter-x'],
          'facebook'  => ['Facebook',  'bi-facebook'],
      ];
      foreach ($plataformas as $val => [$label, $icon]):
      ?>
        <a href="?plataforma=<?= $val ?>"
           class="btn-hex <?= $plataforma === $val ? 'btn-hex-primary' : 'btn-hex-ghost' ?>"
           style="padding:.25rem .6rem;font-size:.8rem;">
          <i class="bi <?= $icon ?>"></i> <?= $label ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (empty($posts)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-camera" style="font-size:2.5rem;display:block;margin-bottom:.5rem;"></i>
      Nenhum post encontrado.
    </div>
  <?php else: ?>
  <div class="table-responsive">
    <table class="table table-hover mb-0" style="font-size:.88rem;">
      <thead>
        <tr class="text-muted" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;">
          <th class="px-3 py-2">#</th>
          <th class="px-3 py-2">Plataforma</th>
          <th class="px-3 py-2">Título</th>
          <th class="px-3 py-2">Estado</th>
          <th class="px-3 py-2">Publicação</th>
          <th class="px-3 py-2">Criado por</th>
          <th class="px-3 py-2">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($posts as $r): ?>
        <?php
        // ícone e cor conforme a plataforma
        $pInfo = [
            'instagram' => ['bi-instagram',  '#E1306C'],
            'tiktok'    => ['bi-tiktok',      'var(--text)'],
            'x'         => ['bi-twitter-x',   'var(--text)'],
            'facebook'  => ['bi-facebook',    '#1877F2'],
        ][$r['plataforma']] ?? ['bi-share', 'var(--muted)'];

        // badge do estado
        $sc = match($r['status']) {
            'publicado'  => 'hx-badge-success',
            'programado' => 'hx-badge-warning',
            'erro'       => 'hx-badge-danger',
            default      => 'hx-badge-muted',
        };
        ?>
        <tr>
          <td class="px-3 py-2 text-muted"><?= $r['id'] ?></td>
          <td class="px-3 py-2">
            <i class="bi <?= $pInfo[0] ?>" style="font-size:1.1rem;color:<?= $pInfo[1] ?>;"></i>
            <span class="ms-1"><?= ucfirst($r['plataforma']) ?></span>
            <?php if (!empty($r['tipo_conteudo']) && $r['tipo_conteudo'] !== 'post'): ?>
            <span class="hx-badge hx-badge-muted ms-1" style="font-size:.7rem;"><?= htmlspecialchars($r['tipo_conteudo']) ?></span>
            <?php endif; ?>
          </td>
          <td class="px-3 py-2">
            <strong><?= htmlspecialchars($r['titulo']) ?></strong>
            <?php if ($r['imagem']): ?>
              <i class="bi bi-image text-muted ms-1" title="Tem imagem"></i>
            <?php endif; ?>
          </td>
          <td class="px-3 py-2">
            <span class="hx-badge <?= $sc ?>"><?= ucfirst($r['status']) ?></span>
          </td>
          <td class="px-3 py-2">
            <?= $r['data_publicacao'] ? date('d/m/Y H:i', strtotime($r['data_publicacao'])) : '—' ?>
          </td>
          <td class="px-3 py-2 text-muted">
            <?= htmlspecialchars($r['criado_por'] ?? '—') ?>
          </td>
          <td class="px-3 py-2">
            <div class="d-flex gap-1">
              <a href="<?= BASE_URL ?>/painel/social/<?= $r['id'] ?>/editar"
                 class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;" title="Editar">
                <i class="bi bi-pencil"></i>
              </a>
              <?php if (!empty($r['buffer_post_id']) && in_array($r['status'], ['programado', 'erro'])): ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/social/<?= $r['id'] ?>/sincronizar">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .5rem;font-size:.8rem;" title="Sincronizar estado com Buffer">
                  <i class="bi bi-arrow-repeat"></i>
                </button>
              </form>
              <?php endif; ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/social/<?= $r['id'] ?>/eliminar"
                    onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($r['titulo'])) ?>')">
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

  <!-- paginação -->
  <?php if ($totalPaginas > 1): ?>
  <div class="d-flex justify-content-center py-3">
    <div class="hx-pagination">
      <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['p' => $i])) ?>"
           class="hx-page-btn <?= $i === $p ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
