<?php
// ============================================================
// conta/wishlist.php — lista de produtos na wishlist do cliente
// variáveis: $produtos (com preco_final já calculado pelo controller), $wishlistIds
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <h1 class="section-title mb-4">Wishlist</h1>
      <?php if (empty($produtos)): ?>
        <!-- wishlist vazia -->
        <div class="hx-card p-5 text-center">
          <i class="bi bi-heart" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Wishlist vazia</h4>
          <p class="text-muted">Guarda produtos que queres comprar mais tarde.</p>
          <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-primary mt-2">Explorar loja</a>
        </div>
      <?php else: ?>
        <!-- usa o mesmo _product_card.php da loja — $wishlistIds já tem todos os IDs marcados -->
        <div class="row g-3">
          <?php foreach ($produtos as $p): ?>
            <?php include BASE_PATH . '/views/home/_product_card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
