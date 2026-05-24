<?php
// ============================================================
// painel/social/form.php — formulário criar/editar post social
// variáveis: $post (null=criar), $errors
// ============================================================

$editando  = !empty($post);
$pageTitle = $editando ? 'Editar post' : 'Novo post social';
$action    = $editando
    ? BASE_URL . '/painel/social/' . $post['id'] . '/guardar'
    : BASE_URL . '/painel/social/guardar';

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
            <select name="plataforma" id="plataformaEl" class="hx-input" required style="height:40px;">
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
            <select name="status" id="statusEl" class="hx-input" required style="height:40px;">
              <?php
              $estados = [
                  'agora'      => 'Publicar agora',
                  'rascunho'   => 'Rascunho',
                  'programado' => 'Programado',
                  'publicado'  => 'Publicado',
              ];
              $defaultSt = in_array($selSt, ['erro']) ? 'rascunho' : $selSt;
              foreach ($estados as $val => $label):
              ?>
              <option value="<?= $val ?>" <?= $defaultSt === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- data de publicação programada (só visível quando "Programado") -->
        <div class="col-12 col-md-6" id="wrapDataPublicacao">
          <div class="hx-form-group">
            <label class="hx-label">Data de publicação</label>
            <input type="datetime-local" name="data_publicacao" id="dataPublicacaoEl" class="hx-input"
                   value="<?= htmlspecialchars(fv('data_publicacao', $post ?? null)) ?>">
            <p class="text-muted mt-1" style="font-size:.75rem;">Obrigatório se o estado for "Programado".</p>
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
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label class="hx-label mb-0">Legenda / Texto *</label>
              <button type="button" class="btn-hex btn-hex-ghost emoji-trigger"
                      data-target="legendaEl" style="padding:.15rem .4rem;font-size:.85rem;" title="Inserir emoji">
                😀
              </button>
            </div>
            <textarea name="legenda" id="legendaEl" class="hx-input" rows="6" required
                      placeholder="Texto que vai aparecer na publicação..."
                      style="resize:vertical;"><?= htmlspecialchars(fv('legenda', $post ?? null)) ?></textarea>
            <div class="text-end text-muted mt-1" style="font-size:.75rem;">
              <span id="charCount">0 / 2200</span>
            </div>
          </div>
        </div>

        <!-- primeiro comentário (só Instagram) -->
        <div class="col-12" id="wrapPrimeiroComentario" style="display:none;">
          <div class="hx-form-group">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label class="hx-label mb-0">Primeiro comentário <span class="text-muted" style="font-size:.75rem;">(opcional)</span></label>
              <button type="button" class="btn-hex btn-hex-ghost emoji-trigger"
                      data-target="primeiroComentarioEl" style="padding:.15rem .4rem;font-size:.85rem;" title="Inserir emoji">
                😀
              </button>
            </div>
            <textarea name="primeiro_comentario" id="primeiroComentarioEl" class="hx-input" rows="3"
                      placeholder="Hashtags ou menções no primeiro comentário..."
                      style="resize:vertical;"><?= htmlspecialchars(fv('primeiro_comentario', $post ?? null)) ?></textarea>
            <div class="d-flex justify-content-between mt-1" style="font-size:.75rem;">
              <span class="text-muted">Publicado automaticamente como primeiro comentário (apenas Instagram).</span>
              <span id="commentCount" class="text-muted">0 caracteres</span>
            </div>
          </div>
        </div>

        <!-- média: imagem ou vídeo -->
        <div class="col-12">
          <div class="hx-form-group">
            <label class="hx-label" id="mediaLabel">Imagem / Vídeo</label>
            <?php if ($editando && !empty($post['imagem'])): ?>
            <?php $ext = strtolower(pathinfo($post['imagem'], PATHINFO_EXTENSION)); ?>
            <div class="mb-2">
              <?php if (in_array($ext, ['mp4', 'mov', 'avi', 'webm'])): ?>
              <video src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($post['imagem']) ?>"
                     controls style="max-height:120px;border-radius:4px;border:1px solid var(--border);"></video>
              <?php else: ?>
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($post['imagem']) ?>"
                   alt="Média actual" style="max-height:120px;border-radius:4px;border:1px solid var(--border);">
              <?php endif; ?>
              <p class="text-muted mt-1" style="font-size:.75rem;">Ficheiro actual — substitui ao carregar um novo.</p>
            </div>
            <?php endif; ?>
            <input type="file" name="media" id="mediaInput" class="hx-input"
                   accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/quicktime,video/webm"
                   style="padding:.4rem;">
            <p class="text-muted mt-1" style="font-size:.75rem;" id="mediaHint">Imagens: JPG, PNG, WebP, GIF — máx. 5 MB &nbsp;|&nbsp; Vídeos: MP4, MOV — máx. 500 MB</p>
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
const legendaEl         = document.getElementById('legendaEl');
const charCountEl       = document.getElementById('charCount');
const primeiroComEl     = document.getElementById('primeiroComentarioEl');
const commentCountEl    = document.getElementById('commentCount');
const plataformaEl      = document.getElementById('plataformaEl');
const tipoEl            = document.getElementById('tipoConteudo');
const statusEl          = document.getElementById('statusEl');
const wrapData          = document.getElementById('wrapDataPublicacao');
const wrapComment       = document.getElementById('wrapPrimeiroComentario');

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
    atualizarMedia();
    atualizarComentario();
}

