<?php
// ============================================================
// contactos/index.php — formulário de contacto + info da empresa
// variáveis vindas do ContactosController:
//   $errors   — array de erros de validação
//   $success  — true se o formulário foi enviado com sucesso
//   $formData — (opcional) dados preenchidos para repopular após erro
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-5 px-3 px-lg-4">
  <div class="text-center mb-5">
    <h1 class="section-title mb-2">Contacta-nos</h1>
    <p class="text-muted">Estamos aqui para ajudar. Entra em contacto connosco.</p>
  </div>

  <div class="row g-4 justify-content-center">

    <!-- formulário de contacto -->
    <div class="col-12 col-lg-5">
      <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $e): ?>
          <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>
      <?php if (isLoggedIn()): ?>
      <div class="hx-alert hx-alert-info mb-3" style="font-size:.85rem;">
        <i class="bi bi-ticket-perforated-fill"></i>
        <span>Tens conta? Usa o <a href="<?= BASE_URL ?>/conta/tickets?novo=1" style="font-weight:600;color:inherit;text-decoration:underline;">sistema de tickets</a> para acompanhar a conversa no teu painel pessoal.</span>
      </div>
      <?php endif; ?>

      <div class="hx-card p-4 p-lg-5">
        <h4 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1.5rem;">Envia uma mensagem</h4>
        <form method="POST" action="<?= BASE_URL ?>/contactos">
          <?= csrfInput() ?>
          <div class="d-flex flex-column gap-3">
            <div class="hx-form-group">
              <label class="hx-label" for="nome">Nome *</label>
              <!-- pré-preenchido com o nome do utilizador logado se existir -->
              <input type="text" id="nome" name="nome" class="hx-input" maxlength="100" data-counter autocomplete="name" value="<?= htmlspecialchars($_POST['nome'] ?? (currentUser()['nome'] ?? '')) ?>" required>
            </div>
            <div class="hx-form-group">
              <label class="hx-label" for="email">Email *</label>
              <input type="email" id="email" name="email" class="hx-input" autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? (currentUser()['email'] ?? '')) ?>" required>
            </div>
            <div class="hx-form-group">
              <label class="hx-label" for="assunto">Assunto *</label>
              <select id="assunto" name="assunto" class="hx-input" required data-outro="assunto-outro-wrap">
                <option value="">Seleccionar...</option>
                <option value="Encomenda" <?= (($_POST['assunto'] ?? '') === 'Encomenda') ? 'selected' : '' ?>>Encomenda</option>
                <option value="Reparação" <?= (($_POST['assunto'] ?? '') === 'Reparação') ? 'selected' : '' ?>>Reparação</option>
                <option value="Garantia / Devolução" <?= (($_POST['assunto'] ?? '') === 'Garantia / Devolução') ? 'selected' : '' ?>>Garantia / Devolução</option>
                <option value="Informações sobre produto" <?= (($_POST['assunto'] ?? '') === 'Informações sobre produto') ? 'selected' : '' ?>>Informações sobre produto</option>
                <option value="Parceria / B2B" <?= (($_POST['assunto'] ?? '') === 'Parceria / B2B') ? 'selected' : '' ?>>Parceria / B2B</option>
                <option value="Outro" <?= (($_POST['assunto'] ?? '') === 'Outro') ? 'selected' : '' ?>>Outro</option>
              </select>
              <div id="assunto-outro-wrap" style="display:none;margin-top:.5rem;">
                <input type="text" name="assunto_outro" class="hx-input" maxlength="200" data-counter
                       placeholder="Descreve o assunto..."
                       value="<?= htmlspecialchars($_POST['assunto_outro'] ?? '') ?>">
              </div>
            </div>
            <div class="hx-form-group">
              <label class="hx-label" for="mensagem">Mensagem *</label>
              <textarea id="mensagem" name="mensagem" class="hx-input" rows="6" maxlength="1000" data-counter required style="resize:vertical;"><?= htmlspecialchars($_POST['mensagem'] ?? '') ?></textarea>
            </div>
            <?php if (RECAPTCHA_SITE_KEY): ?>
            <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars(RECAPTCHA_SITE_KEY) ?>" data-theme="dark"></div>
            <?php endif; ?>
            <button type="submit" class="btn-hex btn-hex-primary">
              <i class="bi bi-send"></i> Enviar mensagem
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- info de contacto + horários -->
    <div class="col-12 col-lg-4">
      <div class="hx-card p-4 mb-4">
        <h5 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1.2rem;">Informações de contacto</h5>
        <div class="d-flex flex-column gap-3">
          <div class="d-flex gap-3 align-items-start">
            <div style="width:36px;height:36px;background:rgba(0,229,255,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="bi bi-envelope-fill" style="color:var(--accent);"></i>
            </div>
            <div>
              <p class="hx-label mb-0">Email</p>
              <a href="mailto:<?= MAIL_FROM ?>" style="font-size:.9rem;"><?= MAIL_FROM ?></a>
            </div>
          </div>
          <div class="d-flex gap-3 align-items-start">
            <div style="width:36px;height:36px;background:rgba(0,229,255,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="bi bi-telephone-fill" style="color:var(--accent);"></i>
            </div>
            <div>
              <p class="hx-label mb-0">Telefone</p>
              <a href="tel:+351220000000" style="font-size:.9rem;">+351 220 000 000</a>
              <p class="text-muted mb-0" style="font-size:.75rem;">Seg–Sex, 9h–18h</p>
            </div>
          </div>
          <div class="d-flex gap-3 align-items-start">
            <div style="width:36px;height:36px;background:rgba(0,229,255,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
              <i class="bi bi-geo-alt-fill" style="color:var(--accent);"></i>
            </div>
            <div>
              <p class="hx-label mb-0">Morada</p>
              <p style="font-size:.9rem;margin:0;">Rua da Tecnologia, 42<br>3810-000 Aveiro, Portugal</p>
            </div>
          </div>
        </div>
      </div>

      <div class="hx-card p-4">
        <h5 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Horário de atendimento</h5>
        <div class="d-flex flex-column gap-2" style="font-size:.9rem;">
          <div class="d-flex justify-content-between">
            <span>Segunda – Sexta</span>
            <span style="color:var(--accent);font-weight:600;">9:00 – 18:00</span>
          </div>
          <div class="d-flex justify-content-between">
            <span>Sábado</span>
            <span style="color:var(--accent);font-weight:600;">10:00 – 14:00</span>
          </div>
          <div class="d-flex justify-content-between">
            <span>Domingo</span>
            <span class="text-muted">Encerrado</span>
          </div>
        </div>
        <div class="hx-divider my-3"></div>
        <p style="font-size:.85rem;color:var(--text-dim);margin:0;">
          <i class="bi bi-chat-dots" style="color:var(--accent);"></i>
          Tempo de resposta por email: até <strong style="color:var(--text);">24 horas</strong> em dias úteis.
        </p>
      </div>
    </div>

  </div>
</div>

<?php if (RECAPTCHA_SITE_KEY): ?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
