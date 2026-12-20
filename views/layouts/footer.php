</main>
<!-- ============================================================
     footer.php — rodapé de TODAS as páginas públicas
     fecha o </main> aberto no header.php e mete o rodapé
     carrega Bootstrap JS + main.js + scripts extra do controller
     ============================================================ -->
<footer class="hx-footer">
  <div class="container">
    <div class="row g-4">

      <!-- Branding + redes sociais -->
      <div class="col-12 col-md-4">
        <div class="hx-footer-logo mb-2">HEX<span style="color:var(--text)">CORE</span></div>
        <p class="text-muted" style="font-size:.88rem;line-height:1.7;">
          A tua loja de gaming e tecnologia. Produtos, reparações e blog especializado.
        </p>
        <?php
        require_once BASE_PATH . '/models/RedeSocial.php';
        $_redes = RedeSocial::visiveis();
        if ($_redes): ?>
        <div class="hx-footer-social d-flex gap-2 mt-3">
          <?php foreach ($_redes as $k => $_url): [$titulo, $icon] = RedeSocial::PLATAFORMAS[$k]; ?>
          <a href="<?= htmlspecialchars($_url) ?>" title="<?= $titulo ?>" target="_blank" rel="noopener noreferrer">
            <i class="bi <?= $icon ?>"></i>
          </a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Links da loja — os IDs de categoria correspondem à seed da BD -->
      <div class="col-6 col-md-2">
        <h6>Loja</h6>
        <ul>
          <li><a href="<?= BASE_URL ?>/loja">Todos os produtos</a></li>
          <li><a href="<?= BASE_URL ?>/loja/categoria/perifericos">Periféricos</a></li>
          <li><a href="<?= BASE_URL ?>/loja/categoria/hardware">Hardware</a></li>
          <li><a href="<?= BASE_URL ?>/loja?destaque=1">Destaques</a></li>
          <li><a href="<?= BASE_URL ?>/loja?promo=1">Promoções</a></li>
        </ul>
      </div>

      <!-- Serviços -->
      <div class="col-6 col-md-2">
        <h6>Serviços</h6>
        <ul>
          <li><a href="<?= BASE_URL ?>/reparacoes">Reparações</a></li>
          <li><a href="<?= BASE_URL ?>/blog">Blog</a></li>
          <li><a href="<?= BASE_URL ?>/contactos">Contacto</a></li>
        </ul>
      </div>

      <!-- Links de conta — diferente consoante o estado de login -->
      <div class="col-6 col-md-2">
        <h6>Conta</h6>
        <ul>
          <?php if (isLoggedIn()): ?>
          <li><a href="<?= BASE_URL ?>/conta">A minha conta</a></li>
          <li><a href="<?= BASE_URL ?>/conta/encomendas">Encomendas</a></li>
          <li><a href="<?= BASE_URL ?>/conta/reparacoes">Reparações</a></li>
          <li><a href="<?= BASE_URL ?>/conta/tickets">Suporte</a></li>
          <?php else: ?>
          <li><a href="<?= BASE_URL ?>/login">Entrar</a></li>
          <?php if (registosAbertos()): ?>
          <li><a href="<?= BASE_URL ?>/registo">Registar</a></li>
          <?php endif; ?>
          <li><a href="<?= BASE_URL ?>/conta/encomendas">Encomendas</a></li>
          <li><a href="<?= BASE_URL ?>/conta/tickets">Suporte</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- Newsletter via AJAX — o JS aqui em baixo trata do submit -->
      <div class="col-12 col-md-2">
        <h6>Newsletter</h6>
        <p class="text-muted" style="font-size:.82rem;">Ofertas exclusivas no teu email.</p>
        <form id="newsletter-form" class="d-flex gap-2 mt-2">
          <input type="email" name="email" class="hx-input" placeholder="email@..." style="height:36px;font-size:.82rem;" autocomplete="email" required>
          <button type="submit" class="btn-hex btn-hex-primary" style="height:36px;padding:0 .9rem;white-space:nowrap;">
            <i class="bi bi-send"></i>
          </button>
        </form>
      </div>

    </div>

    <div class="hx-footer-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
      <span>&copy; <?= date('Y') ?> HEXCORE — Projeto Escolar CNW</span>
      <span class="d-flex gap-3">
        <a href="<?= BASE_URL ?>/termos" style="font-size:.8rem;color:var(--text-dim);">Termos e Condições</a>
        <a href="<?= BASE_URL ?>/privacidade" style="font-size:.8rem;color:var(--text-dim);">Privacidade</a>
        <!-- reabre o aviso de cookies para mudar a escolha; sem JS leva à explicação na página de privacidade -->
        <a href="<?= BASE_URL ?>/privacidade#cookies" data-cookies-abrir style="font-size:.8rem;color:var(--text-dim);">Cookies</a>
      </span>
      <span>Feito com <i class="bi bi-heart-fill" style="color:var(--danger)"></i> em Aveiro</span>
    </div>
  </div>
