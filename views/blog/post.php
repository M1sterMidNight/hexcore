<?php
// ============================================================
// blog/post.php — artigo individual do blog
// variáveis vindas do BlogController::post():
//   $post       — row do post (titulo, slug, conteudo HTML, imagem_destaque, etc.)
//   $relacionados — array de posts da mesma categoria para a sidebar
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">

    <!-- conteúdo do artigo -->
    <div class="col-12 col-lg-8">

      <!-- breadcrumb -->
      <nav style="font-size:.85rem;margin-bottom:1.5rem;">
        <a href="<?= BASE_URL ?>">Home</a> &rsaquo;
        <a href="<?= BASE_URL ?>/blog">Blog</a> &rsaquo;
        <span class="text-muted"><?= htmlspecialchars($post['titulo']) ?></span>
      </nav>

      <!-- meta: categoria, data, autor -->
      <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <?php if ($post['cat_nome']): ?>
        <span class="hx-badge hx-badge-accent"><?= htmlspecialchars($post['cat_nome']) ?></span>
        <?php endif; ?>
        <?php $__meses = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro']; $__ts = strtotime($post['published_at']); ?>
        <span class="text-muted" style="font-size:.85rem;"><i class="bi bi-calendar3"></i> <?= date('d', $__ts) . ' de ' . $__meses[date('n', $__ts) - 1] . ' de ' . date('Y', $__ts) ?></span>
        <?php if ($post['autor_nome']): ?>
        <span class="text-muted" style="font-size:.85rem;"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($post['autor_nome']) ?></span>
        <?php endif; ?>
      </div>

      <h1 style="font-family:'Rajdhani',sans-serif;font-weight:800;font-size:clamp(1.6rem,4vw,2.4rem);line-height:1.2;margin-bottom:1.5rem;">
        <?= htmlspecialchars($post['titulo']) ?>
      </h1>

      <!-- imagem de destaque do artigo -->
      <?php if ($post['imagem_destaque']): ?>
      <div style="border-radius:12px;overflow:hidden;margin-bottom:2rem;">
        <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($post['imagem_destaque']) ?>"
             alt="<?= htmlspecialchars($post['titulo']) ?>"
             style="width:100%;height:auto;display:block;">
      </div>
      <?php endif; ?>

      <!-- vídeo do artigo — upload direto tem prioridade sobre URL -->
      <?php if (!empty($post['video'])): ?>
      <div style="border-radius:12px;overflow:hidden;margin-bottom:2rem;">
        <video src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($post['video']) ?>"
               controls style="width:100%;display:block;"></video>
      </div>
      <?php elseif (!empty($post['video_url'])): ?>
      <div style="margin-bottom:2rem;">
        <?php
          $vurl  = htmlspecialchars($post['video_url']);
          $embed = null; // endereço do leitor do YouTube/Vimeo, montado só a partir do id do vídeo
          if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $post['video_url'], $m)) {
              $embed = 'https://www.youtube.com/embed/' . $m[1];
              $ver   = 'https://www.youtube.com/watch?v=' . $m[1];
              $fonte = 'YouTube';
          } elseif (preg_match('/vimeo\.com\/(\d+)/', $post['video_url'], $m)) {
              $embed = 'https://player.vimeo.com/video/' . $m[1];
              $ver   = 'https://vimeo.com/' . $m[1];
              $fonte = 'Vimeo';
          }
        ?>
        <?php if ($embed && ($_COOKIE['hx_cookies'] ?? '') === 'todos'): ?>
        <div style="position:relative;padding-bottom:56.25%;height:0;border-radius:12px;overflow:hidden;">
          <iframe src="<?= $embed ?>" title="Vídeo do <?= $fonte ?>" frameborder="0" allowfullscreen
                  style="position:absolute;top:0;left:0;width:100%;height:100%;"></iframe>
        </div>
        <?php elseif ($embed): ?>
        <!-- sem autorização para cookies de terceiros o vídeo não é carregado; o main.js mete-o se a pessoa aceitar -->
        <div data-embed-src="<?= $embed ?>" data-embed-titulo="Vídeo do <?= $fonte ?>"
             style="position:relative;padding-bottom:56.25%;height:0;border-radius:12px;overflow:hidden;">
          <div class="hx-embed-aviso">
            <i class="bi bi-play-circle"></i>
            <p>Este vídeo é do <?= $fonte ?>, que usa cookies de terceiros.</p>
            <button type="button" class="btn-hex btn-hex-primary" data-cookies-aceitar-video>Aceitar cookies e ver o vídeo</button>
            <a href="<?= $ver ?>" target="_blank" rel="noopener">Ver no <?= $fonte ?></a>
          </div>
        </div>
        <?php else: ?>
        <video src="<?= $vurl ?>" controls style="width:100%;border-radius:12px;display:block;"></video>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <!-- conteúdo HTML do artigo — foi sanitizado no insert pelo painel admin -->
      <div class="hx-blog-content" style="line-height:1.8;font-size:1rem;">
        <?= $post['conteudo'] /* HTML sanitizado na inserção via PainelController */ ?>
      </div>

      <div class="hx-divider my-4"></div>

      <!-- botões de partilha nas redes sociais -->
      <div class="d-flex align-items-center gap-3">
        <span class="text-muted" style="font-size:.85rem;">Partilhar:</span>
        <a href="https://twitter.com/intent/tweet?url=<?= urlencode(BASE_URL.'/blog/'.$post['slug']) ?>&text=<?= urlencode($post['titulo']) ?>" target="_blank" rel="noopener" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;font-size:.85rem;"><i class="bi bi-twitter-x"></i></a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode(BASE_URL.'/blog/'.$post['slug']) ?>" target="_blank" rel="noopener" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;font-size:.85rem;"><i class="bi bi-facebook"></i></a>
        <a href="https://wa.me/?text=<?= urlencode($post['titulo'].' '.BASE_URL.'/blog/'.$post['slug']) ?>" target="_blank" rel="noopener" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;font-size:.85rem;"><i class="bi bi-whatsapp"></i></a>
      </div>
    </div>

    <!-- sidebar: artigos relacionados -->
    <div class="col-12 col-lg-4">
      <?php if (!empty($relacionados)): ?>
      <div class="hx-card p-4">
        <h5 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Artigos relacionados</h5>
        <?php foreach ($relacionados as $r): ?>
        <div class="d-flex gap-3 mb-4">
          <?php if ($r['imagem_destaque']): ?>
          <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($r['imagem_destaque']) ?>"
               alt="" style="width:64px;height:64px;object-fit:cover;border-radius:8px;flex-shrink:0;">
          <?php else: ?>
          <div style="width:64px;height:64px;background:var(--surface2);border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;">
            <i class="bi bi-image" style="color:var(--text-dim);font-size:1.4rem;"></i>
          </div>
          <?php endif; ?>
          <div>
            <a href="<?= BASE_URL ?>/blog/<?= htmlspecialchars($r['slug']) ?>" style="font-weight:600;font-size:.85rem;line-height:1.4;"><?= htmlspecialchars($r['titulo']) ?></a>
            <p class="text-muted mb-0" style="font-size:.75rem;"><?= date('d/m/Y', strtotime($r['published_at'])) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- estilos para o conteúdo HTML do artigo — tipografia do blog -->
<style>
.hx-blog-content h2,.hx-blog-content h3{font-family:'Rajdhani',sans-serif;font-weight:700;margin-top:2rem;margin-bottom:.8rem;}
.hx-blog-content p{margin-bottom:1.2rem;}
.hx-blog-content img{max-width:100%;border-radius:8px;margin:1rem 0;}
.hx-blog-content ul,.hx-blog-content ol{padding-left:1.5rem;margin-bottom:1.2rem;}
.hx-blog-content li{margin-bottom:.4rem;}
.hx-blog-content blockquote{border-left:3px solid var(--accent);padding:.8rem 1.2rem;margin:1.5rem 0;background:var(--surface2);border-radius:0 8px 8px 0;font-style:italic;}
.hx-blog-content pre{background:var(--surface2);border-radius:8px;padding:1rem;overflow-x:auto;font-size:.85rem;margin:1.2rem 0;}
.hx-blog-content code{background:var(--surface2);padding:.1rem .4rem;border-radius:4px;font-size:.85rem;}
.hx-blog-content pre code{background:none;padding:0;}
.hx-blog-content a{color:var(--accent);}
</style>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
