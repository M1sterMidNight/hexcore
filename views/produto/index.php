<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<?php if (!empty($isPreview)): ?>
<div style="background:rgba(255,152,0,.12);border-bottom:2px solid var(--warning);padding:.6rem 1.5rem;font-size:.85rem;color:var(--warning);display:flex;align-items:center;gap:.6rem;">
  <i class="bi bi-eye"></i> <strong>Preview</strong> — este produto está inativo e não é visível na loja.
  <a href="<?= $previewEditUrl ?>" style="margin-left:auto;color:var(--warning);font-weight:600;">Voltar a editar</a>
</div>
<?php endif; ?>

<div class="px-3 px-md-4 px-xl-5 py-4" style="max-width:1700px;margin:0 auto;">

  <!-- breadcrumb -->
  <nav style="font-size:.82rem;color:var(--text-muted);margin-bottom:1.5rem;">
    <a href="<?= BASE_URL ?>/" class="text-muted">Início</a> /
    <a href="<?= BASE_URL ?>/loja" class="text-muted">Loja</a> /
    <a href="<?= BASE_URL ?>/loja/categoria/<?= $produto['cat_slug'] ?>" class="text-muted"><?= htmlspecialchars($produto['cat_titulo']) ?></a> /
    <span><?= htmlspecialchars($produto['titulo']) ?></span>
  </nav>

  <div class="row g-4 g-xl-5">

    <!-- ── COLUNA ESQUERDA: galeria + âncoras + secções ───────────── -->
    <div class="col-12 col-lg-8">

      <!-- galeria -->
      <?php
      $galleryImgs = [];
      foreach (['imagem_principal','imagem2','imagem3','imagem4','imagem5'] as $_gk) {
          if (!empty($produto[$_gk])) $galleryImgs[] = BASE_URL . '/uploads/' . htmlspecialchars($produto[$_gk]);
      }
      ?>
      <div class="d-flex gap-2 mb-4" id="gallery-col" style="align-items:flex-start;">
        <?php if (count($galleryImgs) > 1): ?>
        <div class="hx-thumb-strip" id="thumb-strip">
          <?php if (count($galleryImgs) > 4): ?>
          <button class="hx-thumb-nav" id="thumb-up"><i class="bi bi-chevron-up"></i></button>
          <?php endif; ?>
          <div class="hx-thumb-list" id="thumb-list">
            <?php foreach ($galleryImgs as $_gi => $_gsrc): ?>
            <div class="thumb-btn <?= $_gi === 0 ? 'thumb-active' : '' ?>" data-idx="<?= $_gi ?>">
              <img src="<?= $_gsrc ?>" alt="">
            </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($galleryImgs) > 4): ?>
          <button class="hx-thumb-nav" id="thumb-down"><i class="bi bi-chevron-down"></i></button>
          <?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="hx-card overflow-hidden position-relative flex-grow-1" style="display:flex;align-items:center;justify-content:center;min-height:200px;">
          <?php if (!empty($galleryImgs)): ?>
          <img id="main-img" src="<?= $galleryImgs[0] ?>" alt="<?= htmlspecialchars($produto['titulo']) ?>"
               style="max-width:100%;max-height:520px;width:auto;height:auto;object-fit:contain;padding:.75rem;display:block;transition:opacity .2s;">
          <?php if (count($galleryImgs) > 1): ?>
          <button class="hx-gallery-arrow hx-gallery-prev" id="gallery-prev"><i class="bi bi-chevron-left"></i></button>
          <button class="hx-gallery-arrow hx-gallery-next" id="gallery-next"><i class="bi bi-chevron-right"></i></button>
          <?php endif; ?>
          <?php else: ?>
          <div class="d-flex align-items-center justify-content-center h-100">
            <div class="text-center" style="color:var(--text-dim);">
              <i class="bi bi-image" style="font-size:3.5rem;opacity:.25;display:block;margin-bottom:.75rem;"></i>
              <span style="font-size:.82rem;opacity:.5;">Sem imagem disponível</span>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- navegação âncora sticky -->
      <?php
      $anchors = [
          ['id'=>'sec-descricao',     'label'=>'Descrição',                                      'icon'=>'bi-file-text'],
          ['id'=>'sec-especificacoes','label'=>'Especificações',                                  'icon'=>'bi-list-check'],
          ['id'=>'sec-avaliacoes',    'label'=>'Avaliações'.($ratingCount?' ('.$ratingCount.')':''),'icon'=>'bi-star'],
          ['id'=>'sec-conformidades', 'label'=>'Conformidades',                                   'icon'=>'bi-patch-check'],
      ];
      ?>
      <nav id="anchor-nav" class="sticky-top mb-4"
           style="background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);top:var(--nav-h);z-index:90;overflow:hidden;white-space:nowrap;display:flex;gap:0;">
        <?php foreach ($anchors as $anc): ?>
        <a href="#<?= $anc['id'] ?>" class="anchor-link"
           style="display:inline-flex;align-items:center;gap:.4rem;padding:.75rem 1.2rem;font-family:'Rajdhani',sans-serif;font-size:.95rem;font-weight:600;color:var(--text-muted);text-decoration:none;border-bottom:2px solid transparent;transition:color .15s,border-color .15s;"
           data-target="<?= $anc['id'] ?>">
          <i class="bi <?= $anc['icon'] ?>"></i> <?= $anc['label'] ?>
        </a>
        <?php endforeach; ?>
      </nav>

      <!-- Descrição -->
      <section id="sec-descricao" class="hx-card p-4 p-xl-5 mb-4" style="scroll-margin-top:calc(var(--nav-h) + 56px);">
        <h3 style="font-family:'Rajdhani',sans-serif;font-size:1.2rem;margin-bottom:1.25rem;color:var(--text);">
          <i class="bi bi-file-text" style="color:var(--accent);margin-right:.4rem;"></i> Descrição
        </h3>
        <?php if ($produto['descricao']): ?>
          <div style="font-size:.92rem;line-height:1.9;color:var(--text-muted);">
            <?= $produto['descricao'] ?>
          </div>
        <?php else: ?>
          <div style="min-height:80px;display:flex;align-items:center;">
            <p class="text-muted mb-0">Sem descrição disponível.</p>
          </div>
        <?php endif; ?>
      </section>

      <!-- Especificações -->
      <section id="sec-especificacoes" class="hx-card p-4 p-xl-5 mb-4" style="scroll-margin-top:calc(var(--nav-h) + 56px);">
        <h3 style="font-family:'Rajdhani',sans-serif;font-size:1.2rem;margin-bottom:1.25rem;color:var(--text);">
          <i class="bi bi-list-check" style="color:var(--accent);margin-right:.4rem;"></i> Especificações
        </h3>
        <?php if (!empty($especGrupos)): ?>
          <?php foreach ($especGrupos as $grupo => $specs): ?>
          <div class="mb-4">
            <h6 style="font-family:'Rajdhani',sans-serif;font-size:.85rem;letter-spacing:.08em;text-transform:uppercase;color:var(--accent);margin-bottom:.6rem;padding-bottom:.4rem;border-bottom:1px solid var(--border);">
              <?= htmlspecialchars($grupo) ?>
            </h6>
            <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
              <?php foreach ($specs as $spec): ?>
              <tr style="border-bottom:1px solid var(--border);">
                <td style="padding:.5rem .75rem;color:var(--text-muted);width:40%;font-weight:500;"><?= htmlspecialchars($spec['chave']) ?></td>
                <td style="padding:.5rem .75rem;color:var(--text);"><?= htmlspecialchars($spec['valor']) ?></td>
              </tr>
              <?php endforeach; ?>
            </table>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div style="min-height:80px;display:flex;align-items:center;">
            <p class="text-muted mb-0" style="font-size:.88rem;">Sem especificações técnicas disponíveis para este produto.</p>
          </div>
        <?php endif; ?>
      </section>

      <!-- Avaliações -->
      <section id="sec-avaliacoes" class="hx-card p-4 p-xl-5 mb-4" style="scroll-margin-top:calc(var(--nav-h) + 56px);">
        <h3 style="font-family:'Rajdhani',sans-serif;font-size:1.2rem;margin-bottom:1.25rem;color:var(--text);">
          <i class="bi bi-star" style="color:var(--accent);margin-right:.4rem;"></i> Avaliações
        </h3>
        <div class="row g-4">
          <div class="col-12 col-md-3">
            <div class="hx-card p-3 text-center">
              <div style="font-family:'Rajdhani',sans-serif;font-size:3.5rem;font-weight:700;color:var(--accent);line-height:1;"><?= $ratingAvg ?: '—' ?></div>
              <div style="color:var(--warning);font-size:1.1rem;">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                  <i class="bi bi-star<?= $s <= $ratingAvg ? '-fill' : '' ?>"></i>
                <?php endfor; ?>
              </div>
              <p class="text-muted mt-1" style="font-size:.8rem;"><?= $ratingCount ?> avaliações</p>
              <?php for ($s = 5; $s >= 1; $s--): ?>
              <div class="d-flex align-items-center gap-2 mt-1">
                <span style="font-size:.75rem;color:var(--text-muted);width:8px;"><?= $s ?></span>
                <div style="flex:1;height:5px;background:var(--surface2);border-radius:99px;overflow:hidden;">
                  <div style="height:100%;background:var(--warning);width:<?= $ratingCount ? round($ratingDist[$s]/$ratingCount*100) : 0 ?>%;"></div>
                </div>
                <span style="font-size:.75rem;color:var(--text-muted);width:18px;"><?= $ratingDist[$s] ?></span>
              </div>
              <?php endfor; ?>
            </div>
          </div>
          <div class="col-12 col-md-9">
            <?php if (!empty($avaliacoes)): ?>
              <?php foreach ($avaliacoes as $av): ?>
              <div class="hx-card p-3 mb-3">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                  <?php if (!empty($av['user_img'])): ?>
                    <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($av['user_img']) ?>" alt="" style="width:34px;height:34px;border-radius:50%;object-fit:cover;flex-shrink:0;">
                  <?php else: ?>
                    <div style="width:34px;height:34px;border-radius:50%;background:var(--surface2);display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:var(--accent);flex-shrink:0;"><?= strtoupper(substr($av['user_nome'],0,1)) ?></div>
                  <?php endif; ?>
                  <span style="font-weight:600;font-size:.9rem;"><?= htmlspecialchars($av['user_nome']) ?></span>
                  <span class="hx-badge hx-badge-success" style="font-size:.7rem;padding:.15rem .5rem;"><i class="bi bi-bag-check-fill"></i> Compra verificada</span>
                  <div style="color:var(--warning);font-size:.85rem;">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                      <i class="bi bi-star<?= $s <= $av['rating'] ? '-fill' : '' ?>"></i>
                    <?php endfor; ?>
                  </div>
                  <span class="text-muted ms-auto" style="font-size:.75rem;"><?= date('d/m/Y', strtotime($av['created_at'])) ?></span>
                </div>
                <?php if (!empty($av['titulo'])): ?>
                  <p style="font-weight:600;font-size:.88rem;margin:0 0 .25rem;"><?= htmlspecialchars($av['titulo']) ?></p>
                <?php endif; ?>
                <?php if ($av['comentario']): ?>
                  <p style="font-size:.88rem;color:var(--text-muted);margin:0;"><?= htmlspecialchars($av['comentario']) ?></p>
                <?php endif; ?>
              </div>
              <?php endforeach; ?>
            <?php else: ?>
              <p class="text-muted" style="font-size:.88rem;">Ainda sem avaliações.</p>
            <?php endif; ?>
            <?php if (!isLoggedIn()): ?>
              <div class="hx-alert hx-alert-info mt-3">
                <i class="bi bi-info-circle-fill"></i> <a href="<?= BASE_URL ?>/login">Entra na tua conta</a> para avaliar este produto.
              </div>
            <?php elseif ($jaAvaliou): ?>
              <div class="hx-alert hx-alert-success mt-3">
                <i class="bi bi-check-circle-fill"></i> Já submeteste uma avaliação para este produto.
              </div>
            <?php elseif ($podeAvaliar): ?>
              <div class="hx-card p-3 mt-3">
                <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;">A tua avaliação</h6>
                <form id="aval-form">
                  <input type="hidden" name="produto_id" value="<?= $produto['id'] ?>">
                  <div class="mb-3">
                    <p class="hx-label">Classificação</p>
                    <div class="star-rating" id="star-rating">
                      <?php for ($s = 5; $s >= 1; $s--): ?>
                      <input type="radio" name="rating" value="<?= $s ?>" id="star<?= $s ?>" class="d-none">
                      <label for="star<?= $s ?>" class="star"><i class="bi bi-star-fill"></i></label>
                      <?php endfor; ?>
                    </div>
                  </div>
                  <div class="mb-3">
                    <input type="text" name="titulo" class="hx-input" placeholder="Título da avaliação (opcional)" maxlength="120" data-counter>
                  </div>
                  <div class="mb-3">
                    <textarea name="comentario" class="hx-input" placeholder="Partilha a tua opinião..." rows="3" maxlength="1000" data-counter></textarea>
                  </div>
                  <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-send"></i> Enviar avaliação</button>
                </form>
              </div>
            <?php else: ?>
              <div class="hx-alert hx-alert-info mt-3" style="opacity:.8;">
                <i class="bi bi-bag-x"></i> Só podes avaliar este produto depois de o comprares.
              </div>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- Conformidades -->
      <section id="sec-conformidades" class="hx-card p-4 p-xl-5 mb-4" style="scroll-margin-top:calc(var(--nav-h) + 56px);">
        <h3 style="font-family:'Rajdhani',sans-serif;font-size:1.2rem;margin-bottom:1.25rem;color:var(--text);">
          <i class="bi bi-patch-check" style="color:var(--accent);margin-right:.4rem;"></i> Conformidades
        </h3>
        <?php if (!empty($produto['conformidades'])): ?>
          <div style="font-size:.88rem;line-height:1.8;color:var(--text-muted);">
            <?= nl2br(htmlspecialchars($produto['conformidades'])) ?>
          </div>
        <?php else: ?>
          <div style="min-height:80px;display:flex;align-items:center;">
            <p class="text-muted mb-0" style="font-size:.88rem;">Sem informações de conformidade disponíveis para este produto.</p>
          </div>
        <?php endif; ?>
      </section>

    </div><!-- /col-lg-8 -->

    <!-- ── COLUNA DIREITA: painel de compra sticky ────────────────── -->
    <div class="col-12 col-lg-4" style="position:sticky;top:calc(var(--nav-h) + 1rem);align-self:flex-start;">
      <div>

        <!-- mini imagem + badges + título em flex row -->
        <div class="d-flex gap-3 align-items-start mb-1">
          <!-- mini imagem — pop-in da esquerda quando galeria sai do viewport -->
          <div id="mini-img-wrap" style="display:none;flex-shrink:0;">
            <?php if (!empty($galleryImgs[0])): ?><img src="<?= htmlspecialchars($galleryImgs[0]) ?>" alt=""
                 style="width:72px;height:72px;object-fit:contain;background:var(--surface2);border-radius:8px;border:1px solid var(--border);"><?php endif; ?>
          </div>
          <div style="flex:1;min-width:0;">
            <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
              <span class="hx-badge hx-badge-muted"><?= htmlspecialchars($produto['cat_titulo']) ?></span>
              <?php
                $temLogo     = !empty($produto['marca_logo']);
                $mostrarNome = !empty($produto['marca_nome']) && ($produto['marca_mostrar_nome'] ?? 1);
                $clicavel    = ($produto['marca_clicavel'] ?? 0) && !empty($produto['marca_website']);
                if ($temLogo || $mostrarNome):
                  if ($clicavel): ?>
              <a href="<?= htmlspecialchars($produto['marca_website']) ?>" target="_blank" rel="noopener"
                 style="display:inline-flex;align-items:center;gap:.5rem;background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:.35rem .7rem;text-decoration:none;">
              <?php else: ?>
              <span style="display:inline-flex;align-items:center;gap:.5rem;background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:.35rem .7rem;">
              <?php endif;
                if ($temLogo): ?>
                <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($produto['marca_logo']) ?>" alt="<?= htmlspecialchars($produto['marca_nome'] ?? '') ?>"
                     style="height:28px;width:auto;object-fit:contain;filter:brightness(0) invert(1);opacity:.85;">
              <?php endif;
                if ($mostrarNome): ?>
                <span style="font-size:.9rem;font-weight:600;color:var(--accent);line-height:1;"><?= htmlspecialchars($produto['marca_nome']) ?></span>
              <?php endif;
                echo $clicavel ? '</a>' : '</span>';
                endif; ?>
            </div>
            <h1 style="font-size:clamp(1.1rem,2vw,1.5rem);margin-bottom:.5rem;line-height:1.3;"><?= htmlspecialchars($produto['titulo']) ?></h1>
          </div>
        </div>

        <!-- rating -->
        <?php if ($ratingCount > 0): ?>
        <div class="d-flex align-items-center gap-2 mb-3">
          <div class="d-flex" style="color:var(--warning);">
            <?php for ($s = 1; $s <= 5; $s++): ?>
              <i class="bi bi-star<?= $s <= $ratingAvg ? '-fill' : ($s - 0.5 <= $ratingAvg ? '-half' : '') ?>"></i>
            <?php endfor; ?>
          </div>
          <a href="#sec-avaliacoes" style="font-size:.85rem;color:var(--text-muted);text-decoration:none;"><?= $ratingAvg ?>/5 · <?= $ratingCount ?> avaliações</a>
        </div>
        <?php endif; ?>

        <!-- mini-specs strip — suporta | e · como separadores -->
        <?php if (!empty($produto['especificacoes_mini'])): ?>
        <ul style="list-style:none;padding:0;margin:0 0 .75rem;">
          <?php foreach (array_map('trim', explode('|', str_replace('·', '|', $produto['especificacoes_mini']))) as $spec):
                if ($spec === '') continue; ?>
          <li style="padding:.18rem 0;font-size:.85rem;color:var(--text-muted);"><i class="bi bi-check2" style="color:var(--accent);margin-right:.4rem;"></i><?= htmlspecialchars($spec) ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <!-- etiqueta energética -->
        <?php if (!empty($produto['energia_classe'])): ?>
        <?php
          $energyCols = ['A'=>['#00a550','#fff'],'B'=>['#52b948','#fff'],'C'=>['#c8d400','#222'],
                         'D'=>['#ffed00','#222'],'E'=>['#fbae17','#222'],'F'=>['#f15a22','#fff'],'G'=>['#ed1c24','#fff']];
          [$bg, $fg] = $energyCols[$produto['energia_classe']] ?? ['#888','#fff'];
        ?>
        <div class="d-flex align-items-center gap-2 mb-3">
          <div style="display:inline-flex;align-items:center;gap:.4rem;padding:.3rem .7rem;background:<?= $bg ?>;color:<?= $fg ?>;border-radius:4px;font-weight:700;font-size:.9rem;">
            <i class="bi bi-lightning-fill"></i> Classe <?= htmlspecialchars($produto['energia_classe']) ?>
          </div>
          <?php if (!empty($produto['energia_kwh'])): ?>
          <span style="font-size:.8rem;color:var(--text-muted);"><?= $produto['energia_kwh'] ?> kWh/ano</span>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- stock — a mesma regra que o carrinho usa (Produto::estadoAtual) -->
        <div class="mb-2 d-flex align-items-center gap-2 flex-wrap">
          <?= stockBadgeHtml($estadoStock['estado']) ?>
          <?php if ($estadoStock['limite'] !== null && $estadoStock['max'] > 0): ?>
          <span class="text-muted" style="font-size:.8rem;">Máx. <?= $estadoStock['limite'] ?> por encomenda</span>
          <?php endif; ?>
        </div>

        <!-- preço -->
        <div class="d-flex align-items-baseline gap-2 mb-3">
          <span id="preco-principal" style="font-family:'Rajdhani',sans-serif;font-size:2.2rem;font-weight:700;color:var(--accent);" data-base="<?= $precoFinal ?>">
            <?= number_format((float)$precoFinal, 2, ',', '.') ?>€
          </span>
          <?php if ($hasPromo): ?>
            <span style="font-size:1rem;color:var(--text-dim);text-decoration:line-through;"><?= number_format((float)$produto['preco'], 2, ',', '.') ?>€</span>
            <span class="hx-badge hx-badge-danger">-<?= round((1 - $produto['preco_promo'] / $produto['preco']) * 100) ?>%</span>
          <?php endif; ?>
        </div>

        <!-- variantes -->
        <?php foreach ($varGrupos as $nomeVar => $opcoes): ?>
        <div class="mb-3">
          <p class="hx-label"><?= htmlspecialchars($nomeVar) ?></p>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($opcoes as $op): ?>
            <label class="cursor-pointer">
              <input type="radio" name="variante_<?= htmlspecialchars($nomeVar) ?>" value="<?= $op['id'] ?>" class="d-none variante-radio">
              <span class="hx-badge hx-badge-muted variante-label" data-id="<?= $op['id'] ?>"
                    data-preco="<?= $op['preco'] !== null ? htmlspecialchars($op['preco']) : '' ?>"
                    style="cursor:pointer;padding:.3rem .9rem;">
                <?= htmlspecialchars($op['valor']) ?>
                <?php if ($op['preco'] !== null): ?>
                  <small style="opacity:.7;font-size:.75em;"><?= number_format((float)$op['preco'], 2, ',', '.') ?>€</small>
                <?php endif; ?>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>

        <!-- qty + carrinho + wishlist -->
        <div class="d-flex gap-2 align-items-center flex-wrap mt-3">
          <div class="d-flex align-items-center" style="border:1px solid var(--border);border-radius:var(--radius-sm);overflow:hidden;">
            <button class="btn-hex btn-hex-ghost" style="border-radius:0;border:none;" data-qty="#qty-input" data-dir="-">−</button>
            <input type="number" id="qty-input" value="1" min="1" max="<?= $estadoStock['max'] ?>" readonly
                   style="width:50px;text-align:center;background:transparent;border:none;color:var(--text);outline:none;cursor:default;">
            <button class="btn-hex btn-hex-ghost" style="border-radius:0;border:none;" data-qty="#qty-input" data-dir="+">+</button>
          </div>
          <button class="btn-hex btn-hex-primary flex-grow-1" id="add-cart-btn"
                  data-add-cart="<?= $produto['id'] ?>" <?= $estadoStock['max'] <= 0 ? 'disabled' : '' ?>>
            <i class="bi bi-bag-plus"></i>
            <?= $estadoStock['max'] <= 0 ? 'Esgotado' : 'Adicionar ao carrinho' ?>
          </button>
          <button class="btn-wishlist <?= $inWishlist ? 'active' : '' ?>"
                  data-wishlist="<?= $produto['id'] ?>" title="Wishlist" style="width:44px;height:44px;">
            <i class="bi bi-heart<?= $inWishlist ? '-fill' : '' ?>"></i>
          </button>
        </div>

      </div>
    </div><!-- /col-lg-4 -->

  </div><!-- /row -->

  <!-- produtos relacionados -->
  <?php if (!empty($relacionados)): ?>
  <section class="mt-4 mb-5">
    <h2 class="section-title mb-4">Produtos Relacionados</h2>
    <div class="row g-3">
      <?php foreach ($relacionados as $p):
        $hasPromo   = !empty($p['preco_promo']);
        $precoFinal = $hasPromo ? $p['preco_promo'] : $p['preco'];
        $wishlistIds = [];
        include BASE_PATH . '/views/home/_product_card.php';
      endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

