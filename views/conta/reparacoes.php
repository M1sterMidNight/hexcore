<?php
// ============================================================
// conta/reparacoes.php — lista de reparações do cliente
// variáveis: $reparacoes (todas, sem limite)
// ============================================================
require BASE_PATH . '/views/layouts/header.php'; ?>

<div class="container-xxl py-4 px-3 px-lg-4">
  <div class="row g-4">
    <div class="col-12 col-md-3"><?php include BASE_PATH . '/views/conta/_sidebar.php'; ?></div>
    <div class="col-12 col-md-9">
      <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="section-title">As minhas reparações</h1>
        <a href="<?= BASE_URL ?>/reparacoes" class="btn-hex btn-hex-primary"><i class="bi bi-plus"></i> Nova reparação</a>
      </div>
      <?php if (empty($reparacoes)): ?>
        <div class="hx-card p-5 text-center">
          <i class="bi bi-tools" style="font-size:3rem;color:var(--text-dim);"></i>
          <h4 class="mt-3">Sem reparações</h4>
          <a href="<?= BASE_URL ?>/reparacoes" class="btn-hex btn-hex-primary mt-3">Pedir reparação</a>
        </div>
      <?php else: ?>
        <div class="hx-card overflow-hidden">
          <?php foreach ($reparacoes as $r): ?>
          <div class="d-flex flex-wrap align-items-center gap-3 p-3" style="border-bottom:1px solid var(--border);">
            <div class="flex-grow-1">
              <p style="font-weight:600;margin:0;font-size:.9rem;"><?= htmlspecialchars($r['marca'].' '.$r['modelo']) ?></p>
              <p class="text-muted mb-0" style="font-size:.75rem;"><?= htmlspecialchars($r['tipo_dispositivo']) ?> · <?= date('d/m/Y', strtotime($r['data_entrada'])) ?></p>
            </div>
            <?php
            // mapeamento de status para cores de badge
            $statusColors = [
              'recebido' => 'hx-badge-muted',   'analise'   => 'hx-badge-warning',
              'orcamento'=> 'hx-badge-warning',  'aprovado'  => 'hx-badge-info',
              'reparacao'=> 'hx-badge-accent',   'pronto'    => 'hx-badge-success',
              'entregue' => 'hx-badge-success',  'cancelado' => 'hx-badge-danger'
            ];
            ?>
            <span class="hx-badge <?= $statusColors[$r['status']] ?? 'hx-badge-muted' ?>"><?= ucfirst($r['status']) ?></span>
            <?php if ($r['orcamento']): ?>
              <span style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);">
                <?= number_format((float)$r['orcamento'],2,',','.') ?>€
              </span>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/conta/reparacao/<?= $r['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;font-size:.8rem;">Ver</a>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require BASE_PATH . '/views/layouts/footer.php'; ?>
