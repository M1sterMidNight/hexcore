<?php
$ivaValor   = round($total * IVA_TAXA / (1 + IVA_TAXA), 2);
$baseSemIva = round($total - $ivaValor, 2);
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-4" style="max-width:940px;">
  <h1 class="section-title mb-4">Finalizar Compra</h1>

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
    <div class="col-12 col-lg-7">
      <form method="POST" action="<?= BASE_URL ?>/checkout" id="checkout-form" novalidate>
        <?= csrfInput() ?>

        <!-- Dados pessoais -->
        <?php $temDadosPessoais = !empty($userData['nif']) || !empty($userData['contacto']); ?>
        <div class="hx-card p-4 mb-3">
          <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1.2rem;">Dados pessoais</h5>

          <input type="hidden" name="nome" value="<?= htmlspecialchars($userData['nome']) ?>">

          <!-- card resumo — visível quando NIF/contacto já estão guardados -->
          <div id="card-dados-pessoais" <?= !$temDadosPessoais ? 'style="display:none;"' : '' ?>>
            <div style="display:flex;align-items:center;gap:1rem;padding:.75rem 1rem;background:var(--surface2);border-radius:8px;border:1px solid var(--accent);">
              <i class="bi bi-person-check-fill" style="color:var(--accent);font-size:1.2rem;flex-shrink:0;"></i>
              <div style="flex:1;min-width:0;">
                <div style="font-size:.9rem;font-weight:600;"><?= htmlspecialchars($userData['nome']) ?></div>
                <div style="font-size:.8rem;color:var(--text-muted);">
                  <?php
                  $partes = [];
                  if (!empty($userData['nif']))      $partes[] = 'NIF: ' . htmlspecialchars($userData['nif']);
                  if (!empty($userData['contacto'])) $partes[] = htmlspecialchars($userData['contacto']);
                  echo implode(' &nbsp;·&nbsp; ', $partes);
                  ?>
                </div>
              </div>
              <button type="button" onclick="editarDadosPessoais()"
                      class="btn-hex btn-hex-ghost" style="padding:.25rem .65rem;font-size:.82rem;flex-shrink:0;">
                <i class="bi bi-pencil"></i> Editar
              </button>
            </div>
          </div>

          <!-- formulário — aberto se não há dados, oculto se já existem -->
          <div id="form-dados-pessoais" <?= $temDadosPessoais ? 'style="display:none;"' : '' ?>>
            <div class="row g-3 mt-1">
              <div class="col-6">
                <label class="hx-label" for="inp-nif">NIF <small class="text-muted">(para a fatura)</small></label>
                <input type="text" name="nif" id="inp-nif" class="hx-input" autocomplete="off"
                       value="<?= htmlspecialchars($userData['nif'] ?? '') ?>"
                       placeholder="000000000" maxlength="9">
              </div>
              <div class="col-6">
                <label class="hx-label" for="inp-contacto-num">Contacto</label>
                <?php
                  $contactoRaw = $userData['contacto'] ?? '';
                  $prefixos = ['+351','+34','+44','+33','+49','+39','+31','+55','+1'];
                  $prefSaved = '+351'; $numSaved = $contactoRaw;
                  foreach ($prefixos as $p) {
                    if (str_starts_with($contactoRaw, $p)) { $prefSaved = $p; $numSaved = trim(substr($contactoRaw, strlen($p))); break; }
                  }
                ?>
                <input type="hidden" name="contacto" id="inp-contacto">
                <div class="d-flex gap-1">
                  <select id="inp-contacto-prefix" class="hx-input" style="width:95px;flex-shrink:0;padding:.45rem .3rem;">
                    <option value="+351" <?= $prefSaved==='+351'?'selected':'' ?>>🇵🇹 +351</option>
                    <option value="+34"  <?= $prefSaved==='+34' ?'selected':'' ?>>🇪🇸 +34</option>
                    <option value="+44"  <?= $prefSaved==='+44' ?'selected':'' ?>>🇬🇧 +44</option>
                    <option value="+33"  <?= $prefSaved==='+33' ?'selected':'' ?>>🇫🇷 +33</option>
                    <option value="+49"  <?= $prefSaved==='+49' ?'selected':'' ?>>🇩🇪 +49</option>
                    <option value="+39"  <?= $prefSaved==='+39' ?'selected':'' ?>>🇮🇹 +39</option>
                    <option value="+31"  <?= $prefSaved==='+31' ?'selected':'' ?>>🇳🇱 +31</option>
                    <option value="+55"  <?= $prefSaved==='+55' ?'selected':'' ?>>🇧🇷 +55</option>
                    <option value="+1"   <?= $prefSaved==='+1'  ?'selected':'' ?>>🇺🇸 +1</option>
                  </select>
                  <input type="tel" id="inp-contacto-num" class="hx-input" inputmode="numeric"
                         pattern="[0-9 ]*" maxlength="9" autocomplete="tel-national"
                         placeholder="912 345 678"
                         value="<?= htmlspecialchars($numSaved) ?>"
                         oninput="this.value=this.value.replace(/[^0-9 ]/g,'')">
                </div>
              </div>
            </div>
            <label class="d-flex align-items-center gap-2 mt-3" style="cursor:pointer;font-size:.85rem;">
              <input type="checkbox" name="guardar_dados_pessoais" value="1" style="accent-color:var(--accent);" checked>
              <span>Guardar NIF e contacto no meu perfil</span>
            </label>
          </div>
        </div>

        <!-- Método de entrega -->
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
                <p style="font-size:.78rem;color:var(--success);margin:.2rem 0 0 1.7rem;">Envio grátis — encomenda acima de <?= valorCurto(portesGratisAcima()) ?>€</p>
                <?php else: ?>
                <p style="font-size:.78rem;color:var(--text-dim);margin:.2rem 0 0 1.7rem;">Envio grátis em encomendas acima de <?= valorCurto(portesGratisAcima()) ?>€</p>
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
                <p style="font-size:.78rem;color:var(--text-dim);margin:.2rem 0 0 1.7rem;"><?= htmlspecialchars(lojaMorada()) ?></p>
              </div>
            </label>
          </div>
        </div>

        <!-- Morada de envio -->
        <div class="hx-card p-4 mb-3" id="bloco-morada">
          <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1.2rem;">Morada de envio</h5>

          <?php if (!empty($moradasGuardadas)): ?>
          <!-- cards de moradas guardadas -->
          <div class="d-flex flex-column gap-2 mb-3" id="cards-moradas-envio">
            <?php foreach ($moradasGuardadas as $i => $m): ?>
            <label class="hx-entrega-option" style="cursor:pointer;">
              <input type="radio" name="morada_envio_id" value="<?= $m['id'] ?>"
                     <?= $i === 0 ? 'checked' : '' ?>
                     onchange="selecionarMorada('envio', <?= $m['id'] ?>, <?= htmlspecialchars(json_encode($m)) ?>)">
              <div class="hx-entrega-content" style="flex:1;">
                <div style="font-size:.88rem;font-weight:600;">Morada <?= $i + 1 ?></div>
                <div style="font-size:.82rem;color:var(--text-muted);">
                  <?= htmlspecialchars($m['morada']) ?>, <?= htmlspecialchars($m['codigo_postal'] ?? '') ?> <?= htmlspecialchars($m['cidade']) ?>, <?= htmlspecialchars($m['pais']) ?>
                </div>
              </div>
            </label>
            <?php endforeach; ?>
            <label class="hx-entrega-option" style="cursor:pointer;">
              <input type="radio" name="morada_envio_id" value="nova" onchange="selecionarMorada('envio', 'nova')">
              <div class="hx-entrega-content">
                <i class="bi bi-plus-circle" style="color:var(--accent);"></i>
                <span style="font-size:.88rem;">Nova morada</span>
              </div>
            </label>
          </div>
          <?php endif; ?>

          <!-- formulário de morada (oculto se morada guardada selecionada) -->
          <div id="form-morada-envio" <?= !empty($moradasGuardadas) ? 'style="display:none;"' : '' ?>>
            <div class="d-flex flex-column gap-3">
              <div class="hx-form-group">
                <label class="hx-label" for="inp-morada">Morada *</label>
                <input type="text" name="morada" id="inp-morada" class="hx-input" autocomplete="street-address" maxlength="200" data-counter
                       value="<?= htmlspecialchars($userData['morada'] ?? '') ?>"
                       placeholder="Rua, número, andar...">
              </div>
              <div class="row g-3">
                <div class="col-4">
                  <div class="hx-form-group">
                    <label class="hx-label" for="inp-cp">Cód. Postal</label>
                    <input type="text" name="codigo_postal" id="inp-cp" class="hx-input" autocomplete="postal-code"
                           value="<?= htmlspecialchars($userData['codigo_postal'] ?? '') ?>"
                           placeholder="0000-000" maxlength="8">
                  </div>
                </div>
                <div class="col-8">
                  <div class="hx-form-group">
                    <label class="hx-label" for="inp-cidade">Cidade *</label>
                    <input type="text" name="cidade" id="inp-cidade" class="hx-input" autocomplete="address-level2" maxlength="100" data-counter
                           value="<?= htmlspecialchars($userData['cidade'] ?? '') ?>"
                           placeholder="Aveiro">
                  </div>
                </div>
              </div>
              <div class="hx-form-group">
                <label class="hx-label" for="inp-pais">País</label>
                <input type="text" name="pais" id="inp-pais" class="hx-input" autocomplete="country-name" maxlength="100" data-counter
                       value="<?= htmlspecialchars($userData['pais'] ?? 'Portugal') ?>">
              </div>
            </div>
            <!-- guardar morada -->
            <label class="d-flex align-items-center gap-2 mt-3" style="cursor:pointer;font-size:.85rem;">
              <input type="checkbox" name="guardar_morada_envio" value="1" style="accent-color:var(--accent);">
              <span>Guardar esta morada para próximas encomendas</span>
            </label>
          </div>

          <!-- campos hidden preenchidos via JS quando morada guardada selecionada -->
          <?php if (!empty($moradasGuardadas)): ?>
          <input type="hidden" name="morada"        id="h-morada"  value="<?= htmlspecialchars($moradasGuardadas[0]['morada']) ?>">
          <input type="hidden" name="codigo_postal" id="h-cp"      value="<?= htmlspecialchars($moradasGuardadas[0]['codigo_postal'] ?? '') ?>">
          <input type="hidden" name="cidade"        id="h-cidade"  value="<?= htmlspecialchars($moradasGuardadas[0]['cidade']) ?>">
          <input type="hidden" name="pais"          id="h-pais"    value="<?= htmlspecialchars($moradasGuardadas[0]['pais']) ?>">
          <?php endif; ?>
        </div>

        <!-- Morada de faturação -->
        <div class="hx-card p-4 mb-3" id="bloco-faturacao-wrap">
          <h5 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;">Morada de faturação</h5>
          <label class="d-flex align-items-center gap-2 mb-3" style="cursor:pointer;font-size:.88rem;">
            <input type="checkbox" name="fat_igual_envio" id="chk-fat-igual" value="1" checked
                   style="accent-color:var(--accent);" onchange="toggleFaturacao(this.checked)">
            <span>Igual à morada de envio</span>
          </label>

          <div id="bloco-faturacao" style="display:none;">
            <?php if (!empty($moradasGuardadas)): ?>
            <div class="d-flex flex-column gap-2 mb-3">
              <?php foreach ($moradasGuardadas as $i => $m): ?>
              <label class="hx-entrega-option" style="cursor:pointer;">
                <input type="radio" name="morada_fat_id" value="<?= $m['id'] ?>"
                       <?= $i === 0 ? 'checked' : '' ?>
                       onchange="selecionarMorada('fat', <?= $m['id'] ?>, <?= htmlspecialchars(json_encode($m)) ?>)">
                <div class="hx-entrega-content" style="flex:1;">
                  <div style="font-size:.88rem;font-weight:600;">Morada <?= $i + 1 ?></div>
                  <div style="font-size:.82rem;color:var(--text-muted);">
                    <?= htmlspecialchars($m['morada']) ?>, <?= htmlspecialchars($m['codigo_postal'] ?? '') ?> <?= htmlspecialchars($m['cidade']) ?>
                  </div>
                </div>
              </label>
              <?php endforeach; ?>
              <label class="hx-entrega-option" style="cursor:pointer;">
                <input type="radio" name="morada_fat_id" value="nova" onchange="selecionarMorada('fat', 'nova')">
                <div class="hx-entrega-content">
                  <i class="bi bi-plus-circle" style="color:var(--accent);"></i>
                  <span style="font-size:.88rem;">Nova morada de faturação</span>
                </div>
              </label>
            </div>
            <?php endif; ?>

            <div id="form-morada-fat" <?= !empty($moradasGuardadas) ? 'style="display:none;"' : '' ?>>
              <div class="d-flex flex-column gap-3">
                <div class="hx-form-group">
                  <label class="hx-label" for="fat-inp-morada">Morada de faturação</label>
                  <input type="text" name="fat_morada" id="fat-inp-morada" class="hx-input" autocomplete="street-address" maxlength="200" data-counter placeholder="Rua, número...">
                </div>
                <div class="row g-3">
                  <div class="col-4">
                    <div class="hx-form-group">
                      <label class="hx-label" for="fat-inp-cp">Cód. Postal</label>
                      <input type="text" name="fat_codigo_postal" id="fat-inp-cp" class="hx-input" autocomplete="postal-code" placeholder="0000-000" maxlength="8">
                    </div>
                  </div>
                  <div class="col-8">
                    <div class="hx-form-group">
                      <label class="hx-label" for="fat-inp-cidade">Cidade</label>
                      <input type="text" name="fat_cidade" id="fat-inp-cidade" class="hx-input" autocomplete="address-level2" maxlength="100" data-counter placeholder="Lisboa">
                    </div>
                  </div>
                </div>
                <div class="hx-form-group">
                  <label class="hx-label" for="fat-inp-pais">País</label>
                  <input type="text" name="fat_pais" id="fat-inp-pais" class="hx-input" autocomplete="country-name" maxlength="100" data-counter value="Portugal">
                </div>
              </div>
              <label class="d-flex align-items-center gap-2 mt-3" style="cursor:pointer;font-size:.85rem;">
                <input type="checkbox" name="guardar_morada_fat" value="1" style="accent-color:var(--accent);">
                <span>Guardar esta morada de faturação</span>
              </label>
            </div>

            <!-- hidden preenchidos via JS quando morada guardada selecionada para faturação -->
            <?php if (!empty($moradasGuardadas)): ?>
            <input type="hidden" name="fat_morada"        id="h-fat-morada" value="<?= htmlspecialchars($moradasGuardadas[0]['morada']) ?>">
            <input type="hidden" name="fat_codigo_postal" id="h-fat-cp"     value="<?= htmlspecialchars($moradasGuardadas[0]['codigo_postal'] ?? '') ?>">
            <input type="hidden" name="fat_cidade"        id="h-fat-cidade" value="<?= htmlspecialchars($moradasGuardadas[0]['cidade']) ?>">
            <input type="hidden" name="fat_pais"          id="h-fat-pais"   value="<?= htmlspecialchars($moradasGuardadas[0]['pais']) ?>">
            <?php endif; ?>
          </div>
        </div>

        <!-- Notas -->
        <div class="hx-card p-4 mb-3">
          <div class="hx-form-group">
            <label class="hx-label" for="notas">Notas <small class="text-muted">(opcional)</small></label>
            <textarea id="notas" name="notas" class="hx-input" rows="2" maxlength="300" data-counter placeholder="Instruções especiais, referências..."></textarea>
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

        <!-- Pagamento -->
        <div class="hx-card p-4">
          <div class="d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-paypal" style="font-size:1.4rem;color:#003087;"></i>
            <span style="font-size:.85rem;color:var(--text-muted);">Pagamento seguro via PayPal</span>
          </div>
          <?php if ($semPagamentos !== ''): ?>
          <div class="hx-alert hx-alert-warning mb-0">
            <i class="bi bi-info-circle-fill"></i> <?= htmlspecialchars($semPagamentos) ?>
          </div>
          <?php else: ?>
          <div id="paypal-button-container"></div>
          <?php endif; ?>
          <div id="paypal-erro" style="display:none;color:var(--danger);font-size:.83rem;margin-top:.5rem;"></div>

          <!-- overlay de pagamento em curso -->
          <div id="paypal-overlay" style="display:none;position:fixed;inset:0;background:var(--bg);z-index:9999;display:none;flex-direction:column;align-items:center;justify-content:center;gap:1.5rem;">
            <div style="font-family:'Rajdhani',sans-serif;font-size:2rem;font-weight:700;color:var(--accent);">HEXCORE</div>
            <div id="overlay-msg" style="font-size:1rem;color:var(--text-muted);">A aguardar confirmação do pagamento...</div>
            <div style="width:48px;height:48px;border:3px solid var(--border);border-top-color:var(--accent);border-radius:50%;animation:spin .8s linear infinite;"></div>
            <p style="font-size:.78rem;color:var(--text-dim);text-align:center;max-width:300px;">Completa o pagamento na janela do PayPal.<br>Não feches esta página.</p>
          </div>
          <style>@keyframes spin{to{transform:rotate(360deg)}}</style>
          <p style="font-size:.75rem;color:var(--text-dim);text-align:center;margin:.6rem 0 0;">
            <i class="bi bi-shield-lock"></i> Os teus dados são encriptados e processados em segurança.
          </p>
        </div>

      </form>
    </div>

    <!-- Resumo -->
    <div class="col-12 col-lg-5">
      <div class="hx-card sticky-top" style="top:calc(var(--nav-h) + 1rem);padding:1.25rem;">
        <h6 style="font-family:'Rajdhani',sans-serif;margin-bottom:1rem;font-size:.85rem;letter-spacing:.06em;text-transform:uppercase;color:var(--text-muted);">
          Resumo da encomenda
        </h6>
        <?php foreach ($items as $item): ?>
        <div style="display:grid;grid-template-columns:44px 1fr auto;gap:.5rem;align-items:start;margin-bottom:.75rem;">
          <?php if ($item['imagem_principal']): ?><img src="<?= BASE_URL.'/uploads/'.htmlspecialchars($item['imagem_principal']) ?>"
               alt="" style="width:44px;height:44px;object-fit:contain;background:var(--surface2);border-radius:6px;"><?php else: ?><div style="width:44px;height:44px;background:var(--surface2);border-radius:6px;"></div><?php endif; ?>
          <div>
            <p style="font-size:.82rem;margin:0;line-height:1.35;"><?= htmlspecialchars($item['titulo']) ?></p>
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
        <div style="font-size:.75rem;color:var(--text-dim);text-align:right;margin-top:.25rem;">
          IVA incluído (23%): <span id="val-iva"><?= number_format($ivaValor, 2, ',', '.') ?></span>€
          &nbsp;·&nbsp; Base: <span id="val-base"><?= number_format($baseSemIva, 2, ',', '.') ?></span>€
        </div>
      </div>
    </div>

  </div>
