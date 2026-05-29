<?php
// ============================================================
// _product_card.php — card reutilizável de produto
// usado em: home/index.php, loja/index.php, conta/wishlist.php
// variáveis que têm de vir de fora:
//   $p           — row do produto (array associativo da BD)
//   $wishlistIds — array de IDs de produtos na wishlist do user (pode ser [] se guest)
// ============================================================

$inWishlist = in_array($p['id'], $wishlistIds ?? []);

$hasPromo = !empty($p['preco_promo'])
            && (empty($p['promocao_inicio']) || $p['promocao_inicio'] <= date('Y-m-d'))
            && (empty($p['promocao_fim'])    || $p['promocao_fim']    >= date('Y-m-d'));

$precoFinal = $hasPromo ? $p['preco_promo'] : $p['preco'];
$discount   = $hasPromo ? round((1 - $p['preco_promo'] / $p['preco']) * 100) : 0;
$disp         = $p['disponibilidade'] ?? 'em_stock';
$outOfStock   = $p['stock'] <= 0 && !in_array($disp, ['por_encomenda', '3_5_dias', 'em_transito']);
$poucasUnid   = $disp === 'em_stock' && $p['stock'] > 0 && $p['stock'] <= 10;
$ratingAvg    = round((float)($p['rating_avg'] ?? 0), 1);

// array de imagens do produto para o hover cycling
$cardImgs = [];
foreach (['imagem_principal','imagem2','imagem3','imagem4','imagem5'] as $_k) {
    if (!empty($p[$_k])) $cardImgs[] = BASE_URL . '/uploads/' . htmlspecialchars($p[$_k]);
}
?>
<div class="col-6 col-md-4 col-lg-3 reveal">
  <div class="hx-card product-card h-100"
       onclick="if(!event.target.closest('.product-actions'))window.location='<?= BASE_URL ?>/produto/<?= $p['slug'] ?>'"
       data-images='<?= htmlspecialchars(json_encode($cardImgs), ENT_QUOTES) ?>'>

    <div class="product-img-wrap">
      <?php if ($p['imagem_principal']): ?>
        <img class="product-main-img"
             src="<?= BASE_URL . '/uploads/' . htmlspecialchars($p['imagem_principal']) ?>"
             alt="<?= htmlspecialchars($p['titulo']) ?>" loading="lazy">
      <?php else: ?>
        <!-- placeholder quando o produto não tem imagem -->
        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--text-dim);">
          <i class="bi bi-image" style="font-size:2.5rem;"></i>
        </div>
      <?php endif; ?>

      <!-- badge da imagem — só promoção e novo -->
      <?php if ($hasPromo): ?>
        <span class="product-badge badge-promo">-<?= $discount ?>%</span>
      <?php elseif (strtotime($p['created_at']) > strtotime('-14 days')): ?>
        <span class="product-badge badge-novo">Novo</span>
      <?php endif; ?>
    </div>

    <div class="product-body flex-grow-1">
      <div class="product-title"><?= htmlspecialchars($p['titulo']) ?></div>

      <?php if ($ratingAvg > 0): ?>
      <!-- estrelas de avaliação — meias estrelas incluídas -->
      <div class="product-rating mb-1">
        <?php for ($s = 1; $s <= 5; $s++): ?>
          <i class="bi bi-star<?= $s <= $ratingAvg ? '-fill' : ($s - 0.5 <= $ratingAvg ? '-half' : '') ?>"></i>
        <?php endfor; ?>
        <span class="text-muted" style="font-size:.78rem;margin-left:2px;">(<?= $p['rating_count'] ?? 0 ?>)</span>
      </div>
      <?php endif; ?>

      <div class="d-flex align-items-center justify-content-between gap-1">
        <div class="d-flex align-items-baseline gap-1">
          <span class="product-price"><?= number_format((float)$precoFinal, 2, ',', '.') ?>€</span>
          <?php if ($hasPromo): ?>
            <span class="product-price-old"><?= number_format((float)$p['preco'], 2, ',', '.') ?>€</span>
          <?php endif; ?>
        </div>
        <?php if ($outOfStock): ?>
          <span class="hx-badge hx-badge-danger" style="font-size:.68rem;">Sem Stock</span>
        <?php elseif ($poucasUnid): ?>
          <span class="hx-badge hx-badge-warning" style="font-size:.68rem;">Poucas unidades</span>
        <?php elseif (!in_array($disp, ['por_encomenda', '3_5_dias', 'em_transito'])): ?>
          <span class="hx-badge hx-badge-success" style="font-size:.68rem;">Disponível</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="product-actions">
      <button class="btn-hex btn-hex-primary flex-grow-1"
              data-add-cart="<?= $p['id'] ?>"
              <?= $p['stock'] <= 0 ? 'disabled' : '' ?>>
        <?= $p['stock'] <= 0 ? '<i class="bi bi-x-circle"></i> Esgotado' : '<i class="bi bi-bag-plus"></i> Adicionar' ?>
      </button>
      <!-- data-wishlist é lido pelo main.js para o toggle AJAX -->
      <button class="btn-wishlist <?= $inWishlist ? 'active' : '' ?>"
              data-wishlist="<?= $p['id'] ?>"
              title="<?= $inWishlist ? 'Remover da wishlist' : 'Adicionar à wishlist' ?>">
        <i class="bi bi-heart<?= $inWishlist ? '-fill' : '' ?>"></i>
      </button>
    </div>

  </div>
</div>
