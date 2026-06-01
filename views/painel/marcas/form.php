<?php $pageTitle = $marca ? 'Editar Marca' : 'Nova Marca'; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/marcas" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title"><?= $marca ? 'Editar: '.htmlspecialchars($marca['nome']) : 'Nova Marca' ?></h1>
</div>

<?php foreach ($errors ?? [] as $e): ?>
<div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="row g-3">
  <div class="col-12 col-lg-8">
    <form method="POST" action="<?= BASE_URL ?>/painel/marca/<?= $marca ? $marca['id'].'/guardar' : 'guardar' ?>" enctype="multipart/form-data">
      <?= csrfInput() ?>
      <div class="pnl-card p-4">
        <div class="row g-3">
          <div class="col-12">
            <label class="hx-label" for="nome">Nome *</label>
            <input type="text" id="nome" name="nome" class="hx-input" maxlength="100" autocomplete="off" value="<?= htmlspecialchars($marca['nome'] ?? '') ?>" required>
          </div>
          <div class="col-12">
            <label class="hx-label" for="website">Website</label>
            <input type="url" id="website" name="website" class="hx-input" maxlength="255" placeholder="https://..." value="<?= htmlspecialchars($marca['website'] ?? '') ?>">
          </div>
          <div class="col-12">
            <label class="hx-label" for="ordem">Ordem (menor = primeiro)</label>
            <input type="number" id="ordem" name="ordem" class="hx-input" min="0" value="<?= (int)($marca['ordem'] ?? 0) ?>">
          </div>
          <div class="col-12">
            <label class="d-flex align-items-center gap-2">
              <input type="checkbox" name="ativo" <?= ($marca['ativo'] ?? 1) ? 'checked' : '' ?> style="width:18px;height:18px;">
              <span>Marca ativa</span>
            </label>
          </div>
          <div class="col-12">
            <label class="d-flex align-items-center gap-2">
              <input type="checkbox" name="mostrar_nome" <?= ($marca['mostrar_nome'] ?? 1) ? 'checked' : '' ?> style="width:18px;height:18px;">
              <span>Mostrar nome da marca na página do produto</span>
            </label>
            <small class="text-muted d-block mt-1" style="padding-left:26px;">Aparece como badge ao lado do logo</small>
          </div>
          <div class="col-12">
            <label class="d-flex align-items-center gap-2">
              <input type="checkbox" name="clicavel" <?= ($marca['clicavel'] ?? 0) ? 'checked' : '' ?> style="width:18px;height:18px;">
              <span>Marca clicável (abre o website)</span>
            </label>
            <small class="text-muted d-block mt-1" style="padding-left:26px;">Só funciona se o campo Website estiver preenchido</small>
          </div>
          <div class="col-12">
            <label class="hx-label">Logo</label>
            <?php if (!empty($marca['logo'])): ?>
            <div class="d-flex align-items-center gap-3 mb-2">
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($marca['logo']) ?>" alt="" style="height:48px;object-fit:contain;background:var(--surface2);border-radius:6px;padding:.3rem;">
              <label class="d-flex align-items-center gap-1" style="font-size:.85rem;color:var(--danger);cursor:pointer;">
                <input type="checkbox" name="del_logo" value="1"> Remover logo
              </label>
            </div>
            <?php endif; ?>
            <input type="file" name="logo" class="hx-input" accept="image/*" style="padding:.4rem;">
            <small class="text-muted">PNG com fundo transparente recomendado · máx. 5MB</small>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-floppy"></i> Guardar</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>
