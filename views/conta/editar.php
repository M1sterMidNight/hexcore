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
                <label class="hx-label" for="nome">Nome completo *</label>
                <input type="text" id="nome" name="nome" class="hx-input" maxlength="100" data-counter autocomplete="name" value="<?= htmlspecialchars($userData['nome']) ?>" required>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label" for="nome_publico">
                  Nome público
                  <span title="Este é o nome que aparece publicamente nas tuas avaliações de produtos. Se deixares em branco, usamos o teu primeiro nome." style="cursor:help;color:var(--text-muted);font-size:.8rem;margin-left:.3rem;"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
                </label>
                <input type="text" id="nome_publico" name="nome_publico" class="hx-input" maxlength="50" data-counter autocomplete="off" placeholder="Ex: João S." value="<?= htmlspecialchars($userData['nome_publico'] ?? '') ?>">
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label" for="contacto">Contacto</label>
                <input type="tel" id="contacto" name="contacto" class="hx-input" maxlength="20" autocomplete="tel" value="<?= htmlspecialchars($userData['contacto'] ?? '') ?>">
              </div>
            </div>
            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label" for="morada">Morada</label>
                <input type="text" id="morada" name="morada" class="hx-input" maxlength="200" data-counter autocomplete="street-address" value="<?= htmlspecialchars($userData['morada'] ?? '') ?>">
              </div>
            </div>
            <div class="col-5">
              <div class="hx-form-group">
                <label class="hx-label" for="codigo_postal">Código Postal</label>
                <input type="text" id="codigo_postal" name="codigo_postal" class="hx-input" maxlength="8" autocomplete="postal-code" value="<?= htmlspecialchars($userData['codigo_postal'] ?? '') ?>" placeholder="0000-000">
              </div>
            </div>
            <div class="col-7">
              <div class="hx-form-group">
                <label class="hx-label" for="cidade">Cidade</label>
                <input type="text" id="cidade" name="cidade" class="hx-input" maxlength="100" data-counter autocomplete="address-level2" value="<?= htmlspecialchars($userData['cidade'] ?? '') ?>">
              </div>
            </div>
            <div class="col-6">
              <div class="hx-form-group">
                <label class="hx-label" for="pais">País</label>
                <input type="text" id="pais" name="pais" class="hx-input" maxlength="100" data-counter autocomplete="country-name" value="<?= htmlspecialchars($userData['pais'] ?? 'Portugal') ?>">
              </div>
            </div>
            <div class="col-6">
              <div class="hx-form-group">
                <label class="hx-label" for="nif">NIF</label>
                <input type="text" id="nif" name="nif" class="hx-input" autocomplete="off" value="<?= htmlspecialchars($userData['nif'] ?? '') ?>" placeholder="000000000" maxlength="9">
              </div>
            </div>
            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label" for="imagem">Foto de perfil</label>
                <?php if (!empty($userData['imagem'])): ?>
                <div style="margin-bottom:.6rem;">
                  <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($userData['imagem']) ?>" alt="Foto atual" style="width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid var(--border);">
                </div>
                <?php endif; ?>
                <input type="file" id="imagem" name="imagem" class="hx-input" accept="image/*" style="padding:.4rem;">
                <p style="font-size:.76rem;color:var(--text-muted);margin-top:.4rem;"><i class="bi bi-eye" style="margin-right:.25rem;"></i>A tua foto de perfil pode ser visível a outros utilizadores nas avaliações de produtos.</p>
              </div>
            </div>
          </div>
          <button type="submit" class="btn-hex btn-hex-primary mt-3">
            <i class="bi bi-check-lg"></i> Guardar informações
          </button>
        </form>
      </div>

      <!-- ── Moradas guardadas ─────────────────────────────────── -->
      <div class="hx-card p-4 mb-4" id="moradas">
        <h5 style="font-family:'Rajdhani',sans-serif;font-size:1.1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem;">
          <i class="bi bi-geo-alt-fill" style="color:var(--accent)"></i> Moradas guardadas
        </h5>

        <?php if (!empty($moradas)): ?>
        <div class="d-flex flex-column gap-2 mb-4">
          <?php foreach ($moradas as $i => $m): ?>
          <div style="display:flex;align-items:center;gap:1rem;padding:.75rem 1rem;background:var(--surface2);border-radius:8px;border:1px solid var(--border);">
            <i class="bi bi-house-door" style="color:var(--accent);flex-shrink:0;font-size:1.1rem;"></i>
            <div style="flex:1;min-width:0;">
              <div style="font-size:.88rem;font-weight:600;">Morada <?= $i + 1 ?></div>
              <div style="font-size:.8rem;color:var(--text-muted);">
                <?= htmlspecialchars($m['morada']) ?>,
                <?php if ($m['codigo_postal']): ?><?= htmlspecialchars($m['codigo_postal']) ?> <?php endif; ?>
                <?= htmlspecialchars($m['cidade']) ?>, <?= htmlspecialchars($m['pais']) ?>
              </div>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/conta/moradas/<?= $m['id'] ?>/eliminar"
                  onsubmit="return confirm('Eliminar esta morada?');" style="flex-shrink:0;">
              <?= csrfInput() ?>
              <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.25rem .55rem;color:var(--danger);" title="Eliminar">
                <i class="bi bi-trash3"></i>
              </button>
            </form>
          </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:1.25rem;">Ainda não tens moradas guardadas.</p>
        <?php endif; ?>

        <details style="border:1px solid var(--border);border-radius:8px;padding:.75rem 1rem;">
          <summary style="cursor:pointer;font-size:.88rem;font-weight:600;color:var(--accent);">
            <i class="bi bi-plus-circle"></i> Adicionar nova morada
          </summary>
          <form method="POST" action="<?= BASE_URL ?>/conta/moradas/adicionar" class="mt-3">
            <?= csrfInput() ?>
            <div class="row g-3">
              <div class="col-12">
                <div class="hx-form-group">
                  <label class="hx-label" for="nova-morada">Morada *</label>
                  <input type="text" id="nova-morada" name="morada" class="hx-input" autocomplete="street-address" placeholder="Rua, número, andar..." required>
                </div>
              </div>
              <div class="col-4">
                <div class="hx-form-group">
                  <label class="hx-label" for="nova-cp">Cód. Postal</label>
                  <input type="text" id="nova-cp" name="codigo_postal" class="hx-input" autocomplete="postal-code" placeholder="0000-000" maxlength="8">
                </div>
              </div>
              <div class="col-8">
                <div class="hx-form-group">
                  <label class="hx-label" for="nova-cidade">Cidade *</label>
                  <input type="text" id="nova-cidade" name="cidade" class="hx-input" autocomplete="address-level2" placeholder="Aveiro" required>
                </div>
              </div>
              <div class="col-12">
                <div class="hx-form-group">
                  <label class="hx-label" for="nova-pais">País</label>
                  <input type="text" id="nova-pais" name="pais" class="hx-input" autocomplete="country-name" value="Portugal">
                </div>
              </div>
            </div>
            <button type="submit" class="btn-hex btn-hex-primary mt-3">
              <i class="bi bi-floppy"></i> Guardar morada
            </button>
          </form>
        </details>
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
                  <label class="hx-label" for="email-atual">Email atual</label>
                  <input type="email" id="email-atual" class="hx-input" autocomplete="email" value="<?= htmlspecialchars($userData['email']) ?>" disabled style="opacity:.6;">
                </div>
              </div>
              <div class="col-12 col-md-7">
                <div class="hx-form-group">
                  <label class="hx-label" for="novo-email">Novo email</label>
                  <input type="email" id="novo-email" name="novo_email" class="hx-input" placeholder="novo@email.com" required autocomplete="email">
                </div>
              </div>
              <div class="col-12 col-md-5">
                <div class="hx-form-group">
                  <label class="hx-label" for="pass-atual-email">Password atual (confirmação)</label>
                  <input type="password" id="pass-atual-email" name="pass_atual" class="hx-input" required autocomplete="current-password">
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
            <input type="text" name="username" autocomplete="username" value="<?= htmlspecialchars(currentUser()['email']) ?>" style="display:none;" aria-hidden="true">
            <div class="row g-3">
              <div class="col-12 col-md-4">
                <div class="hx-form-group">
                  <label class="hx-label" for="pass-atual">Password atual</label>
                  <input type="password" id="pass-atual" name="pass_atual" class="hx-input" required autocomplete="current-password">
                </div>
              </div>
              <div class="col-12 col-md-4">
                <div class="hx-form-group">
                  <label class="hx-label" for="pass-nova">Nova password</label>
                  <input type="password" id="pass-nova" name="pass_nova" class="hx-input" required autocomplete="new-password" minlength="8">
                </div>
              </div>
              <div class="col-12 col-md-4">
                <div class="hx-form-group">
                  <label class="hx-label" for="pass-confirma">Repetir nova password</label>
                  <input type="password" id="pass-confirma" name="pass_confirma" class="hx-input" required autocomplete="new-password" minlength="8">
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