</div>

<style>
@keyframes hxPopIn {
  from { opacity:0; transform:scale(.5) translateX(-14px); }
  to   { opacity:1; transform:scale(1)  translateX(0); }
}
</style>

<script>
// ── anchor nav highlight ──────────────────────────────────────────
(function () {
  const links    = document.querySelectorAll('.anchor-link');
  const sections = [...links].map(l => document.getElementById(l.dataset.target)).filter(Boolean);
  function setActive(id) {
    links.forEach(l => {
      const on = l.dataset.target === id;
      l.style.color = on ? 'var(--accent)' : 'var(--text-muted)';
      l.style.borderBottomColor = on ? 'var(--accent)' : 'transparent';
    });
  }
  links.forEach(l => l.addEventListener('click', e => {
    e.preventDefault();
    const sec = document.getElementById(l.dataset.target);
    if (sec) sec.scrollIntoView({ behavior: 'smooth' });
  }));
  const obs = new IntersectionObserver(entries => {
    entries.forEach(en => { if (en.isIntersecting) setActive(en.target.id); });
  }, { rootMargin: '-60px 0px -60% 0px', threshold: 0 });
  sections.forEach(s => obs.observe(s));
  if (sections.length) setActive(sections[0].id);
})();

// ── mini imagem quando galeria sai do viewport ────────────────────
(function () {
  const galleryCol = document.getElementById('gallery-col');
  const miniWrap   = document.getElementById('mini-img-wrap');
  if (!galleryCol || !miniWrap) return;
  const obs = new IntersectionObserver(entries => {
    const vis = entries[0].isIntersecting;
    if (!vis && miniWrap.style.display === 'none') {
      miniWrap.style.display = 'block';
      miniWrap.style.animation = 'hxPopIn .28s cubic-bezier(.34,1.56,.64,1) forwards';
    } else if (vis) {
      miniWrap.style.display = 'none';
      miniWrap.style.animation = 'none';
    }
  }, { threshold: 0 });
  obs.observe(galleryCol);
})();

