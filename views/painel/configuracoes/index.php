<?php
// ============================================================
// painel/configuracoes/index.php — configurações globais do site
// só admin tem acesso (requireRole(ROLE_ADMIN) no controller)
// variáveis: $configs (array chave→valor da tabela configuracoes)
// ============================================================
$pageTitle = 'Configurações'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Configurações do Site</h1>
</div>

<!-- mensagem de sucesso após guardar — o controller faz redirect com ?saved=1 -->
<?php if (isset($_GET['saved'])): ?>
<div class="hx-alert hx-alert-success mb-4"><i class="bi bi-check-circle-fill"></i> Configurações guardadas com sucesso.</div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/painel/configuracoes/guardar">
  <?= csrfInput() ?>
  <div class="row g-3">
    <!-- coluna principal — loja, envios e redes sociais -->
    <div class="col-12 col-lg-8">
      <!-- informações gerais da loja — aparecem no rodapé, páginas de contacto, etc. -->
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Loja</h6>
        <div class="row g-3">
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label">Nome da loja</label>
              <!-- ?? 'HEXCORE' é o valor padrão se a chave não existir na tabela configuracoes -->
              <input type="text" name="site_nome" class="hx-input" value="<?= htmlspecialchars($configs['site_nome'] ?? 'HEXCORE') ?>">
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label">Descrição / slogan</label>
              <input type="text" name="site_descricao" class="hx-input" value="<?= htmlspecialchars($configs['site_descricao'] ?? '') ?>">
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Email de contacto</label>
              <input type="email" name="email_contacto" class="hx-input" value="<?= htmlspecialchars($configs['email_contacto'] ?? '') ?>">
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Telefone</label>
              <input type="text" name="telefone" class="hx-input" value="<?= htmlspecialchars($configs['telefone'] ?? '') ?>">
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label">Morada</label>
              <input type="text" name="morada" class="hx-input" value="<?= htmlspecialchars($configs['morada'] ?? '') ?>">
            </div>
          </div>
        </div>
      </div>

      <!-- regras de envio — o CheckoutController usa estes valores para calcular portes -->
      <div class="pnl-card p-4 mb-3">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Envios</h6>
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Custo de envio (€)</label>
              <input type="number" step="0.01" name="envio_custo" class="hx-input" value="<?= htmlspecialchars($configs['envio_custo'] ?? '4.99') ?>">
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Envio grátis acima de (€)</label>
              <!-- quando o total do carrinho >= este valor os portes ficam a 0 -->
              <input type="number" step="0.01" name="envio_gratis_acima" class="hx-input" value="<?= htmlspecialchars($configs['envio_gratis_acima'] ?? '50') ?>">
            </div>
          </div>
        </div>
      </div>

      <!-- redes sociais — aparecem no rodapé do site público -->
      <div class="pnl-card p-4">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Redes sociais</h6>
        <div class="row g-3">
          <?php foreach (['instagram'=>'Instagram','facebook'=>'Facebook','twitter'=>'X / Twitter','youtube'=>'YouTube'] as $k => $l): ?>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label"><?= $l ?></label>
              <!-- chave no formato social_instagram, social_facebook, etc. -->
              <input type="url" name="social_<?=$k?>" class="hx-input" value="<?= htmlspecialchars($configs['social_'.$k] ?? '') ?>" placeholder="https://...">
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- coluna lateral sticky — controlos de modo de manutenção e registos -->
    <div class="col-12 col-lg-4">
      <div class="pnl-card p-4 mb-3" style="position:sticky;top:80px;">
        <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;margin-bottom:1rem;">Manutenção</h6>
        <!-- modo manutenção bloqueia o acesso ao site público para visitantes normais -->
        <label class="d-flex align-items-center gap-2 mb-3">
          <input type="checkbox" name="modo_manutencao" <?= ($configs['modo_manutencao'] ?? '0') == '1' ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Modo manutenção</span>
        </label>
        <!-- registos_abertos=0 impede novos registos no site — útil para controlar acesso -->
        <label class="d-flex align-items-center gap-2 mb-4">
          <input type="checkbox" name="registos_abertos" <?= ($configs['registos_abertos'] ?? '1') == '1' ? 'checked' : '' ?> style="width:18px;height:18px;">
          <span>Registos abertos</span>
        </label>
        <button type="submit" class="btn-hex btn-hex-primary w-100"><i class="bi bi-floppy"></i> Guardar configurações</button>
      </div>
    </div>
  </div>
</form>
