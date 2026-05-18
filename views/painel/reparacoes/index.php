<?php
// ============================================================
// painel/reparacoes/index.php — listagem de reparações do painel
// filtra por estado do workflow; mostra cliente anónimo se sem conta
// variáveis: $reparacoes, $total, $totalPaginas, $p, $status
// ============================================================
$pageTitle = 'Reparações'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Reparações</h1>
  <span class="text-muted"><?= number_format($total) ?> registo(s)</span>
</div>

<!-- filtro só por estado — o workflow de reparações tem 8 estados distintos -->
<div class="pnl-card mb-4">
  <form method="GET" class="d-flex gap-2 p-3">
    <select name="status" class="hx-input" style="max-width:180px;">
      <option value="">Todos</option>
      <?php foreach (['recebido','analise','orcamento','aprovado','reparacao','pronto','entregue','cancelado'] as $s): ?>
      <option value="<?=$s?>" <?=$status===$s?'selected':''?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Filtrar</button>
  </form>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Cliente</th><th>Dispositivo</th><th>Estado</th><th>Orçamento</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php
        // mapa de estados do workflow → badge visual
        // analise e orcamento ficam amarelos (aguardam acção); pronto e entregue ficam verdes
        $sc=['recebido'=>'hx-badge-muted','analise'=>'hx-badge-warning','orcamento'=>'hx-badge-warning','aprovado'=>'hx-badge-info','reparacao'=>'hx-badge-accent','pronto'=>'hx-badge-success','entregue'=>'hx-badge-success','cancelado'=>'hx-badge-danger'];
        ?>
        <?php foreach ($reparacoes as $r): ?>
        <tr>
          <td><strong>#<?=$r['id']?></strong></td>
          <!-- cliente pode ser anónimo se a reparação foi submetida sem conta -->
          <td><?= htmlspecialchars($r['cliente'] ?? 'Anónimo') ?></td>
          <td>
            <?= htmlspecialchars($r['marca'].' '.$r['modelo']) ?>
            <br><span class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($r['tipo_dispositivo']) ?></span>
          </td>
          <td><span class="hx-badge <?=$sc[$r['status']]??'hx-badge-muted'?>"><?= ucfirst($r['status']) ?></span></td>
          <!-- orçamento é nullable — '—' quando ainda não foi definido pelo técnico -->
          <td><?= $r['orcamento'] ? number_format((float)$r['orcamento'],2,',','.') . '€' : '—' ?></td>
          <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y',strtotime($r['data_entrada'])) ?></td>
          <td><a href="<?= BASE_URL ?>/painel/reparacao/<?=$r['id']?>" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;">Ver</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPaginas>1): ?><nav class="mt-3"><ul class="hx-pagination"><?php for($i=1;$i<=$totalPaginas;$i++): ?><li class="<?=$i===$p?'active':''?>"><a href="?<?=http_build_query(array_merge($_GET,['p'=>$i]))?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
