<?php
// ============================================================
// header.php — o topo de TODAS as páginas públicas
// incluído no início de cada view, antes do conteúdo
// define o <head>, a navbar e abre o <main>
// o footer.php fecha o </main> e trata do rodapé
// ============================================================

$csrf   = generateCsrfToken(); // gerado aqui para estar disponível na meta tag (usado pelo JS)
$user   = currentUser();
$isAuth = isLoggedIn();

// se o controller definiu $pageTitle usa isso, senão fica só "HEXCORE"
$pageTitle = isset($pageTitle) ? $pageTitle . ' — HEXCORE' : 'HEXCORE';

// URI sem o prefixo /hexcore — para saber qual link fica "active" na navbar
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/hexcore', '', $uri);
?>
<!DOCTYPE html>
<html lang="pt" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- o CSRF token na meta tag é lido pelo main.js para pedidos AJAX -->
  <meta name="csrf-token" content="<?= htmlspecialchars($csrf) ?>">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDesc ?? 'HEXCORE — Loja Gaming & Tech | Blog | Reparações') ?>">
  <link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/favicon.svg">
  <!-- Open Graph — o que aparece quando alguém partilha o link nas redes sociais -->
  <meta property="og:site_name" content="HEXCORE">
  <meta property="og:title"       content="<?= htmlspecialchars($pageTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDesc ?? 'HEXCORE — Loja Gaming & Tech | Blog | Reparações') ?>">
  <meta property="og:type"        content="<?= isset($ogType) ? htmlspecialchars($ogType) : 'website' ?>">
  <meta property="og:url"         content="https://hexcore.pt<?= htmlspecialchars(strtok($_SERVER['REQUEST_URI'], '?')) ?>">
  <?php if (isset($ogImage)): ?>
  <meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
  <?php endif; ?>

  <!-- Bootstrap 5 via CDN -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- CSS principal do HEXCORE -->
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <script>window.BASE_URL = '<?= BASE_URL ?>';</script>
  <?php if (isset($extraCss)): ?>
    <?php foreach ((array)$extraCss as $css): ?>
      <!-- CSS extra injectado pelo controller — ex: $extraCss = ['painel.css'] -->
      <link rel="stylesheet" href="<?= BASE_URL . '/assets/css/' . htmlspecialchars($css) ?>">
    <?php endforeach; ?>
  <?php endif; ?>
</head>
<!-- adiçao do hx-intro-overlay para mostrar a intro na homepage uma vez por sessao (dia) -->
<?php if ($uri === '/'): ?>
<div id="hx-intro-overlay">
  <iframe src="<?= BASE_URL ?>/assets/intro.html"></iframe>
  </div>
<?php endif; ?>


