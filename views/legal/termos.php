<?php require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container py-5" style="max-width:800px;">
  <h1 class="section-title mb-2">Termos e Condições</h1>
  <p class="text-muted mb-5" style="font-size:.85rem;">Última atualização: <?= date('d/m/Y') ?></p>

  <div class="hx-card p-4 p-lg-5 d-flex flex-column gap-4" style="font-size:.92rem;line-height:1.75;">

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">1. Identificação</h5>
      <p>A HEXCORE é uma loja de tecnologia e informática, doravante designada por "HEXCORE", "nós" ou "a loja". Ao utilizar este website ou efetuar uma compra, o utilizador aceita os presentes Termos e Condições.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">2. Encomendas e Pagamentos</h5>
      <p>Todas as encomendas estão sujeitas à disponibilidade de stock. O pagamento é processado de forma segura via PayPal. A HEXCORE reserva-se o direito de recusar ou cancelar encomendas em caso de erro de preço ou fraude detetada.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">3. Entrega</h5>
      <p>Os prazos de entrega são estimativos e podem variar conforme a transportadora e a zona geográfica. As encomendas são enviadas para o endereço indicado no momento da compra. A HEXCORE não é responsável por atrasos provocados por terceiros ou eventos fora do seu controlo.</p>
      <p>O envio é gratuito em encomendas acima de <?= number_format(PORTES_GRATIS_ACIMA, 0, ',', '.') ?>€. Abaixo desse valor aplica-se uma taxa de <?= number_format(PORTES_VALOR, 2, ',', '.') ?>€.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">4. Devoluções e Garantia</h5>
      <p>O cliente tem direito a devolver qualquer produto no prazo de 14 dias após a receção, em conformidade com o Decreto-Lei n.º 84/2021. O produto deverá estar em perfeito estado, na embalagem original e acompanhado da fatura. A garantia legal dos produtos é de 2 anos.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">5. Preços e IVA</h5>
      <p>Todos os preços apresentados incluem IVA à taxa legal em vigor (atualmente 23%). A HEXCORE reserva-se o direito de alterar preços sem aviso prévio, sendo sempre cobrado o preço em vigor no momento da encomenda.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">6. Propriedade Intelectual</h5>
      <p>Todo o conteúdo do website (imagens, textos, logótipos, design) é propriedade da HEXCORE ou dos seus fornecedores e está protegido por direitos de autor. A reprodução sem autorização prévia é proibida.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">7. Limitação de Responsabilidade</h5>
      <p>A HEXCORE não se responsabiliza por danos indiretos decorrentes da utilização dos produtos adquiridos, nem por interrupções temporárias do website por razões técnicas.</p>
    </section>

    <section>
      <h5 style="font-family:'Rajdhani',sans-serif;color:var(--accent);">8. Lei Aplicável</h5>
      <p>Os presentes Termos e Condições regem-se pela legislação portuguesa em vigor. Qualquer litígio será submetido aos tribunais competentes da comarca de Aveiro, sem prejuízo do disposto na legislação de defesa do consumidor.</p>
    </section>

    <div style="padding:.75rem 1rem;background:rgba(0,229,255,.06);border-left:3px solid var(--accent);border-radius:4px;font-size:.82rem;color:var(--text-muted);">
      Para dúvidas sobre estes termos, contacta-nos em <a href="mailto:<?= MAIL_FROM ?>" style="color:var(--accent);"><?= MAIL_FROM ?></a>.
    </div>

  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