</div>

<script>
const PORTES        = <?= json_encode(portesValor()) ?>;
const GRATIS_ACIMA  = <?= json_encode(portesGratisAcima()) ?>;
const IVA           = <?= json_encode(IVA_TAXA) ?>;
const subtotalBruto = <?= $subtotal - $desconto ?>;
const temMoradas    = <?= !empty($moradasGuardadas) ? 'true' : 'false' ?>;

function toggleEntrega(tipo) {
  const blocoMorada = document.getElementById('bloco-morada');
  const inpMorada   = document.getElementById('inp-morada');
  const inpCidade   = document.getElementById('inp-cidade');
  const linhaPortes = document.getElementById('linha-portes');
  const valPortes   = document.getElementById('val-portes');
  const valTotal    = document.getElementById('val-total');
  const valIva      = document.getElementById('val-iva');
  const valBase     = document.getElementById('val-base');
  const totalBtn    = document.getElementById('total-btn');
  const badgePortes = document.getElementById('badge-portes');
  const blocoFat    = document.getElementById('bloco-faturacao-wrap');

  const envio = tipo === 'envio';
  blocoMorada.style.display = envio ? '' : 'none';
  blocoFat.style.display    = envio ? '' : 'none';
  if (inpMorada) inpMorada.required = envio && !temMoradas;
  if (inpCidade) inpCidade.required = envio && !temMoradas;

  // o preço do envio mostra-se sempre na opção "Envio para morada", mesmo com "Levantar na loja" escolhido;
  // só entra no total quando o envio está escolhido
  const portesEnvio = subtotalBruto < GRATIS_ACIMA ? PORTES : 0;
  const portes = envio ? portesEnvio : 0;
  const total  = subtotalBruto + portes;
  const iva    = Math.round(total * IVA / (1 + IVA) * 100) / 100;
  const base   = Math.round((total - iva) * 100) / 100;
  const fmt    = v => v.toFixed(2).replace('.', ',');

  linhaPortes.style.display = envio ? '' : 'none';
  valPortes.innerHTML  = portes > 0 ? fmt(portes) + '€' : '<span style="color:var(--success);">Grátis</span>';
  badgePortes.innerHTML = portesEnvio > 0 ? fmt(portesEnvio) + '€' : '<span style="color:var(--success);">Grátis</span>';
  valTotal.textContent = fmt(total) + '€';
  valIva.textContent   = fmt(iva);
  valBase.textContent  = fmt(base);
  totalBtn.textContent = fmt(total);
}

