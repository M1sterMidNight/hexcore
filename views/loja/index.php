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
            <style>
            .hx-cat-row{display:flex;align-items:center;border-radius:6px;transition:background .15s,box-shadow .15s;position:relative;cursor:pointer;}
            .hx-cat-row:hover{background:var(--surface2);}
            .hx-cat-row.hx-cat-selected{background:rgba(0,212,255,.1);box-shadow:inset 2px 0 0 var(--accent);}
            .hx-cat-label{display:flex;align-items:center;gap:.45rem;flex:1;padding:.35rem .35rem .35rem .55rem;font-size:.84rem;color:var(--text-muted);transition:color .15s;user-select:none;}
            .hx-cat-label input[type=radio]{display:none;}
            .hx-cat-row.hx-cat-selected .hx-cat-label{color:var(--accent);font-weight:600;}
            .hx-cat-icon{font-size:.78rem;opacity:.5;flex-shrink:0;transition:opacity .15s,color .15s;}
            .hx-cat-row.hx-cat-selected .hx-cat-icon{opacity:1;color:var(--accent);}
            .hx-cat-badge{font-size:.65rem;padding:1px 5px;border-radius:8px;background:var(--surface2);border:1px solid var(--border);color:var(--text-dim);transition:all .15s;flex-shrink:0;}
            .hx-cat-row.hx-cat-selected .hx-cat-badge{background:rgba(0,212,255,.15);border-color:rgba(0,212,255,.35);color:var(--accent);}
            .hx-cat-chev{background:none;border:none;padding:0 .45rem;color:var(--text-dim);font-size:.62rem;flex-shrink:0;display:flex;align-items:center;align-self:stretch;transition:color .15s;cursor:pointer;}
            .hx-cat-chev:hover{color:var(--accent);}
            .hx-sub-panel{margin-left:1.1rem;padding:.15rem 0 .2rem .65rem;border-left:1px solid rgba(0,212,255,.2);display:flex;flex-direction:column;gap:.03rem;}
            .hx-sub-row{display:flex;align-items:center;border-radius:4px;transition:background .12s;cursor:pointer;}
            .hx-sub-row:hover{background:var(--surface2);}
            .hx-sub-row.hx-cat-selected{background:rgba(0,212,255,.08);}
            .hx-sub-label{display:flex;align-items:center;gap:.35rem;flex:1;padding:.23rem .35rem;font-size:.79rem;color:var(--text-dim);transition:color .12s;user-select:none;}
            .hx-sub-label input[type=radio]{display:none;}
            .hx-sub-row.hx-cat-selected .hx-sub-label{color:var(--accent);font-weight:600;}
            .hx-tree-branch{width:.4rem;height:1px;background:rgba(0,212,255,.25);flex-shrink:0;}
            .hx-sub-badge{font-size:.63rem;color:var(--text-dim);flex-shrink:0;transition:color .12s;}
            .hx-sub-row.hx-cat-selected .hx-sub-badge{color:rgba(0,212,255,.6);}
            </style>
            <div style="display:flex;flex-direction:column;gap:.12rem;">
              <div class="hx-cat-row <?= !$catId ? 'hx-cat-selected' : '' ?>">
                <label class="hx-cat-label" style="cursor:pointer;">
                  <input type="radio" name="_cat" value="" class="hx-cat-radio" <?= !$catId ? 'checked' : '' ?>>
                  <i class="bi bi-grid-3x3-gap hx-cat-icon"></i>
                  <span style="flex:1;">Todas as categorias</span>
                </label>
              </div>
              <?php foreach ($categorias as $cat):
                $isActive = $catId === (int)$cat['id'];
                $catSubs  = $subcategorias[(int)$cat['id']] ?? [];
                $catSel   = $isActive && !($subcatId ?? 0);
                $hasOpen  = $isActive && !empty($catSubs);
              ?>
              <div>
                <div class="hx-cat-row <?= $catSel ? 'hx-cat-selected' : '' ?>">
                  <label class="hx-cat-label" style="cursor:pointer;">
                    <input type="radio" name="_cat" value="cat:<?= $cat['slug'] ?>"
                           class="hx-cat-radio" data-cat-id="<?= $cat['id'] ?>"
                           <?= $catSel ? 'checked' : '' ?>>
                    <?php if (!empty($catSubs)): ?>
                    <i class="bi <?= $hasOpen ? 'bi-folder2-open' : 'bi-folder2' ?> hx-cat-icon" id="folder-<?= $cat['id'] ?>"></i>
                    <?php else: ?>
                    <i class="bi bi-tag hx-cat-icon"></i>
                    <?php endif; ?>
                    <span style="flex:1;"><?= htmlspecialchars($cat['titulo']) ?></span>
                    <span class="hx-cat-badge"><?= $cat['total'] ?></span>
                  </label>
                  <?php if (!empty($catSubs)): ?>
                  <button type="button" class="hx-cat-chev" id="chev-btn-<?= $cat['id'] ?>" onclick="hxCatExpand(<?= $cat['id'] ?>);event.stopPropagation();">
                    <i class="bi bi-chevron-<?= $isActive ? 'up' : 'down' ?>" id="chev-<?= $cat['id'] ?>"></i>
                  </button>
                  <?php endif; ?>
                </div>
                <?php if (!empty($catSubs)): ?>
                <div id="cat-sub-<?= $cat['id'] ?>" class="hx-sub-panel"
                     style="<?= $isActive ? '' : 'display:none;' ?>">
                  <?php foreach ($catSubs as $sub):
                    $subSel = ($subcatId ?? 0) === (int)$sub['id']; ?>
                  <div class="hx-sub-row <?= $subSel ? 'hx-cat-selected' : '' ?>">
                    <label class="hx-sub-label" style="cursor:pointer;">
                      <input type="radio" name="_cat" value="sub:<?= $cat['slug'] ?>:<?= $sub['slug'] ?>"
                             class="hx-cat-radio" <?= $subSel ? 'checked' : '' ?>>
                      <span class="hx-tree-branch"></span>
                      <span style="flex:1;"><?= htmlspecialchars($sub['titulo']) ?></span>
                      <span class="hx-sub-badge"><?= $sub['total'] ?></span>
                    </label>
                  </div>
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
(function () {
  const form = document.getElementById('filter-form');
  if (!form) return;
  const BASE = window.BASE_URL || '';

  // submit — define o action certo conforme a categoria/subcategoria selecionada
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
    form.querySelectorAll('.hx-cat-radio').forEach(r => r.disabled = true);
    form.submit();
  });

  // toggle ao clicar em qualquer parte da row da categoria (texto, ícone, badge)
  form.querySelectorAll('.hx-cat-row').forEach(row => {
    const radio = row.querySelector('.hx-cat-radio[data-cat-id]');
    if (!radio) return;
    let wasChecked = radio.checked;
    row.addEventListener('mousedown', () => { wasChecked = radio.checked; });
    row.addEventListener('click', e => {
      if (e.target.closest('.hx-cat-chev')) return;
      if (e.target.tagName === 'INPUT') return;
      if (wasChecked) {
        // fechar: desmarcar radio e voltar a "Todas as categorias"
        radio.checked = false;
        const allRadio = form.querySelector('.hx-cat-radio[value=""]');
        if (allRadio) allRadio.checked = true;
        hxCatExpand(radio.dataset.catId, false);
      } else {
        hxCatExpand(radio.dataset.catId, true);
      }
      syncSelected();
    });
  });

  // subcategorias — atualizar visual ao selecionar
  form.querySelectorAll('.hx-cat-radio:not([data-cat-id])').forEach(r => {
    r.addEventListener('change', syncSelected);
  });

  // sincroniza a classe hx-cat-selected com o radio checked
  function syncSelected() {
    form.querySelectorAll('.hx-cat-radio').forEach(r => {
      const row = r.closest('.hx-cat-row, .hx-sub-row');
      if (row) row.classList.toggle('hx-cat-selected', r.checked);
    });
  }
})();

// accordion exclusivo — fecha todos os outros ao abrir um
function hxCatExpand(id, forceOpen) {
  const target = document.getElementById('cat-sub-' + id);
  if (!target) return;
  const isOpen  = target.style.display !== 'none';
  const willOpen = forceOpen === true ? true : (forceOpen === false ? false : !isOpen);

  // fechar todos os painéis
  document.querySelectorAll('[id^="cat-sub-"]').forEach(panel => {
    panel.style.display = 'none';
    const pid = panel.id.replace('cat-sub-', '');
    const c = document.getElementById('chev-' + pid);
    if (c) c.className = 'bi bi-chevron-down';
    const f = document.getElementById('folder-' + pid);
    if (f) f.className = 'bi bi-folder2 hx-cat-icon';
  });

  if (willOpen) {
    target.style.display = '';
    const chev = document.getElementById('chev-' + id);
    if (chev) chev.className = 'bi bi-chevron-up';
    const folder = document.getElementById('folder-' + id);
    if (folder) folder.className = 'bi bi-folder2-open hx-cat-icon';
  }
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
