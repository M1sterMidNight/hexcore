<?php
// ============================================================
// painel/relatorios/index.php — relatórios de vendas com intervalo de datas
// gráfico de linha (receita diária) + top 10 produtos + KPIs do período
// variáveis: $de, $ate, $totalReceita, $totalEnc, $topProdutos, $vendasPorDia
// ============================================================
$pageTitle = 'Relatórios'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Relatórios de Vendas</h1>
</div>

<!-- filtro de intervalo de datas — GET para manter os valores na URL -->
<div class="pnl-card mb-4">
  <form method="GET" class="d-flex flex-wrap gap-2 p-3 align-items-end">
    <div>
      <label class="hx-label" for="rel-de">De</label>
      <input type="date" id="rel-de" name="de" class="hx-input" value="<?= htmlspecialchars($de) ?>">
    </div>
    <div>
      <label class="hx-label" for="rel-ate">Até</label>
      <input type="date" id="rel-ate" name="ate" class="hx-input" value="<?= htmlspecialchars($ate) ?>">
    </div>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Aplicar</button>
  </form>
</div>

<!-- KPIs do período seleccionado — ticket médio calculado aqui na view -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(0,229,255,.1);"><i class="bi bi-currency-euro" style="color:var(--accent);"></i></div>
      <div><p class="pnl-stat-label">Receita total</p><p class="pnl-stat-value"><?= number_format((float)$totalReceita,2,',','.') ?>€</p></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(116,192,252,.1);"><i class="bi bi-bag-check" style="color:#74c0fc;"></i></div>
      <div><p class="pnl-stat-label">Encomendas</p><p class="pnl-stat-value"><?= number_format($totalEnc) ?></p></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(130,204,124,.1);"><i class="bi bi-receipt" style="color:#82cc7c;"></i></div>
      <!-- ticket médio = receita / nº encomendas; guarda de divisão por zero -->
      <div><p class="pnl-stat-label">Ticket médio</p><p class="pnl-stat-value"><?= $totalEnc ? number_format($totalReceita/$totalEnc,2,',','.') : '0,00' ?>€</p></div>
    </div>
  </div>
</div>

<!-- gráfico de linha — receita diária ao longo do período; dados injectados via $extraJs abaixo -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Receita diária</h5></div>
      <div style="position:relative;height:280px;padding:.5rem 1rem 1rem;">
        <canvas id="receitaChart"></canvas>
      </div>
    </div>
  </div>
</div>

<!-- tabela de top 10 — produtos mais vendidos por receita no período -->
<div class="pnl-card">
  <div class="pnl-card-head"><h5 class="pnl-card-title">Top 10 produtos</h5></div>
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Produto</th><th>Unidades vendidas</th><th>Receita</th></tr></thead>
      <tbody>
        <?php foreach ($topProdutos as $i => $tp): ?>
        <tr>
          <td class="text-muted"><?= $i+1 ?></td>
          <td><?= htmlspecialchars($tp['titulo']) ?></td>
          <td><?= number_format($tp['vendas']) ?></td>
          <td style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);"><?= number_format((float)$tp['receita'],2,',','.') ?>€</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
// prepara os arrays de labels e valores para o Chart.js
$labels = array_map(fn($v) => date('d/m', strtotime($v['dia'])), $vendasPorDia);
$vals   = array_map(fn($v) => (float)$v['receita'], $vendasPorDia);
// injecto o gráfico de linha via $extraJs — mesmo padrão do dashboard mas tipo 'line' em vez de 'bar'
$extraJs[] = "
(function(){
const ctx = document.getElementById('receitaChart').getContext('2d');
const accent = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim()||'#00E5FF';
new Chart(ctx,{
  type:'line',
  data:{
    labels:".json_encode($labels).",
    datasets:[{label:'Receita (€)',data:".json_encode($vals).",fill:true,backgroundColor:accent+'22',borderColor:accent,borderWidth:2,tension:.3,pointRadius:3}]
  },
  options:{
    responsive:true,maintainAspectRatio:false,
    plugins:{legend:{display:false}},
    scales:{
      x:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'#888'}},
      y:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'#888',callback:v=>v+'€'}}
    }
  }
});
})();
";
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
