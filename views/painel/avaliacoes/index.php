<?php
// ============================================================
// painel/avaliacoes/index.php — moderação de avaliações de produtos
// filtra por pendente/aprovado/todas; aprovar ou eliminar cada avaliação
// variáveis: $avs, $filtro
// ============================================================
$pageTitle = 'Avaliações'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Avaliações</h1>
</div>

<!-- tabs de filtro — navegação por link GET em vez de form submit -->
<div class="pnl-card mb-4">
  <div class="d-flex gap-2 p-3">
    <?php foreach (['pendente'=>'Pendentes','aprovado'=>'Aprovadas',''=>'Todas'] as $v => $l): ?>
    <!-- botão activo fica primary, os outros ficam ghost -->
    <a href="?filtro=<?=$v?>" class="btn-hex <?=$filtro===$v?'btn-hex-primary':'btn-hex-ghost'?>" style="padding:.3rem .9rem;font-size:.85rem;"><?=$l?></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="d-flex flex-column gap-3">
  <?php if (empty($avs)): ?>
  <div class="pnl-card p-5 text-center"><p class="text-muted">Nenhuma avaliação encontrada.</p></div>
  <?php else: ?>
  <?php foreach ($avs as $av): ?>
  <div class="pnl-card p-3 d-flex gap-3 align-items-start">
    <div class="flex-grow-1">
      <div class="d-flex align-items-center gap-2 mb-1">
        <!-- badge com o nome do produto para contexto rápido -->
        <span class="hx-badge hx-badge-muted" style="font-size:.7rem;"><?= htmlspecialchars($av['produto']) ?></span>
        <span class="text-muted" style="font-size:.8rem;"><i class="bi bi-person"></i> <?= htmlspecialchars($av['cliente']) ?></span>
        <!-- estrelas calculadas com loop 1-5; star-fill para as preenchidas -->
        <span style="color:var(--warning);font-size:.85rem;"><?php for($s=1;$s<=5;$s++): ?><i class="bi bi-star<?=$s<=$av['rating']?'-fill':''?>"></i><?php endfor; ?></span>
      </div>
      <?php if ($av['comentario']): ?><p class="text-muted mb-0" style="font-size:.85rem;"><?= htmlspecialchars($av['comentario']) ?></p><?php endif; ?>
      <p class="text-muted mb-0" style="font-size:.75rem;margin-top:.3rem;"><?= date('d/m/Y H:i',strtotime($av['created_at'])) ?></p>
    </div>
    <div class="d-flex gap-2 flex-shrink-0">
      <!-- botão aprovar só aparece se a avaliação ainda estiver pendente -->
      <?php if (!$av['aprovado']): ?>
      <form method="POST" action="<?= BASE_URL ?>/painel/avaliacao/<?=$av['id']?>/aprovar">
        <?= csrfInput() ?>
        <button type="submit" class="btn-hex btn-hex-primary" style="padding:.2rem .7rem;font-size:.8rem;"><i class="bi bi-check-lg"></i> Aprovar</button>
      </form>
      <?php endif; ?>
      <!-- eliminar tem confirm() no onsubmit para evitar apagar por acidente -->
      <form method="POST" action="<?= BASE_URL ?>/painel/avaliacao/<?=$av['id']?>/eliminar" onsubmit="return confirmarEliminar('Avaliação de <?= addslashes(htmlspecialchars($av['autor'] ?? 'utilizador')) ?>')">
        <?= csrfInput() ?>
        <button type="submit" class="btn-hex btn-hex-danger" style="padding:.2rem .7rem;font-size:.8rem;"><i class="bi bi-trash"></i></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php endif; ?>
</div>
