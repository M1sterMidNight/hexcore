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
                <label class="hx-label" for="nome">Nome *</label>
                <input type="text" id="nome" name="nome" class="hx-input" autocomplete="name" value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>" required>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label" for="email">Email *</label>
                <input type="email" id="email" name="email" class="hx-input" autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
              </div>
            </div>
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label" for="contacto">Contacto telefónico</label>
                <input type="tel" id="contacto" name="contacto" class="hx-input" maxlength="20" autocomplete="tel" value="<?= htmlspecialchars($_POST['contacto'] ?? '') ?>">
              </div>
            </div>
            <?php endif; ?>

            <!-- Método de entrega -->
            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label" for="metodo-presencial">Método de entrega *</label>
                <div class="d-flex flex-column flex-sm-row gap-2 mt-1">
                  <label class="hx-entrega-option flex-fill" style="cursor:pointer;padding:.75rem 1rem;border:1px solid var(--border);border-radius:8px;display:flex;align-items:center;gap:.75rem;">
                    <input type="radio" id="metodo-presencial" name="metodo_entrega" value="presencial" <?= (($_POST['metodo_entrega'] ?? 'presencial') === 'presencial') ? 'checked' : '' ?> style="accent-color:var(--accent);">
                    <div>
                      <div style="font-weight:600;font-size:.9rem;"><i class="bi bi-shop" style="color:var(--accent);"></i> Entregar em loja</div>
                      <div style="font-size:.78rem;color:var(--text-muted);">Trás o equipamento à nossa loja</div>
                    </div>
                  </label>
                  <label class="hx-entrega-option flex-fill" style="cursor:pointer;padding:.75rem 1rem;border:1px solid var(--border);border-radius:8px;display:flex;align-items:center;gap:.75rem;">
                    <input type="radio" id="metodo-correio" name="metodo_entrega" value="correio" <?= (($_POST['metodo_entrega'] ?? '') === 'correio') ? 'checked' : '' ?> style="accent-color:var(--accent);">
                    <div>
                      <div style="font-weight:600;font-size:.9rem;"><i class="bi bi-box-seam" style="color:var(--accent);"></i> Envio por correio</div>
                      <div style="font-size:.78rem;color:var(--text-muted);">Envia o equipamento para a nossa morada</div>
                    </div>
                  </label>
                </div>
              </div>
            </div>

            <!-- Tipo de dispositivo — carregado da BD -->
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label" for="sel-tipo">Tipo de dispositivo *</label>
                <?php
                  $dbRep   = getDB();
                  $tiposDB = $dbRep->query('SELECT id, nome FROM reparacao_tipos WHERE ativo=1 ORDER BY ordem, nome')->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <select id="sel-tipo" name="tipo_dispositivo" class="hx-input" required>
                  <option value="">Seleccionar...</option>
                  <?php foreach ($tiposDB as $t): ?>
                  <option value="<?= htmlspecialchars($t['nome']) ?>" data-id="<?= $t['id'] ?>"
                          <?= (($_POST['tipo_dispositivo'] ?? '') === $t['nome']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($t['nome']) ?>
                  </option>
                  <?php endforeach; ?>
                  <option value="Outro" <?= (($_POST['tipo_dispositivo'] ?? '') === 'Outro') ? 'selected' : '' ?>>Outro</option>
                </select>
              </div>
            </div>

            <!-- Marca — carregada via AJAX conforme o tipo -->
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label" for="sel-marca">Marca *</label>
                <select id="sel-marca" class="hx-input" disabled>
                  <option value="">Selecciona primeiro o tipo...</option>
                </select>
                <div id="marca-outro-wrap" style="display:none;margin-top:.5rem;">
                  <input type="text" id="marca-outro-input" class="hx-input" maxlength="100"
                         placeholder="Escreve a marca..." value="<?= htmlspecialchars($_POST['marca'] ?? '') ?>">
                </div>
                <input type="hidden" name="marca" id="marca-hidden" value="<?= htmlspecialchars($_POST['marca'] ?? '') ?>">
              </div>
            </div>

            <!-- Modelo — carregado via AJAX conforme a marca -->
            <div class="col-12 col-md-6">
              <div class="hx-form-group">
                <label class="hx-label" for="sel-modelo">Modelo *</label>
                <select id="sel-modelo" class="hx-input" disabled>
                  <option value="">Selecciona primeiro a marca...</option>
                </select>
                <div id="modelo-outro-wrap" style="display:none;margin-top:.5rem;">
                  <input type="text" id="modelo-outro-input" class="hx-input" maxlength="100"
                         placeholder="Escreve o modelo..." value="<?= htmlspecialchars($_POST['modelo'] ?? '') ?>">
                </div>
                <input type="hidden" name="modelo" id="modelo-hidden" value="<?= htmlspecialchars($_POST['modelo'] ?? '') ?>">
              </div>
            </div>

            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label" for="problema_descrito">Descrição do problema *</label>
                <textarea id="problema_descrito" name="problema_descrito" class="hx-input" rows="5" maxlength="1000" data-counter placeholder="Descreve em detalhe o problema que o dispositivo apresenta..." required style="resize:vertical;"><?= htmlspecialchars($_POST['problema_descrito'] ?? '') ?></textarea>
              </div>
            </div>

            <div class="col-12">
              <div class="hx-form-group">
                <label class="hx-label" for="observacoes">Observações adicionais</label>
                <textarea id="observacoes" name="observacoes" class="hx-input" rows="3" maxlength="500" data-counter placeholder="Garantia, histórico de reparações, outros detalhes relevantes..." style="resize:vertical;"><?= htmlspecialchars($_POST['observacoes'] ?? '') ?></textarea>
              </div>
            </div>
          </div>

          <div class="hx-divider my-4"></div>

          <!-- aviso de diagnóstico gratuito -->
          <div class="d-flex align-items-center gap-3 p-3 mb-4" style="background:var(--surface2);border-radius:8px;border-left:3px solid var(--accent);">
            <i class="bi bi-info-circle-fill" style="color:var(--accent);font-size:1.2rem;flex-shrink:0;"></i>
            <p class="mb-0" style="font-size:.85rem;color:var(--text-dim);">
              Após recebermos o equipamento, realizamos um diagnóstico rápido por <strong style="color:var(--text);">20€</strong>.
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
            <h6 class="mt-2 mb-1" style="font-family:'Rajdhani',sans-serif;font-weight:700;">Diagnóstico rápido — 20€</h6>
            <p class="text-muted mb-0" style="font-size:.8rem;">Realizado rapidamente após entrega do equipamento</p>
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
            <p class="text-muted mb-0" style="font-size:.8rem;">A maioria das reparações em 2 a 3 dias úteis após aceitação do orçamento</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (RECAPTCHA_SITE_KEY): ?>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<?php endif; ?>
<script>
(function(){
  const BASE     = '<?= BASE_URL ?>';
  const selTipo  = document.getElementById('sel-tipo');
  const selMarca = document.getElementById('sel-marca');
  const selMod   = document.getElementById('sel-modelo');

  async function loadMarcas(tipoId) {
    selMarca.innerHTML = '<option value="">A carregar...</option>';
    selMarca.disabled  = true;
    selMod.innerHTML   = '<option value="">Selecciona primeiro a marca...</option>';
    selMod.disabled    = true;
    hide('marca-outro-wrap'); hide('modelo-outro-wrap');
    if (!tipoId) { selMarca.innerHTML = '<option value="">Selecciona primeiro o tipo...</option>'; return; }
    const data = await fetch(`${BASE}/reparacoes/marcas?tipo_id=${tipoId}`).then(r => r.json());
    selMarca.innerHTML = '<option value="">Seleccionar marca...</option>';
    data.forEach(m => addOpt(selMarca, m.nome, m.id));
    selMarca.disabled = false;
  }

  async function loadModelos(marcaId) {
    selMod.innerHTML = '<option value="">A carregar...</option>';
    selMod.disabled  = true;
    hide('modelo-outro-wrap');
    if (!marcaId) { selMod.innerHTML = '<option value="">Selecciona primeiro a marca...</option>'; return; }
    const data = await fetch(`${BASE}/reparacoes/modelos?marca_id=${marcaId}`).then(r => r.json());
    selMod.innerHTML = '<option value="">Seleccionar modelo...</option>';
    data.forEach(m => addOpt(selMod, m.nome, m.id));
    selMod.disabled = false;
  }

  function addOpt(sel, label, id) {
    const o = document.createElement('option');
    o.value = label; o.dataset.id = id; o.textContent = label;
    sel.appendChild(o);
  }

  function hide(id) { const el = document.getElementById(id); if (el) el.style.display = 'none'; }
  function show(id) { const el = document.getElementById(id); if (el) el.style.display = 'block'; }

  selTipo.addEventListener('change', () => {
    const tipoId = selTipo.selectedOptions[0]?.dataset?.id || 0;
    document.getElementById('marca-hidden').value = '';
    document.getElementById('modelo-hidden').value = '';
    loadMarcas(tipoId);
  });

  selMarca.addEventListener('change', () => {
    const val    = selMarca.value;
    const marcaId = selMarca.selectedOptions[0]?.dataset?.id || 0;
    const outroInput = document.getElementById('marca-outro-input');

    if (val === 'Outro') {
      show('marca-outro-wrap');
      outroInput.required = true;
      document.getElementById('marca-hidden').value  = '';
      document.getElementById('modelo-hidden').value = 'Outro';
      selMod.innerHTML = '<option value="">N/A para "Outro"</option>';
      selMod.disabled  = true;
      hide('modelo-outro-wrap');
    } else {
      hide('marca-outro-wrap');
      outroInput.required = false;
      document.getElementById('marca-hidden').value  = val;
      document.getElementById('modelo-hidden').value = '';
      loadModelos(marcaId);
    }
  });

  document.getElementById('marca-outro-input').addEventListener('input', function() {
    document.getElementById('marca-hidden').value = this.value;
  });

  selMod.addEventListener('change', () => {
    const val = selMod.value;
    const outroInput = document.getElementById('modelo-outro-input');
    if (val === 'Outro') {
      show('modelo-outro-wrap');
      outroInput.required = true;
      document.getElementById('modelo-hidden').value = '';
    } else {
      hide('modelo-outro-wrap');
      outroInput.required = false;
      document.getElementById('modelo-hidden').value = val;
    }
  });

  document.getElementById('modelo-outro-input').addEventListener('input', function() {
    document.getElementById('modelo-hidden').value = this.value;
  });
})();
</script>
<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
