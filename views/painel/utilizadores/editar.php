<?php
// ============================================================
// painel/utilizadores/editar.php — edição de conta de utilizador
// apenas altera role, departamento e estado ativo — nunca edita email/password
// variáveis: $user (row do utilizador), $departamentos (lista de departamentos)
// ============================================================
$pageTitle = 'Editar Utilizador'; ?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/utilizadores" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title">Editar: <?= htmlspecialchars($user['nome']) ?></h1>
</div>

<div class="row justify-content-center">
  <div class="col-12 col-lg-6">
    <div class="pnl-card p-4">
      <?php if (!empty($errors)): ?>
      <div class="hx-alert hx-alert-danger mb-3">
        <?php foreach ($errors as $e): ?><div><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="POST" action="<?= BASE_URL ?>/painel/utilizador/<?= $user['id'] ?>/guardar">
        <?= csrfInput() ?>
        <div class="row g-3">
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" for="nome">Nome *</label>
              <input type="text" id="nome" name="nome" class="hx-input" autocomplete="off" value="<?= htmlspecialchars($user['nome']) ?>" required>
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" for="email">Email *</label>
              <input type="email" id="email" name="email" class="hx-input" autocomplete="off" value="<?= htmlspecialchars($user['email']) ?>" required>
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" for="role">Role</label>
              <select id="role" name="role" class="hx-input">
                <?php foreach ([ROLE_CLIENTE,ROLE_TRABALHADOR,ROLE_GERENTE,ROLE_GERENTE_GERAL,ROLE_ADMIN] as $r): ?>
                <option value="<?=$r?>" <?=$user['role']===$r?'selected':''?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-12" id="row-departamento" style="<?= in_array($user['role'], [ROLE_TRABALHADOR, ROLE_GERENTE]) ? '' : 'display:none;' ?>">
            <div class="hx-form-group">
              <label class="hx-label" for="departamento_id">Departamento</label>
              <select id="departamento_id" name="departamento_id" class="hx-input">
                <option value="">Nenhum</option>
                <?php foreach ($departamentos as $d): ?>
                <option value="<?=$d['id']?>" <?=($user['departamento_id']??'')==$d['id']?'selected':''?>><?= htmlspecialchars($d['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <script>
            document.getElementById('role').addEventListener('change', function() {
              var showDept = ['trabalhador','gerente'].includes(this.value);
              document.getElementById('row-departamento').style.display = showDept ? '' : 'none';
              if (!showDept) document.getElementById('departamento_id').value = '';
            });
          </script>
          <div class="col-12">
            <label class="d-flex align-items-center gap-2">
              <input type="checkbox" name="ativo" <?=$user['ativo']?'checked':''?> style="width:18px;height:18px;">
              <span class="hx-label mb-0">Conta ativa</span>
            </label>
          </div>
          <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn-hex btn-hex-primary flex-grow-1"><i class="bi bi-floppy"></i> Guardar alterações</button>
          </div>
        </div>
      </form>

      <div class="hx-divider my-3"></div>
      <p style="font-size:.75rem;color:var(--text-dim);">Registado em: <?= date('d/m/Y H:i',strtotime($user['created_at'])) ?></p>
    </div>
  </div>
</div>
