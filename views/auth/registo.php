<?php
// ============================================================
// auth/registo.php — formulário de criação de conta
// variáveis vindas do AuthController::registoForm():
//   $errors   — array de strings de erro
//   $formData — array com nome/email para repopular após erro
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">

      <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/" class="hx-logo" style="font-size:2rem;">HEX<span>CORE</span></a>
        <h2 class="mt-3" style="font-size:1.5rem;">Criar conta</h2>
        <p class="text-muted" style="font-size:.88rem;">Junta-te à comunidade HEXCORE</p>
      </div>

      <!-- erros de validação — email já existe, password fraca, etc. -->
      <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $e): ?>
          <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <div class="hx-card p-4">
        <form method="POST" action="<?= BASE_URL ?>/registo" novalidate>
          <?= csrfInput() ?>

          <div class="hx-form-group">
            <label class="hx-label" for="nome">Nome completo</label>
            <input type="text" id="nome" name="nome" class="hx-input" maxlength="100" data-counter
                   value="<?= htmlspecialchars($formData['nome'] ?? '') ?>"
                   placeholder="João Silva" required autocomplete="name">
          </div>

          <div class="hx-form-group">
            <label class="hx-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="hx-input"
                   value="<?= htmlspecialchars($formData['email'] ?? '') ?>"
                   placeholder="email@exemplo.pt" required autocomplete="email">
          </div>

          <div class="hx-form-group">
            <label class="hx-label" for="password">Password</label>
            <div class="position-relative">
              <input type="password" id="password" name="password" class="hx-input"
                     placeholder="Mínimo 6 caracteres" required autocomplete="new-password"
                     style="padding-right:2.5rem;" oninput="checkStrength(this.value)">
              <button type="button" class="btn position-absolute end-0 top-50 translate-middle-y pe-2 border-0 bg-transparent text-muted"
                      onclick="togglePass('password', this)">
                <i class="bi bi-eye"></i>
              </button>
            </div>
            <!-- barra visual de força da password — actualizada pelo checkStrength() -->
            <div id="strength-bar" style="height:3px;border-radius:2px;margin-top:6px;background:var(--border);transition:background .3s,width .3s;width:0%;"></div>
            <small id="strength-label" class="text-muted" style="font-size:.75rem;"></small>
          </div>

          <div class="hx-form-group">
            <label class="hx-label" for="confirm">Confirmar password</label>
            <input type="password" id="confirm" name="confirm" class="hx-input"
                   placeholder="Repete a password" required autocomplete="new-password">
          </div>

          <div class="hx-form-group">
            <label class="hx-check-label d-flex align-items-center gap-2" style="cursor:pointer;">
              <input type="checkbox" name="aceita_termos" id="aceita_termos" required style="flex-shrink:0;">
              <span style="font-size:.82rem;line-height:1.5;">
                Li e aceito os <a href="<?= BASE_URL ?>/termos" target="_blank">Termos e Condições</a>
                e a <a href="<?= BASE_URL ?>/privacidade" target="_blank">Política de Privacidade</a>.
                Os meus dados são tratados exclusivamente para a prestação do serviço (RGPD).
              </span>
            </label>
          </div>

          <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center">
            <i class="bi bi-person-plus"></i> Criar conta
          </button>
        </form>
      </div>

      <p class="text-center text-muted mt-3" style="font-size:.88rem;">
        Já tens conta? <a href="<?= BASE_URL ?>/login">Entrar</a>
      </p>

    </div>
  </div>
</div>

<script>
function togglePass(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.innerHTML = inp.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
}

// barra de força da password — 5 critérios simples
function checkStrength(val) {
  const bar   = document.getElementById('strength-bar');
  const label = document.getElementById('strength-label');
  if (!bar) return;
  let score = 0;
  if (val.length >= 6)  score++;
  if (val.length >= 10) score++;
  if (/[A-Z]/.test(val)) score++;
  if (/[0-9]/.test(val)) score++;
  if (/[^a-zA-Z0-9]/.test(val)) score++;
  const levels = [
    { pct: '20%', color: 'var(--danger)',  text: 'Muito fraca' },
    { pct: '40%', color: 'var(--danger)',  text: 'Fraca' },
    { pct: '60%', color: 'var(--warning)', text: 'Razoável' },
    { pct: '80%', color: 'var(--info)',    text: 'Boa' },
    { pct: '100%',color: 'var(--success)', text: 'Excelente' },
  ];
  const l = levels[score - 1] || { pct: '0%', color: 'var(--border)', text: '' };
  bar.style.width = l.pct; bar.style.background = l.color;
  label.textContent = val.length ? l.text : '';
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
