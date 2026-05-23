<?php
// ============================================================
// reparacoes/index.php — formulário público de pedido de reparação
// funciona para guests E para utilizadores logados
// variáveis vindas do ReparacaoController:
//   $errors  — erros de validação
//   $success — mensagem de confirmação (só para guests — logados são redireccionados)
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-5 px-3 px-lg-4">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">
      <div class="text-center mb-5">
        <i class="bi bi-tools" style="font-size:3rem;color:var(--accent);"></i>
        <h1 class="section-title mt-3 mb-2">Serviço de Reparação</h1>
        <p class="text-muted">Reparamos o teu equipamento com qualidade e rapidez. Preenche o formulário e entraremos em contacto.</p>
      </div>

      <!-- aviso de login — se estiver logado pode acompanhar o estado na conta -->
      <?php if (!isLoggedIn()): ?>
      <div class="hx-alert hx-alert-info mb-4">
        <i class="bi bi-info-circle"></i>
        Para acompanhar o estado da tua reparação, <a href="<?= BASE_URL ?>/login?redirect=/reparacoes">inicia sessão</a> ou <a href="<?= BASE_URL ?>/registo">cria uma conta</a>.
      </div>
      <?php endif; ?>

      <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $e): ?>
          <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <!-- mensagem de sucesso — só aparece para guests (logados são redireccionados para /conta/reparacoes) -->
      <?php if (!empty($success)): ?>
        <div class="hx-alert hx-alert-success mb-4"><i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <div class="hx-card p-4 p-lg-5">
        <form method="POST" action="<?= BASE_URL ?>/reparacoes/submeter">
          <?= csrfInput() ?>
          <div class="row g-3">

            <!-- campos de contacto — só para guests (logados já têm os dados na sessão) -->
            <?php if (!isLoggedIn()): ?>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Nome *</label>
                <input type="text" name="nome" class="hx-input" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" required>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Email *</label>
                <input type="email" name="email" class="hx-input" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Contacto telefónico</label>
                <input type="tel" name="contacto" class="hx-input" maxlength="20" value="<?= htmlspecialchars($_POST['contacto'] ?? '') ?>">
              </div>
            </div>
            <?php endif; ?>

            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Tipo de dispositivo *</label>
                <select name="tipo_dispositivo" class="hx-input" required>
                  <option value="">Seleccionar...</option>
                  <?php $tipos = ['Computador portátil','Computador de secretária','Smartphone','Tablet','Consola','Impressora','Monitor','Outro']; ?>
                  <?php foreach ($tipos as $t): ?>
                  <option value="<?= $t ?>" <?= (($_POST['tipo_dispositivo'] ?? '') === $t) ? 'selected' : '' ?>><?= $t ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Marca *</label>
                <input type="text" name="marca" class="hx-input" maxlength="100" placeholder="Ex: Asus, Samsung..." value="<?= htmlspecialchars($_POST['marca'] ?? '') ?>" required>
              </div>
            </div>

            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Modelo *</label>
                <input type="text" name="modelo" class="hx-input" maxlength="100" placeholder="Ex: VivoBook 15, Galaxy S22..." value="<?= htmlspecialchars($_POST['modelo'] ?? '') ?>" required>
              </div>
            </div>

            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label">Descrição do problema *</label>
                <textarea name="problema_descrito" class="hx-input" rows="5" maxlength="1000" data-counter placeholder="Descreve em detalhe o problema que o dispositivo apresenta..." required style="resize:vertical;"><?= htmlspecialchars($_POST['problema_descrito'] ?? '') ?></textarea>
              </div>
            </div>

            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label">Observações adicionais</label>
                <textarea name="observacoes" class="hx-input" rows="3" maxlength="500" data-counter placeholder="Garantia, histórico de reparações, outros detalhes relevantes..." style="resize:vertical;"><?= htmlspecialchars($_POST['observacoes'] ?? '') ?></textarea>
              </div>
            </div>
          </div>

          <div class="hx-divider my-4"></div>

          <!-- aviso de diagnóstico gratuito -->
          <div class="d-flex align-items-center gap-3 p-3 mb-4" style="background:var(--surface2);border-radius:8px;border-left:3px solid var(--accent);">
            <i class="bi bi-info-circle-fill" style="color:var(--accent);font-size:1.2rem;flex-shrink:0;"></i>
            <p class="mb-0" style="font-size:.85rem;color:var(--text-dim);">
              Após submissão, a nossa equipa técnica irá avaliar o dispositivo e apresentar um orçamento. O diagnóstico inicial é <strong style="color:var(--text);">gratuito</strong>.
            </p>
          </div>

          <?php if (RECAPTCHA_SITE_KEY): ?>
          <div class="mb-3">
            <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars(RECAPTCHA_SITE_KEY) ?>" data-theme="dark"></div>
          </div>
          <?php endif; ?>

          <button type="submit" class="btn-hex btn-hex-primary w-100">
            <i class="bi bi-send"></i> Submeter pedido de reparação
          </button>
        </form>
      </div>

      <!-- 3 vantagens do serviço -->
      <div class="row g-3 mt-4">
        <div class="col-12 col-md-4">
          <div class="hx-card p-4 text-center">
            <i class="bi bi-search" style="font-size:2rem;color:var(--accent);"></i>
            <h6 class="mt-2 mb-1" style="font-family:'Rajdhani',sans-serif;font-weight:700;">Diagnóstico gratuito</h6>
            <p class="text-muted mb-0" style="font-size:.8rem;">Avaliação do problema sem custos</p>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="hx-card p-4 text-center">
            <i class="bi bi-shield-check" style="font-size:2rem;color:var(--accent);"></i>
            <h6 class="mt-2 mb-1" style="font-family:'Rajdhani',sans-serif;font-weight:700;">Garantia 90 dias</h6>
            <p class="text-muted mb-0" style="font-size:.8rem;">Em todas as reparações realizadas</p>
          </div>
        </div>
        <div class="col-12 col-md-4">
          <div class="hx-card p-4 text-center">
            <i class="bi bi-clock" style="font-size:2rem;color:var(--accent);"></i>
            <h6 class="mt-2 mb-1" style="font-family:'Rajdhani',sans-serif;font-weight:700;">Prazo rápido</h6>
            <p class="text-muted mb-0" style="font-size:.8rem;">A maioria das reparações em 48-72h</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (RECAPTCHA_SITE_KEY): ?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
