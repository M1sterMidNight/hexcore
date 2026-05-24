<?php
// ============================================================
// painel/social/form.php — formulário para criar/editar post social
// variáveis vindas de PainelController::criarSocialForm() ou editarSocialForm():
//   $post    — dados do post a editar (null para criação)
//   $errors  — mensagens de validação
// ============================================================

$editando  = !empty($post);
$pageTitle = $editando ? 'Editar post' : 'Novo post social';
$action    = $editando
    ? BASE_URL . '/painel/social/' . $post['id'] . '/guardar'
    : BASE_URL . '/painel/social/guardar';

// valida para o fieldValue — usa dados do POST (reenvio com erros) ou dados do post a editar
function fv(string $field, ?array $post, mixed $default = ''): mixed {
    return $_POST[$field] ?? $post[$field] ?? $default;
}
?>
<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/social" class="btn-hex btn-hex-ghost" style="padding:.3rem .6rem;">
    <i class="bi bi-arrow-left"></i>
  </a>
  <h1 class="pnl-page-title mb-0"><?= $pageTitle ?></h1>
</div>

<?php foreach ($errors ?? [] as $e): ?>
  <div class="hx-alert hx-alert-danger mb-3">
    <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?>
  </div>
<?php endforeach; ?>

<div class="pnl-card" style="max-width:700px;">
  <div class="p-4">
    <form method="POST" action="<?= $action ?>" enctype="multipart/form-data">
      <?= csrfInput() ?>

      <div class="row g-3">

        <!-- plataforma -->
        <div class="col-12 col-md-6">
          <div class="hx-form-group">
            <label class="hx-label">Plataforma *</label>
            <select name="plataforma" class="hx-input" required style="height:40px;">
              <?php
              $plataformas = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'x' => 'X (Twitter)', 'facebook' => 'Facebook'];
              $selPlt = fv('plataforma', $post ?? null);
              foreach ($plataformas as $val => $label):
              ?>
              <option value="<?= $val ?>" <?= $selPlt === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- tipo de conteúdo (dinâmico por plataforma) -->
        <div class="col-12 col-md-6">
          <div class="hx-form-group">
            <label class="hx-label">Tipo de conteúdo *</label>
            <select name="tipo_conteudo" id="tipoConteudo" class="hx-input" required style="height:40px;">
            </select>
          </div>
        </div>

        <!-- estado -->
        <div class="col-12 col-md-6">
          <div class="hx-form-group">
            <label class="hx-label">Estado *</label>
            <?php
            $selSt = fv('status', $post ?? null, 'rascunho');
            if ($selSt === 'erro'):
            ?>
            <div class="mb-1 d-flex align-items-center gap-2 px-2 py-1 rounded"
                 style="background:rgba(220,53,69,.1);border:1px solid var(--danger);font-size:.8rem;color:var(--danger);">
              <i class="bi bi-exclamation-triangle-fill"></i> Erro ao publicar no Buffer — escolhe um novo estado abaixo.
            </div>
            <?php endif; ?>
            <select name="status" class="hx-input" required style="height:40px;">
              <?php
              $estados = ['rascunho' => 'Rascunho', 'programado' => 'Programado', 'publicado' => 'Publicado'];
              $defaultSt = $selSt === 'erro' ? 'rascunho' : $selSt;
              foreach ($estados as $val => $label):
              ?>
              <option value="<?= $val ?>" <?= $defaultSt === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- título -->
        <div class="col-12">
          <div class="hx-form-group">
            <label class="hx-label">Título *</label>
            <input type="text" name="titulo" class="hx-input" required maxlength="255"
                   value="<?= htmlspecialchars(fv('titulo', $post ?? null)) ?>"
                   placeholder="Título interno para identificar o post">
          </div>
        </div>

        <!-- legenda / corpo do post -->
        <div class="col-12">
          <div class="hx-form-group">
            <label class="hx-label">Legenda / Texto *</label>
            <textarea name="legenda" class="hx-input" rows="6" required
                      placeholder="Texto que vai aparecer na publicação...&#10;Podes incluir hashtags e emojis."
                      style="resize:vertical;"><?= htmlspecialchars(fv('legenda', $post ?? null)) ?></textarea>
            <!-- contador de caracteres actualizado em JS -->
            <div class="text-end text-muted mt-1" style="font-size:.75rem;">
              <span id="charCount">0</span> caracteres
            </div>
          </div>
        </div>

        <!-- imagem -->
        <div class="col-12">
          <div class="hx-form-group">
            <label class="hx-label">Imagem</label>
            <?php if ($editando && !empty($post['imagem'])): ?>
            <div class="mb-2">
              <img src="<?= BASE_URL ?>/<?= htmlspecialchars($post['imagem']) ?>"
                   alt="Imagem actual" style="max-height:120px;border-radius:4px;border:1px solid var(--border);">
              <p class="text-muted mt-1" style="font-size:.75rem;">Imagem actual — substitui ao carregar uma nova.</p>
            </div>
            <?php endif; ?>
            <input type="file" name="imagem" class="hx-input" accept="image/jpeg,image/png,image/webp,image/gif"
                   style="padding:.4rem;">
            <p class="text-muted mt-1" style="font-size:.75rem;">JPG, PNG, WEBP ou GIF — máx. 5 MB</p>
          </div>
        </div>

        <!-- URL do post (preenche depois de publicar) -->
        <div class="col-12">
          <div class="hx-form-group">
            <label class="hx-label">URL do post</label>
            <input type="url" name="url_post" class="hx-input"
                   value="<?= htmlspecialchars(fv('url_post', $post ?? null)) ?>"
                   placeholder="https://instagram.com/p/...">
            <p class="text-muted mt-1" style="font-size:.75rem;">Preenche depois de o post estar publicado na plataforma.</p>
          </div>
        </div>

        <!-- data de publicação programada -->
        <div class="col-12 col-md-6" id="wrapDataPublicacao">
          <div class="hx-form-group">
            <label class="hx-label">Data de publicação</label>
            <input type="datetime-local" name="data_publicacao" class="hx-input"
                   value="<?= htmlspecialchars(fv('data_publicacao', $post ?? null)) ?>">
            <p class="text-muted mt-1" style="font-size:.75rem;">Obrigatório se o estado for "Programado".</p>
          </div>
        </div>

      </div>

      <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn-hex btn-hex-primary">
          <i class="bi bi-floppy"></i> <?= $editando ? 'Guardar alterações' : 'Criar post' ?>
        </button>
        <a href="<?= BASE_URL ?>/painel/social" class="btn-hex btn-hex-ghost">Cancelar</a>
      </div>
    </form>
  </div>
