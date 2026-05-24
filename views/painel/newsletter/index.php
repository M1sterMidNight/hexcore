<?php
// ============================================================
// painel/newsletter/index.php — lista de subscritores + envio
// variáveis: $subscribers, $errors (opcional)
// ============================================================
$pageTitle = 'Newsletter'; ?>

<?php if (isset($_GET['enviados'])): ?>
<div class="hx-alert hx-alert-success mb-4">
  <i class="bi bi-check-circle-fill"></i>
  Newsletter enviada: <strong><?= (int)$_GET['enviados'] ?></strong> entregues
  <?= $_GET['falhas'] > 0 ? ', <strong>' . (int)$_GET['falhas'] . '</strong> falhas.' : '.' ?>
</div>
<?php endif; ?>

<?php foreach ($errors ?? [] as $e): ?>
<div class="hx-alert hx-alert-danger mb-3">
  <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($e) ?>
</div>
<?php endforeach; ?>

<div class="row g-4">

  <!-- formulário de envio -->
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h2 class="pnl-card-title">Enviar newsletter</h2>
        <span class="hx-badge hx-badge-accent"><?= count($subscribers) ?> subscritores</span>
      </div>
      <div class="p-4">
        <?php if (empty($subscribers)): ?>
          <p class="text-muted">Não há subscritores activos.</p>
        <?php else: ?>
        <form method="POST" action="<?= BASE_URL ?>/painel/newsletter/enviar">
          <?= csrfInput() ?>
          <div class="hx-form-group mb-3">
            <label class="hx-label" for="nl-assunto">Assunto *</label>
            <input type="text" id="nl-assunto" name="assunto" class="hx-input" autocomplete="off" required
                   value="<?= htmlspecialchars($_POST['assunto'] ?? '') ?>"
                   placeholder="ex: Novidades de Maio — HEXCORE">
          </div>
          <div class="hx-form-group mb-4">
            <label class="hx-label" for="nl-corpo">Corpo do email *</label>
            <textarea id="nl-corpo" name="corpo" class="hx-input" rows="8" required
                      style="resize:vertical;"
                      placeholder="Escreve aqui o conteúdo da newsletter..."><?= htmlspecialchars($_POST['corpo'] ?? '') ?></textarea>
            <p class="text-muted mt-1" style="font-size:.75rem;">
              Texto simples. Parágrafos separados por linhas em branco.
            </p>
          </div>
          <button type="submit" class="btn-hex btn-hex-primary"
                  data-confirm="Enviar para <?= count($subscribers) ?> subscritores. Confirmas?">
            <i class="bi bi-send-fill"></i> Enviar para todos
          </button>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- lista de subscritores -->
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h2 class="pnl-card-title">Subscritores</h2>
        <a href="data:text/csv;charset=utf-8,Email,Data%0A<?= urlencode(implode("\n", array_map(fn($s) => $s['email'] . ',' . $s['created_at'], $subscribers))) ?>"
           download="newsletter_<?= date('Y-m-d') ?>.csv" class="btn-hex btn-hex-ghost" style="font-size:.8rem;">
          <i class="bi bi-download"></i> CSV
        </a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0" style="font-size:.88rem;">
          <thead>
            <tr class="text-muted" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;">
              <th class="px-3 py-2">Email</th>
              <th class="px-3 py-2">Subscrito em</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($subscribers)): ?>
            <tr><td colspan="2" class="text-center text-muted py-5">
              <i class="bi bi-inbox" style="font-size:2rem;display:block;margin-bottom:.5rem;"></i>
              Sem subscritores.
            </td></tr>
            <?php else: ?>
            <?php foreach ($subscribers as $s): ?>
            <tr>
              <td class="px-3 py-2"><?= htmlspecialchars($s['email']) ?></td>
              <td class="px-3 py-2 text-muted" style="font-size:.78rem;">
                <?= date('d/m/Y', strtotime($s['created_at'])) ?>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>
