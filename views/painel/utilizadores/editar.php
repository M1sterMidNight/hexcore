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
      <!-- bloco de info só-leitura — email e data de registo não se alteram aqui -->
      <div class="mb-3 p-3" style="background:var(--surface2);border-radius:8px;">
        <p class="hx-label mb-0">Email</p><p style="font-size:.95rem;"><?= htmlspecialchars($user['email']) ?></p>
        <p class="hx-label mb-0">Registado em</p><p style="font-size:.85rem;color:var(--text-dim);"><?= date('d/m/Y H:i',strtotime($user['created_at'])) ?></p>
      </div>

      <form method="POST" action="<?= BASE_URL ?>/painel/utilizador/<?= $user['id'] ?>/guardar">
        <?= csrfInput() ?>
        <div class="row g-3">
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label">Role</label>
              <!-- mudar o role daqui afecta imediatamente as permissões de acesso ao painel -->
              <select name="role" class="hx-input">
                <?php foreach ([ROLE_CLIENTE,ROLE_TRABALHADOR,ROLE_GERENTE,ROLE_ADMIN] as $r): ?>
                <option value="<?=$r?>" <?=$user['role']===$r?'selected':''?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label">Departamento (trabalhadores)</label>
              <!-- departamento determina as secções do painel visíveis ao trabalhador (nav do header.php) -->
              <select name="departamento_id" class="hx-input">
                <option value="">Nenhum</option>
                <?php foreach ($departamentos as $d): ?>
                <option value="<?=$d['id']?>" <?=($user['departamento_id']??'')==$d['id']?'selected':''?>><?= htmlspecialchars($d['nome']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="col-12">
            <label class="d-flex align-items-center gap-2">
              <!-- desmarcar bloqueia o utilizador — não consegue fazer login mas a conta não é eliminada -->
              <input type="checkbox" name="ativo" <?=$user['ativo']?'checked':''?> style="width:18px;height:18px;">
              <span class="hx-label mb-0">Conta ativa</span>
            </label>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-hex btn-hex-primary w-100"><i class="bi bi-floppy"></i> Guardar alterações</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
