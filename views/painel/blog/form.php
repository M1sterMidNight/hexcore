<?php
// ============================================================
// painel/blog/form.php — formulário criar/editar post do blog
// $post=null em criação; $post=array em edição
// variáveis: $post (null ou row), $categorias, $errors
// ============================================================
$pageTitle = $post ? 'Editar Post' : 'Novo Post'; ?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" integrity="sha384-cPa8kzsYWhqpAfWOLWYIw3V0BhPi/m3lrd8tBTPxr2NrYCHRVZ7xy1cEoRGOM/03" crossorigin="anonymous">
<style>
.ql-toolbar.ql-snow   { border-color:var(--border); border-radius:6px 6px 0 0; background:var(--surface); }
.ql-container.ql-snow { border-color:var(--border); border-radius:0 0 6px 6px; background:var(--surface2); }
.ql-editor             { min-height:300px; color:var(--text); font-size:.9rem; line-height:1.65; }
.ql-stroke             { stroke:var(--text-muted) !important; }
.ql-fill               { fill:var(--text-muted) !important; }
.ql-picker-label, .ql-picker-item { color:var(--text-muted) !important; }
.ql-picker-options     { background:var(--surface) !important; border-color:var(--border) !important; }
button.ql-active .ql-stroke, button:hover .ql-stroke { stroke:var(--accent) !important; }
button.ql-active .ql-fill,   button:hover .ql-fill   { fill:var(--accent) !important; }
button.ql-active, button:hover, .ql-picker-label:hover { color:var(--accent) !important; }
</style>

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
          <p class="hx-label">Conteúdo</p>
          <div id="quill-editor"></div>
          <input type="hidden" id="blogConteudo" name="conteudo" value="<?= htmlspecialchars($post['conteudo'] ?? '') ?>">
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
            <option value="<?=$cat['id']?>" <?= ($post['cat_id'] ?? $post['categoria_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nome']) ?></option>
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
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;">Imagem de destaque</h6>
        <?php if (!empty($post['imagem_destaque'])): ?>
        <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($post['imagem_destaque']) ?>" alt="" style="width:100%;border-radius:8px;margin-bottom:.8rem;object-fit:cover;">
        <?php endif; ?>
        <input type="file" name="imagem" class="hx-input" accept="image/*" style="padding:.4rem;">
      </div>
      <div class="pnl-card p-4">
        <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;">Vídeo</h6>
        <?php if (!empty($post['video'])): ?>
        <video src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($post['video']) ?>" controls style="width:100%;border-radius:8px;margin-bottom:.8rem;"></video>
        <?php endif; ?>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="blogVideo">Upload de vídeo</label>
          <input type="file" id="blogVideo" name="video" class="hx-input" accept="video/mp4,video/webm,video/quicktime" style="padding:.4rem;">
          <small class="text-muted">MP4, WebM ou MOV · máx. 4 GB</small>
        </div>
        <div class="hx-form-group">
          <label class="hx-label" for="blogVideoUrl">URL de vídeo (YouTube / Vimeo / direto)</label>
          <input type="url" id="blogVideoUrl" name="video_url" class="hx-input" placeholder="https://www.youtube.com/watch?v=..." value="<?= htmlspecialchars($post['video_url'] ?? '') ?>">
        </div>
      </div>
    </div>
  </div>
</form>

<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js" integrity="sha384-QUJ+ckWz1M+a7w0UfG1sEn4pPrbQwSxGm/1TIPyioqXBrwuT9l4f9gdHWLDLbVWI" crossorigin="anonymous"></script>
<script>
(function () {
  var quill = new Quill('#quill-editor', {
    theme: 'snow',
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ['bold', 'italic', 'underline'],
        [{ list: 'ordered' }, { list: 'bullet' }],
        ['blockquote', 'link', 'video'],
        ['clean']
      ]
    }
  });
  var initial = document.getElementById('blogConteudo').value;
  if (initial) quill.clipboard.dangerouslyPasteHTML(initial);
  document.getElementById('blogConteudo').closest('form').addEventListener('submit', function () {
    document.getElementById('blogConteudo').value = quill.root.innerHTML;
  });
  var MAX_B = 15000;
  var cntB = document.createElement('small');
  cntB.className = 'hx-char-counter'; cntB.style.display = 'none';
  document.getElementById('quill-editor').insertAdjacentElement('afterend', cntB);
  function updB() { var l=Math.max(0,quill.getLength()-1); cntB.textContent=l+' / '+MAX_B; cntB.className='hx-char-counter'+(l>=MAX_B?' hx-counter-danger':l>=MAX_B*.8?' hx-counter-warn':''); cntB.style.display=l>0?'block':'none'; }
  quill.on('text-change', updB);
  quill.root.addEventListener('focus', updB);
  quill.root.addEventListener('blur', function(){ cntB.style.display='none'; });
})();
</script>

<?php $extraJs[] = "
// slug auto-gerado a partir do título; pára se o utilizador editar manualmente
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