function selecionarMorada(tipo, id, dados) {
  const prefixo = tipo === 'envio' ? '' : 'fat-';
  const hPrefixo = tipo === 'envio' ? 'h-' : 'h-fat-';
  const formDiv = document.getElementById('form-morada-' + (tipo === 'envio' ? 'envio' : 'fat'));

  if (id === 'nova') {
    formDiv.style.display = '';
    // limpa os hiddens para o servidor saber que é nova
    ['morada','cp','cidade','pais'].forEach(k => {
      const el = document.getElementById(hPrefixo + k);
      if (el) el.disabled = true;
    });
    const inputs = formDiv.querySelectorAll('input[type="text"]');
    inputs.forEach(i => { i.required = true; });
  } else {
    formDiv.style.display = 'none';
    // preenche os hiddens com os dados da morada selecionada
    const map = { morada: 'morada', cp: 'codigo_postal', cidade: 'cidade', pais: 'pais' };
    for (const [key, field] of Object.entries(map)) {
      const el = document.getElementById(hPrefixo + key);
      if (el) { el.value = dados[field] || ''; el.disabled = false; }
    }
  }
}

function toggleFaturacao(igual) {
  document.getElementById('bloco-faturacao').style.display = igual ? 'none' : '';
}

function editarDadosPessoais() {
  document.getElementById('card-dados-pessoais').style.display = 'none';
  document.getElementById('form-dados-pessoais').style.display = '';
}

