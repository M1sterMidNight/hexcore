<?php
// ============================================================
// painel/tickets/index.php — lista de tickets de suporte
// filtra por estado; o badge no título mostra o total com filtros
// variáveis: $tickets, $total, $totalPaginas, $p, $status
// ============================================================
$pageTitle = 'Tickets de Suporte'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <!-- badge amarelo no título para chamar atenção ao número total de tickets activos -->
  <h1 class="pnl-page-title">Tickets <span class="hx-badge hx-badge-warning ms-2"><?= $total ?></span></h1>
</div>

<!-- filtro só por estado — os estados têm underscore na DB (em_analise), str_replace trata do display -->
<div class="pnl-card mb-4">
  <form method="GET" class="d-flex gap-2 p-3">
    <select name="status" class="hx-input" style="max-width:180px;">
      <option value="">Todos</option>
      <?php foreach (['aberto','em_analise','resolvido','fechado'] as $s): ?>
      <option value="<?=$s?>" <?=$status===$s?'selected':''?>><?= str_replace('_',' ',ucfirst($s)) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Filtrar</button>
  </form>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Cliente</th><th>Assunto</th><th>Estado</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php
        // 'aberto' fica amarelo para urgência; 'resolvido' e 'fechado' ficam verdes
        $sc=['aberto'=>'hx-badge-warning','em_analise'=>'hx-badge-accent','resolvido'=>'hx-badge-success','fechado'=>'hx-badge-success'];
        ?>
        <?php foreach ($tickets as $t): ?>
        <tr>
          <td><strong>#<?=$t['id']?></strong></td>
          <td><?= htmlspecialchars($t['cliente']) ?></td>
          <td><?= htmlspecialchars($t['assunto']) ?></td>
          <!-- str_replace troca o underscore por espaço para apresentação — 'em_analise' → 'Em analise' -->
          <td><span class="hx-badge <?=$sc[$t['status']]??'hx-badge-muted'?>"><?= str_replace('_',' ',ucfirst($t['status'])) ?></span></td>
          <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y H:i',strtotime($t['created_at'])) ?></td>
          <td><a href="<?= BASE_URL ?>/painel/ticket/<?=$t['id']?>" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;">Ver</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPaginas>1): ?><nav class="mt-3"><ul class="hx-pagination"><?php for($i=1;$i<=$totalPaginas;$i++): ?><li class="<?=$i===$p?'active':''?>"><a href="?<?=http_build_query(array_merge($_GET,['p'=>$i]))?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
