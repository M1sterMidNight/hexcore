<?php
// ============================================================
// painel/configuracoes/index.php — configurações globais do site
// só admin tem acesso | variáveis: $configs (chave→valor), $redes (plataforma→linha de redes_sociais)
// ============================================================
$pageTitle = 'Configurações';

$slogans = [
    'Gaming, hardware e reparações de confiança',
    'O teu paraíso tech em Aveiro',
    'Periféricos, hardware e reparações — tudo num só lugar',
    'A loja gamer que te percebe',
    'Onde a tecnologia encontra a paixão',
];
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Configurações do Site</h1>
</div>

<?php if (isset($_GET['saved'])): ?>
<div class="hx-alert hx-alert-success mb-4">
  <i class="bi bi-check-circle-fill"></i> Configurações guardadas com sucesso.
</div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/painel/configuracoes/guardar">
  <?= csrfInput() ?>
  <div class="row g-4">

    <!-- ── coluna principal ─────────────────────────────────── -->
    <div class="col-12 col-lg-8">

      <!-- Loja -->
      <div class="pnl-card p-4 mb-4">
        <div class="d-flex align-items-center gap-2 mb-4" style="border-bottom:1px solid var(--border);padding-bottom:.9rem;">
          <i class="bi bi-shop" style="color:var(--accent);font-size:1.15rem;"></i>
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.05rem;margin:0;">Informações da Loja</h6>
        </div>
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Nome da loja</label>
              <input type="text" name="site_nome" class="hx-input"
                     value="<?= htmlspecialchars($configs['site_nome'] ?? 'HEXCORE') ?>"
                     placeholder="HEXCORE">
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label" style="display:flex;align-items:center;gap:.4rem;">
                Email de contacto
                <span title="Aparece na página de Contactos e é usado para receber mensagens do formulário de contacto." style="cursor:help;color:var(--text-muted);font-size:.78rem;"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
              </label>
              <input type="email" name="email_contacto" class="hx-input"
                     value="<?= htmlspecialchars($configs['email_contacto'] ?? '') ?>"
                     placeholder="geral@hexcore.pt">
            </div>
          </div>
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" style="display:flex;align-items:center;gap:.4rem;">
                Descrição / slogan
                <span title="Aparece no rodapé e nas meta-tags do site para SEO." style="cursor:help;color:var(--text-muted);font-size:.78rem;"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
              </label>
              <input type="text" name="site_descricao" class="hx-input"
                     value="<?= htmlspecialchars($configs['site_descricao'] ?? '') ?>"
                     placeholder="<?= htmlspecialchars($slogans[0]) ?>"
                     list="slogans-list">
              <datalist id="slogans-list">
                <?php foreach ($slogans as $s): ?>
                  <option value="<?= htmlspecialchars($s) ?>">
                <?php endforeach; ?>
              </datalist>
              <p style="font-size:.74rem;color:var(--text-muted);margin-top:.35rem;">
                <i class="bi bi-lightbulb" style="color:var(--warning);"></i>
                Sugestões: clica no campo para ver exemplos ou escreve o teu.
              </p>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Telefone</label>
              <input type="text" name="telefone" class="hx-input"
                     value="<?= htmlspecialchars($configs['telefone'] ?? '') ?>"
                     placeholder="+351 000 000 000">
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Morada</label>
              <input type="text" name="morada" class="hx-input"
                     value="<?= htmlspecialchars($configs['morada'] ?? '') ?>"
                     placeholder="Rua Exemplo, 123 — Aveiro">
            </div>
          </div>
        </div>
      </div>

      <!-- Dados Fiscais -->
      <div class="pnl-card p-4 mb-4">
        <div class="d-flex align-items-center gap-2 mb-4" style="border-bottom:1px solid var(--border);padding-bottom:.9rem;">
          <i class="bi bi-receipt" style="color:var(--accent);font-size:1.15rem;"></i>
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.05rem;margin:0;">Dados Fiscais / Faturação</h6>
          <span title="Estes dados aparecem em todas as faturas enviadas aos clientes." style="cursor:help;color:var(--text-muted);"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
        </div>
        <div class="row g-3">
          <div class="col-12 col-md-8">
            <div class="hx-form-group">
              <label class="hx-label">Nome / Razão Social</label>
              <input type="text" name="empresa_nome" class="hx-input"
                     value="<?= htmlspecialchars($configs['empresa_nome'] ?? EMPRESA_NOME) ?>"
                     placeholder="<?= htmlspecialchars(EMPRESA_NOME) ?>">
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="hx-form-group">
              <label class="hx-label">NIF</label>
              <input type="text" name="empresa_nif" class="hx-input"
                     value="<?= htmlspecialchars($configs['empresa_nif'] ?? EMPRESA_NIF) ?>"
                     placeholder="<?= htmlspecialchars(EMPRESA_NIF) ?>">
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="hx-form-group">
              <label class="hx-label">Capital Social</label>
              <input type="text" name="empresa_capital" class="hx-input"
                     value="<?= htmlspecialchars($configs['empresa_capital'] ?? EMPRESA_CAPITAL) ?>"
                     placeholder="<?= htmlspecialchars(EMPRESA_CAPITAL) ?>">
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="hx-form-group">
              <label class="hx-label">CAE</label>
              <input type="text" name="empresa_cae" class="hx-input"
                     value="<?= htmlspecialchars($configs['empresa_cae'] ?? EMPRESA_CAE) ?>"
                     placeholder="<?= htmlspecialchars(EMPRESA_CAE) ?>">
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="hx-form-group">
              <label class="hx-label">Matrícula CRC</label>
              <input type="text" name="empresa_matricula" class="hx-input"
                     value="<?= htmlspecialchars($configs['empresa_matricula'] ?? EMPRESA_MATRICULA) ?>"
                     placeholder="<?= htmlspecialchars(EMPRESA_MATRICULA) ?>">
            </div>
          </div>
          <div class="col-12 col-md-8">
            <div class="hx-form-group">
              <label class="hx-label">IBAN</label>
              <input type="text" name="empresa_iban" class="hx-input"
                     value="<?= htmlspecialchars($configs['empresa_iban'] ?? EMPRESA_IBAN) ?>"
                     placeholder="PT50 0000 0000 0000 0000 0000 0">
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="hx-form-group">
              <label class="hx-label">Website</label>
              <input type="text" name="empresa_website" class="hx-input"
                     value="<?= htmlspecialchars($configs['empresa_website'] ?? EMPRESA_WEBSITE) ?>"
                     placeholder="<?= htmlspecialchars(EMPRESA_WEBSITE) ?>">
            </div>
          </div>
        </div>
        <div style="margin-top:.9rem;padding:.6rem .9rem;background:rgba(0,229,255,.06);border-radius:8px;border:1px solid rgba(0,229,255,.15);font-size:.78rem;color:var(--text-muted);">
          <i class="bi bi-info-circle" style="color:var(--accent);margin-right:.3rem;"></i>
          Estes dados aparecem no cabeçalho, IBAN e rodapé de todas as faturas. A morada é editada no campo acima em <strong>Informações da Loja</strong>.
        </div>
      </div>

      <!-- Envios -->
      <div class="pnl-card p-4 mb-4">
        <div class="d-flex align-items-center gap-2 mb-4" style="border-bottom:1px solid var(--border);padding-bottom:.9rem;">
          <i class="bi bi-truck" style="color:var(--accent);font-size:1.15rem;"></i>
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.05rem;margin:0;">Envios e Portes</h6>
          <span title="Estes valores são usados diretamente no checkout para calcular os portes de cada encomenda. Qualquer alteração entra em vigor imediatamente." style="cursor:help;color:var(--text-muted);font-size:.85rem;margin-left:.2rem;"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
        </div>
        <div class="row g-3">
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Custo de envio</label>
              <div style="position:relative;">
                <span style="position:absolute;left:.8rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:.9rem;">€</span>
                <input type="number" step="0.01" min="0" name="envio_custo" class="hx-input"
                       style="padding-left:1.8rem;"
                       value="<?= htmlspecialchars($configs['envio_custo'] ?? (string)PORTES_VALOR) ?>">
              </div>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">Envio grátis a partir de</label>
              <div style="position:relative;">
                <span style="position:absolute;left:.8rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:.9rem;">€</span>
                <input type="number" step="0.01" min="0" name="envio_gratis_acima" class="hx-input"
                       style="padding-left:1.8rem;"
                       value="<?= htmlspecialchars($configs['envio_gratis_acima'] ?? (string)PORTES_GRATIS_ACIMA) ?>">
              </div>
            </div>
          </div>
        </div>
        <div style="margin-top:.9rem;padding:.6rem .9rem;background:rgba(0,229,255,.06);border-radius:8px;border:1px solid rgba(0,229,255,.15);font-size:.78rem;color:var(--text-muted);">
          <i class="bi bi-info-circle" style="color:var(--accent);margin-right:.3rem;"></i>
          Estes valores afetam <strong>diretamente</strong> o checkout — o cliente vê os portes calculados em tempo real.
        </div>
      </div>

      <!-- Redes Sociais -->
      <div class="pnl-card p-4">
        <div class="d-flex align-items-center gap-2 mb-1" style="border-bottom:1px solid var(--border);padding-bottom:.9rem;">
          <i class="bi bi-share" style="color:var(--accent);font-size:1.15rem;"></i>
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.05rem;margin:0;">Redes Sociais</h6>
        </div>
        <p style="font-size:.78rem;color:var(--text-muted);margin:.75rem 0 1rem;">
          Ativa as plataformas que queres mostrar e coloca o URL do teu perfil. Os ícones aparecem automaticamente no rodapé do site.
        </p>

        <div class="d-flex flex-column gap-2">
          <?php foreach (RedeSocial::PLATAFORMAS as $key => [$nome, $icon, $cor]): ?>
          <?php
            $ativo = !empty($redes[$key]['ativo']);
            $url   = $redes[$key]['url'] ?? '';
          ?>
          <div class="social-row d-flex align-items-center gap-3"
               style="padding:.7rem 1rem;border-radius:10px;border:1px solid var(--border);background:var(--surface2);transition:opacity .2s;"
               id="row-<?= $key ?>">
            <!-- ícone + nome -->
            <div style="width:130px;display:flex;align-items:center;gap:.6rem;flex-shrink:0;">
              <i class="bi <?= $icon ?>" style="font-size:1.15rem;color:<?= $cor ?>;"></i>
              <span style="font-size:.88rem;font-weight:600;"><?= $nome ?></span>
            </div>
            <!-- toggle ativo/inativo -->
            <div class="form-check form-switch mb-0" style="flex-shrink:0;">
              <input type="hidden" name="redes[<?= $key ?>][ativo]" value="0">
              <input class="form-check-input social-toggle" type="checkbox"
                     role="switch" id="ativo-<?= $key ?>"
                     name="redes[<?= $key ?>][ativo]" value="1"
                     data-target="url-<?= $key ?>"
                     <?= $ativo ? 'checked' : '' ?>>
            </div>
            <!-- URL -->
            <div style="flex:1;min-width:0;">
              <input type="url" id="url-<?= $key ?>"
                     name="redes[<?= $key ?>][url]"
                     class="hx-input" style="font-size:.83rem;height:34px;<?= !$ativo ? 'opacity:.4;' : '' ?>"
                     value="<?= htmlspecialchars($url) ?>"
                     placeholder="https://<?= $key ?>.com/hexcore"
                     <?= !$ativo ? 'disabled' : '' ?>>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Buffer API -->
      <div class="pnl-card p-4 mt-4">
        <div class="d-flex align-items-center gap-2 mb-1" style="border-bottom:1px solid var(--border);padding-bottom:.9rem;">
          <i class="bi bi-calendar-check" style="color:var(--accent);font-size:1.15rem;"></i>
          <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.05rem;margin:0;">Buffer — Agendamento de Posts</h6>
        </div>
        <p style="font-size:.78rem;color:var(--text-muted);margin:.75rem 0 1rem;">
          Liga o painel ao <strong>Buffer</strong> para agendar publicações directamente. Cria uma conta em
          <strong>buffer.com</strong>, gera uma chave API em <em>Configurações → API</em> e copia os IDs dos canais de cada plataforma.
        </p>
        <div class="row g-3">
          <div class="col-12">
            <div class="hx-form-group">
              <label class="hx-label" style="display:flex;align-items:center;gap:.4rem;">
                Chave API (Personal Access Token)
                <span title="Gerada em buffer.com → Settings → API. Nunca partilhar — dá acesso total à conta Buffer." style="cursor:help;color:var(--text-muted);"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
              </label>
              <input type="password" name="buffer_api_key" class="hx-input"
                     value="<?= htmlspecialchars($configs['buffer_api_key'] ?? '') ?>"
                     placeholder="buf_api_...">
              <p style="font-size:.73rem;color:var(--text-muted);margin-top:.3rem;">Mantida encriptada na base de dados — nunca incluída no código.</p>
            </div>
          </div>
          <?php foreach (RedeSocial::COM_BUFFER as $key): [$nome, $icon, $cor] = RedeSocial::PLATAFORMAS[$key]; ?>
          <div class="col-12 col-md-6">
            <div class="hx-form-group">
              <label class="hx-label">
                <i class="bi <?= $icon ?>" style="color:<?= $cor ?>;"></i> <?= $nome ?> — Channel ID
              </label>
              <input type="password" name="redes[<?= $key ?>][buffer_channel_id]" class="hx-input" maxlength="47"
                     value="<?= htmlspecialchars($redes[$key]['buffer_channel_id'] ?? '') ?>"
                     placeholder="Encontrado no URL do canal em buffer.com">
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <div style="margin-top:.9rem;padding:.6rem .9rem;background:rgba(0,229,255,.06);border-radius:8px;border:1px solid rgba(0,229,255,.15);font-size:.78rem;color:var(--text-muted);">
          <i class="bi bi-info-circle" style="color:var(--accent);margin-right:.3rem;"></i>
          O Channel ID encontra-se no URL ao aceder a cada canal em <strong>buffer.com/channels</strong>. Formato: <code style="font-size:.75rem;">64abc123...</code>
        </div>
      </div>

    </div>

    <!-- ── coluna lateral ───────────────────────────────────── -->
    <div class="col-12 col-lg-4">
      <div style="position:sticky;top:80px;">

        <!-- Manutenção -->
        <div class="pnl-card p-4 mb-4">
          <div class="d-flex align-items-center gap-2 mb-4" style="border-bottom:1px solid var(--border);padding-bottom:.9rem;">
            <i class="bi bi-tools" style="color:var(--warning);font-size:1.1rem;"></i>
            <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.05rem;margin:0;">Manutenção</h6>
          </div>

          <!-- Modo Manutenção -->
          <div style="padding:.85rem 1rem;border-radius:10px;border:1px solid var(--border);background:var(--surface2);margin-bottom:.75rem;">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-cone-striped" style="color:var(--danger);font-size:1rem;"></i>
                <span style="font-size:.9rem;font-weight:600;">Modo manutenção</span>
                <span title="Quando ativo, o site público mostra uma página de 'Em manutenção' para todos os visitantes. Os utilizadores do painel continuam a ter acesso normal." style="cursor:help;color:var(--text-muted);font-size:.78rem;"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
              </div>
              <div class="form-check form-switch mb-0">
                <input type="hidden" name="modo_manutencao" value="0">
                <input class="form-check-input" type="checkbox" role="switch"
                       name="modo_manutencao" value="1"
                       <?= ($configs['modo_manutencao'] ?? '0') == '1' ? 'checked' : '' ?>>
              </div>
            </div>
            <p style="font-size:.74rem;color:var(--text-muted);margin:0 0 0 1.6rem;">
              O site fica inacessível ao público. O painel continua a funcionar normalmente.
            </p>
          </div>

          <!-- Registos Abertos -->
          <div style="padding:.85rem 1rem;border-radius:10px;border:1px solid var(--border);background:var(--surface2);margin-bottom:.75rem;">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-person-plus" style="color:var(--success);font-size:1rem;"></i>
                <span style="font-size:.9rem;font-weight:600;">Registos abertos</span>
                <span title="Quando desativado, nenhum novo utilizador consegue criar conta no site. Útil para controlar o acesso durante fases de teste." style="cursor:help;color:var(--text-muted);font-size:.78rem;"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
              </div>
              <div class="form-check form-switch mb-0">
                <input type="hidden" name="registos_abertos" value="0">
                <input class="form-check-input" type="checkbox" role="switch"
                       name="registos_abertos" value="1"
                       <?= ($configs['registos_abertos'] ?? '1') == '1' ? 'checked' : '' ?>>
              </div>
            </div>
            <p style="font-size:.74rem;color:var(--text-muted);margin:0 0 0 1.6rem;">
              Se desligado, a página de registo fica desativada.
            </p>
          </div>

          <!-- Pagamentos online -->
          <div style="padding:.85rem 1rem;border-radius:10px;border:1px solid var(--border);background:var(--surface2);">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <div class="d-flex align-items-center gap-2">
                <i class="bi bi-credit-card" style="color:var(--accent);font-size:1rem;"></i>
                <span style="font-size:.9rem;font-weight:600;">Pagamentos online</span>
                <span title="No alojamento grátis o servidor não consegue contactar o PayPal: aí convém desligar, para os clientes verem um aviso em vez de um erro." style="cursor:help;color:var(--text-muted);font-size:.78rem;"><i class="bi bi-info-circle-fill" style="font-size:.8rem;opacity:.55;"></i></span>
              </div>
              <div class="form-check form-switch mb-0">
                <input type="hidden" name="pagamentos_ativos" value="0">
                <input class="form-check-input" type="checkbox" role="switch"
                       name="pagamentos_ativos" value="1"
                       <?= ($configs['pagamentos_ativos'] ?? '1') == '1' ? 'checked' : '' ?>>
              </div>
            </div>
            <p style="font-size:.74rem;color:var(--text-muted);margin:0 0 0 1.6rem;">
              Se desligado, o checkout mostra um aviso de loja de demonstração em vez do botão do PayPal.
            </p>
          </div>
        </div>

        <!-- Guardar -->
        <button type="submit" class="btn-hex btn-hex-primary w-100" style="height:44px;font-size:.95rem;">
          <i class="bi bi-floppy"></i> Guardar configurações
        </button>
        <p style="font-size:.73rem;color:var(--text-muted);text-align:center;margin-top:.6rem;">
          As alterações entram em vigor imediatamente.
        </p>

      </div>
    </div>
  </div>
