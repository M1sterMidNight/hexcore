<?php
// ============================================================
// conta/_sidebar.php — menu lateral da área privada do cliente
// incluído em todas as páginas de /conta/*
// destaca o link activo comparando o URI actual
// ============================================================

$uri  = str_replace('/hexcore', '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$user = currentUser();
?>
<div class="hx-card p-3">
  <!-- avatar + nome + role do utilizador -->
  <div class="text-center mb-3 pb-3" style="border-bottom:1px solid var(--border);">
    <?php if ($user['imagem']): ?>
      <img src="<?= BASE_URL.'/uploads/'.htmlspecialchars($user['imagem']) ?>"
           alt="" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid var(--accent);display:block;margin:0 auto;">
    <?php else: ?>
      <div style="width:64px;height:64px;border-radius:50%;background:var(--surface2);display:flex;align-items:center;justify-content:center;margin:0 auto;border:2px solid var(--border);">
        <i class="bi bi-person-fill" style="font-size:1.8rem;color:var(--text-muted);"></i>
      </div>
    <?php endif; ?>
    <p style="font-family:'Rajdhani',sans-serif;font-weight:700;margin:.5rem 0 0;"><?= htmlspecialchars($user['nome']) ?></p>
    <span class="hx-badge hx-badge-muted" style="font-size:.7rem;"><?= htmlspecialchars($user['role_nome']) ?></span>
  </div>

  <?php
  // links do menu da conta — ícone Bootstrap Icons + label
  $links = [
    '/conta'            => ['bi-house',    'Dashboard'],
    '/conta/encomendas' => ['bi-box-seam', 'Encomendas'],
    '/conta/devolucoes' => ['bi-arrow-counterclockwise', 'Devoluções'],
    '/conta/reparacoes' => ['bi-tools',    'Reparações'],
    '/conta/tickets'    => ['bi-headset',  'Tickets / Suporte'],
    '/conta/wishlist'   => ['bi-heart',    'Wishlist'],
    '/conta/avaliacoes' => ['bi-star',     'Avaliações'],
    '/conta/editar'     => ['bi-pencil',   'Editar perfil'],
  ];
  foreach ($links as $href => $info): ?>
  <a href="<?= BASE_URL . $href ?>"
     class="hx-dropdown-item <?= $uri === $href ? 'text-accent' : '' ?>"
     style="border-radius:var(--radius-sm);margin-bottom:2px;">
    <i class="bi <?= $info[0] ?>"></i> <?= $info[1] ?>
  </a>
  <?php endforeach; ?>

  <?php if (temPermissao('painel.aceder')): ?>
  <!-- link extra para o painel — só aparece se o utilizador for funcionário -->
  <div class="hx-divider my-2"></div>
  <a href="<?= BASE_URL ?>/painel" class="hx-dropdown-item" style="border-radius:var(--radius-sm);">
    <i class="bi bi-grid"></i> Painel interno
  </a>
  <?php endif; ?>

  <div class="hx-divider my-2"></div>
  <a href="<?= BASE_URL ?>/logout" class="hx-dropdown-item" style="color:var(--danger);border-radius:var(--radius-sm);">
    <i class="bi bi-box-arrow-right"></i> Sair
  </a>
</div>
