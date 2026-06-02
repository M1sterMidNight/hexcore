<?php
$formAction = BASE_URL . '/loja';
if (!empty($catSlug)) {
    $formAction = BASE_URL . '/loja/categoria/' . $catSlug;
    if (!empty($subcatSlug)) $formAction .= '/' . $subcatSlug;
}
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-fluid py-4 px-3 px-lg-4">
  <div class="row g-4">

    <!-- sidebar -->
    <div class="col-12 col-lg-3" id="mobile-filters">
      <div class="hx-card p-3 sticky-top" style="top:calc(var(--nav-h) + 1rem);max-height:calc(100vh - var(--nav-h) - 2rem);overflow-y:auto;">

        <!-- Form de filtros (categorias integradas como filtro) -->
        <form id="filter-form" method="GET" action="<?= BASE_URL ?>/loja">
          <?php if ($q): ?><input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>"><?php endif; ?>

          <?php filterSection('fs-cat', 'Categoria', $catId ? 1 : 0, true); ?>
            <div style="display:flex;flex-direction:column;gap:.25rem;">
              <label class="hx-check-label" style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                <input type="radio" name="_cat" value="" class="hx-cat-radio" <?= !$catId ? 'checked' : '' ?>>
                <span style="font-size:.84rem;">Todas as categorias</span>
              </label>
              <?php foreach ($categorias as $cat):
                $isActive = $catId === (int)$cat['id'];
                $catSubs  = $subcategorias[(int)$cat['id']] ?? [];
              ?>
              <div>
                <div style="display:flex;align-items:center;">
                  <label class="hx-check-label" style="display:flex;align-items:center;gap:.5rem;flex:1;cursor:pointer;margin-bottom:0;">
                    <input type="radio" name="_cat" value="cat:<?= $cat['slug'] ?>"
                           class="hx-cat-radio" data-cat-id="<?= $cat['id'] ?>"
                           <?= ($isActive && !($subcatId??0)) ? 'checked' : '' ?>>
                    <span style="font-size:.84rem;flex:1;"><?= htmlspecialchars($cat['titulo']) ?></span>
                    <span style="font-size:.72rem;color:var(--text-muted);"><?= $cat['total'] ?></span>
                  </label>
                  <?php if (!empty($catSubs)): ?>
                  <button type="button" onclick="hxCatExpand(<?= $cat['id'] ?>)"
                          style="background:none;border:none;padding:2px 5px;cursor:pointer;color:var(--text-muted);flex-shrink:0;">
                    <i class="bi bi-chevron-<?= $isActive ? 'up' : 'down' ?>" id="chev-<?= $cat['id'] ?>" style="font-size:.68rem;"></i>
                  </button>
                  <?php endif; ?>
                </div>
                <?php if (!empty($catSubs)): ?>
                <div id="cat-sub-<?= $cat['id'] ?>"
                     style="padding-left:.85rem;margin-top:.2rem;<?= $isActive ? 'display:flex;' : 'display:none;' ?>flex-direction:column;gap:.2rem;">
                  <?php foreach ($catSubs as $sub):
                    $subActive = ($subcatId ?? 0) === (int)$sub['id']; ?>
                  <label class="hx-check-label" style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                    <input type="radio" name="_cat" value="sub:<?= $cat['slug'] ?>:<?= $sub['slug'] ?>"
                           class="hx-cat-radio" <?= $subActive ? 'checked' : '' ?>>
                    <span style="font-size:.81rem;flex:1;color:var(--text-muted);">
                      <i class="bi bi-chevron-right" style="font-size:.58rem;opacity:.4;"></i>
                      <?= htmlspecialchars($sub['titulo']) ?>
                    </span>
                    <span style="font-size:.7rem;color:var(--text-muted);"><?= $sub['total'] ?></span>
                  </label>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>
          </div></div>

          <div class="hx-divider mb-3"></div>

          <!-- Ordenar -->
          <div class="mb-3">
            <p class="hx-label mb-1">Ordenar por</p>
            <select name="sort" class="hx-input" style="height:36px;font-size:.85rem;">
              <option value="novidade"      <?= $sort==='novidade'      ?'selected':''?>>Mais recentes</option>
              <option value="mais_vendidos" <?= $sort==='mais_vendidos' ?'selected':''?>>Mais vendidos</option>
              <option value="preco_asc"     <?= $sort==='preco_asc'     ?'selected':''?>>Preço: menor</option>
              <option value="preco_desc"    <?= $sort==='preco_desc'    ?'selected':''?>>Preço: maior</option>
              <option value="avaliacao"     <?= $sort==='avaliacao'     ?'selected':''?>>Melhor avaliação</option>
              <option value="nome"          <?= $sort==='nome'          ?'selected':''?>>Nome A-Z</option>
            </select>
          </div>

          <div class="hx-divider mb-3"></div>

          <!-- Accordion de filtros -->
          <?php
            $dispOpcoes = [
              'em_stock'      => 'Em stock',
              '3_5_dias'      => '3-5 dias úteis',
              'por_encomenda' => 'Por encomenda',
              'em_transito'   => 'Em trânsito',
              'esgotado'      => 'Esgotado',
            ];
            function filterSection(string $id, string $label, int $count, bool $open): void { ?>
          <div class="mb-1">
            <button type="button" class="hx-filter-toggle d-flex align-items-center justify-content-between w-100"
                    data-target="<?= $id ?>">
              <span class="hx-label mb-0" style="color:var(--text-base);"><?= $label ?>
                <?php if ($count): ?>
                <span style="background:var(--accent);color:#000;border-radius:10px;font-size:.68rem;padding:1px 6px;margin-left:4px;font-family:sans-serif;"><?= $count ?></span>
                <?php endif; ?>
              </span>
              <i class="bi bi-chevron-<?= $open ? 'up' : 'down' ?>" id="icon-<?= $id ?>" style="font-size:.72rem;color:var(--text-muted);transition:transform .2s;"></i>
            </button>
            <div id="<?= $id ?>" class="hx-filter-panel" style="<?= $open ? '' : 'display:none;' ?>padding:.4rem 0 .6rem;">
          <?php } ?>

          <?php filterSection('fs-marca', 'Marca', count($marcasFiltro), !empty($marcasFiltro)); ?>
            <?php if (!empty($marcasDB)): ?>
            <div style="max-height:170px;overflow-y:auto;" class="d-flex flex-column gap-1">
              <?php foreach ($marcasDB as $m): ?>
              <label class="hx-check-label d-flex align-items-center gap-2">
                <input type="checkbox" name="marca[]" value="<?= $m['id'] ?>"
                       <?= in_array((string)$m['id'], $marcasFiltro) ? 'checked' : '' ?>>
                <span style="font-size:.84rem;"><?= htmlspecialchars($m['nome']) ?></span>
              </label>
              <?php endforeach; ?>
            </div>
            <?php else: ?>
            <span style="font-size:.82rem;color:var(--text-dim);">Sem marcas disponíveis</span>
            <?php endif; ?>
            </div></div>

          <?php filterSection('fs-disp', 'Disponibilidade', count($dispFiltro), !empty($dispFiltro)); ?>
            <div class="d-flex flex-column gap-1">
              <?php foreach ($dispOpcoes as $val => $label): ?>
              <label class="hx-check-label d-flex align-items-center gap-2">
                <input type="checkbox" name="disp[]" value="<?= $val ?>"
                       <?= in_array($val, $dispFiltro) ? 'checked' : '' ?>>
                <span style="font-size:.84rem;"><?= $label ?></span>
              </label>
              <?php endforeach; ?>
            </div>
            </div></div>

          <?php $precoOpen = $precoMin > 0 || $precoMax !== null;
                filterSection('fs-preco', 'Preço (€)', 0, $precoOpen); ?>
            <div class="d-flex gap-2 align-items-center">
              <input type="number" name="pmin" class="hx-input" placeholder="Mín"
                     value="<?= $precoMin ?: '' ?>" min="0" style="height:34px;font-size:.82rem;">
              <span class="text-muted">—</span>
              <input type="number" name="pmax" class="hx-input" placeholder="Máx"
                     value="<?= $precoMax !== null ? $precoMax : '' ?>" min="0" style="height:34px;font-size:.82rem;">
            </div>
            </div></div>

          <?php $outrosOpen = $promo || $destaque;
                filterSection('fs-outros', 'Outros', ($promo ? 1 : 0) + ($destaque ? 1 : 0), $outrosOpen); ?>
            <div class="d-flex flex-column gap-2">
              <label class="hx-check-label d-flex align-items-center gap-2">
                <input type="checkbox" name="promo" value="1" <?= $promo ? 'checked' : '' ?>>
                <span style="font-size:.84rem;">Em promoção</span>
              </label>
              <label class="hx-check-label d-flex align-items-center gap-2">
                <input type="checkbox" name="destaque" value="1" <?= $destaque ? 'checked' : '' ?>>
                <span style="font-size:.84rem;">Em destaque</span>
              </label>
            </div>
            </div></div>

          <!-- Botões -->
          <div class="mt-3 d-flex flex-column gap-2">
            <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center">
              <i class="bi bi-funnel"></i> Aplicar filtros
            </button>
            <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-ghost w-100 justify-content-center">
              <i class="bi bi-x"></i> Limpar tudo
            </a>
          </div>
        </form>
      </div>
    </div>

    <!-- grelha de produtos -->
    <div class="col-12 col-lg-9">

      <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
          <h1 class="section-title" style="font-size:1.3rem;"><?= htmlspecialchars($pageTitle) ?></h1>
          <p class="text-muted" style="font-size:.82rem;margin-top:.2rem;"><?= $total ?> produto<?= $total !== 1 ? 's' : '' ?></p>
        </div>
        <button class="btn-hex btn-hex-ghost d-lg-none" onclick="document.getElementById('mobile-filters').classList.toggle('d-none')">
          <i class="bi bi-funnel"></i> Filtros
        </button>
      </div>

      <form method="GET" action="<?= BASE_URL ?>/loja" class="d-flex d-lg-none mb-3 gap-2">
        <input type="search" name="q" class="hx-input" placeholder="Pesquisar..."
               value="<?= htmlspecialchars($q) ?>" style="height:38px;">
        <button type="submit" class="btn-hex btn-hex-primary" style="height:38px;padding:0 1rem;"><i class="bi bi-search"></i></button>
      </form>

      <?php if (empty($produtos)): ?>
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

        <?php if ($totalPages > 1): ?>
        <div class="d-flex justify-content-center mt-4">
          <div class="hx-pagination">
            <?php
            $catSlug    = $catSlug    ?? null;
            $subcatSlug = $subcatSlug ?? null;
            if ($subcatSlug)  $baseHref = BASE_URL . '/loja/categoria/' . $catSlug . '/' . $subcatSlug;
            elseif ($catSlug) $baseHref = BASE_URL . '/loja/categoria/' . $catSlug;
            else              $baseHref = BASE_URL . '/loja';
            $baseUrl = $baseHref . '?' . http_build_query(array_filter([
              'q'        => $q,
              'pmin'     => $precoMin ?: null,
              'pmax'     => $precoMax,
              'sort'     => $sort !== 'novidade' ? $sort : null,
              'promo'    => $promo ? 1 : null,
              'destaque' => $destaque ? 1 : null,
            ]));
            ?>
            <a href="<?= $baseUrl ?>&p=<?= max(1,$page-1) ?>"
               class="hx-page-btn <?= $page<=1?'disabled':'' ?>"><i class="bi bi-chevron-left"></i></a>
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