<!-- navbar principal -->
<nav class="hx-nav">
  <div class="container-fluid px-3 px-lg-4 d-flex align-items-center gap-3">

    <!-- Logo — clica e vai para a homepage -->
    <a href="<?= BASE_URL ?>/" class="hx-logo me-3">HEX<span>CORE</span></a>

    <!-- Links de navegação — só visíveis em desktop (d-none d-lg-flex) -->
    <div class="d-none d-lg-flex align-items-center gap-1 flex-grow-1">
      <a href="<?= BASE_URL ?>/" class="nav-link<?= $uri === '/' ? ' active' : '' ?>">Início</a>
      <a href="<?= BASE_URL ?>/loja" class="nav-link<?= str_starts_with($uri, '/loja') ? ' active' : '' ?>">Loja</a>
      <a href="<?= BASE_URL ?>/blog" class="nav-link<?= str_starts_with($uri, '/blog') ? ' active' : '' ?>">Blog</a>
      <a href="<?= BASE_URL ?>/reparacoes" class="nav-link<?= str_starts_with($uri, '/reparacoes') ? ' active' : '' ?>">Reparações</a>
      <a href="<?= BASE_URL ?>/contactos" class="nav-link<?= $uri === '/contactos' ? ' active' : '' ?>">Contactos</a>
    </div>

    <!-- Barra de pesquisa rápida — submete para /loja?q=... -->
    <form action="<?= BASE_URL ?>/loja" method="GET" class="d-none d-lg-flex align-items-center" style="max-width:260px;">
      <div class="position-relative w-100" id="search-wrap-desktop">
        <input type="search" name="q" id="search-desktop" class="hx-input" placeholder="Pesquisar produtos..."
               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" autocomplete="off"
               style="padding-right:2.5rem;height:36px;font-size:.85rem;" data-base-url="<?= BASE_URL ?>">
        <button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y pe-2 text-muted border-0 bg-transparent">
          <i class="bi bi-search"></i>
        </button>
        <div id="search-dropdown-desktop" class="hx-search-dropdown"></div>
      </div>
    </form>

    <div class="d-flex align-items-center gap-2 ms-auto ms-lg-2">

      <!-- Botão de tema claro/escuro — o JS em main.js trata do toggle -->
      <button class="theme-toggle" id="theme-toggle" title="Mudar tema" aria-label="Toggle dark/light mode">
        <i class="bi bi-sun"></i>
      </button>

      <!-- Ícone do carrinho — o badge é actualizado via JS com o count real -->
      <a href="<?= BASE_URL ?>/carrinho" class="btn-hex btn-hex-ghost cart-btn py-1 px-2" style="font-size:.85rem;">
        <i class="bi bi-bag"></i>
        <span id="cart-badge" class="cart-badge" style="display:none">0</span>
      </a>

      <?php if ($isAuth): ?>
        <!-- Dropdown do utilizador — mostra avatar se tiver, senão mostra ícone genérico -->
        <div class="hx-dropdown">
          <button class="btn-hex btn-hex-ghost py-1 px-2" data-dropdown style="font-size:.85rem;gap:.4rem;">
            <?php if ($user['imagem']): ?>
              <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($user['imagem']) ?>"
                   alt="" style="width:22px;height:22px;border-radius:50%;object-fit:cover;">
            <?php else: ?>
              <i class="bi bi-person-circle"></i>
            <?php endif; ?>
            <!-- só mostra o primeiro nome para não ficar demasiado comprido -->
            <span class="d-none d-md-inline"><?= htmlspecialchars(explode(' ', $user['nome'])[0]) ?></span>
            <i class="bi bi-chevron-down" style="font-size:.7rem;"></i>
          </button>
          <div class="hx-dropdown-menu">
            <a href="<?= BASE_URL ?>/conta" class="hx-dropdown-item">
              <i class="bi bi-person"></i> A minha conta
            </a>
            <a href="<?= BASE_URL ?>/conta/encomendas" class="hx-dropdown-item">
              <i class="bi bi-box-seam"></i> Encomendas
            </a>
            <a href="<?= BASE_URL ?>/conta/wishlist" class="hx-dropdown-item">
              <i class="bi bi-heart"></i> Wishlist
            </a>
            <?php if (hasRole(ROLE_TRABALHADOR, ROLE_GERENTE, ROLE_ADMIN)): ?>
              <!-- só aparece o link do painel se for funcionário/gerente/admin -->
              <div class="hx-dropdown-divider"></div>
              <a href="<?= BASE_URL ?>/painel" class="hx-dropdown-item">
                <i class="bi bi-grid"></i> Painel
              </a>
            <?php endif; ?>
            <div class="hx-dropdown-divider"></div>
            <a href="<?= BASE_URL ?>/logout" class="hx-dropdown-item" style="color:var(--danger)">
              <i class="bi bi-box-arrow-right"></i> Sair
            </a>
          </div>
        </div>
      <?php else: ?>
        <!-- Se não estiver logado mostra o botão de login -->
        <a href="<?= BASE_URL ?>/login" class="btn-hex btn-hex-outline py-1 px-3" style="font-size:.85rem;">
          <i class="bi bi-person"></i> <span class="d-none d-sm-inline">Entrar</span>
        </a>
      <?php endif; ?>

      <!-- Botão hamburger — só visível em mobile, abre o menu abaixo -->
      <button class="btn-hex btn-hex-ghost d-lg-none py-1 px-2" id="mobile-menu-btn" aria-label="Menu">
        <i class="bi bi-list fs-5"></i>
      </button>
    </div>
  </div>

  <!-- Menu mobile — escondido por defeito, toggle pelo botão hamburger acima -->
  <div id="mobile-menu" class="d-lg-none" style="display:none!important;background:var(--surface);border-top:1px solid var(--border);padding:.75rem 1rem;">
    <a href="<?= BASE_URL ?>/" class="hx-dropdown-item">Início</a>
    <a href="<?= BASE_URL ?>/loja" class="hx-dropdown-item">Loja</a>
    <a href="<?= BASE_URL ?>/blog" class="hx-dropdown-item">Blog</a>
    <a href="<?= BASE_URL ?>/reparacoes" class="hx-dropdown-item">Reparações</a>
    <a href="<?= BASE_URL ?>/contactos" class="hx-dropdown-item">Contactos</a>
    <div class="hx-dropdown-divider"></div>
    <form action="<?= BASE_URL ?>/loja" method="GET" class="mt-2">
      <div class="position-relative" id="search-wrap-mobile">
        <input type="search" name="q" id="search-mobile" class="hx-input" placeholder="Pesquisar..."
               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" autocomplete="off" style="height:38px;" data-base-url="<?= BASE_URL ?>">
        <button type="submit" class="btn position-absolute end-0 top-50 translate-middle-y pe-2 text-muted border-0 bg-transparent">
          <i class="bi bi-search"></i>
        </button>
        <div id="search-dropdown-mobile" class="hx-search-dropdown"></div>
      </div>
    </form>
  </div>
</nav>

<!-- Container para toasts/notificações — o JS em main.js mete coisas aqui -->
<div id="toast-container"></div>

<!-- O conteúdo de cada página começa aqui — o footer.php fecha o </main> -->
<main>
<?php foreach (getFlash() as $_flash): ?>
<div class="container-xxl px-3 px-lg-4 pt-3">
  <div class="hx-alert hx-alert-<?= $_flash['type'] === 'success' ? 'success' : 'danger' ?> d-flex align-items-center gap-2">
    <i class="bi bi-<?= $_flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
    <?= htmlspecialchars($_flash['msg']) ?>
  </div>
</div>
<?php endforeach; ?>
