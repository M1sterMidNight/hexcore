<?php
// ============================================================
// painel/audit/index.php — log de auditoria de acções sensíveis
// só admin tem acesso; só leitura, sem filtros — registo histórico completo
// variáveis: $logs, $total, $totalPaginas, $p
// ============================================================
$pageTitle = 'Audit Log'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Audit Log</h1>
  <span class="text-muted"><?= number_format($total) ?> registo(s)</span>
</div>

<!-- tabela só de leitura — as entradas são escritas pela função auditLog() em auth.php -->
<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>Data</th><th>Utilizador</th><th>Ação</th><th>Detalhe</th><th>IP</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <!-- timestamp completo com segundos para auditoria rigorosa -->
          <td class="text-muted" style="font-size:.8rem;white-space:nowrap;"><?= date('d/m/Y H:i:s',strtotime($l['created_at'])) ?></td>
          <!-- 'Sistema' quando a acção foi feita por um processo automatizado (ex: cron, webhook) -->
          <td style="font-size:.85rem;"><?= htmlspecialchars($l['nome'] ?? 'Sistema') ?></td>
          <!-- ação em formato 'verbo_recurso' ex: 'login_ok', 'stock_atualizado' — indexada para queries -->
          <td><code style="font-size:.8rem;color:var(--accent);"><?= htmlspecialchars($l['acao']) ?></code></td>
          <!-- tabela + registo_id identifica o registo afectado — ex: 'encomendas #47' -->
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($l['tabela'] ?? '') ?> <?= $l['registo_id'] ? '#'.$l['registo_id'] : '' ?></td>
          <!-- IP para rastrear acesso suspeito de endereços não habituais -->
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($l['ip'] ?? '') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- paginação simples sem filtros — audit log ordenado por data DESC no controller -->
<?php if ($totalPaginas>1): ?><nav class="mt-3"><ul class="hx-pagination"><?php for($i=1;$i<=$totalPaginas;$i++): ?><li class="<?=$i===$p?'active':''?>"><a href="?p=<?=$i?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
