<?php
// ============================================================
// painel/blog/form.php — formulário criar/editar post do blog
// $post=null em criação; $post=array em edição
// variáveis: $post (null ou row), $categorias, $errors
// ============================================================
$pageTitle = $post ? 'Editar Post' : 'Novo Post'; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/blog" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title"><?= $post ? 'Editar Post' : 'Novo Post' ?></h1>
</div>

<?php foreach ($errors ?? [] as $e): ?>
<div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<form method="POST" action="<?= BASE_URL ?>/painel/blog/<?= $post ? $post['id'].'/guardar' : 'guardar' ?>" enctype="multipart/form-data">
  <?= csrfInput() ?>
  <div class="row g-3">
    <!-- coluna principal — título, slug, resumo e conteúdo HTML -->
    <div class="col-12 col-lg-8">
      <div class="pnl-card p-4 mb-3">
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="blogTitulo">Título *</label>
          <!-- id="blogTitulo" necessário para o JS de auto-geração do slug abaixo -->
          <input type="text" id="blogTitulo" name="titulo" class="hx-input" maxlength="200" data-counter autocomplete="off" value="<?= htmlspecialchars($post['titulo'] ?? '') ?>" required>
        </div>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="blogSlug">Slug (URL)</label>
          <!-- id="blogSlug" e dataset.manual controlados pelo JS — ver $extraJs abaixo -->
          <input type="text" id="blogSlug" name="slug" class="hx-input" maxlength="200" autocomplete="off" value="<?= htmlspecialchars($post['slug'] ?? '') ?>" placeholder="gerado-automaticamente">
        </div>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="resumo">Resumo</label>
          <!-- aparece na listagem do blog público e nas meta tags — deve ser curto -->
          <textarea id="resumo" name="resumo" class="hx-input" rows="2" maxlength="500" data-counter style="resize:vertical;"><?= htmlspecialchars($post['resumo'] ?? '') ?></textarea>
        </div>
        <div class="hx-form-group">
          <label class="hx-label" for="blogConteudo">Conteúdo</label>
          <!-- o conteúdo suporta HTML livre; é sanitizado pelo controller antes de guardar na DB -->
          <textarea id="blogConteudo" name="conteudo" class="hx-input" rows="16" maxlength="50000" data-counter style="resize:vertical;font-family:monospace;font-size:.85rem;"><?= htmlspecialchars($post['conteudo'] ?? '') ?></textarea>
          <small class="text-muted">HTML é suportado. Use &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;blockquote&gt;, &lt;img&gt;, etc.</small>
        </div>
      </div>
    </div>

    <!-- coluna lateral — publicação e imagem de destaque -->
    <div class="col-12 col-lg-4">
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;">Publicação</h6>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="blog-cat">Categoria</label>
          <select id="blog-cat" name="categoria_id" class="hx-input">
            <option value="">Sem categoria</option>
            <?php foreach ($categorias as $cat): ?>
            <option value="<?=$cat['id']?>" <?= ($post['categoria_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nome']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="hx-form-group mb-3">
          <label class="d-flex align-items-center gap-2 cursor-pointer">
            <!-- checkbox "publicar" — se desmarcado fica como rascunho e não aparece no blog público -->
            <input type="checkbox" name="publicado" <?= (($post['status'] ?? '') === 'publicado') ? 'checked' : '' ?> style="width:18px;height:18px;">
            <span>Publicar agora</span>
          </label>
        </div>
        <button type="submit" class="btn-hex btn-hex-primary w-100"><i class="bi bi-floppy"></i> Guardar</button>
      </div>
      <div class="pnl-card p-4">
        <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;">Imagem de destaque</h6>
        <!-- imagens do blog ficam em /uploads/blog/ — separado das imagens de produtos -->
        <?php if (!empty($post['imagem'])): ?>
        <img src="<?= BASE_URL ?>/uploads/blog/<?= htmlspecialchars($post['imagem']) ?>" alt="" style="width:100%;border-radius:8px;margin-bottom:.8rem;">
        <?php endif; ?>
        <input type="file" name="imagem" class="hx-input" accept="image/*" style="padding:.4rem;">
      </div>
    </div>
  </div>
</form>

<?php $extraJs[] = "
// ao escrever o título, gera o slug automaticamente (minúsculas, sem acentos, hífens)
// se o utilizador editar o slug manualmente (dataset.manual='1'), pára de o sobrescrever
document.getElementById('blogTitulo').addEventListener('input', function(){
  const slug = document.getElementById('blogSlug');
  if (!slug.dataset.manual) {
    slug.value = this.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
  }
});
document.getElementById('blogSlug').addEventListener('input', function(){
  this.dataset.manual = '1';
});
"; ?>
