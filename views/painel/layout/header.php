<?php
// ============================================================
// painel/layout/header.php — layout base do painel interno
// NÃO usa o header/footer público do site — tem o seu próprio shell
// incluído pelo PainelController::render() antes de qualquer view do painel
// ============================================================
?>
<!DOCTYPE html>
<html lang="pt" data-theme="<?= $_COOKIE['hx_theme'] ?? 'dark' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<!-- noindex para o painel não aparecer no Google -->
<meta name="robots" content="noindex,nofollow">
<title><?= isset($pageTitle) ? htmlspecialchars($pageTitle).' – ' : '' ?>HEXCORE Painel</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/painel.css" rel="stylesheet">
<!-- CSRF token para pedidos AJAX feitos pelo painel.js -->
<meta name="csrf-token" content="<?= generateCsrfToken() ?>">
</head>
<body>
<div class="pnl-wrapper">

  <!-- sidebar de navegação do painel -->
  <aside class="pnl-sidebar" id="pnlSidebar">
    <div class="pnl-brand">
      <a href="<?= BASE_URL ?>/painel" class="pnl-logo">HEX<span>CORE</span></a>
      <button class="pnl-sidebar-close d-lg-none" id="sidebarClose"><i class="bi bi-x-lg"></i></button>
    </div>

    <!-- avatar com iniciais do nome + role -->
    <div class="pnl-user-info">
      <div class="pnl-avatar"><?= strtoupper(substr(currentUser()['nome'],0,2)) ?></div>
      <div>
        <p class="pnl-user-name"><?= htmlspecialchars(currentUser()['nome']) ?></p>
        <p class="pnl-user-role"><?= ucfirst(currentRole()) ?></p>
      </div>
    </div>

    <!-- links de navegação — visíveis conforme departamento e role do utilizador -->
    <nav class="pnl-nav">
      <?php $cur = $_SERVER['REQUEST_URI']; ?>
      <a href="<?= BASE_URL ?>/painel" class="pnl-nav-item <?= ($cur === parse_url(BASE_URL,PHP_URL_PATH).'/painel') ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
      </a>

      <!-- Vendas — só quem é do depto Vendas ou gerente/admin -->
      <?php if (hasDept(DEPT_VENDAS) || hasRole(ROLE_GERENTE)): ?>
      <p class="pnl-nav-label">Vendas</p>
      <a href="<?= BASE_URL ?>/painel/encomendas" class="pnl-nav-item <?= str_contains($cur,'/painel/encomenda') ? 'active' : '' ?>">
        <i class="bi bi-bag-check"></i> Encomendas
      </a>
      <?php endif; ?>

      <!-- Armazém — stock, produtos e restock -->
      <?php if (hasDept(DEPT_ARMAZEM) || hasRole(ROLE_GERENTE)): ?>
      <p class="pnl-nav-label">Armazém</p>
      <a href="<?= BASE_URL ?>/painel/stock" class="pnl-nav-item <?= str_contains($cur,'/painel/stock') ? 'active' : '' ?>">
        <i class="bi bi-boxes"></i> Stock
      </a>
      <a href="<?= BASE_URL ?>/painel/restock" class="pnl-nav-item <?= str_contains($cur,'/painel/restock') ? 'active' : '' ?>">
        <i class="bi bi-arrow-repeat"></i> Restock
      </a>
      <?php endif; ?>

      <?php if (hasRole(ROLE_GERENTE) || hasRole(ROLE_ADMIN)): ?>
      <a href="<?= BASE_URL ?>/painel/produtos" class="pnl-nav-item <?= str_contains($cur,'/painel/produto') ? 'active' : '' ?>">
        <i class="bi bi-grid"></i> Produtos
      </a>
      <?php endif; ?>

      <!-- Suporte — reparações e tickets -->
      <?php if (hasDept(DEPT_TECNICO) || hasRole(ROLE_GERENTE)): ?>
      <p class="pnl-nav-label">Suporte</p>
      <a href="<?= BASE_URL ?>/painel/reparacoes" class="pnl-nav-item <?= str_contains($cur,'/painel/reparaca') ? 'active' : '' ?>">
        <i class="bi bi-tools"></i> Reparações
      </a>
      <a href="<?= BASE_URL ?>/painel/tickets" class="pnl-nav-item <?= str_contains($cur,'/painel/ticket') ? 'active' : '' ?>">
        <i class="bi bi-headset"></i> Tickets
      </a>
      <?php endif; ?>

      <!-- Conteúdo — blog, redes sociais e avaliações para marketing -->
      <?php if (hasDept(DEPT_MARKETING) || hasRole(ROLE_GERENTE)): ?>
      <p class="pnl-nav-label">Conteúdo</p>
      <a href="<?= BASE_URL ?>/painel/blog" class="pnl-nav-item <?= str_contains($cur,'/painel/blog') ? 'active' : '' ?>">
        <i class="bi bi-newspaper"></i> Blog
      </a>
      <a href="<?= BASE_URL ?>/painel/social" class="pnl-nav-item <?= str_contains($cur,'/painel/social') ? 'active' : '' ?>">
        <i class="bi bi-share"></i> Social Media
      </a>
      <a href="<?= BASE_URL ?>/painel/avaliacoes" class="pnl-nav-item <?= str_contains($cur,'/painel/avaliaco') ? 'active' : '' ?>">
        <i class="bi bi-star-half"></i> Avaliações
      </a>
      <?php endif; ?>

      <!-- Gestão — só gerente e admin -->
      <?php if (hasRole(ROLE_GERENTE) || hasRole(ROLE_ADMIN)): ?>
      <p class="pnl-nav-label">Gestão</p>
      <a href="<?= BASE_URL ?>/painel/utilizadores" class="pnl-nav-item <?= str_contains($cur,'/painel/utilizador') ? 'active' : '' ?>">
        <i class="bi bi-people"></i> Utilizadores
      </a>
      <a href="<?= BASE_URL ?>/painel/relatorios" class="pnl-nav-item <?= str_contains($cur,'/painel/relatorio') ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line"></i> Relatórios
      </a>
      <a href="<?= BASE_URL ?>/painel/newsletter" class="pnl-nav-item <?= str_contains($cur,'/painel/newsletter') ? 'active' : '' ?>">
        <i class="bi bi-envelope-at"></i> Newsletter
      </a>
      <?php endif; ?>

      <!-- Configurações e Audit — só admin -->
      <?php if (hasRole(ROLE_ADMIN)): ?>
      <a href="<?= BASE_URL ?>/painel/configuracoes" class="pnl-nav-item <?= str_contains($cur,'/painel/configurac') ? 'active' : '' ?>">
        <i class="bi bi-gear"></i> Configurações
      </a>
      <a href="<?= BASE_URL ?>/painel/audit" class="pnl-nav-item <?= str_contains($cur,'/painel/audit') ? 'active' : '' ?>">
        <i class="bi bi-journal-text"></i> Audit Log
      </a>
      <?php endif; ?>

      <p class="pnl-nav-label">Sistema</p>
      <a href="<?= BASE_URL ?>" class="pnl-nav-item" target="_blank"><i class="bi bi-shop"></i> Ver loja</a>
      <a href="<?= BASE_URL ?>/logout" class="pnl-nav-item" style="color:var(--danger-dim,#ff6b6b);"><i class="bi bi-box-arrow-left"></i> Terminar sessão</a>
    </nav>
  </aside>

  <!-- área principal do painel -->
  <div class="pnl-main">
    <header class="pnl-topbar">
      <!-- botão hamburger — só em mobile -->
      <button class="btn-hex btn-hex-ghost pnl-menu-btn d-lg-none" id="sidebarToggle" style="padding:.3rem .6rem;"><i class="bi bi-list"></i></button>
      <div class="pnl-topbar-right">
        <?php
        // alertas rápidos — stock baixo e tickets abertos — consultados em cada page load
        $alertasStock   = (int)getDB()->query("SELECT COUNT(*) FROM produtos WHERE stock<=stock_minimo AND ativo=1")->fetchColumn();
        $ticketsAbertos = (int)getDB()->query("SELECT COUNT(*) FROM tickets WHERE status='aberto'")->fetchColumn();
        ?>
        <?php if ($alertasStock): ?>
        <a href="<?= BASE_URL ?>/painel/stock?filtro=baixo" class="pnl-topbar-badge" title="Stock baixo">
          <i class="bi bi-exclamation-triangle-fill" style="color:var(--warning);"></i>
          <span><?= $alertasStock ?></span>
        </a>
        <?php endif; ?>
        <?php if ($ticketsAbertos): ?>
        <a href="<?= BASE_URL ?>/painel/tickets?status=aberto" class="pnl-topbar-badge" title="Tickets abertos">
          <i class="bi bi-headset" style="color:var(--accent);"></i>
          <span><?= $ticketsAbertos ?></span>
        </a>
        <?php endif; ?>
        <button id="theme-toggle" class="btn-hex btn-hex-ghost theme-toggle" style="padding:.3rem .6rem;" title="Alternar tema">
          <i class="bi bi-sun"></i>
        </button>
      </div>
    </header>
    <div class="pnl-content">
