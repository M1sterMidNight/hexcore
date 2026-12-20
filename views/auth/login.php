<?php
// ============================================================
// auth/login.php — formulário de login
// variáveis vindas do AuthController::loginForm():
//   $errors   — array de strings de erro (vazio se não houve submissão)
//   $formData — array com 'email' para repopular o campo após erro
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">

      <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/" class="hx-logo" style="font-size:2rem;">HEX<span>CORE</span></a>
        <h2 class="mt-3" style="font-size:1.5rem;">Bem-vindo de volta</h2>
        <p class="text-muted" style="font-size:.88rem;">Entra na tua conta</p>
      </div>

      <!-- erros de validação — credenciais inválidas, conta bloqueada, etc. -->
      <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $e): ?>
          <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <div class="hx-card p-4">
        <form method="POST" action="<?= BASE_URL ?>/login" novalidate>
          <?= csrfInput() ?>

          <div class="hx-form-group">
            <label class="hx-label" for="email">Email</label>
            <!-- repopula o email se houver erro para não ter de escrever de novo -->
            <input type="email" id="email" name="email" class="hx-input"
                   value="<?= htmlspecialchars($formData['email'] ?? '') ?>"
                   placeholder="email@exemplo.pt" required autocomplete="email">
          </div>

          <div class="hx-form-group">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <label class="hx-label mb-0" for="password">Password</label>
              <a href="<?= BASE_URL ?>/recuperar-password" class="text-muted" style="font-size:.8rem;">Esqueceste-te?</a>
            </div>
            <div class="position-relative">
              <input type="password" id="password" name="password" class="hx-input"
                     placeholder="••••••••" required autocomplete="current-password" style="padding-right:2.5rem;">
              <!-- botão do olho para mostrar/ocultar a password -->
              <button type="button" class="btn position-absolute end-0 top-50 translate-middle-y pe-2 border-0 bg-transparent text-muted"
                      onclick="togglePass('password', this)">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center mt-2">
            <i class="bi bi-box-arrow-in-right"></i> Entrar
          </button>
        </form>
      </div>

      <p class="text-center text-muted mt-3" style="font-size:.88rem;">
        <?php if (registosAbertos()): ?>
        Não tens conta?
        <a href="<?= BASE_URL ?>/registo">Registar agora</a>
        <?php else: ?>
        Os registos de novas contas estão fechados de momento.
        <?php endif; ?>
      </p>

    </div>
  </div>
</div>

<script>
// mostra/oculta a password — reutilizado no registo e no editar perfil
function togglePass(id, btn) {
  const inp = document.getElementById(id);
  if (inp.type === 'password') {
    inp.type = 'text';
    btn.innerHTML = '<i class="bi bi-eye-slash"></i>';
  } else {
    inp.type = 'password';
    btn.innerHTML = '<i class="bi bi-eye"></i>';
  }
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