// validação RGPD
document.getElementById('checkout-form').addEventListener('submit', function(e) {
  if (!document.getElementById('chk-rgpd').checked) {
    e.preventDefault();
    alert('Tens de aceitar os Termos e Condições para continuar.');
  }
});

// maxlength e placeholder por prefixo
const telConfig = {
  '+351': { max: 9,  ph: '912 345 678' },
  '+34':  { max: 9,  ph: '612 345 678' },
  '+44':  { max: 10, ph: '7911 123456' },
  '+33':  { max: 9,  ph: '612 345 678' },
  '+49':  { max: 11, ph: '1512 3456789' },
  '+39':  { max: 10, ph: '312 345 6789' },
  '+31':  { max: 9,  ph: '612 345 678' },
  '+55':  { max: 11, ph: '11 91234 5678' },
  '+1':   { max: 10, ph: '202 555 0123' },
};
const prefixSel = document.getElementById('inp-contacto-prefix');
const numInput  = document.getElementById('inp-contacto-num');
function updateTelConfig() {
  const cfg = telConfig[prefixSel?.value] || { max: 12, ph: '' };
  if (numInput) { numInput.maxLength = cfg.max; numInput.placeholder = cfg.ph; }
}
if (prefixSel) { prefixSel.addEventListener('change', updateTelConfig); updateTelConfig(); }

