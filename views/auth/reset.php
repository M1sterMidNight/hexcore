<?php
// ============================================================
// auth/reset.php — formulário para definir a nova password
// chegou aqui via o link no email que tem o token no URL
// variáveis do AuthController::resetForm():
//   $token  — o token de reset (vem da URL, já validado no controller)
//   $errors — erros de validação (passwords não coincidem, etc.)
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">

      <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/" class="hx-logo" style="font-size:2rem;">HEX<span>CORE</span></a>
        <h2 class="mt-3" style="font-size:1.5rem;">Nova password</h2>
      </div>

      <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $e): ?>
          <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <div class="hx-card p-4">
        <form method="POST" action="<?= BASE_URL ?>/recuperar-password/reset">
          <?= csrfInput() ?>
          <!-- token enviado como campo hidden — o controller verifica na BD -->
          <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '') ?>">

          <div class="hx-form-group">
            <label class="hx-label" for="password">Nova password</label>
            <div class="position-relative">
              <input type="password" id="password" name="password" class="hx-input"
                     placeholder="Mínimo 6 caracteres" required autocomplete="new-password" style="padding-right:2.5rem;">
              <button type="button" class="btn position-absolute end-0 top-50 translate-middle-y pe-2 border-0 bg-transparent text-muted"
                      onclick="togglePass('password',this)"><i class="bi bi-eye"></i></button>
            </div>
          </div>

          <div class="hx-form-group">
            <label class="hx-label" for="confirm">Confirmar password</label>
            <input type="password" id="confirm" name="confirm" class="hx-input"
                   placeholder="Repete a nova password" required autocomplete="new-password">
          </div>

          <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center">
            <i class="bi bi-lock"></i> Definir nova password
          </button>
        </form>
      </div>

    </div>
  </div>
</div>

<script>
function togglePass(id, btn) {
  const inp = document.getElementById(id);
  inp.type = inp.type === 'password' ? 'text' : 'password';
  btn.innerHTML = inp.type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
}
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
