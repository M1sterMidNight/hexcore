<?php
$ivaValor  = round($total * IVA_TAXA / (1 + IVA_TAXA), 2);
$baseSemIva = round($total - $ivaValor, 2);
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-4" style="max-width:940px;">
  <h1 class="section-title mb-4">Finalizar Compra</h1>

  <!-- passos -->
  <div class="d-flex align-items-center gap-2 mb-4" style="font-size:.82rem;">
    <span class="hx-badge hx-badge-muted"><i class="bi bi-bag-check"></i> Carrinho</span>
    <i class="bi bi-chevron-right text-muted"></i>
    <span class="hx-badge hx-badge-accent"><i class="bi bi-geo-alt"></i> Entrega</span>
    <i class="bi bi-chevron-right text-muted"></i>
    <span class="text-muted"><i class="bi bi-paypal"></i> Pagamento</span>
  </div>

  <?php foreach (getFlash() as $f): ?>
  <div class="hx-alert hx-alert-<?= $f['type'] === 'error' ? 'danger' : 'success' ?> mb-3">
    <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($f['msg']) ?>
  </div>
  <?php endforeach; ?>

  <div class="row g-4">

    <!-- formulário -->
    <div class="col-12 col-lg-7">
      <form method="POST" action="<?= BASE_URL ?>/checkout" id="checkout-form" novalidate>
        <?= csrfInput() ?>

        <!-- tipo de entrega -->
        <div class="hx-card p-4 mb-3">
          <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1.2rem;">Método de entrega</h5>
          <div class="d-flex flex-column gap-2">

            <label class="hx-entrega-option" id="opt-envio">
              <input type="radio" name="tipo_entrega" value="envio" checked onchange="toggleEntrega(this.value)">
              <div class="hx-entrega-content">
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-truck" style="font-size:1.1rem;color:var(--accent);"></i>
                  <strong>Envio para morada</strong>
                  <span id="badge-portes" class="ms-auto" style="font-size:.82rem;color:var(--text-muted);">
                    <?= $portes > 0 ? number_format($portes,2,',','.') . '€' : '<span style="color:var(--success);">Grátis</span>' ?>
                  </span>
                </div>
                <?php if ($portes === 0.0): ?>
                <p style="font-size:.78rem;color:var(--success);margin:.2rem 0 0 1.7rem;">Envio grátis — encomenda acima de <?= number_format(PORTES_GRATIS_ACIMA,0,',','.') ?>€</p>
                <?php else: ?>
                <p style="font-size:.78rem;color:var(--text-dim);margin:.2rem 0 0 1.7rem;">Envio grátis em encomendas acima de <?= number_format(PORTES_GRATIS_ACIMA,0,',','.') ?>€</p>
                <?php endif; ?>
              </div>
            </label>

            <label class="hx-entrega-option" id="opt-levantamento">
              <input type="radio" name="tipo_entrega" value="levantamento" onchange="toggleEntrega(this.value)">
              <div class="hx-entrega-content">
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-shop" style="font-size:1.1rem;color:var(--accent);"></i>
                  <strong>Levantar na loja</strong>
                  <span class="ms-auto" style="font-size:.82rem;color:var(--success);">Grátis</span>
                </div>
                <p style="font-size:.78rem;color:var(--text-dim);margin:.2rem 0 0 1.7rem;"><?= LOJA_MORADA ?></p>
              </div>
            </label>

          </div>
        </div>

        <!-- morada de entrega (ocultada quando levantamento) -->
        <div class="hx-card p-4 mb-3" id="bloco-morada">
          <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1.2rem;">Morada de entrega</h5>
          <div class="d-flex flex-column gap-3">
            <div class="hx-form-group">
              <label class="hx-label">Morada *</label>
              <input type="text" name="morada" id="inp-morada" class="hx-input"
                     value="<?= htmlspecialchars($userData['morada'] ?? '') ?>"
                     placeholder="Rua, número, andar...">
            </div>
            <div class="row g-3">
              <div class="col-4">
                <div class="hx-form-group">
                  <label class="hx-label">Código Postal</label>
                  <input type="text" name="codigo_postal" class="hx-input"
                         value="<?= htmlspecialchars($userData['codigo_postal'] ?? '') ?>"
                         placeholder="0000-000" maxlength="8">
                </div>
              </div>
              <div class="col-8">
                <div class="hx-form-group">
                  <label class="hx-label">Cidade *</label>
                  <input type="text" name="cidade" id="inp-cidade" class="hx-input"
                         value="<?= htmlspecialchars($userData['cidade'] ?? '') ?>"
                         placeholder="Aveiro">
                </div>
              </div>
            </div>
            <div class="row g-3">
              <div class="col-6">
                <div class="hx-form-group">
                  <label class="hx-label">País</label>
                  <input type="text" name="pais" class="hx-input"
                         value="<?= htmlspecialchars($userData['pais'] ?? 'Portugal') ?>">
                </div>
              </div>
              <div class="col-6">
                <div class="hx-form-group">
                  <label class="hx-label">NIF <small class="text-muted">(opcional)</small></label>
                  <input type="text" name="nif" class="hx-input"
                         value="<?= htmlspecialchars($userData['nif'] ?? '') ?>"
                         placeholder="000000000" maxlength="9">
                </div>
              </div>
            </div>
            <div class="hx-form-group">
              <label class="hx-label">Contacto telefónico</label>
              <input type="tel" name="contacto" class="hx-input"
                     value="<?= htmlspecialchars($userData['contacto'] ?? '') ?>"
                     placeholder="+351 900 000 000">
            </div>
          </div>
        </div>

        <!-- notas -->
        <div class="hx-card p-4 mb-3">
          <div class="hx-form-group">
            <label class="hx-label">Notas (opcional)</label>
            <textarea name="notas" class="hx-input" rows="2" placeholder="Instruções especiais, referências..."></textarea>
          </div>
        </div>

        <!-- RGPD -->
        <div class="hx-card p-4 mb-3" style="border:1px solid rgba(0,229,255,.15);">
          <div class="d-flex flex-column gap-2">
            <label class="d-flex align-items-start gap-3" style="cursor:pointer;">
              <input type="checkbox" name="rgpd" id="chk-rgpd" style="margin-top:3px;accent-color:var(--accent);width:16px;height:16px;flex-shrink:0;" required>
              <span style="font-size:.83rem;color:var(--text-muted);">
                Li e aceito os <a href="<?= BASE_URL ?>/termos" target="_blank" style="color:var(--accent);">Termos e Condições</a>
                e a <a href="<?= BASE_URL ?>/privacidade" target="_blank" style="color:var(--accent);">Política de Privacidade</a>.
                Consinto o tratamento dos meus dados pessoais exclusivamente para a prestação do serviço de acordo com o RGPD. *
              </span>
            </label>
            <label class="d-flex align-items-start gap-3" style="cursor:pointer;">
              <input type="checkbox" name="rgpd_marketing" style="margin-top:3px;accent-color:var(--accent);width:16px;height:16px;flex-shrink:0;">
              <span style="font-size:.83rem;color:var(--text-muted);">
                Aceito receber comunicações de marketing e novidades da HEXCORE. (opcional)
              </span>
            </label>
          </div>
        </div>

        <!-- pagamento -->
        <div class="hx-card p-4">
          <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-paypal" style="font-size:1.4rem;color:#003087;"></i>
            <span style="font-size:.85rem;color:var(--text-muted);">Pagamento seguro via PayPal</span>
          </div>
          <button type="submit" class="btn-hex btn-hex-primary w-100 justify-content-center" style="font-size:1rem;" id="btn-pagar">
            <i class="bi bi-lock"></i> Pagar <span id="total-btn"><?= number_format($total, 2, ',', '.') ?></span>€
          </button>
          <p style="font-size:.75rem;color:var(--text-dim);text-align:center;margin:.6rem 0 0;">
            <i class="bi bi-shield-lock"></i> Os teus dados são encriptados e processados em segurança.
          </p>
        </div>

      </form>
    </div>

    <!-- resumo -->
    <div class="col-12 col-lg-5">
      <div class="hx-card sticky-top" style="top:calc(var(--nav-h) + 1rem);padding:1.25rem;">
        <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;font-size:.85rem;letter-spacing:.06em;text-transform:uppercase;color:var(--text-muted);">
          Resumo da encomenda
        </h6>

        <?php foreach ($items as $item): ?>
        <div style="display:grid;grid-template-columns:44px 1fr auto;gap:.5rem;align-items:start;margin-bottom:.75rem;">
          <img src="<?= $item['imagem_principal'] ? BASE_URL.'/uploads/'.htmlspecialchars($item['imagem_principal']) : '' ?>"
               alt="" style="width:44px;height:44px;object-fit:contain;background:var(--surface2);border-radius:6px;">
          <div>
            <p style="font-size:.82rem;margin:0;line-height:1.35;">
              <?= htmlspecialchars($item['titulo']) ?>
            </p>
            <p class="text-muted" style="font-size:.75rem;margin:.1rem 0 0;">x<?= $item['qt'] ?></p>
          </div>
          <span style="font-size:.88rem;font-weight:600;white-space:nowrap;text-align:right;">
            <?= number_format($item['preco_final'] * $item['qt'], 2, ',', '.') ?>€
          </span>
        </div>
        <?php endforeach; ?>

        <div class="hx-divider my-2"></div>

        <div class="d-flex justify-content-between mb-1" style="font-size:.85rem;">
          <span class="text-muted">Subtotal</span>
          <span><?= number_format($subtotal, 2, ',', '.') ?>€</span>
        </div>
        <?php if ($desconto > 0): ?>
        <div class="d-flex justify-content-between mb-1" style="font-size:.85rem;color:var(--success);">
          <span>Desconto (<?= htmlspecialchars($codigoDesconto) ?>)</span>
          <span>-<?= number_format($desconto, 2, ',', '.') ?>€</span>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between mb-1" style="font-size:.85rem;" id="linha-portes">
          <span class="text-muted">Portes de envio</span>
          <span id="val-portes">
            <?php if ($portes > 0): ?>
            <?= number_format($portes, 2, ',', '.') ?>€
            <?php else: ?>
            <span style="color:var(--success);">Grátis</span>
            <?php endif; ?>
          </span>
        </div>

        <div class="hx-divider my-2"></div>

        <div class="d-flex justify-content-between mb-1" style="font-family:'Rajdhani',sans-serif;font-size:1.1rem;font-weight:700;">
          <span>Total</span>
          <span style="color:var(--accent);" id="val-total"><?= number_format($total, 2, ',', '.') ?>€</span>
        </div>

        <!-- IVA incluído -->
        <div style="font-size:.75rem;color:var(--text-dim);text-align:right;margin-top:.25rem;">
          IVA incluído (23%): <span id="val-iva"><?= number_format($ivaValor, 2, ',', '.') ?></span>€
          &nbsp;·&nbsp; Base: <span id="val-base"><?= number_format($baseSemIva, 2, ',', '.') ?></span>€
        </div>

      </div>
    </div>

  </div>
