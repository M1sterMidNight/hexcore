<?php
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">

      <h1 class="section-title mb-4">Editar perfil</h1>

      <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $e): ?>
          <div class="hx-alert hx-alert-danger mb-3"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      <?php endif; ?>

      <!-- ── Informações pessoais ─────────────────────────────── -->
      <div class="hx-card p-4 mb-4">
        <h5 style="font-family:'Rajdhani',sans-serif;font-size:1.1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem;">
          <i class="bi bi-person-fill" style="color:var(--accent)"></i> Informações Pessoais
        </h5>
        <form method="POST" action="<?= BASE_URL ?>/conta/editar" enctype="multipart/form-data">
          <?= csrfInput() ?>
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Nome *</label>
                <input type="text" name="nome" class="hx-input" value="<?= htmlspecialchars($userData['nome']) ?>" required>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label">Contacto</label>
                <input type="tel" name="contacto" class="hx-input" value="<?= htmlspecialchars($userData['contacto'] ?? '') ?>">
              </div>
            </div>
            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label">Morada</label>
                <input type="text" name="morada" class="hx-input" value="<?= htmlspecialchars($userData['morada'] ?? '') ?>">
              </div>
            </div>
            <div class="col-5">
              <div class="hx-form-group">
                <label class="hx-label">Código Postal</label>
                <input type="text" name="codigo_postal" class="hx-input" value="<?= htmlspecialchars($userData['codigo_postal'] ?? '') ?>" placeholder="0000-000">
              </div>
            </div>
            <div class="col-7">
              <div class="hx-form-group">
                <label class="hx-label">Cidade</label>
                <input type="text" name="cidade" class="hx-input" value="<?= htmlspecialchars($userData['cidade'] ?? '') ?>">
              </div>
            </div>
            <div class="col-6">
              <div class="hx-form-group">
                <label class="hx-label">País</label>
                <input type="text" name="pais" class="hx-input" value="<?= htmlspecialchars($userData['pais'] ?? 'Portugal') ?>">
              </div>
            </div>
            <div class="col-6">
              <div class="hx-form-group">
                <label class="hx-label">NIF</label>
                <input type="text" name="nif" class="hx-input" value="<?= htmlspecialchars($userData['nif'] ?? '') ?>" placeholder="000000000" maxlength="9">
              </div>
            </div>
            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label">Foto de perfil</label>
                <input type="file" name="imagem" class="hx-input" accept="image/*" style="padding:.4rem;">
              </div>
            </div>
          </div>
          <button type="submit" class="btn-hex btn-hex-primary mt-3">
            <i class="bi bi-check-lg"></i> Guardar informações
          </button>
        </form>
      </div>

      <!-- ── Segurança ────────────────────────────────────────── -->
      <div class="hx-card p-4">
        <h5 style="font-family:'Rajdhani',sans-serif;font-size:1.1rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:.5rem;">
          <i class="bi bi-shield-lock-fill" style="color:var(--accent)"></i> Segurança
        </h5>

        <!-- Alterar email -->
        <div style="padding-bottom:1.5rem;margin-bottom:1.5rem;border-bottom:1px solid var(--border);">
          <p style="font-size:.9rem;font-weight:600;margin-bottom:1rem;color:var(--text-muted);">ALTERAR EMAIL</p>
          <form method="POST" action="<?= BASE_URL ?>/conta/editar/email">
            <?= csrfInput() ?>
            <div class="row g-3">
              <div class="col-12 col-md-5">
                <div class="hx-form-group">
                  <label class="hx-label">Email atual</label>
                  <input type="email" class="hx-input" value="<?= htmlspecialchars($userData['email']) ?>" disabled style="opacity:.6;">
                </div>
              </div>
              <div class="col-12 col-md-7">
                <div class="hx-form-group">
                  <label class="hx-label">Novo email</label>
                  <input type="email" name="novo_email" class="hx-input" placeholder="novo@email.com" required autocomplete="email">
                </div>
              </div>
              <div class="col-12 col-md-5">
                <div class="hx-form-group">
                  <label class="hx-label">Password atual (confirmação)</label>
                  <input type="password" name="pass_atual" class="hx-input" required autocomplete="current-password">
                </div>
              </div>
            </div>
            <button type="submit" class="btn-hex btn-hex-outline mt-3">
              <i class="bi bi-envelope-check"></i> Atualizar email
            </button>
          </form>
        </div>

        <!-- Alterar password -->
        <div>
          <p style="font-size:.9rem;font-weight:600;margin-bottom:1rem;color:var(--text-muted);">ALTERAR PASSWORD</p>
          <form method="POST" action="<?= BASE_URL ?>/conta/editar/password">
            <?= csrfInput() ?>
            <div class="row g-3">
              <div class="col-12 col-md-4">
                <div class="hx-form-group">
                  <label class="hx-label">Password atual</label>
                  <input type="password" name="pass_atual" class="hx-input" required autocomplete="current-password">
                </div>
              </div>
              <div class="col-12 col-md-4">
                <div class="hx-form-group">
                  <label class="hx-label">Nova password</label>
                  <input type="password" name="pass_nova" class="hx-input" required autocomplete="new-password" minlength="8">
                </div>
              </div>
              <div class="col-12 col-md-4">
                <div class="hx-form-group">
                  <label class="hx-label">Repetir nova password</label>
                  <input type="password" name="pass_confirma" class="hx-input" required autocomplete="new-password" minlength="8">
                </div>
              </div>
            </div>
            <button type="submit" class="btn-hex btn-hex-outline mt-3">
              <i class="bi bi-key-fill"></i> Alterar password
            </button>
          </form>
        </div>

      </div>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