// ── galeria ───────────────────────────────────────────────────────
(function() {
  const imgs = <?= json_encode($galleryImgs) ?>;
  if (imgs.length < 2) return;
  let cur = 0;
  const mainImg   = document.getElementById('main-img');
  const thumbs    = document.querySelectorAll('.thumb-btn');
  const thumbList = document.getElementById('thumb-list');
  function goTo(idx) {
    cur = (idx + imgs.length) % imgs.length;
    mainImg.style.opacity = '0';
    setTimeout(() => { mainImg.src = imgs[cur]; mainImg.style.opacity = '1'; }, 150);
    thumbs.forEach((t, i) => t.classList.toggle('thumb-active', i === cur));
    if (thumbList) thumbList.scrollTo({ top: cur * 84, behavior: 'smooth' });
  }
  document.getElementById('gallery-prev')?.addEventListener('click', e => { e.stopPropagation(); goTo(cur - 1); });
  document.getElementById('gallery-next')?.addEventListener('click', e => { e.stopPropagation(); goTo(cur + 1); });
  thumbs.forEach(t => t.addEventListener('click', () => goTo(+t.dataset.idx)));
  document.getElementById('thumb-up')?.addEventListener('click',   () => { if(thumbList) thumbList.scrollBy({top:-84,behavior:'smooth'}); });
  document.getElementById('thumb-down')?.addEventListener('click', () => { if(thumbList) thumbList.scrollBy({top:84, behavior:'smooth'}); });

  const galleryCard = document.querySelector('#gallery-col .hx-card');
  if (galleryCard) {
    let gX = null;
    galleryCard.addEventListener('mousedown',  e => { gX = e.clientX; galleryCard.classList.add('dragging'); });
    galleryCard.addEventListener('mouseup',    e => { if (gX !== null) { const d = gX - e.clientX; if (Math.abs(d) >= 50) d > 0 ? goTo(cur + 1) : goTo(cur - 1); } gX = null; galleryCard.classList.remove('dragging'); });
    galleryCard.addEventListener('mouseleave', () => { gX = null; galleryCard.classList.remove('dragging'); });
    galleryCard.addEventListener('touchstart', e => { gX = e.touches[0].clientX; }, { passive: true });
    galleryCard.addEventListener('touchend',   e => { if (gX !== null) { const d = gX - e.changedTouches[0].clientX; if (Math.abs(d) >= 50) d > 0 ? goTo(cur + 1) : goTo(cur - 1); } gX = null; });
    galleryCard.addEventListener('dragstart',  e => e.preventDefault());
  }
})();

