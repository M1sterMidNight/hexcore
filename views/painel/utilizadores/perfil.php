<?php
// ============================================================
// painel/utilizadores/perfil.php — perfil completo de um utilizador (só leitura)
// variáveis: $user, $stats, $ultEncomendas, $ultReparacoes, $ultTickets
// ============================================================
$pageTitle = 'Perfil — ' . $user['nome'];

$rc = [ROLE_ADMIN=>'hx-badge-danger', ROLE_GERENTE=>'hx-badge-accent', ROLE_TRABALHADOR=>'hx-badge-info', ROLE_CLIENTE=>'hx-badge-muted'];
$encSc = ['pago'=>'hx-badge-success','pendente'=>'hx-badge-warning','cancelado'=>'hx-badge-danger','reembolsado'=>'hx-badge-muted'];
$repSc = ['recebido'=>'hx-badge-muted','analise'=>'hx-badge-warning','orcamento'=>'hx-badge-warning','aprovado'=>'hx-badge-info','reparacao'=>'hx-badge-accent','pronto'=>'hx-badge-success','entregue'=>'hx-badge-success','cancelado'=>'hx-badge-danger'];
$tckSc = ['aberto'=>'hx-badge-warning','em_curso'=>'hx-badge-info','resolvido'=>'hx-badge-success','fechado'=>'hx-badge-muted'];
?>

<div class="d-flex align-items-center gap-3 mb-4">
  <a href="<?= BASE_URL ?>/painel/utilizadores" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title">Perfil do Utilizador</h1>
  <a href="<?= BASE_URL ?>/painel/utilizador/<?= $user['id'] ?>/editar" class="btn-hex btn-hex-outline ms-auto" style="padding:.3rem .8rem;font-size:.85rem;">
    <i class="bi bi-pencil"></i> Editar
  </a>
</div>

<!-- cabeçalho: avatar + dados principais -->
<div class="pnl-card p-4 mb-4">
  <div class="d-flex align-items-center gap-4 flex-wrap">
    <?php if (!empty($user['imagem'])): ?>
      <img src="<?= BASE_URL . '/uploads/' . htmlspecialchars($user['imagem']) ?>"
           style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:2px solid var(--border);"
           alt="<?= htmlspecialchars($user['nome']) ?>">
    <?php else: ?>
      <div style="width:80px;height:80px;border-radius:50%;background:var(--surface-raised);display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:700;color:var(--accent);border:2px solid var(--border);">
        <?= strtoupper(substr($user['nome'], 0, 2)) ?>
      </div>
    <?php endif; ?>
    <div class="flex-grow-1">
      <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
        <h2 style="font-size:1.3rem;font-weight:700;margin:0;"><?= htmlspecialchars($user['nome']) ?></h2>
        <span class="hx-badge <?= $rc[$user['role']] ?? 'hx-badge-muted' ?>"><?= ucfirst($user['role']) ?></span>
        <span class="hx-badge <?= $user['ativo'] ? 'hx-badge-success' : 'hx-badge-danger' ?>"><?= $user['ativo'] ? 'Ativo' : 'Inativo' ?></span>
      </div>
      <p class="text-muted mb-1" style="font-size:.9rem;"><i class="bi bi-envelope" style="margin-right:.3rem;"></i><?= htmlspecialchars($user['email']) ?></p>
      <?php if (!empty($user['contacto'])): ?>
      <p class="text-muted mb-1" style="font-size:.9rem;"><i class="bi bi-telephone" style="margin-right:.3rem;"></i><?= htmlspecialchars($user['contacto']) ?></p>
      <?php endif; ?>
      <?php if (!empty($user['nif'])): ?>
      <p class="text-muted mb-0" style="font-size:.9rem;"><i class="bi bi-person-vcard" style="margin-right:.3rem;"></i>NIF: <?= htmlspecialchars($user['nif']) ?></p>
      <?php endif; ?>
    </div>
    <p class="text-muted mb-0" style="font-size:.8rem;align-self:flex-start;">Registado em<br><strong><?= date('d/m/Y', strtotime($user['created_at'])) ?></strong></p>
  </div>
</div>