// combina prefixo + número no hidden field
function combinarContacto() {
  const prefix = document.getElementById('inp-contacto-prefix');
  const num    = document.getElementById('inp-contacto-num');
  const hidden = document.getElementById('inp-contacto');
  if (prefix && num && hidden) {
    const digits = num.value.replace(/\s/g, '');
    hidden.value = digits ? prefix.value + digits : '';
  }
}

// valida os campos obrigatórios do formulário
function validarFormulario() {
  const rgpd = document.getElementById('chk-rgpd');
  if (!rgpd?.checked) { mostrarErroPaypal('Tens de aceitar os Termos e Condições.'); return false; }
  const tipoEnvio = document.querySelector('input[name="tipo_entrega"]:checked')?.value;
  if (tipoEnvio === 'envio') {
    const moradaId  = document.querySelector('input[name="morada_envio_id"]:checked')?.value;
    const moradaTxt = document.querySelector('[name="morada"]')?.value?.trim() || '';
    // válido se: morada guardada selecionada (id numérico) OU campo de texto preenchido
    const valido = (moradaId && moradaId !== 'nova') || moradaTxt;
    if (!valido) { mostrarErroPaypal('Preenche a morada de entrega.'); return false; }
  }
  return true;
}

function mostrarErroPaypal(msg) {
  const el = document.getElementById('paypal-erro');
  if (el) { el.textContent = msg; el.style.display = 'block'; }
  setTimeout(() => { if (el) el.style.display = 'none'; }, 5000);
}
</script>