<script>
// Categoria filter — accordion + atualiza action do form no submit
(function () {
  const form = document.getElementById('filter-form');
  if (!form) return;
  const BASE = window.BASE_URL || '';

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const sel = form.querySelector('.hx-cat-radio:checked');
    const val = sel ? sel.value : '';
    if (!val) {
      form.action = BASE + '/loja';
    } else if (val.startsWith('cat:')) {
      form.action = BASE + '/loja/categoria/' + val.slice(4);
    } else {
      const parts = val.slice(4).split(':');
      form.action = BASE + '/loja/categoria/' + parts[0] + '/' + parts[1];
    }
    // desativar os radios antes do submit para não poluir os GET params
    form.querySelectorAll('.hx-cat-radio').forEach(r => r.disabled = true);
    form.submit();
  });

  // ao selecionar a categoria, expande automaticamente as subcategorias
  form.querySelectorAll('.hx-cat-radio[data-cat-id]').forEach(r => {
    r.addEventListener('change', function () {
      hxCatExpand(this.dataset.catId, true);
    });
  });
})();

function hxCatExpand(id, forceOpen) {
  const panel = document.getElementById('cat-sub-' + id);
  const chev  = document.getElementById('chev-' + id);
  if (!panel) return;
  const open = forceOpen !== undefined ? !forceOpen : panel.style.display !== 'none';
  panel.style.display = open ? 'none' : '';
  if (chev) chev.className = 'bi bi-chevron-' + (open ? 'down' : 'up');
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
