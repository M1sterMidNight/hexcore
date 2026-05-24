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
          <!-- IP mascarado por defeito; botão olho revela/oculta -->
          <td class="text-muted" style="font-size:.8rem;white-space:nowrap;">
            <?php if (!empty($l['ip'])): ?>
              <span class="ip-mask" data-ip="<?= htmlspecialchars($l['ip']) ?>">•••.•••.•••.•••</span>
              <button class="ip-toggle" title="Mostrar/ocultar IP" style="background:none;border:none;padding:0 0 0 3px;cursor:pointer;color:var(--text-muted);vertical-align:middle;line-height:1;">
                <i class="bi bi-eye" style="font-size:.85rem;"></i>
              </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.querySelectorAll('.ip-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const span = btn.previousElementSibling;
    const real = span.dataset.ip;
    const hidden = '•••.•••.•••.•••';
    const visible = span.textContent.trim() === hidden;
    span.textContent = visible ? real : hidden;
    btn.querySelector('i').className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
  });
});
</script>

<!-- paginação simples sem filtros — audit log ordenado por data DESC no controller -->
<?php if ($totalPaginas>1): ?><nav class="mt-3"><ul class="hx-pagination"><?php for($i=1;$i<=$totalPaginas;$i++): ?><li class="<?=$i===$p?'active':''?>"><a href="?p=<?=$i?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