</div>

<script>
const PORTES      = <?= PORTES_VALOR ?>;
const subtotalBruto = <?= $subtotal - $desconto ?>;

function toggleEntrega(tipo) {
  const blocoMorada  = document.getElementById('bloco-morada');
  const inpMorada    = document.getElementById('inp-morada');
  const inpCidade    = document.getElementById('inp-cidade');
  const linhaPortes  = document.getElementById('linha-portes');
  const valPortes    = document.getElementById('val-portes');
  const valTotal     = document.getElementById('val-total');
  const valIva       = document.getElementById('val-iva');
  const valBase      = document.getElementById('val-base');
  const totalBtn     = document.getElementById('total-btn');
  const badgePortes  = document.getElementById('badge-portes');

  const envio = tipo === 'envio';
  blocoMorada.style.display = envio ? '' : 'none';
  inpMorada.required = envio;
  inpCidade.required = envio;

  const portes = (envio && subtotalBruto < <?= PORTES_GRATIS_ACIMA ?>) ? PORTES : 0;
  const total  = subtotalBruto + portes;
  const iva    = Math.round(total * 0.23 / 1.23 * 100) / 100;
  const base   = Math.round((total - iva) * 100) / 100;

  const fmt = v => v.toFixed(2).replace('.', ',');

  linhaPortes.style.display = envio ? '' : 'none';
  valPortes.innerHTML  = portes > 0 ? fmt(portes) + '€' : '<span style="color:var(--success);">Grátis</span>';
  badgePortes.innerHTML = portes > 0 ? fmt(portes) + '€' : '<span style="color:var(--success);">Grátis</span>';
  valTotal.textContent = fmt(total) + '€';
  valIva.textContent   = fmt(iva);
  valBase.textContent  = fmt(base);
  totalBtn.textContent = fmt(total);
}

// validação RGPD antes de submeter
document.getElementById('checkout-form').addEventListener('submit', function(e) {
  if (!document.getElementById('chk-rgpd').checked) {
    e.preventDefault();
    alert('Tens de aceitar os Termos e Condições para continuar.');
  }
});
</script>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
