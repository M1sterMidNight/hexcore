<?php
// ============================================================
// auth/recuperar.php — pedido de recuperação de password
// também serve de confirmação após envio (mostra a mensagem de sucesso)
// variáveis do AuthController::recuperarForm() / recuperar():
//   $tokenInvalido — true se o token do URL não existe/expirou
//   $success       — true após enviar o email com sucesso
//   $errors        — erros de validação
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">

      <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/" class="hx-logo" style="font-size:2rem;">HEX<span>CORE</span></a>
        <h2 class="mt-3" style="font-size:1.5rem;">Recuperar password</h2>
      </div>

      <?php if (!empty($tokenInvalido)): ?>
        <!-- token expirado ou inválido — pede para solicitar de novo -->
        <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-x-circle-fill"></i>Link inválido ou expirado. Solicita um novo.</div>
      <?php elseif (!empty($success)): ?>
        <!-- IMPORTANTE: sempre mostrar a mesma mensagem mesmo que o email não exista
             para não revelar quais endereços estão registados no site -->
        <div class="hx-alert hx-alert-success mb-3">
          <i class="bi bi-check-circle-fill"></i>
          Se este email estiver registado, receberás um link para redefinir a password.
        </div>
      <?php else: ?>
        <?php if (!empty($errors)): ?>
          <?php foreach ($errors as $e): ?>
            <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i><?= htmlspecialchars($e) ?></div>
          <?php endforeach; ?>
        <?php endif; ?>
        <div class="hx-card p-4">
          <p class="text-muted mb-3" style="font-size:.88rem;">Indica o teu email e enviamos um link para redefinires a password.</p>
          <form method="POST" action="<?= BASE_URL ?>/recuperar-password">
            <?= csrfInput() ?>
            <div class="hx-form-group">
              <label class="hx-label" for="email">Email</label>
              <input type="email" id="email" name="email" class="hx-input"
                     placeholder="email@exemplo.pt" required autocomplete="email">
            </div>
            <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center">
              <i class="bi bi-envelope"></i> Enviar link
            </button>
          </form>
        </div>
      <?php endif; ?>

      <p class="text-center text-muted mt-3" style="font-size:.88rem;">
        <a href="<?= BASE_URL ?>/login"><i class="bi bi-arrow-left"></i> Voltar ao login</a>
      </p>

    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
