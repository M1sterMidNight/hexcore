<?php
// ============================================================
// blog/index.php — listagem de artigos do blog com sidebar
// variáveis vindas do BlogController::index():
//   $posts, $totalPaginas, $paginaAtual, $categorias, $recentes
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">

    <!-- lista de artigos -->
    <div class="col-12 col-lg-8">
      <h1 class="section-title mb-4">Blog</h1>
      <?php if (empty($posts)): ?>
        <div class="hx-card p-5 text-center">
          <i class="bi bi-newspaper" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Sem artigos disponíveis</h4>
        </div>
      <?php else: ?>
        <div class="d-flex flex-column gap-4">
          <?php foreach ($posts as $p): ?>
          <div class="hx-card overflow-hidden d-flex flex-column flex-md-row">
            <?php if ($p['imagem_destaque']): ?>
            <a href="<?= BASE_URL ?>/blog/<?= htmlspecialchars($p['slug']) ?>" class="blog-card-thumb" style="flex-shrink:0;">
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($p['imagem_destaque']) ?>"
                   alt="<?= htmlspecialchars($p['titulo']) ?>"
                   style="width:100%;height:100%;object-fit:cover;display:block;">
            </a>
            <?php endif; ?>
            <div class="p-4 flex-grow-1">
              <div class="d-flex align-items-center gap-2 mb-2">
                <?php if ($p['cat_nome']): ?>
                <span class="hx-badge hx-badge-accent" style="font-size:.7rem;"><?= htmlspecialchars($p['cat_nome']) ?></span>
                <?php endif; ?>
                <span class="text-muted" style="font-size:.75rem;"><i class="bi bi-calendar3"></i> <?= date('d/m/Y', strtotime($p['published_at'])) ?></span>
                <?php if ($p['autor_nome']): ?>
                <span class="text-muted" style="font-size:.75rem;"><i class="bi bi-person"></i> <?= htmlspecialchars($p['autor_nome']) ?></span>
                <?php endif; ?>
              </div>
              <a href="<?= BASE_URL ?>/blog/<?= htmlspecialchars($p['slug']) ?>">
                <h4 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:.5rem;"><?= htmlspecialchars($p['titulo']) ?></h4>
              </a>
              <?php if ($p['resumo']): ?>
              <p class="text-muted mb-3" style="font-size:.9rem;"><?= htmlspecialchars($p['resumo']) ?></p>
              <?php endif; ?>
              <a href="<?= BASE_URL ?>/blog/<?= htmlspecialchars($p['slug']) ?>" class="btn-hex btn-hex-ghost" style="padding:.3rem .8rem;font-size:.85rem;">Ler mais <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- paginação simples — mostra todos os números -->
        <?php if ($totalPaginas > 1): ?>
        <nav class="mt-4">
          <ul class="hx-pagination">
            <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
            <li class="<?= $i === $paginaAtual ? 'active' : '' ?>">
              <a href="?<?= http_build_query(array_merge($_GET, ['p' => $i])) ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
          </ul>
        </nav>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <!-- sidebar: categorias + artigos recentes -->
    <div class="col-12 col-lg-4">
      <div class="hx-card p-4 mb-4">
        <h5 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Categorias</h5>
        <ul style="list-style:none;padding:0;margin:0;">
          <!-- "Todos" sem filtro de categoria -->
          <li class="mb-1">
            <a href="<?= BASE_URL ?>/blog" style="display:flex;justify-content:space-between;padding:.4rem .6rem;border-radius:6px;<?= !isset($_GET['cat']) ? 'background:var(--surface2);' : '' ?>">
              <span>Todos</span>
              <span class="hx-badge hx-badge-muted"><?= array_sum(array_column($categorias, 'total')) ?></span>
            </a>
          </li>
          <?php foreach ($categorias as $cat): ?>
          <li class="mb-1">
            <a href="<?= BASE_URL ?>/blog/categoria/<?= htmlspecialchars($cat['slug']) ?>" style="display:flex;justify-content:space-between;padding:.4rem .6rem;border-radius:6px;<?= (isset($_GET['cat']) && $_GET['cat'] == $cat['id']) ? 'background:var(--surface2);' : '' ?>">
              <span><?= htmlspecialchars($cat['nome']) ?></span>
              <span class="hx-badge hx-badge-muted"><?= $cat['total'] ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- artigos mais recentes — mini-lista com thumbnail -->
      <?php if (!empty($recentes)): ?>
      <div class="hx-card p-4">
        <h5 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Artigos recentes</h5>
        <?php foreach ($recentes as $r): ?>
        <div class="d-flex gap-3 mb-3">
          <?php if ($r['imagem']): ?>
          <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($r['imagem']) ?>"
               alt="" style="width:56px;height:56px;object-fit:cover;border-radius:6px;flex-shrink:0;">
          <?php else: ?>
          <div style="width:56px;height:56px;background:var(--surface2);border-radius:6px;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
            <i class="bi bi-image" style="color:var(--text-dim);"></i>
          </div>
          <?php endif; ?>
          <div>
            <a href="<?= BASE_URL ?>/blog/<?= htmlspecialchars($r['slug']) ?>" style="font-weight:600;font-size:.85rem;line-height:1.3;"><?= htmlspecialchars($r['titulo']) ?></a>
            <p class="text-muted mb-0" style="font-size:.75rem;"><?= date('d/m/Y', strtotime($r['published_at'])) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
.blog-card-thumb { display:block; width:100%; aspect-ratio:16/9; overflow:hidden; }
@media (min-width:768px) {
  .blog-card-thumb { width:240px; aspect-ratio:unset; height:180px; }
}
</style>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
