<?php
// ============================================================
// home/index.php — homepage do site
// dados vindos do HomeController::index():
//   $slides, $destaque, $ultimos, $promos, $categorias, $blogPosts, $wishlistIds
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<!-- hero slider — só aparece se houver slides na BD -->
<?php if (!empty($slides)): ?>
<div class="container-fluid px-3 px-lg-4 pt-4">
  <div class="hx-slider">
    <?php foreach ($slides as $i => $slide): ?>
    <div class="hx-slide <?= $i === 0 ? 'active' : '' ?>">
      <?php
        $rawLink   = !empty($slide['link']) ? $slide['link'] : '/loja';
        $slideLink = str_starts_with($rawLink, 'http') ? $rawLink : BASE_URL . $rawLink;
      ?>
      <a href="<?= htmlspecialchars($slideLink) ?>" style="display:block;width:100%;height:100%;">
        <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($slide['imagem']) ?>"
             alt="<?= htmlspecialchars($slide['nome']) ?>" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
      </a>
    </div>
    <?php endforeach; ?>
    <!-- setas de navegação -->
    <button class="hx-slider-arrow hx-slider-prev" aria-label="Anterior"><i class="bi bi-chevron-left"></i></button>
    <button class="hx-slider-arrow hx-slider-next" aria-label="Seguinte"><i class="bi bi-chevron-right"></i></button>
    <!-- dots de navegação do slider — um por cada slide -->
    <div class="hx-slider-dots">
      <?php foreach ($slides as $i => $_): ?>
        <div class="hx-slider-dot <?= $i === 0 ? 'active' : '' ?>"></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php else: ?>
<!-- Se não houver slides na BD aparece um banner estático genérico -->
<div class="container-fluid px-3 px-lg-4 pt-4">
  <div class="hx-card" style="padding:5rem 3rem;text-align:center;background:linear-gradient(135deg,var(--surface) 0%,var(--surface2) 100%);">
    <h1 style="font-size:clamp(2rem,6vw,4rem);color:var(--accent);text-shadow:0 0 40px var(--accent-glow);">HEXCORE</h1>
    <p class="text-muted mt-2">Gaming & Tech — Periféricos, Hardware, Reparações</p>
    <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-primary mt-3">
      <i class="bi bi-grid"></i> Ver produtos
    </a>
  </div>
</div>
<?php endif; ?>

