<?php
// ============================================================
// loja/index.php — listagem de produtos com filtros e paginação
// variáveis vindas do LojaController::index():
//   $produtos, $total, $totalPages, $page, $categorias
//   $q, $catId, $sort, $precoMin, $precoMax, $promo, $destaque
//   $wishlistIds
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-fluid py-4 px-3 px-lg-4">
  <div class="row g-4">

    <!-- sidebar de filtros — fica sticky enquanto faz scroll -->
    <div class="col-12 col-lg-2">
      <div class="hx-card p-3 sticky-top" style="top:calc(var(--nav-h) + 1rem);">
        <h5 style="font-family:'Rajdhani',sans-serif;font-size:1rem;letter-spacing:.06em;text-transform:uppercase;color:var(--text-muted);margin-bottom:1rem;">Filtros</h5>

        <!-- o form submete GET para /loja — todos os filtros ficam no URL para poder partilhar -->
        <form id="filter-form" method="GET" action="<?= BASE_URL ?>/loja">
          <?php if ($q): ?><input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>"><?php endif; ?>

          <!-- Categorias -->
          <div class="mb-3">
            <p class="hx-label">Categoria</p>
            <a href="<?= BASE_URL ?>/loja<?= $q ? '?q='.urlencode($q) : '' ?>"
               class="hx-dropdown-item <?= !$catId ? 'text-accent fw-bold' : '' ?>">
              <i class="bi bi-grid-3x3-gap"></i> Todos
            </a>
            <?php foreach ($categorias as $cat):
              $isActive = $catId === (int)$cat['id']; ?>
            <a href="<?= BASE_URL ?>/loja/categoria/<?= $cat['slug'] ?><?= $q ? '?q='.urlencode($q) : '' ?>"
               class="hx-dropdown-item <?= $isActive ? 'text-accent fw-bold' : '' ?>">
              <?= htmlspecialchars($cat['titulo']) ?>
              <span class="ms-auto text-muted" style="font-size:.75rem;"><?= $cat['total'] ?></span>
            </a>
            <?php if ($isActive && !empty($subcategorias)): ?>
            <div style="padding-left:.75rem;margin-bottom:.25rem;">
              <?php foreach ($subcategorias as $sub):
                $subActive = ($subcatId ?? 0) === (int)$sub['id']; ?>
              <a href="<?= BASE_URL ?>/loja/categoria/<?= $cat['slug'] ?>/<?= $sub['slug'] ?>"
                 class="hx-dropdown-item py-1 <?= $subActive ? 'text-accent fw-bold' : '' ?>"
                 style="font-size:.83rem;">
                <i class="bi bi-chevron-right" style="font-size:.65rem;opacity:.5;"></i>
                <?= htmlspecialchars($sub['titulo']) ?>
                <span class="ms-auto text-muted" style="font-size:.72rem;"><?= $sub['total'] ?></span>
              </a>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php endforeach; ?>
          </div>

          <div class="hx-divider my-3"></div>

          <!-- Filtro de preço mínimo/máximo -->
          <div class="mb-3">
            <p class="hx-label">Preço (€)</p>
            <div class="d-flex gap-2 align-items-center">
              <input type="number" name="pmin" class="hx-input" placeholder="Mín"
                     value="<?= $precoMin ?: '' ?>" min="0" style="height:34px;font-size:.82rem;">
              <span class="text-muted">—</span>
              <input type="number" name="pmax" class="hx-input" placeholder="Máx"
                     value="<?= $precoMax < 9999 ? $precoMax : '' ?>" min="0" style="height:34px;font-size:.82rem;">
            </div>
          </div>

          <div class="hx-divider my-3"></div>

          <!-- Checkboxes de promoção e destaque -->
          <div class="d-flex flex-column gap-2 mb-3">
            <label class="d-flex align-items-center gap-2 cursor-pointer" style="font-size:.88rem;">
              <input type="checkbox" name="promo" value="1" <?= $promo ? 'checked' : '' ?>> Em promoção
            </label>
            <label class="d-flex align-items-center gap-2 cursor-pointer" style="font-size:.88rem;">
              <input type="checkbox" name="destaque" value="1" <?= $destaque ? 'checked' : '' ?>> Em destaque
            </label>
          </div>

          <!-- Filtro por marca -->
          <?php if (!empty($marcasDB)): ?>
          <div class="hx-divider my-3"></div>
          <div class="mb-3">
            <p class="hx-label">Marca</p>
            <div style="max-height:160px;overflow-y:auto;" class="d-flex flex-column gap-1">
              <?php foreach ($marcasDB as $m): ?>
              <label class="d-flex align-items-center gap-2 cursor-pointer" style="font-size:.85rem;">
                <input type="checkbox" name="marca[]" value="<?= htmlspecialchars($m) ?>"
                       <?= in_array($m, $marcasFiltro) ? 'checked' : '' ?>>
                <?= htmlspecialchars($m) ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endif; ?>

          <div class="hx-divider my-3"></div>

          <!-- Filtro por disponibilidade -->
          <div class="mb-3">
            <p class="hx-label">Disponibilidade</p>
            <?php $dispOpcoes = [
              'em_stock'      => 'Em stock',
              '3_5_dias'      => '3-5 dias úteis',
              'por_encomenda' => 'Por encomenda',
              'em_transito'   => 'Em trânsito',
              'esgotado'      => 'Esgotado',
            ]; ?>
            <div class="d-flex flex-column gap-1">
              <?php foreach ($dispOpcoes as $val => $label): ?>
              <label class="d-flex align-items-center gap-2 cursor-pointer" style="font-size:.85rem;">
                <input type="checkbox" name="disp[]" value="<?= $val ?>"
                       <?= in_array($val, $dispFiltro) ? 'checked' : '' ?>>
                <?= $label ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="hx-divider my-3"></div>

          <!-- Ordenação — as chaves aqui têm de bater com o $orderMap do LojaController -->
          <div class="mb-3">
            <p class="hx-label">Ordenar por</p>
            <select name="sort" class="hx-input" style="height:36px;font-size:.85rem;">
              <option value="novidade"      <?= $sort==='novidade'      ?'selected':''?>>Mais recentes</option>
              <option value="mais_vendidos" <?= $sort==='mais_vendidos' ?'selected':''?>>Mais vendidos</option>
              <option value="preco_asc"     <?= $sort==='preco_asc'     ?'selected':''?>>Preço: menor</option>
              <option value="preco_desc"    <?= $sort==='preco_desc'    ?'selected':''?>>Preço: maior</option>
              <option value="avaliacao"     <?= $sort==='avaliacao'     ?'selected':''?>>Melhor avaliação</option>
              <option value="nome"          <?= $sort==='nome'          ?'selected':''?>>Nome A-Z</option>
            </select>
          </div>

          <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center">
            <i class="bi bi-funnel"></i> Aplicar
          </button>
          <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-ghost w-100 justify-content-center mt-2">
            <i class="bi bi-x"></i> Limpar
          </a>
        </form>
      </div>
    </div>

    <!-- grelha de produtos -->
    <div class="col-12 col-lg-10">

      <!-- barra de topo com título, contagem e botão de filtros mobile -->
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
          <h1 class="section-title" style="font-size:1.3rem;"><?= htmlspecialchars($pageTitle) ?></h1>
          <p class="text-muted" style="font-size:.82rem;margin-top:.2rem;"><?= $total ?> produto<?= $total !== 1 ? 's' : '' ?></p>
        </div>

        <!-- em mobile o sidebar fica escondido e este botão abre/fecha -->
        <button class="btn-hex btn-hex-ghost d-lg-none" onclick="document.getElementById('mobile-filters').classList.toggle('d-none')">
          <i class="bi bi-funnel"></i> Filtros
        </button>
      </div>

      <!-- pesquisa em mobile (no desktop está na navbar) -->
      <form method="GET" action="<?= BASE_URL ?>/loja" class="d-flex d-lg-none mb-3 gap-2">
        <input type="search" name="q" class="hx-input" placeholder="Pesquisar..."
               value="<?= htmlspecialchars($q) ?>" style="height:38px;">
        <button type="submit" class="btn-hex btn-hex-primary" style="height:38px;padding:0 1rem;"><i class="bi bi-search"></i></button>
      </form>

      <?php if (empty($produtos)): ?>
        <!-- estado vazio — nenhum produto corresponde aos filtros -->
        <div class="hx-card d-flex flex-column align-items-center justify-content-center text-center p-5" style="min-height:300px;">
          <i class="bi bi-search" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Nenhum produto encontrado</h4>
          <p class="text-muted">Tenta outros filtros ou termos de pesquisa.</p>
          <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-outline mt-2">Ver todos os produtos</a>
        </div>
      <?php else: ?>
        <div class="row g-3" id="products-grid">
          <?php foreach ($produtos as $p): ?>
            <?php include BASE_PATH . '/views/home/_product_card.php'; ?>
          <?php endforeach; ?>
        </div>

        <!-- paginação — só aparece se houver mais de uma página -->
        <?php if ($totalPages > 1): ?>
        <div class="d-flex justify-content-center mt-4">
          <div class="hx-pagination">
            <?php
            // reconstrói o URL com todos os filtros activos para não os perder ao paginar
            $catSlug  = $catSlug  ?? null;
            $subcatSlug = $subcatSlug ?? null;
            if ($subcatSlug)       $baseHref = BASE_URL . '/loja/categoria/' . $catSlug . '/' . $subcatSlug;
            elseif ($catSlug)      $baseHref = BASE_URL . '/loja/categoria/' . $catSlug;
            else                   $baseHref = BASE_URL . '/loja';
            $baseUrl  = $baseHref . '?' . http_build_query(array_filter([
              'q'       => $q,
              'pmin'    => $precoMin ?: null,
              'pmax'    => $precoMax < 9999 ? $precoMax : null,
              'sort'    => $sort !== 'novidade' ? $sort : null,
              'promo'   => $promo ? 1 : null,
              'destaque'=> $destaque ? 1 : null,
            ]));
            ?>
            <a href="<?= $baseUrl ?>&p=<?= max(1,$page-1) ?>"
               class="hx-page-btn <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
            <!-- mostra no máximo 5 botões (2 antes + actual + 2 depois) -->
            <?php for ($i = max(1,$page-2); $i <= min($totalPages,$page+2); $i++): ?>
              <a href="<?= $baseUrl ?>&p=<?= $i ?>"
                 class="hx-page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <a href="<?= $baseUrl ?>&p=<?= min($totalPages,$page+1) ?>"
               class="hx-page-btn <?= $page>=$totalPages?'disabled':'' ?>"><i class="bi bi-chevron-right"></i></a>
          </div>
        </div>
        <?php endif; ?>
      <?php endif; ?>

    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
