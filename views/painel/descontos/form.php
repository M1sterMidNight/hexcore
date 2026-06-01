<?php $pageTitle = $codigo ? 'Editar Código' : 'Novo Código de Desconto'; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/descontos" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title"><?= $codigo ? 'Editar: '.htmlspecialchars($codigo['codigo']) : 'Novo Código' ?></h1>
</div>

<?php foreach ($errors ?? [] as $e): ?>
<div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
<?php endforeach; ?>

<div class="row g-3">
  <div class="col-12 col-lg-7">
    <form method="POST" action="<?= BASE_URL ?>/painel/desconto/<?= $codigo ? $codigo['id'].'/guardar' : 'guardar' ?>">
      <?= csrfInput() ?>
      <div class="pnl-card p-4">
        <div class="row g-3">

          <div class="col-12">
            <label class="hx-label" for="cod">Código *</label>
            <input type="text" id="cod" name="codigo" class="hx-input" maxlength="50" autocomplete="off"
                   style="text-transform:uppercase;letter-spacing:.1em;"
                   value="<?= htmlspecialchars($codigo['codigo'] ?? '') ?>"
                   placeholder="EX: HEXCORE20" required
                   oninput="this.value=this.value.toUpperCase().replace(/\s/g,'')">
            <small class="text-muted">Só letras maiúsculas e números, sem espaços.</small>
          </div>

          <div class="col-6">
            <label class="hx-label" for="tipo">Tipo *</label>
            <select id="tipo" name="tipo" class="hx-input" required onchange="atualizarLabel()">
              <option value="percentagem" <?= ($codigo['tipo'] ?? '') === 'percentagem' ? 'selected' : '' ?>>Percentagem (%)</option>
              <option value="valor"       <?= ($codigo['tipo'] ?? '') === 'valor'       ? 'selected' : '' ?>>Valor fixo (€)</option>
            </select>
          </div>

          <div class="col-6">
            <label class="hx-label" for="desconto"><span id="label-desconto">Desconto</span> *</label>
            <input type="number" id="desconto" name="desconto" class="hx-input" min="0.01" step="0.01"
                   value="<?= htmlspecialchars($codigo['desconto'] ?? '') ?>" required>
          </div>

          <div class="col-6">
            <label class="hx-label" for="usos_max">Limite total de usos</label>
            <input type="number" id="usos_max" name="usos_max" class="hx-input" min="1"
                   value="<?= htmlspecialchars($codigo['usos_max'] ?? '') ?>"
                   placeholder="Em branco = ilimitado">
          </div>

          <div class="col-6">
            <label class="hx-label" for="usos_max_por_conta">Limite por conta</label>
            <input type="number" id="usos_max_por_conta" name="usos_max_por_conta" class="hx-input" min="1"
                   value="<?= htmlspecialchars($codigo['usos_max_por_conta'] ?? '') ?>"
                   placeholder="Em branco = ilimitado">
            <small class="text-muted">Vezes que um mesmo utilizador pode usar.</small>
          </div>

          <div class="col-12">
            <label class="hx-label" for="validade">Data de validade</label>
            <input type="date" id="validade" name="validade" class="hx-input"
                   value="<?= htmlspecialchars($codigo['validade'] ?? '') ?>"
                   min="<?= date('Y-m-d') ?>">
            <small class="text-muted">Em branco = sem validade.</small>
          </div>

          <div class="col-12">
            <label class="d-flex align-items-center gap-2">
              <input type="checkbox" name="ativo" <?= ($codigo['ativo'] ?? 1) ? 'checked' : '' ?> style="width:18px;height:18px;">
              <span>Código ativo</span>
            </label>
          </div>

          <div class="col-12">
            <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-floppy"></i> Guardar</button>
          </div>
        </div>
      </div>
    </form>
  </div>

  <?php if ($codigo): ?>
  <div class="col-12 col-lg-5">
    <div class="pnl-card p-4">
      <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Estatísticas</h6>
      <div class="d-flex justify-content-between mb-2" style="font-size:.9rem;">
        <span class="text-muted">Usos totais</span>
        <strong><?= $codigo['usos_atuais'] ?></strong>
      </div>
      <?php if ($codigo['usos_max']): ?>
      <div class="d-flex justify-content-between mb-2" style="font-size:.9rem;">
        <span class="text-muted">Restantes</span>
        <strong><?= max(0, $codigo['usos_max'] - $codigo['usos_atuais']) ?></strong>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function atualizarLabel() {
  const tipo = document.getElementById('tipo').value;
  document.getElementById('label-desconto').textContent = tipo === 'percentagem' ? 'Percentagem (%)' : 'Valor (€)';
  document.getElementById('desconto').step = tipo === 'percentagem' ? '1' : '0.01';
  document.getElementById('desconto').max  = tipo === 'percentagem' ? '100' : '';
}
atualizarLabel();
</script>