function atualizarMedia() {
    const tipo  = tipoEl.value;
    const label = document.getElementById('mediaLabel');
    // reel e vídeo TikTok são sempre vídeo; os outros aceitam imagem ou vídeo
    const soVideo = (tipo === 'reel' || tipo === 'video');
    label.textContent = soVideo ? 'Vídeo' : 'Imagem / Vídeo';
}

function atualizarComentario() {
    wrapComment.style.display = plataformaEl.value === 'instagram' ? '' : 'none';
}

function atualizarData() {
    wrapData.style.display = statusEl.value === 'programado' ? '' : 'none';
}

function renderCount(el, countEl, n, lim) {
    countEl.textContent = `${n} / ${lim}`;
    countEl.style.color = n > lim ? 'var(--danger)' : n > lim * 0.9 ? 'var(--warning)' : '';
}

function updateCount() {
    const plt = plataformaEl.value;
    const lim = LIMITES[plt] || 2200;
    renderCount(legendaEl, charCountEl, legendaEl.value.length, lim);
}

function updateCommentCount() {
    renderCount(primeiroComEl, commentCountEl, primeiroComEl.value.length, 2200);
}

plataformaEl?.addEventListener('change', () => { atualizarTipos(); updateCount(); });
tipoEl?.addEventListener('change', atualizarMedia);
statusEl?.addEventListener('change', atualizarData);
legendaEl?.addEventListener('input', updateCount);
primeiroComEl?.addEventListener('input', updateCommentCount);

atualizarTipos();
atualizarData();
updateCount();
updateCommentCount();

// ── Emoji picker ──────────────────────────────────────────────
const EMOJIS = [
  // smileys & emoção
  '😀','😂','🤣','😍','🥰','😎','🥳','😊','😁','😆','😅','🤩','😘','🤗','😜',
  '😢','😭','😤','😡','🤔','😮','😱','🙄','😴','🤒','🫡','🫶','🙏','💀','👻',
  // mãos & pessoas
  '👍','👎','👏','🙌','💪','🤝','✌️','🤞','👋','🫂','🤌','💅','🫰',
  // corações & símbolos
  '❤️','🧡','💛','💚','💙','💜','🖤','🤍','💔','❤️‍🔥','💯','✨','🔥','⚡','💫','🌟','⭐','🎉','🎊','🏆',
  // natureza
  '🌈','☀️','🌙','🌊','🌸','🌺','🌻','🍀','🌿','🌴',
  // objetos & tech
  '📱','💻','🎮','📷','🎵','🎶','🎯','🚀','💡','🔧','📦','🛒','💰','💎','🔑',
  // comida
  '🍕','🍔','🍦','☕','🍺','🥂','🍾',
  // gestos extras
  '🫠','😇','🤯','🥴','🤑','😏','🧐',
];

const pickerHtml = `<div id="emojiPicker" style="
  display:none;position:absolute;z-index:1000;background:var(--card);
  border:1px solid var(--border);border-radius:8px;padding:8px;
  width:280px;max-height:200px;overflow-y:auto;
  box-shadow:0 4px 20px rgba(0,0,0,.4);line-height:1.4;font-size:1.3rem;">
  ${EMOJIS.map(e => `<span class="ep" style="cursor:pointer;padding:2px 3px;border-radius:4px;display:inline-block;" title="${e}">${e}</span>`).join('')}
</div>`;
document.body.insertAdjacentHTML('beforeend', pickerHtml);

const picker     = document.getElementById('emojiPicker');
let   pickerTarget = null;

document.querySelectorAll('.emoji-trigger').forEach(btn => {
    btn.addEventListener('click', e => {
        e.stopPropagation();
        const targetId = btn.dataset.target;
        pickerTarget = document.getElementById(targetId);

        // posiciona o picker junto ao botão
        const rect = btn.getBoundingClientRect();
        picker.style.top  = (rect.bottom + window.scrollY + 4) + 'px';
        picker.style.left = Math.min(rect.left + window.scrollX, window.innerWidth - 300) + 'px';
        picker.style.display = picker.style.display === 'none' ? 'block' : 'none';
    });
});

picker.addEventListener('click', e => {
    const span = e.target.closest('.ep');
    if (!span || !pickerTarget) return;
    const emoji = span.textContent;
    const start = pickerTarget.selectionStart;
    const end   = pickerTarget.selectionEnd;
    pickerTarget.value = pickerTarget.value.slice(0, start) + emoji + pickerTarget.value.slice(end);
    pickerTarget.selectionStart = pickerTarget.selectionEnd = start + emoji.length;
    pickerTarget.focus();
    picker.style.display = 'none';
    // actualiza contador
    if (pickerTarget === legendaEl) updateCount();
    else updateCommentCount();
});

// hover highlight
picker.addEventListener('mouseover', e => { if (e.target.classList.contains('ep')) e.target.style.background = 'var(--hover)'; });
picker.addEventListener('mouseout',  e => { if (e.target.classList.contains('ep')) e.target.style.background = ''; });

// fechar ao clicar fora
document.addEventListener('click', () => { picker.style.display = 'none'; });
</script>
