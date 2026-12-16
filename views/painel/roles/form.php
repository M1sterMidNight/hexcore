<?php
// ============================================================
// painel/roles/form.php — criar/editar um role e as suas permissões
// variáveis: $role, $ativas (ids), $grupos (grupo => permissões), $atribuiveis (ids), $ehAdmin, $cores, $errors
// ============================================================
$novo      = !$role['id'];
$protegido = (bool)$role['protegido'];
$pageTitle = $novo ? 'Novo role' : 'Editar role'; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/roles" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;" aria-label="Voltar"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title"><?= $novo ? 'Novo role' : 'Editar: ' . htmlspecialchars($role['nome']) ?></h1>
</div>

<?php if ($errors): ?>
<div class="hx-alert hx-alert-danger mb-3">
  <?php foreach ($errors as $e): ?><div><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/painel/<?= $novo ? 'roles/guardar' : 'role/' . $role['id'] . '/guardar' ?>">
  <?= csrfInput() ?>
  <div class="row g-3">
    <div class="col-12 col-lg-4">
      <div class="pnl-card p-4">
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="nome">Nome *</label>
          <input type="text" id="nome" name="nome" class="hx-input" minlength="2" maxlength="50" value="<?= htmlspecialchars($role['nome']) ?>" required>
        </div>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="descricao">Descrição</label>
          <input type="text" id="descricao" name="descricao" class="hx-input" maxlength="255" value="<?= htmlspecialchars($role['descricao'] ?? '') ?>">
        </div>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="cor">Cor</label>
          <select id="cor" name="cor" class="hx-input">
            <?php foreach ($cores as $classe => $texto): ?>
            <option value="<?= $classe ?>" <?= $role['cor'] === $classe ? 'selected' : '' ?>><?= $texto ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($protegido): ?>
        <p class="text-muted mb-3" style="font-size:.85rem;">Este role é usado pelo sistema: o nível e as permissões não podem ser alterados.</p>
        <?php else: ?>
        <div class="hx-form-group mb-3">
          <label class="hx-label" for="nivel">Nível *</label>
          <input type="number" id="nivel" name="nivel" class="hx-input" min="1" max="<?= $ehAdmin ? NIVEL_MAXIMO - 1 : currentNivel() - 1 ?>" value="<?= (int)$role['nivel'] ?>" required>
          <p class="text-muted mb-0" style="font-size:.8rem;">Quem tem este role só gere contas de nível inferior.</p>
        </div>
        <label class="d-flex align-items-center gap-2 mb-3">
          <input type="checkbox" name="usa_departamento" <?= $role['usa_departamento'] ? 'checked' : '' ?> <?= !$novo && !$ehAdmin ? 'disabled' : '' ?> style="width:18px;height:18px;">
          <span>Limitar ao departamento da pessoa</span>
        </label>
        <?php endif; ?>
        <button type="submit" class="btn-hex btn-hex-primary w-100"><i class="bi bi-floppy"></i> Guardar</button>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <?php foreach ($grupos as $grupo => $permissoes): ?>
      <fieldset class="pnl-card p-3 mb-3">
        <legend class="pnl-card-title" style="float:none;width:auto;font-size:1rem;margin-bottom:.6rem;"><?= htmlspecialchars($grupo) ?></legend>
        <?php foreach ($permissoes as $p): $bloqueada = $protegido || !in_array((int)$p['id'], $atribuiveis, true); ?>
        <label class="d-flex align-items-center gap-2 mb-2" <?= $bloqueada ? 'style="opacity:.6;"' : '' ?>>
          <input type="checkbox" name="permissoes[]" value="<?= $p['id'] ?>" <?= in_array((int)$p['id'], $ativas, true) ? 'checked' : '' ?> <?= $bloqueada ? 'disabled' : '' ?> style="width:18px;height:18px;flex-shrink:0;">
          <span><?= htmlspecialchars($p['descricao']) ?> <small class="text-muted"><?= htmlspecialchars($p['codigo']) ?></small></span>
        </label>
        <?php endforeach; ?>
      </fieldset>
      <?php endforeach; ?>
    </div>
  </div>
</form>