</div>

<script>
const legendaEl   = document.querySelector('[name="legenda"]');
const charCountEl = document.getElementById('charCount');
const plataformaEl = document.querySelector('[name="plataforma"]');
const tipoEl      = document.getElementById('tipoConteudo');

const LIMITES = { instagram: 2200, tiktok: 2200, x: 280, facebook: 63206 };

const TIPOS = {
    instagram: [
        ['post',     'Post (imagem/vídeo)'],
        ['reel',     'Reel'],
        ['story',    'Story'],
        ['carousel', 'Carrossel'],
    ],
    facebook: [
        ['post',  'Post'],
        ['story', 'Story'],
        ['reel',  'Reel'],
    ],
    tiktok: [
        ['video', 'Vídeo'],
    ],
    x: [
        ['post', 'Tweet'],
    ],
};

const tipoAtual = <?= json_encode(fv('tipo_conteudo', $post ?? null, 'post')) ?>;

function atualizarTipos() {
    const plt  = plataformaEl.value;
    const opts = TIPOS[plt] || [['post', 'Post']];
    tipoEl.innerHTML = '';
    opts.forEach(([val, label]) => {
        const o = document.createElement('option');
        o.value = val;
        o.textContent = label;
        if (val === tipoAtual) o.selected = true;
        tipoEl.appendChild(o);
    });
}

function updateCount() {
    const n   = legendaEl.value.length;
    const plt = plataformaEl.value;
    const lim = LIMITES[plt] || 2200;
    charCountEl.textContent = n;
    charCountEl.style.color = n > lim ? 'var(--danger)' : '';
    if (n > lim) charCountEl.textContent += ` / ${lim} ⚠`;
}

plataformaEl?.addEventListener('change', () => { atualizarTipos(); updateCount(); });
legendaEl?.addEventListener('input', updateCount);

atualizarTipos();
updateCount();
</script>