</form>

<!-- Limpeza de registos abandonados -->
<?php if (temPermissao('sistema.manutencao')): ?>
<div class="hx-card p-4 mt-4" style="border:1px solid var(--border);">
  <div class="d-flex align-items-start gap-3">
    <i class="bi bi-trash3" style="font-size:1.4rem;color:var(--danger);flex-shrink:0;margin-top:.1rem;"></i>
    <div class="flex-grow-1">
      <h6 style="font-family:'Rajdhani',sans-serif;font-weight:700;font-size:1.05rem;margin:0 0 .3rem;">Limpeza automática</h6>
      <p style="font-size:.82rem;color:var(--text-muted);margin:0 0 1rem;">
        Cancela encomendas por pagar há mais de <strong>3 horas</strong>, remove pedidos de reparação abandonados (<strong>pendente_verificacao &gt; 7 dias</strong>) e contas não verificadas vazias.
        Corre automaticamente 2× por dia — usa este botão para forçar agora.
      </p>
      <form method="POST" action="<?= BASE_URL ?>/painel/cleanup" onsubmit="return confirm('Confirmas a limpeza?');">
        <?= csrfInput() ?>
        <button type="submit" class="btn-hex btn-hex-danger" style="font-size:.85rem;padding:.4rem 1rem;">
          <i class="bi bi-trash3"></i> Forçar limpeza agora
        </button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
// toggle das redes sociais — desativa/ativa o input URL conforme o switch
document.querySelectorAll('.social-toggle').forEach(toggle => {
  const input = document.getElementById(toggle.dataset.target);
  toggle.addEventListener('change', () => {
    input.disabled = !toggle.checked;
    input.style.opacity = toggle.checked ? '1' : '0.4';
  });
});
</script>
