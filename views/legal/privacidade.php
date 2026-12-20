<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5" style="max-width:800px;">
  <h1 class="section-title mb-2">Política de Privacidade</h1>
  <p class="text-muted mb-5" style="font-size:.85rem;">Última atualização: <?= date('d/m/Y') ?> — Em conformidade com o RGPD (Regulamento UE 2016/679)</p>

  <div class="hx-card p-4 p-lg-5 d-flex flex-column gap-4" style="font-size:.92rem;line-height:1.75;">

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">1. Responsável pelo Tratamento</h5>
      <p>A HEXCORE é a entidade responsável pelo tratamento dos dados pessoais recolhidos através deste website. Contacto: <a href="mailto:<?= MAIL_FROM ?>" style="color:var(--accent);"><?= MAIL_FROM ?></a>.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">2. Dados Recolhidos</h5>
      <p>Recolhemos os dados estritamente necessários para a prestação do serviço:</p>
      <ul style="padding-left:1.2rem;">
        <li>Nome, endereço de email e password (para criação de conta)</li>
        <li>Morada, código postal, NIF e contacto telefónico (para faturação e entrega)</li>
        <li>Histórico de encomendas e reparações</li>
        <li>Dados de navegação anónimos para melhoria do serviço</li>
      </ul>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">3. Finalidade do Tratamento</h5>
      <p>Os dados são tratados exclusivamente para:</p>
      <ul style="padding-left:1.2rem;">
        <li>Gestão de encomendas, pagamentos e entregas</li>
        <li>Emissão de faturas e cumprimento de obrigações fiscais</li>
        <li>Suporte técnico e gestão de reparações</li>
        <li>Comunicações transacionais (confirmações, atualizações de estado)</li>
        <li>Comunicações de marketing, apenas com consentimento expresso</li>
      </ul>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">4. Base Legal</h5>
      <p>O tratamento baseia-se no consentimento do titular (art. 6.º, n.º 1, al. a) do RGPD), na execução de contrato (al. b)) e no cumprimento de obrigações legais (al. c)).</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">5. Partilha de Dados</h5>
      <p>Os dados não são vendidos nem partilhados com terceiros, exceto com parceiros estritamente necessários à prestação do serviço (processador de pagamentos PayPal, transportadoras de envio). Estes parceiros estão vinculados a acordos de confidencialidade.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">6. Prazo de Conservação</h5>
      <p>Os dados de conta são conservados enquanto a conta estiver ativa. Dados de faturação são conservados 10 anos conforme exigido pela legislação fiscal portuguesa. Pode solicitar a eliminação da conta a qualquer momento.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">7. Direitos do Titular</h5>
      <p>Nos termos do RGPD, tens direito a:</p>
      <ul style="padding-left:1.2rem;">
        <li><strong>Acesso</strong> — saber que dados temos sobre ti</li>
        <li><strong>Retificação</strong> — corrigir dados incorretos</li>
        <li><strong>Eliminação</strong> — "direito ao esquecimento"</li>
        <li><strong>Portabilidade</strong> — receber os teus dados em formato legível</li>
        <li><strong>Oposição</strong> — opor-te ao tratamento para fins de marketing</li>
        <li><strong>Retirada de consentimento</strong> — a qualquer momento, sem efeito retroativo</li>
      </ul>
      <p>Para exercer estes direitos, envia um email para <a href="mailto:<?= MAIL_FROM ?>" style="color:var(--accent);"><?= MAIL_FROM ?></a>.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">8. Segurança</h5>
      <p>As passwords são armazenadas com hash bcrypt. A comunicação com o servidor utiliza HTTPS com certificado SSL. Os dados de pagamento são processados exclusivamente pela PayPal e nunca ficam armazenados nos nossos servidores.</p>
    </section>

    <section id="cookies">
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">9. Cookies</h5>
      <p>Os cookies são pequenos ficheiros que o website guarda no teu browser. Usamos dois tipos:</p>
      <ul style="padding-left:1.2rem;">
        <li><strong>Essenciais</strong>, sempre ativos, porque sem eles o website não funciona: o cookie de sessão, que mantém o login e o carrinho de compras; o cookie que guarda a tua escolha sobre cookies (180 dias); os do Google reCAPTCHA, que protegem os formulários de contacto e de reparações contra spam; e os da PayPal, só quando escolhes pagar por PayPal. O tema claro/escuro fica guardado no teu browser e não nos é enviado.</li>
        <li><strong>Opcionais</strong>, só com a tua autorização: os do YouTube e do Vimeo, quando vês um vídeo no blog. Se escolheres "Só essenciais", esses vídeos não são carregados e aparece um aviso no lugar deles.</li>
      </ul>
      <p>Não utilizamos cookies de rastreio ou publicidade.</p>
      <p>Podes mudar a tua escolha a qualquer momento, no link "Cookies" no fundo de cada página ou aqui:</p>
      <button type="button" class="btn-hex btn-hex-outline" data-cookies-abrir>Alterar preferências de cookies</button>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">10. Reclamações</h5>
      <p>Tens o direito de apresentar reclamação à autoridade de controlo nacional: <strong>CNPD — Comissão Nacional de Proteção de Dados</strong> (<a href="https://www.cnpd.pt" target="_blank" style="color:var(--accent);">www.cnpd.pt</a>).</p>
    </section>

  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
