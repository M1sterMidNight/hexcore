<?php
// ============================================================
// painel/reembolsos/index.php — lista de pedidos de reembolso
// variáveis: $reembolsos, $status, $total, $totalPaginas, $p
// ============================================================
$pageTitle = 'Reembolsos'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Reembolsos</h1>
  <span class="text-muted"><?= number_format($total) ?> pedido(s)</span>
</div>

<div class="pnl-card mb-4">
  <form method="GET" class="d-flex flex-wrap gap-2 p-3">
    <select name="status" class="hx-input" style="max-width:200px;" aria-label="Estado">
      <option value="">Todos os estados</option>
      <?php foreach (Reembolso::ESTADOS as $codigo => [$texto, $cor]): ?>
      <option value="<?= $codigo ?>" <?= $status === $codigo ? 'selected' : '' ?>><?= $texto ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Filtrar</button>
    <?php if ($status): ?><a href="<?= BASE_URL ?>/painel/reembolsos" class="btn-hex btn-hex-ghost" style="padding:.4rem .8rem;">Limpar</a><?php endif; ?>
  </form>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Encomenda</th><th>Cliente</th><th>Motivo</th><th>Valor</th><th>Estado</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php if (!$reembolsos): ?>
        <tr><td colspan="8" class="text-center text-muted py-4">Nenhum pedido de reembolso.</td></tr>
        <?php endif; ?>
        <?php foreach ($reembolsos as $r): [$texto, $cor] = Reembolso::ESTADOS[$r['status']]; ?>
        <tr>
          <td><strong>#<?= $r['id'] ?></strong></td>
          <td>#<?= $r['encomenda_id'] ?></td>
          <td><?= htmlspecialchars($r['cliente_nome']) ?></td>
          <td class="text-muted" style="font-size:.85rem;"><?= Reembolso::MOTIVOS[$r['motivo']] ?></td>
          <td style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);"><?= Reembolso::euros(Reembolso::centimos($r['valor_aprovado'] ?? $r['valor_pedido'])) ?></td>
          <td><span class="hx-badge <?= $cor ?>"><?= $texto ?></span></td>
          <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
          <td><a href="<?= BASE_URL ?>/painel/reembolso/<?= $r['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;">Ver</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPaginas > 1): ?>
<nav class="mt-3"><ul class="hx-pagination">
  <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
  <li class="<?= $i === $p ? 'active' : '' ?>"><a href="?<?= htmlspecialchars(http_build_query(['status' => $status, 'p' => $i])) ?>"><?= $i ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>
