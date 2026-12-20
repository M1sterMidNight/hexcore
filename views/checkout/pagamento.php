<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container" style="max-width:520px;padding:3rem 1rem;">
  <div class="text-center mb-4">
    <h2 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.6rem;">Confirmar pagamento</h2>
    <p class="text-muted" style="font-size:.9rem;">Encomenda #<?= $encId ?> · <strong style="color:var(--text);"><?= number_format($total, 2, ',', '.') ?>€</strong></p>
  </div>

  <div class="hx-card p-4 mb-4">
    <?php if ($semPagamentos !== ''): ?>
    <div class="hx-alert hx-alert-warning mb-0">
      <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($semPagamentos) ?>
    </div>
    <?php else: ?>
    <div id="paypal-button-container"></div>
    <?php endif; ?>
    <p style="font-size:.75rem;color:var(--text-dim);text-align:center;margin:.8rem 0 0;">
      <i class="bi bi-shield-lock"></i> Pagamento seguro via PayPal. Não guardamos dados do cartão.
    </p>
  </div>

  <div class="text-center">
    <a href="<?= BASE_URL ?>/checkout/cancelado?enc=<?= $encId ?>" style="font-size:.82rem;color:var(--text-muted);">
      <i class="bi bi-arrow-left"></i> Cancelar e voltar
    </a>
  </div>
</div>

<?php if ($semPagamentos === ''): // sem pagamentos o script do PayPal não carrega e o resto dava erro ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= htmlspecialchars(PAYPAL_CLIENT_ID) ?>&currency=<?= PAYPAL_CURRENCY ?>&intent=capture&locale=pt_PT"></script>
<script>
paypal.Buttons({
  createOrder: function() {
    return fetch('<?= BASE_URL ?>/checkout/paypal/criar-ordem', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': '<?= generateCsrfToken() ?>' },
      body: JSON.stringify({ enc_id: <?= $encId ?> })
    })
    .then(r => r.json())
    .then(d => {
      if (!d.id) throw new Error(d.error || 'Erro ao criar ordem');
      return d.id;
    });
  },
  onApprove: function(data) {
    return fetch('<?= BASE_URL ?>/checkout/paypal/capturar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': '<?= generateCsrfToken() ?>' },
      body: JSON.stringify({ order_id: data.orderID, enc_id: <?= $encId ?> })
    })
    .then(r => r.json())
    .then(d => {
      if (d.redirect) window.location.href = d.redirect;
      else alert(d.error || 'Erro ao processar pagamento.');
    });
  },
  onCancel: function() {
    window.location.href = '<?= BASE_URL ?>/checkout/cancelado?enc=<?= $encId ?>';
  },
  onError: function(err) {
    console.error(err);
    alert('Ocorreu um erro com o PayPal. Tenta novamente.');
  },
  style: {
    layout: 'vertical',
    color:  'gold',
    shape:  'rect',
    label:  'pay',
    height: 48
  }
}).render('#paypal-button-container');
</script>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
