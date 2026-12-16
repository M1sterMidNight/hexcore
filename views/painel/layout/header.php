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
<link rel="icon" type="image/svg+xml" href="<?= BASE_URL ?>/assets/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/painel.css" rel="stylesheet">
<!-- CSRF token para pedidos AJAX feitos pelo painel.js -->
<meta name="csrf-token" content="<?= generateCsrfToken() ?>">
<script>window.BASE_URL = '<?= BASE_URL ?>';</script>
</head>
<body>
<div class="pnl-wrapper">

  <!-- sidebar de navegação do painel -->
  <aside class="pnl-sidebar" id="pnlSidebar">
    <div class="pnl-brand">
      <a href="<?= BASE_URL ?>/painel" class="pnl-logo">HEX<span>CORE</span></a>
      <button class="pnl-sidebar-close d-lg-none" id="sidebarClose"><i class="bi bi-x-lg"></i></button>
    </div>

    <!-- avatar com foto ou iniciais do nome + role -->
    <div class="pnl-user-info">
      <?php $pnlUser = currentUser(); ?>
      <?php if (!empty($pnlUser['imagem'])): ?>
        <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($pnlUser['imagem']) ?>"
             class="pnl-avatar" alt="<?= htmlspecialchars($pnlUser['nome']) ?>"
             style="object-fit:cover;">
      <?php else: ?>
        <div class="pnl-avatar"><?= strtoupper(substr($pnlUser['nome'], 0, 2)) ?></div>
      <?php endif; ?>
      <div>
        <p class="pnl-user-name"><?= htmlspecialchars($pnlUser['nome']) ?></p>
        <p class="pnl-user-role"><?= htmlspecialchars($pnlUser['role_nome']) ?></p>
        <?php
        $deptNomesSidebar = [DEPT_MARKETING=>'Marketing', DEPT_VENDAS=>'Vendas', DEPT_ARMAZEM=>'Armazem', DEPT_TECNICO=>'Tecnico'];
        $deptIdSidebar = (int)($pnlUser['departamento_id'] ?? 0);
        if ($deptIdSidebar && isset($deptNomesSidebar[$deptIdSidebar])):
        ?>
        <p style="font-size:.7rem;color:var(--text-muted);margin:0;"><?= $deptNomesSidebar[$deptIdSidebar] ?></p>
        <?php endif; ?>
      </div>
    </div>

    <!-- links de navegação — visíveis conforme as permissões do utilizador -->
    <nav class="pnl-nav">
      <?php $cur = $_SERVER['REQUEST_URI']; ?>
      <a href="<?= BASE_URL ?>/painel" class="pnl-nav-item <?= ($cur === parse_url(BASE_URL,PHP_URL_PATH).'/painel') ? 'active' : '' ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
      </a>

      <!-- Vendas -->
      <?php if (temPermissao('encomendas.gerir', 'reembolsos.gerir', 'reembolsos.aprovar')): ?>
      <p class="pnl-nav-label">Vendas</p>
      <?php if (temPermissao('encomendas.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/encomendas" class="pnl-nav-item <?= str_contains($cur,'/painel/encomenda') ? 'active' : '' ?>">
        <i class="bi bi-bag-check"></i> Encomendas
      </a>
      <?php endif; ?>
      <?php if (temPermissao('reembolsos.gerir', 'reembolsos.aprovar')): ?>
      <?php $reembolsosPendentes = (int)getDB()->query("SELECT COUNT(*) FROM reembolsos WHERE status IN ('pendente','processando','falhou')")->fetchColumn(); ?>
      <a href="<?= BASE_URL ?>/painel/reembolsos" class="pnl-nav-item <?= str_contains($cur,'/painel/reembolso') ? 'active' : '' ?>">
        <i class="bi bi-arrow-counterclockwise"></i> Reembolsos
        <?php if ($reembolsosPendentes): ?><span class="hx-badge hx-badge-warning" style="margin-left:auto;"><?= $reembolsosPendentes ?></span><?php endif; ?>
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- Armazém -->
      <?php if (temPermissao('stock.ver', 'restock.pedir', 'restock.aprovar')): ?>
      <p class="pnl-nav-label">Armazém</p>
      <?php if (temPermissao('stock.ver')): ?>
      <a href="<?= BASE_URL ?>/painel/stock" class="pnl-nav-item <?= str_contains($cur,'/painel/stock') ? 'active' : '' ?>">
        <i class="bi bi-boxes"></i> Stock
      </a>
      <?php endif; ?>
      <?php if (temPermissao('restock.pedir', 'restock.aprovar')): ?>
      <a href="<?= BASE_URL ?>/painel/restock" class="pnl-nav-item <?= str_contains($cur,'/painel/restock') ? 'active' : '' ?>">
        <i class="bi bi-arrow-repeat"></i> Restock
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- Loja -->
      <?php if (temPermissao('produtos.gerir', 'categorias.gerir', 'marcas.gerir', 'codigos_desconto.gerir')): ?>
      <p class="pnl-nav-label">Loja</p>
      <?php if (temPermissao('produtos.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/produtos" class="pnl-nav-item <?= str_contains($cur,'/painel/produto') && !str_contains($cur,'/painel/categoria') ? 'active' : '' ?>">
        <i class="bi bi-grid"></i> Produtos
      </a>
      <?php endif; ?>
      <?php if (temPermissao('categorias.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/categorias" class="pnl-nav-item <?= str_contains($cur,'/painel/categoria') && !str_contains($cur,'/painel/subcategoria') ? 'active' : '' ?>">
        <i class="bi bi-tag"></i> Categorias
      </a>
      <a href="<?= BASE_URL ?>/painel/subcategorias" class="pnl-nav-item <?= str_contains($cur,'/painel/subcategoria') ? 'active' : '' ?>">
        <i class="bi bi-tags"></i> Subcategorias
      </a>
      <?php endif; ?>
      <?php if (temPermissao('marcas.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/marcas" class="pnl-nav-item <?= str_contains($cur,'/painel/marca') && !str_contains($cur,'/painel/desconto') ? 'active' : '' ?>">
        <i class="bi bi-award"></i> Marcas
      </a>
      <?php endif; ?>
      <?php if (temPermissao('codigos_desconto.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/descontos" class="pnl-nav-item <?= str_contains($cur,'/painel/desconto') ? 'active' : '' ?>">
        <i class="bi bi-percent"></i> Descontos
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- Suporte — reparações e tickets -->
      <?php if (temPermissao('reparacoes.gerir', 'reparacoes.catalogo', 'tickets.suporte', 'tickets.vendas')): ?>
      <p class="pnl-nav-label">Suporte</p>
      <?php if (temPermissao('reparacoes.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/reparacoes" class="pnl-nav-item <?= str_contains($cur,'/painel/reparac') && !str_contains($cur,'/catalogo') ? 'active' : '' ?>">
        <i class="bi bi-tools"></i> Reparações
      </a>
      <?php endif; ?>
      <?php if (temPermissao('reparacoes.catalogo')): ?>
      <a href="<?= BASE_URL ?>/painel/reparacoes/catalogo" class="pnl-nav-item <?= str_contains($cur,'/catalogo') ? 'active' : '' ?>">
        <i class="bi bi-grid-3x3-gap"></i> Catálogo
      </a>
      <?php endif; ?>
      <?php if (tiposTicketVisiveis()): ?>
      <a href="<?= BASE_URL ?>/painel/tickets" class="pnl-nav-item <?= str_contains($cur,'/painel/ticket') ? 'active' : '' ?>">
        <i class="bi bi-headset"></i> Tickets
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- Conteúdo — blog, redes sociais e avaliações -->
      <?php if (temPermissao('blog.gerir', 'social.gerir', 'avaliacoes.moderar')): ?>
      <p class="pnl-nav-label">Conteúdo</p>
      <?php if (temPermissao('blog.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/blog" class="pnl-nav-item <?= str_contains($cur,'/painel/blog') ? 'active' : '' ?>">
        <i class="bi bi-newspaper"></i> Blog
      </a>
      <?php endif; ?>
      <?php if (temPermissao('social.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/social" class="pnl-nav-item <?= str_contains($cur,'/painel/social') ? 'active' : '' ?>">
        <i class="bi bi-share"></i> Social Media
      </a>
      <?php endif; ?>
      <?php if (temPermissao('avaliacoes.moderar')): ?>
      <a href="<?= BASE_URL ?>/painel/avaliacoes" class="pnl-nav-item <?= str_contains($cur,'/painel/avaliaco') ? 'active' : '' ?>">
        <i class="bi bi-star-half"></i> Avaliações
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- Gestão -->
      <?php if (temPermissao('utilizadores.gerir', 'relatorios.ver', 'slides.gerir', 'newsletter.gerir', 'mensagens.gerir', 'audit_log.ver')): ?>
      <p class="pnl-nav-label">Gestão</p>
      <?php if (temPermissao('utilizadores.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/utilizadores" class="pnl-nav-item <?= str_contains($cur,'/painel/utilizador') ? 'active' : '' ?>">
        <i class="bi bi-people"></i> Utilizadores
      </a>
      <?php endif; ?>
      <?php if (temPermissao('relatorios.ver')): ?>
      <a href="<?= BASE_URL ?>/painel/relatorios" class="pnl-nav-item <?= str_contains($cur,'/painel/relatorio') ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line"></i> Relatórios
      </a>
      <?php endif; ?>
      <?php if (temPermissao('slides.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/slides" class="pnl-nav-item <?= str_contains($cur,'/painel/slide') ? 'active' : '' ?>">
        <i class="bi bi-images"></i> Slides
      </a>
      <?php endif; ?>
      <?php if (temPermissao('newsletter.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/newsletter" class="pnl-nav-item <?= str_contains($cur,'/painel/newsletter') ? 'active' : '' ?>">
        <i class="bi bi-envelope-at"></i> Newsletter
      </a>
      <?php endif; ?>
      <?php if (temPermissao('mensagens.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/mensagens" class="pnl-nav-item <?= str_contains($cur,'/painel/mensagens') ? 'active' : '' ?>">
        <i class="bi bi-chat-left-text"></i> Mensagens
      </a>
      <?php endif; ?>
      <?php if (temPermissao('audit_log.ver')): ?>
      <a href="<?= BASE_URL ?>/painel/audit" class="pnl-nav-item <?= str_contains($cur,'/painel/audit') ? 'active' : '' ?>">
        <i class="bi bi-journal-text"></i> Audit Log
      </a>
      <?php endif; ?>
      <?php endif; ?>

      <!-- Administração -->
      <?php if (temPermissao('configuracoes.gerir', 'roles.gerir')): ?>
      <p class="pnl-nav-label">Administração</p>
      <?php endif; ?>
      <?php if (temPermissao('roles.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/roles" class="pnl-nav-item <?= str_contains($cur,'/painel/role') ? 'active' : '' ?>">
        <i class="bi bi-shield-lock"></i> Roles e permissões
      </a>
      <?php endif; ?>
      <?php if (temPermissao('configuracoes.gerir')): ?>
      <a href="<?= BASE_URL ?>/painel/configuracoes" class="pnl-nav-item <?= str_contains($cur,'/painel/configurac') ? 'active' : '' ?>">
        <i class="bi bi-gear"></i> Configurações
      </a>
      <?php endif; ?>

      <!-- Chat Interno -->
      <?php if (temPermissao('chat.usar')): ?>
      <?php
      try {
          $chatUid  = currentUserId();
          $chatDept = (int)(currentUser()['departamento_id'] ?? 0);
          // inclui geral + dept próprio + todos os cross-canais do utilizador
          $_allDepts   = [DEPT_MARKETING, DEPT_VENDAS, DEPT_ARMAZEM, DEPT_TECNICO];
          $_chatCanais = ['geral'];
          if (temPermissao('chat.todos_canais')) {
              $_chatCanais = array_merge(['geral','dept_1','dept_2','dept_3','dept_4']);
              for ($i=0;$i<count($_allDepts);$i++)
                  for ($j=$i+1;$j<count($_allDepts);$j++)
                      $_chatCanais[] = 'cross_'.$_allDepts[$i].'_'.$_allDepts[$j];
          } elseif ($chatDept > 0) {
              $_chatCanais[] = 'dept_'.$chatDept;
              foreach ($_allDepts as $_od) {
                  if ($_od === $chatDept) continue;
                  $_chatCanais[] = $chatDept < $_od ? "cross_{$chatDept}_{$_od}" : "cross_{$_od}_{$chatDept}";
              }
          }
          $chatUnread = 0;
          $_cdb = getDB();
          if (!empty($_chatCanais)) {
              $_in  = implode(',', array_fill(0, count($_chatCanais), '?'));
              $_stu = $_cdb->prepare("
                  SELECT COUNT(*) AS cnt
                  FROM chat_mensagens m
                  LEFT JOIN chat_lidas l ON l.user_id=? AND l.canal=m.canal
                  WHERE m.canal IN ($_in) AND m.id>COALESCE(l.ultima_lida_id,0) AND m.user_id!=?
              ");
              $_stu->execute(array_merge([$chatUid], $_chatCanais, [$chatUid]));
              $chatUnread = (int)$_stu->fetchColumn();
          }
      } catch (Throwable) { $chatUnread = 0; }
      ?>
      <p class="pnl-nav-label">Comunicação</p>
      <a href="<?= BASE_URL ?>/painel/chat" class="pnl-nav-item <?= str_contains($cur,'/painel/chat') ? 'active' : '' ?>" style="justify-content:flex-start;">
        <i class="bi bi-chat-dots"></i> Chat Interno
        <span id="chatNavBadge" style="background:var(--accent);color:#000;border-radius:50%;min-width:18px;height:18px;font-size:.63rem;font-weight:700;display:<?= $chatUnread>0?'inline-flex':'none' ?>;align-items:center;justify-content:center;margin-left:auto;padding:0 3px;"><?= min($chatUnread,99) ?></span>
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
        $db2 = getDB();
        $bellStock = $bellTickets = $bellRestock = $bellMensagens = $bellReparacoes = [];
        $bellTicketsLabel = 'Tickets Abertos';

        if (temPermissao('stock.ver')) {
            try { $bellStock = $db2->query("SELECT id, titulo, stock, stock_minimo FROM produtos WHERE stock<=stock_minimo AND ativo=1 ORDER BY stock ASC LIMIT 10")->fetchAll(); } catch (Throwable $e) {}
        }
        if ($tiposTicket = tiposTicketVisiveis()) {
            try {
                $tipoWhere2       = "AND t.tipo IN ('" . implode("','", $tiposTicket) . "')";
                $bellTicketsLabel = ticketsLabel($tiposTicket);
                $bellTickets = $db2->query("SELECT t.id, t.assunto, u.nome FROM tickets t JOIN utilizadores u ON u.id=t.user_id WHERE t.status='aberto' $tipoWhere2 ORDER BY t.created_at DESC LIMIT 10")->fetchAll();
            } catch (Throwable $e) {}
        }
        if (temPermissao('restock.aprovar')) {
            try { $bellRestock = $db2->query("SELECT rp.id, p.titulo, rp.qt_pedida FROM restock_pedidos rp JOIN produtos p ON p.id=rp.produto_id WHERE rp.status='pendente' ORDER BY rp.criado_em ASC LIMIT 10")->fetchAll(); } catch (Throwable $e) {}
        }
        if (temPermissao('mensagens.gerir')) {
            try { $bellMensagens = $db2->query("SELECT id, nome, assunto FROM contactos WHERE status='nova' ORDER BY created_at DESC LIMIT 10")->fetchAll(); } catch (Throwable $e) {}
        }
        if (temPermissao('reparacoes.gerir')) {
            try { $bellReparacoes = $db2->query("SELECT r.id, r.tipo_dispositivo, r.marca, r.modelo, r.status FROM reparacoes r WHERE r.status IN ('recebido','aguarda_aprovacao','aguarda_pecas') ORDER BY r.data_entrada DESC LIMIT 10")->fetchAll(); } catch (Throwable $e) {}
        }
        $totalAlertas = count($bellStock) + count($bellTickets) + count($bellRestock) + count($bellMensagens) + count($bellReparacoes);
        ?>
        <div class="pnl-bell-wrap" style="position:relative;">
          <button id="pnlBellBtn" class="btn-hex btn-hex-ghost pnl-topbar-badge" style="padding:.3rem .55rem;border:none;background:none;cursor:pointer;" title="Notificações">
            <i class="bi bi-bell<?= $totalAlertas ? '-fill' : '' ?>" style="color:<?= $totalAlertas ? 'var(--warning)' : 'var(--text-muted)' ?>;font-size:1.1rem;"></i>
            <span id="pnlBellBadge" style="position:absolute;top:-4px;right:-4px;background:var(--danger);color:#fff;border-radius:50%;font-size:.65rem;width:16px;height:16px;display:<?= $totalAlertas ? 'flex' : 'none' ?>;align-items:center;justify-content:center;font-weight:700;"><?= $totalAlertas ?: 0 ?></span>
          </button>
          <div id="pnlBellDropdown" style="display:none;position:absolute;right:0;top:calc(100% + 8px);width:320px;background:var(--surface);border:1px solid var(--border);border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.35);z-index:9999;max-height:420px;overflow-y:auto;">
            <?php if (!$totalAlertas): ?>
              <div style="padding:1.5rem;text-align:center;color:var(--text-muted);font-size:.88rem;"><i class="bi bi-check-circle" style="color:var(--success);font-size:1.3rem;display:block;margin-bottom:.4rem;"></i>Sem alertas pendentes</div>
            <?php else: ?>

              <?php if ($bellStock): ?>
              <div class="bell-acc" style="border-bottom:1px solid var(--border);">
                <div data-bell-toggle style="display:flex;align-items:center;gap:.65rem;padding:.55rem 1rem;cursor:pointer;background:rgba(255,152,0,.08);user-select:none;">
                  <i class="bi bi-exclamation-triangle-fill" style="color:var(--warning);font-size:.88rem;flex-shrink:0;"></i>
                  <span style="font-size:.72rem;font-weight:700;color:var(--warning);text-transform:uppercase;letter-spacing:.07em;flex:1;">Stock Baixo</span>
                  <span style="font-size:.68rem;font-weight:700;color:#fff;background:var(--warning);border-radius:10px;padding:.1rem .5rem;min-width:20px;text-align:center;line-height:1.6;"><?= count($bellStock) ?></span>
                  <i class="bi bi-chevron-down b-arrow" style="color:var(--warning);font-size:.75rem;flex-shrink:0;transition:transform .25s ease;transform:rotate(-90deg);"></i>
                </div>
                <div class="bell-acc-bd" style="overflow:hidden;max-height:0px;opacity:0;transition:max-height .3s ease,opacity .2s ease;">
                  <?php foreach ($bellStock as $s): ?>
                  <a href="<?= BASE_URL ?>/painel/stock?filtro=baixo" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(255,152,0,.08)'" onmouseout="this.style.background=''">
                    <i class="bi bi-box-seam" style="color:var(--warning);flex-shrink:0;"></i>
                    <div style="flex:1;min-width:0;">
                      <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($s['titulo']) ?></div>
                      <div style="font-size:.75rem;color:var(--text-muted);">Stock: <strong style="color:var(--danger);"><?= $s['stock'] ?></strong> / mín. <?= $s['stock_minimo'] ?></div>
                    </div>
                    <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
                  </a>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($bellTickets): ?>
              <div class="bell-acc" style="border-bottom:1px solid var(--border);">
                <div data-bell-toggle style="display:flex;align-items:center;gap:.65rem;padding:.55rem 1rem;cursor:pointer;background:rgba(0,229,255,.06);user-select:none;">
                  <i class="bi bi-headset" style="color:var(--accent);font-size:.88rem;flex-shrink:0;"></i>
                  <span style="font-size:.72rem;font-weight:700;color:var(--accent);text-transform:uppercase;letter-spacing:.07em;flex:1;"><?= htmlspecialchars($bellTicketsLabel) ?></span>
                  <span style="font-size:.68rem;font-weight:700;color:#0a0a0f;background:var(--accent);border-radius:10px;padding:.1rem .5rem;min-width:20px;text-align:center;line-height:1.6;"><?= count($bellTickets) ?></span>
                  <i class="bi bi-chevron-down b-arrow" style="color:var(--accent);font-size:.75rem;flex-shrink:0;transition:transform .25s ease;transform:rotate(-90deg);"></i>
                </div>
                <div class="bell-acc-bd" style="overflow:hidden;max-height:0px;opacity:0;transition:max-height .3s ease,opacity .2s ease;">
                  <?php foreach ($bellTickets as $t): ?>
                  <a href="<?= BASE_URL ?>/painel/ticket/<?= $t['id'] ?>" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(0,229,255,.06)'" onmouseout="this.style.background=''">
                    <i class="bi bi-headset" style="color:var(--accent);flex-shrink:0;"></i>
                    <div style="flex:1;min-width:0;">
                      <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($t['assunto']) ?></div>
                      <div style="font-size:.75rem;color:var(--text-muted);">#<?= $t['id'] ?> — <?= htmlspecialchars($t['nome']) ?></div>
                    </div>
                    <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
                  </a>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($bellRestock): ?>
              <div class="bell-acc" style="border-bottom:1px solid var(--border);">
                <div data-bell-toggle style="display:flex;align-items:center;gap:.65rem;padding:.55rem 1rem;cursor:pointer;background:rgba(167,139,250,.08);user-select:none;">
                  <i class="bi bi-arrow-repeat" style="color:#a78bfa;font-size:.88rem;flex-shrink:0;"></i>
                  <span style="font-size:.72rem;font-weight:700;color:#a78bfa;text-transform:uppercase;letter-spacing:.07em;flex:1;">Restock Pendente</span>
                  <span style="font-size:.68rem;font-weight:700;color:#fff;background:#a78bfa;border-radius:10px;padding:.1rem .5rem;min-width:20px;text-align:center;line-height:1.6;"><?= count($bellRestock) ?></span>
                  <i class="bi bi-chevron-down b-arrow" style="color:#a78bfa;font-size:.75rem;flex-shrink:0;transition:transform .25s ease;transform:rotate(-90deg);"></i>
                </div>
                <div class="bell-acc-bd" style="overflow:hidden;max-height:0px;opacity:0;transition:max-height .3s ease,opacity .2s ease;">
                  <?php foreach ($bellRestock as $r): ?>
                  <a href="<?= BASE_URL ?>/painel/restock/<?= $r['id'] ?>/rever" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(167,139,250,.07)'" onmouseout="this.style.background=''">
                    <i class="bi bi-arrow-repeat" style="color:#a78bfa;flex-shrink:0;"></i>
                    <div style="flex:1;min-width:0;">
                      <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($r['titulo']) ?></div>
                      <div style="font-size:.75rem;color:var(--text-muted);">Pedido: <?= $r['qt_pedida'] ?> unid. — aguarda aprovação</div>
                    </div>
                    <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
                  </a>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($bellMensagens): ?>
              <div class="bell-acc" style="border-bottom:1px solid var(--border);">
                <div data-bell-toggle style="display:flex;align-items:center;gap:.65rem;padding:.55rem 1rem;cursor:pointer;background:rgba(34,197,94,.07);user-select:none;">
                  <i class="bi bi-envelope-fill" style="color:#22c55e;font-size:.88rem;flex-shrink:0;"></i>
                  <span style="font-size:.72rem;font-weight:700;color:#22c55e;text-transform:uppercase;letter-spacing:.07em;flex:1;">Mensagens Novas</span>
                  <span style="font-size:.68rem;font-weight:700;color:#fff;background:#22c55e;border-radius:10px;padding:.1rem .5rem;min-width:20px;text-align:center;line-height:1.6;"><?= count($bellMensagens) ?></span>
                  <i class="bi bi-chevron-down b-arrow" style="color:#22c55e;font-size:.75rem;flex-shrink:0;transition:transform .25s ease;transform:rotate(-90deg);"></i>
                </div>
                <div class="bell-acc-bd" style="overflow:hidden;max-height:0px;opacity:0;transition:max-height .3s ease,opacity .2s ease;">
                  <?php foreach ($bellMensagens as $m): ?>
                  <a href="<?= BASE_URL ?>/painel/mensagens/<?= $m['id'] ?>" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(34,197,94,.07)'" onmouseout="this.style.background=''">
                    <i class="bi bi-envelope" style="color:#22c55e;flex-shrink:0;"></i>
                    <div style="flex:1;min-width:0;">
                      <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($m['assunto']) ?></div>
                      <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($m['nome']) ?></div>
                    </div>
                    <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
                  </a>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endif; ?>

              <?php if ($bellReparacoes): ?>
              <?php $repStatusLabel = ['recebido'=>'Recebido','aguarda_aprovacao'=>'Aguarda Aprovação','aguarda_pecas'=>'Aguarda Peças']; ?>
              <div class="bell-acc">
                <div data-bell-toggle style="display:flex;align-items:center;gap:.65rem;padding:.55rem 1rem;cursor:pointer;background:rgba(251,191,36,.07);user-select:none;">
                  <i class="bi bi-tools" style="color:#fbbf24;font-size:.88rem;flex-shrink:0;"></i>
                  <span style="font-size:.72rem;font-weight:700;color:#fbbf24;text-transform:uppercase;letter-spacing:.07em;flex:1;">Reparações</span>
                  <span style="font-size:.68rem;font-weight:700;color:#000;background:#fbbf24;border-radius:10px;padding:.1rem .5rem;min-width:20px;text-align:center;line-height:1.6;"><?= count($bellReparacoes) ?></span>
                  <i class="bi bi-chevron-down b-arrow" style="color:#fbbf24;font-size:.75rem;flex-shrink:0;transition:transform .25s ease;transform:rotate(-90deg);"></i>
                </div>
                <div class="bell-acc-bd" style="overflow:hidden;max-height:0px;opacity:0;transition:max-height .3s ease,opacity .2s ease;">
                  <?php foreach ($bellReparacoes as $r): ?>
                  <a href="<?= BASE_URL ?>/painel/reparacao/<?= $r['id'] ?>" style="display:flex;align-items:center;gap:.75rem;padding:.6rem 1rem;text-decoration:none;border-bottom:1px solid var(--border);transition:background .15s;" onmouseover="this.style.background='rgba(251,191,36,.07)'" onmouseout="this.style.background=''">
                    <i class="bi bi-tools" style="color:#fbbf24;flex-shrink:0;"></i>
                    <div style="flex:1;min-width:0;">
                      <div style="font-size:.85rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($r['marca'].' '.$r['modelo']) ?></div>
                      <div style="font-size:.75rem;color:var(--text-muted);"><?= htmlspecialchars($r['tipo_dispositivo']) ?> — <span style="color:#fbbf24;"><?= $repStatusLabel[$r['status']] ?? $r['status'] ?></span></div>
                    </div>
                    <i class="bi bi-chevron-right" style="color:var(--text-muted);font-size:.75rem;flex-shrink:0;"></i>
                  </a>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endif; ?>

            <?php endif; ?>
          </div>
        </div>
        <button id="theme-toggle" class="btn-hex btn-hex-ghost theme-toggle" style="padding:.3rem .6rem;" title="Alternar tema">
          <i class="bi bi-sun"></i>
        </button>
      </div>
    </header>
    <div class="pnl-content">
<?php foreach (getFlash() as $_f): ?>
<div class="hx-alert hx-alert-<?= $_f['type'] === 'success' ? 'success' : 'danger' ?> d-flex align-items-center gap-2 mb-3">
  <i class="bi bi-<?= $_f['type'] === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?>"></i>
  <?= htmlspecialchars($_f['msg']) ?>
</div>
<?php endforeach; ?>