<div class="container-xxl py-5 px-3 px-lg-4">

  <!-- categorias — links rápidos para filtrar a loja por categoria -->
  <?php if (!empty($categorias)): ?>
  <section class="mb-5 reveal">
    <h2 class="section-title mb-4">Categorias</h2>
    <div class="row g-3">
      <?php foreach ($categorias as $cat): ?>
      <div class="col-6 col-md-4 col-lg-2">
        <a href="<?= BASE_URL ?>/loja/categoria/<?= $cat['slug'] ?>" class="hx-card d-flex flex-column align-items-center justify-content-center text-center p-3 text-decoration-none" style="min-height:100px;">
          <?php if ($cat['imagem']): ?>
            <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($cat['imagem']) ?>" alt="" style="width:40px;height:40px;object-fit:contain;margin-bottom:.5rem;">
          <?php else: ?>
            <i class="bi bi-grid-3x3-gap" style="font-size:1.8rem;color:var(--accent);margin-bottom:.5rem;"></i>
          <?php endif; ?>
          <span style="font-family:'Rajdhani',sans-serif;font-weight:600;font-size:.9rem;color:var(--text);"><?= htmlspecialchars($cat['titulo']) ?></span>
          <span class="text-muted" style="font-size:.75rem;"><?= $cat['total'] ?> produtos</span>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- produtos em destaque — marcados com destaque=1 na BD -->
  <?php if (!empty($destaque)): ?>
  <section class="mb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h2 class="section-title reveal">Em Destaque</h2>
      <a href="<?= BASE_URL ?>/loja?destaque=1" class="btn-hex btn-hex-ghost" style="font-size:.82rem;">Ver todos <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($destaque as $p): ?>
        <?php include BASE_PATH . '/views/home/_product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- promoções — produtos com preco_promo dentro do período válido -->
  <?php if (!empty($promos)): ?>
  <section class="mb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h2 class="section-title reveal" style="--accent:#FF4560;">
        <i class="bi bi-lightning-fill" style="color:var(--danger)"></i> Promoções
      </h2>
      <a href="<?= BASE_URL ?>/loja?promo=1" class="btn-hex btn-hex-ghost" style="font-size:.82rem;">Ver todas <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($promos as $p): ?>
        <?php include BASE_PATH . '/views/home/_product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- últimas chegadas — os 8 produtos mais recentes -->
  <?php if (!empty($ultimos)): ?>
  <section class="mb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h2 class="section-title reveal">Últimas Chegadas</h2>
      <a href="<?= BASE_URL ?>/loja" class="btn-hex btn-hex-ghost" style="font-size:.82rem;">Ver todos <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($ultimos as $p): ?>
        <?php include BASE_PATH . '/views/home/_product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- banner reparações -->
  <section class="mb-5 reveal">
    <div class="hx-card d-flex flex-wrap align-items-center gap-4 p-4" style="background:linear-gradient(135deg,var(--surface2) 0%,var(--surface) 100%);">
      <div style="flex:1;min-width:200px;">
        <h3 style="font-family:'Rajdhani',sans-serif;font-size:1.6rem;">Precisas de uma reparação?</h3>
        <p class="text-muted mt-1" style="font-size:.9rem;">Diagnosticamos e reparamos o teu dispositivo. Orçamento gratuito.</p>
      </div>
      <a href="<?= BASE_URL ?>/reparacoes" class="btn-hex btn-hex-primary">
        <i class="bi bi-tools"></i> Saber mais
      </a>
    </div>
  </section>

  <!-- blog — os 3 posts mais recentes -->
  <?php if (!empty($blogPosts)): ?>
  <section class="mb-5">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h2 class="section-title reveal">Do Blog</h2>
      <a href="<?= BASE_URL ?>/blog" class="btn-hex btn-hex-ghost" style="font-size:.82rem;">Ver todos <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
      <?php foreach ($blogPosts as $post): ?>
      <div class="col-12 col-md-4 reveal">
        <a href="<?= BASE_URL ?>/blog/<?= htmlspecialchars($post['slug']) ?>" class="hx-card d-flex flex-column text-decoration-none h-100">
          <?php if ($post['imagem_destaque']): ?>
            <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($post['imagem_destaque']) ?>"
                 alt="" style="width:100%;height:160px;object-fit:cover;" loading="lazy">
          <?php endif; ?>
          <div class="p-3 d-flex flex-column flex-grow-1">
            <span class="hx-badge hx-badge-accent mb-2" style="font-size:.7rem;"><?= htmlspecialchars($post['cat_nome']) ?></span>
            <h5 style="font-family:'Rajdhani',sans-serif;font-size:1.05rem;color:var(--text);margin-bottom:.5rem;"
                class="text-truncate-2"><?= htmlspecialchars($post['titulo']) ?></h5>
            <?php if ($post['resumo']): ?>
              <p class="text-muted text-truncate-2" style="font-size:.82rem;"><?= htmlspecialchars($post['resumo']) ?></p>
            <?php endif; ?>
            <div class="mt-auto pt-2 d-flex align-items-center gap-2">
              <span class="text-muted" style="font-size:.78rem;"><i class="bi bi-person"></i> <?= htmlspecialchars($post['autor_nome']) ?></span>
              <span class="text-muted" style="font-size:.78rem;margin-left:auto;">
                <?= $post['published_at'] ? date('d/m/Y', strtotime($post['published_at'])) : '' ?>
              </span>
            </div>
          </div>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- newsletter inline — duplicado do footer mas em destaque no body -->
  <section class="reveal">
    <div class="newsletter-bar d-flex flex-wrap align-items-center justify-content-between gap-3">
      <div>
        <h4 style="font-family:'Rajdhani',sans-serif;">Fica a par das novidades</h4>
        <p class="text-muted mb-0" style="font-size:.88rem;">Promoções exclusivas e novidades directo no teu email.</p>
      </div>
      <form id="newsletter-inline" class="d-flex gap-2">
        <input type="email" name="email" class="hx-input" placeholder="O teu email..." style="flex:1;min-width:120px;height:40px;" autocomplete="email" required>
        <button type="submit" class="btn-hex btn-hex-primary" style="height:40px;white-space:nowrap;">Subscrever</button>
      </form>
    </div>
  </section>

</div><!-- /container -->

<script>
// newsletter inline — mesmo comportamento que o do footer
document.getElementById('newsletter-inline')?.addEventListener('submit', async e => {
  e.preventDefault();
  const r = await fetch('<?= BASE_URL ?>/newsletter', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest',
               'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
    body: new URLSearchParams({ email: e.target.email.value })
  }).then(r => r.json()).catch(() => ({ success: false }));
  showToast(r.message || (r.success ? 'Subscrito!' : 'Erro.'), r.success ? 'success' : 'error');
  if (r.success) e.target.reset();
});
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