</footer>

<!-- aviso de cookies — aparece até a pessoa escolher; a escolha fica no cookie hx_cookies durante 180 dias (ver main.js)
     "Só essenciais" e "Aceitar todos" têm o mesmo peso de propósito: recusar tem de ser tão fácil como aceitar -->
<?php $hxCookies = $_COOKIE['hx_cookies'] ?? ''; ?>
<div id="hx-cookies" class="hx-cookies" role="region" aria-label="Aviso de cookies" <?= in_array($hxCookies, ['todos', 'essenciais'], true) ? 'hidden' : '' ?>>
  <div class="hx-cookies-texto">
    <strong><i class="bi bi-cookie"></i> Cookies</strong>
    <p>Usamos cookies essenciais para o site funcionar (sessão, carrinho e segurança). Se aceitares todos, usamos também os de terceiros, como os dos vídeos do YouTube e do Vimeo no blog. <a href="<?= BASE_URL ?>/privacidade#cookies">Saber mais</a></p>
  </div>
  <div class="hx-cookies-botoes">
    <button type="button" class="btn-hex btn-hex-outline" data-cookies="essenciais">Só essenciais</button>
    <button type="button" class="btn-hex btn-hex-outline" data-cookies="todos">Aceitar todos</button>
  </div>
</div>

<!-- Bootstrap JS (bundle inclui Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- JS principal do HEXCORE — theme toggle, carrinho, wishlist, toasts, etc. -->
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= filemtime(BASE_PATH.'/assets/js/main.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/validation.js"></script>

<script>
// toggle do menu mobile — o botão hamburger na navbar controla isto
document.getElementById('mobile-menu-btn')?.addEventListener('click', () => {
  const m = document.getElementById('mobile-menu');
  m.style.display = m.style.display === 'block' ? 'none' : 'block';
});

// newsletter via AJAX — não recarrega a página
document.getElementById('newsletter-form')?.addEventListener('submit', async e => {
  e.preventDefault();
  const email = e.target.email.value;
  try {
    const r = await fetch('<?= BASE_URL ?>/newsletter', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest',
                 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
      body: new URLSearchParams({ email })
    });
    const d = await r.json();
    showToast(d.message || 'Subscrito!', d.success ? 'success' : 'error');
    if (d.success) e.target.reset();
  } catch { showToast('Erro. Tenta novamente.', 'error'); }
});
</script>
  <script>
    const hoje = new Date().toDateString();
    const viu  = localStorage.getItem('hx-intro');
    if (viu !== hoje) {
      localStorage.setItem('hx-intro', hoje);
      setTimeout(() => {
        const overlay = document.getElementById('hx-intro-overlay');
        overlay.style.transition = 'opacity 1s ease-in';
        overlay.style.opacity = '0';
        setTimeout(() => overlay.remove(), 1000); // remove o elemento do DOM depois da transição
      }, 15500); // mostra a intro meio segundo depois de carregar a página
    } else {
      document.getElementById('hx-intro-overlay')?.remove(); // remove imediatamente se já tiver visto hoje
    }
  </script>

<?php if (isset($extraJs)): ?>
  <?php foreach ((array)$extraJs as $js): ?>
    <!-- JS extra injectado pelo controller — ex: $extraJs = ['loja.js'] -->
    <script src="<?= BASE_URL . '/assets/js/' . htmlspecialchars($js) ?>"></script>
  <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