<?php if ($semPagamentos === ''): // sem pagamentos o script do PayPal não carrega e o resto dava erro ?>
<script src="https://www.paypal.com/sdk/js?client-id=<?= htmlspecialchars(PAYPAL_CLIENT_ID) ?>&currency=<?= PAYPAL_CURRENCY ?>&intent=capture&locale=pt_PT"></script>
<script>
const overlay    = document.getElementById('paypal-overlay');
const overlayMsg = document.getElementById('overlay-msg');
let encIdAtual   = null;
let erroMostrado = false; // o motivo verdadeiro já está no ecrã: o onError não o tapa com a mensagem genérica
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

// cancela a encomenda que ficou pendente a meio (ex.: o servidor não conseguiu criar a ordem no PayPal)
function cancelarEncAtual() {
  const enc = encIdAtual;
  encIdAtual = null;
  if (!enc) return Promise.resolve();
  return fetch('<?= BASE_URL ?>/checkout/cancelar-enc', {
    method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
    body: JSON.stringify({ enc_id: enc })
  }).catch(() => {});
}

function mostrarOverlay() { overlay.style.display = 'flex'; }
function esconderOverlay() { overlay.style.display = 'none'; }

paypal.Buttons({
  onClick: function(data, actions) {
    combinarContacto();
    if (!validarFormulario()) return actions.reject();
    return actions.resolve();
  },
  createOrder: async function() {
    erroMostrado = false;
    const form = document.getElementById('checkout-form');
    const data = new FormData(form);
    data.append('ajax', '1');

    const resp = await fetch('<?= BASE_URL ?>/checkout/processar-ajax', { method: 'POST', body: data });
    const r    = await resp.json().catch(() => ({ success: false, error: 'Erro de rede.' }));
    if (!r.success) { erroMostrado = true; mostrarErroPaypal(r.error || 'Erro ao criar encomenda.'); throw new Error(r.error); }
    encIdAtual = r.enc_id;

    const resp2 = await fetch('<?= BASE_URL ?>/checkout/paypal/criar-ordem', {
      method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
      body: JSON.stringify({ enc_id: r.enc_id })
    });
    const ord = await resp2.json().catch(() => ({ error: 'Erro PayPal' }));
    if (!ord.id) {
      erroMostrado = true;
      mostrarErroPaypal(ord.error || 'Erro ao contactar PayPal.');
      await cancelarEncAtual(); // sem ordem no PayPal, esta encomenda nunca vai ser paga
      throw new Error(ord.error);
    }

    mostrarOverlay();
    return ord.id;
  },
  onApprove: async function(data) {
    overlayMsg.textContent = 'A confirmar pagamento...';
    const r = await fetch('<?= BASE_URL ?>/checkout/paypal/capturar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
      body: JSON.stringify({ order_id: data.orderID })
    }).then(r => r.json()).catch(() => ({ error: 'Erro ao capturar' }));
    if (r.redirect) {
      overlayMsg.textContent = 'Pagamento confirmado! A redirecionar...';
      setTimeout(() => { window.location.href = r.redirect; }, 1000);
    } else {
      esconderOverlay();
      mostrarErroPaypal(r.error || 'Erro ao processar pagamento.');
    }
  },
  onCancel: function() {
    esconderOverlay();
    const enc = encIdAtual;
    if (enc) {
      fetch('<?= BASE_URL ?>/checkout/cancelar-enc', {
        method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
        body: JSON.stringify({ enc_id: enc })
      }).finally(() => { window.location.href = '<?= BASE_URL ?>/checkout/cancelado?enc=' + enc; });
    } else {
      window.location.href = '<?= BASE_URL ?>/checkout/cancelado';
    }
  },
  onError: function(err) {
    console.error(err);
    esconderOverlay();
    if (!erroMostrado) mostrarErroPaypal('Ocorreu um erro com o PayPal. Tenta novamente.');
    erroMostrado = false;
  },
  fundingSource: paypal.FUNDING.PAYPAL,
  style: { layout: 'vertical', color: 'gold', shape: 'rect', label: 'pay', height: 48 }
}).render('#paypal-button-container');
</script>
<?php endif; ?>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
