<?php
// ============================================================
// painel/slides/form.php — criar / editar slide da homepage
// variáveis vindas de PainelController:
//   $slide — array do slide (null se for criação)
//   $errors — array de mensagens de erro
// ============================================================

$isEdit    = !empty($slide);
$pageTitle = $isEdit ? 'Editar Slide' : 'Novo Slide';
$formAction = $isEdit
    ? BASE_URL . '/painel/slides/' . $slide['id'] . '/guardar'
    : BASE_URL . '/painel/slides/guardar';
?>
<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/slides" class="btn-hex btn-hex-ghost" style="padding:.25rem .6rem;">
    <i class="bi bi-arrow-left"></i>
  </a>
  <h1 class="pnl-page-title mb-0"><?= $isEdit ? 'Editar Slide' : 'Novo Slide' ?></h1>
</div>

<?php if (!empty($errors)): ?>
  <?php foreach ($errors as $e): ?>
    <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>
<?php endif; ?>

<div class="pnl-card p-4">
  <form method="POST" action="<?= $formAction ?>" enctype="multipart/form-data">
    <?= csrfInput() ?>

    <div class="row g-3">

      <!-- nome -->
      <div class="col-12 col-md-8">
        <div class="hx-form-group">
          <label class="hx-label" for="nome">Nome do slide *</label>
          <input type="text" id="nome" name="nome" class="hx-input" maxlength="255" data-counter required
                 value="<?= htmlspecialchars($slide['nome'] ?? '') ?>"
                 placeholder="Ex: Black Friday">
        </div>
      </div>

      <!-- ordem -->
      <div class="col-6 col-md-2">
        <div class="hx-form-group">
          <label class="hx-label" for="ordem">Ordem</label>
          <input type="number" id="ordem" name="ordem" class="hx-input" min="0" max="999"
                 value="<?= (int)($slide['ordem'] ?? 0) ?>">
        </div>
      </div>

      <!-- ativo -->
      <div class="col-6 col-md-2 d-flex align-items-end pb-1">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1"
                 <?= (!isset($slide) || $slide['ativo']) ? 'checked' : '' ?>>
          <label class="form-check-label hx-label mb-0" for="ativo">Ativo</label>
        </div>
      </div>

      <!-- subtítulo -->
      <div class="col-12">
        <div class="hx-form-group">
          <label class="hx-label" for="subtitulo">Subtítulo</label>
          <input type="text" id="subtitulo" name="subtitulo" class="hx-input" maxlength="255" data-counter
                 value="<?= htmlspecialchars($slide['subtitulo'] ?? '') ?>"
                 placeholder="Ex: Descontos até 50%">
        </div>
      </div>

      <!-- link -->
      <div class="col-12 col-md-8">
        <div class="hx-form-group">
          <label class="hx-label" for="link">Link (destino ao clicar)</label>
          <input type="text" id="link" name="link" class="hx-input" maxlength="500"
                 value="<?= htmlspecialchars($slide['link'] ?? '') ?>"
                 placeholder="Ex: /loja ou https://...">
          <p style="font-size:.75rem;color:var(--text-muted);margin-top:.3rem;">
            Caminhos relativos (ex: <code>/loja</code>) são recomendados. URLs completos para destinos externos.
          </p>
        </div>
      </div>

      <!-- texto botão -->
      <div class="col-12 col-md-4">
        <div class="hx-form-group">
          <label class="hx-label" for="texto_botao">Texto do botão</label>
          <input type="text" id="texto_botao" name="texto_botao" class="hx-input" maxlength="100" data-counter
                 value="<?= htmlspecialchars($slide['texto_botao'] ?? '') ?>"
                 placeholder="Ex: Ver oferta">
        </div>
      </div>

      <!-- imagem -->
      <div class="col-12">
        <div class="hx-form-group">
          <label class="hx-label" for="imagem">
            Imagem <?= $isEdit ? '(deixa em branco para manter a atual)' : '*' ?>
          </label>
          <?php if ($isEdit && !empty($slide['imagem'])): ?>
          <div style="margin-bottom:.75rem;">
            <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($slide['imagem']) ?>"
                 alt="Slide atual"
                 style="max-width:320px;height:auto;border-radius:8px;border:1px solid var(--border);">
            <p style="font-size:.76rem;color:var(--text-muted);margin-top:.35rem;">Imagem atual</p>
          </div>
          <?php endif; ?>
          <input type="file" id="imagem" name="imagem" class="hx-input" accept="image/*" style="padding:.4rem;">
          <p style="font-size:.75rem;color:var(--text-muted);margin-top:.3rem;">
            <i class="bi bi-image"></i> Formatos aceites: JPG, PNG, WebP. Dimensão recomendada: 1400 × 500 px.
          </p>
        </div>
      </div>

    </div>

    <div class="d-flex gap-2 mt-4">
      <button type="submit" class="btn-hex btn-hex-primary">
        <i class="bi bi-floppy"></i> <?= $isEdit ? 'Guardar alterações' : 'Criar slide' ?>
      </button>
      <a href="<?= BASE_URL ?>/painel/slides" class="btn-hex btn-hex-ghost">Cancelar</a>
    </div>
  </form>
</div>
