<?php
// ============================================================
// painel/encomendas/index.php — lista de todas as encomendas
// filtragem por texto livre ($q) e por estado ($status)
// variáveis: $encomendas, $total, $totalPaginas, $p, $q, $status
// ============================================================
$pageTitle = 'Encomendas'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Encomendas</h1>
  <!-- total calculado pelo controller com os filtros aplicados -->
  <span class="text-muted"><?= number_format($total) ?> encomenda(s)</span>
</div>

<!-- formulário de filtro — método GET para manter os filtros na URL e poder partilhar/guardar a pesquisa -->
<div class="pnl-card mb-4">
  <form method="GET" class="d-flex flex-wrap gap-2 p-3">
    <!-- o campo q pesquisa por ID, nome do cliente ou email — o controller faz LIKE %q% -->
    <input type="text" name="q" class="hx-input" placeholder="ID, nome ou email..." value="<?= htmlspecialchars($q) ?>" style="max-width:220px;">
    <!-- dropdown de estados — vazio = sem filtro, mostra tudo -->
    <select name="status" class="hx-input" style="max-width:160px;">
      <option value="">Todos os estados</option>
      <?php foreach (['pendente','pago','processando','enviado','entregue','cancelado','reembolsado'] as $s): ?>
      <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Filtrar</button>
    <!-- botão "Limpar" só aparece se houver filtros activos -->
    <?php if ($q||$status): ?><a href="<?= BASE_URL ?>/painel/encomendas" class="btn-hex btn-hex-ghost" style="padding:.4rem .8rem;">Limpar</a><?php endif; ?>
  </form>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Cliente</th><th>Email</th><th>Total</th><th>Estado</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php if (empty($encomendas)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">Nenhuma encomenda encontrada.</td></tr>
        <?php else: ?>
        <?php
        // mapa de status → classe CSS do badge; 'pago' e 'entregue' ficam verdes, 'cancelado' fica vermelho
        $sc=['pendente'=>'hx-badge-warning','pago'=>'hx-badge-success','processando'=>'hx-badge-info','enviado'=>'hx-badge-accent','entregue'=>'hx-badge-success','cancelado'=>'hx-badge-danger','reembolsado'=>'hx-badge-muted'];
        ?>
        <?php foreach ($encomendas as $e): ?>
        <tr>
          <td><strong>#<?= $e['id'] ?></strong></td>
          <td><?= htmlspecialchars($e['nome']) ?></td>
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($e['email']) ?></td>
          <td style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);"><?= number_format((float)$e['total'],2,',','.') ?>€</td>
          <!-- ?? 'hx-badge-muted' como fallback para estados desconhecidos que possam aparecer no futuro -->
          <td><span class="hx-badge <?= $sc[$e['status']]??'hx-badge-muted' ?>"><?= ucfirst($e['status']) ?></span></td>
          <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y H:i',strtotime($e['created_at'])) ?></td>
          <td><a href="<?= BASE_URL ?>/painel/encomenda/<?= $e['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;">Ver</a></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPaginas > 1): ?>
<!-- paginação — array_merge preserva os filtros activos (q e status) ao mudar de página -->
<nav class="mt-3"><ul class="hx-pagination">
  <?php for($i=1;$i<=$totalPaginas;$i++): ?>
  <li class="<?=$i===$p?'active':''?>"><a href="?<?= http_build_query(array_merge($_GET,['p'=>$i])) ?>"><?=$i?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>