<!-- estatísticas rápidas -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="pnl-card p-3 text-center">
      <p style="font-size:1.6rem;font-weight:700;color:var(--success);margin:0;"><?= number_format($stats['total_gasto'], 2, ',', '.') ?>€</p>
      <p class="text-muted mb-0" style="font-size:.8rem;">Total gasto</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="pnl-card p-3 text-center">
      <p style="font-size:1.6rem;font-weight:700;color:var(--accent);margin:0;"><?= $stats['encomendas'] ?></p>
      <p class="text-muted mb-0" style="font-size:.8rem;">Encomendas</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="pnl-card p-3 text-center">
      <p style="font-size:1.6rem;font-weight:700;color:var(--warning);margin:0;"><?= $stats['reparacoes'] ?></p>
      <p class="text-muted mb-0" style="font-size:.8rem;">Reparações</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="pnl-card p-3 text-center">
      <p style="font-size:1.6rem;font-weight:700;color:var(--text-muted);margin:0;"><?= $stats['tickets'] ?></p>
      <p class="text-muted mb-0" style="font-size:.8rem;">Tickets</p>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- últimas encomendas -->
  <div class="col-12 col-lg-4">
    <div class="pnl-card overflow-hidden h-100">
      <div class="p-3 border-bottom" style="border-color:var(--border)!important;">
        <p style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin:0;">Últimas Encomendas</p>
      </div>
      <?php if ($ultEncomendas): ?>
      <ul class="list-unstyled mb-0">
        <?php foreach ($ultEncomendas as $e): ?>
        <li style="padding:.6rem 1rem;border-bottom:1px solid var(--border);">
          <div class="d-flex align-items-center justify-content-between gap-2">
            <a href="<?= BASE_URL ?>/painel/encomenda/<?= $e['id'] ?>" style="font-size:.85rem;color:var(--text);text-decoration:none;">#<?= $e['id'] ?></a>
            <span class="hx-badge <?= $encSc[$e['status']] ?? 'hx-badge-muted' ?>"><?= ucfirst($e['status']) ?></span>
          </div>
          <div class="d-flex justify-content-between mt-1">
            <span class="text-muted" style="font-size:.75rem;"><?= date('d/m/Y', strtotime($e['created_at'])) ?></span>
            <span style="font-size:.8rem;font-weight:600;"><?= number_format((float)$e['total'], 2, ',', '.') ?>€</span>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p class="text-muted p-3 mb-0" style="font-size:.85rem;">Sem encomendas.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- últimas reparações -->
  <div class="col-12 col-lg-4">
    <div class="pnl-card overflow-hidden h-100">
      <div class="p-3 border-bottom" style="border-color:var(--border)!important;">
        <p style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin:0;">Últimas Reparações</p>
      </div>
      <?php if ($ultReparacoes): ?>
      <ul class="list-unstyled mb-0">
        <?php foreach ($ultReparacoes as $r): ?>
        <li style="padding:.6rem 1rem;border-bottom:1px solid var(--border);">
          <div class="d-flex align-items-center justify-content-between gap-2">
            <a href="<?= BASE_URL ?>/painel/reparacao/<?= $r['id'] ?>" style="font-size:.85rem;color:var(--text);text-decoration:none;">#<?= $r['id'] ?> — <?= htmlspecialchars($r['marca'] . ' ' . $r['modelo']) ?></a>
            <span class="hx-badge <?= $repSc[$r['status']] ?? 'hx-badge-muted' ?>"><?= ucfirst($r['status']) ?></span>
          </div>
          <p class="text-muted mb-0 mt-1" style="font-size:.75rem;"><?= htmlspecialchars($r['tipo_dispositivo']) ?> · <?= date('d/m/Y', strtotime($r['data_entrada'])) ?></p>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p class="text-muted p-3 mb-0" style="font-size:.85rem;">Sem reparações.</p>
      <?php endif; ?>
    </div>
  </div>

  <!-- últimos tickets -->
  <div class="col-12 col-lg-4">
    <div class="pnl-card overflow-hidden h-100">
      <div class="p-3 border-bottom" style="border-color:var(--border)!important;">
        <p style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin:0;">Últimos Tickets</p>
      </div>
      <?php if ($ultTickets): ?>
      <ul class="list-unstyled mb-0">
        <?php foreach ($ultTickets as $t): ?>
        <li style="padding:.6rem 1rem;border-bottom:1px solid var(--border);">
          <div class="d-flex align-items-center justify-content-between gap-2">
            <a href="<?= BASE_URL ?>/painel/ticket/<?= $t['id'] ?>" style="font-size:.85rem;color:var(--text);text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px;" title="<?= htmlspecialchars($t['assunto']) ?>">#<?= $t['id'] ?> <?= htmlspecialchars($t['assunto']) ?></a>
            <span class="hx-badge <?= $tckSc[$t['status']] ?? 'hx-badge-muted' ?>"><?= ucfirst(str_replace('_',' ',$t['status'])) ?></span>
          </div>
          <p class="text-muted mb-0 mt-1" style="font-size:.75rem;"><?= date('d/m/Y', strtotime($t['created_at'])) ?></p>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
      <p class="text-muted p-3 mb-0" style="font-size:.85rem;">Sem tickets.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