// ── variantes ─────────────────────────────────────────────────────
(function () {
  const precoPrincipal = document.getElementById('preco-principal');
  const basePreco = precoPrincipal ? parseFloat(precoPrincipal.dataset.base) : 0;
  document.querySelectorAll('.variante-radio').forEach(r => {
    r.addEventListener('change', () => {
      document.querySelectorAll('.variante-label').forEach(l => { l.style.borderColor=''; l.style.color=''; });
      const lbl = document.querySelector(`.variante-label[data-id="${r.value}"]`);
      if (lbl) {
        lbl.style.borderColor='var(--accent)'; lbl.style.color='var(--accent)';
        if (precoPrincipal) {
          const vp = lbl.dataset.preco !== '' ? parseFloat(lbl.dataset.preco) : basePreco;
          precoPrincipal.textContent = vp.toFixed(2).replace('.', ',') + '€';
        }
      }
      document.getElementById('add-cart-btn').dataset.varianteId = r.value;
    });
  });
})();

// ── carrinho ──────────────────────────────────────────────────────
document.getElementById('add-cart-btn')?.addEventListener('click', async function(e) {
  e.stopPropagation();
  const prodId = this.dataset.addCart;
  const varId  = this.dataset.varianteId || '';
  const qt     = parseInt(document.getElementById('qty-input').value) || 1;
  const csrf   = document.querySelector('meta[name="csrf-token"]')?.content;
  this.disabled = true;
  const orig = this.innerHTML;
  this.innerHTML = '<span class="hx-spinner"></span>';
  try {
    const r = await fetch('<?= BASE_URL ?>/carrinho/adicionar', {
      method:'POST', headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},
      body: JSON.stringify({produto_id:prodId,variante_id:varId,qt})
    }).then(r=>r.json());
    if (r.success) { showToast('Adicionado ao carrinho!','success'); updateCartCount(); }
    else showToast(r.error||'Erro.','error');
  } catch { showToast('Erro de rede.','error'); }
  finally { this.disabled=false; this.innerHTML=orig; }
});

// ── avaliação ─────────────────────────────────────────────────────
document.getElementById('aval-form')?.addEventListener('submit', async e => {
  e.preventDefault();
  const fd   = new FormData(e.target);
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  if (!fd.get('rating')) { showToast('Seleciona uma classificação.','warning'); return; }
  const r = await fetch('<?= BASE_URL ?>/avaliacao', {
    method:'POST', headers:{'X-CSRF-Token':csrf}, body:fd
  }).then(r=>r.json()).catch(()=>({success:false}));
  showToast(r.message||(r.success?'Enviado!':'Erro.'), r.success?'success':'error');
  if (r.success) e.target.closest('.hx-card').innerHTML = '<p class="text-muted" style="padding:1rem;">Avaliação submetida. Obrigado!</p>';
});
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
