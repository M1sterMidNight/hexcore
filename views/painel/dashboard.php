<?php
// ============================================================
// painel/dashboard.php — página inicial do painel interno
// incluso pelo PainelController::render('dashboard')
// variáveis: $stats, $recenteEncomendas, $vendasSemana
// ============================================================
$pageTitle = 'Dashboard'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Dashboard</h1>
  <?php
  $diasPT   = ['Sunday'=>'Domingo','Monday'=>'Segunda-feira','Tuesday'=>'Terça-feira','Wednesday'=>'Quarta-feira','Thursday'=>'Quinta-feira','Friday'=>'Sexta-feira','Saturday'=>'Sábado'];
  $mesesPT  = ['January'=>'Janeiro','February'=>'Fevereiro','March'=>'Março','April'=>'Abril','May'=>'Maio','June'=>'Junho','July'=>'Julho','August'=>'Agosto','September'=>'Setembro','October'=>'Outubro','November'=>'Novembro','December'=>'Dezembro'];
  $dataHoje = $diasPT[date('l')] . ', ' . date('d') . ' de ' . $mesesPT[date('F')] . ' de ' . date('Y');
  ?>
  <span class="text-muted" style="font-size:.85rem;"><?= $dataHoje ?> &nbsp;<span id="pnl-clock"></span></span>
  <script>
    (function() {
      function tick() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2,'0');
        const m = String(now.getMinutes()).padStart(2,'0');
        document.getElementById('pnl-clock').textContent = h + ':' + m;
      }
      tick();
      setInterval(tick, 10000);
    })();
  </script>
</div>

<!-- KPIs do dia -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(0,229,255,.1);"><i class="bi bi-currency-euro" style="color:var(--accent);"></i></div>
      <div>
        <p class="pnl-stat-label">Vendas hoje</p>
        <p class="pnl-stat-value"><?= number_format((float)$stats['vendas_hoje'],2,',','.') ?>€</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(116,192,252,.1);"><i class="bi bi-bag-check" style="color:#74c0fc;"></i></div>
      <div>
        <p class="pnl-stat-label">Encomendas hoje</p>
        <p class="pnl-stat-value"><?= $stats['encomendas_hoje'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(130,204,124,.1);"><i class="bi bi-people" style="color:#82cc7c;"></i></div>
      <div>
        <p class="pnl-stat-label">Clientes</p>
        <p class="pnl-stat-value"><?= number_format($stats['clientes_total']) ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,107,107,.1);"><i class="bi bi-exclamation-triangle" style="color:#ff6b6b;"></i></div>
      <div>
        <p class="pnl-stat-label">Stock baixo</p>
        <p class="pnl-stat-value"><?= $stats['stock_baixo'] ?></p>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <!-- gráfico de barras — receita dos últimos 7 dias (Chart.js) -->
  <div class="col-12 col-lg-7">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Vendas – últimos 7 dias</h5>
      </div>
      <div style="position:relative;height:220px;padding:0 1rem 1rem;">
        <canvas id="vendasChart"></canvas>
      </div>
    </div>
  </div>
  <!-- alertas rápidos para acção imediata -->
  <div class="col-12 col-lg-5">
    <div class="pnl-card h-100">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Alertas rápidos</h5>
      </div>
      <div class="d-flex flex-column gap-2 p-3">
        <a href="<?= BASE_URL ?>/painel/tickets?status=aberto" class="pnl-alert-item">
          <i class="bi bi-headset"></i>
          <span><?= $stats['tickets_abertos'] ?> ticket(s) aberto(s)</span>
          <i class="bi bi-chevron-right ms-auto"></i>
        </a>
        <a href="<?= BASE_URL ?>/painel/reparacoes" class="pnl-alert-item">
          <i class="bi bi-tools"></i>
          <span><?= $stats['reparacoes_abertas'] ?> reparação(ões) em curso</span>
          <i class="bi bi-chevron-right ms-auto"></i>
        </a>
        <!-- item fica vermelho se houver stock baixo -->
        <a href="<?= BASE_URL ?>/painel/stock?filtro=baixo" class="pnl-alert-item <?= $stats['stock_baixo'] ? 'danger' : '' ?>">
          <i class="bi bi-boxes"></i>
          <span><?= $stats['stock_baixo'] ?> produto(s) com stock baixo</span>
          <i class="bi bi-chevron-right ms-auto"></i>
        </a>
        <a href="<?= BASE_URL ?>/painel/avaliacoes?filtro=pendente" class="pnl-alert-item">
          <i class="bi bi-star-half"></i>
          <span>Avaliações pendentes de aprovação</span>
          <i class="bi bi-chevron-right ms-auto"></i>
        </a>
      </div>
    </div>
  </div>
</div>

<!-- tabela de encomendas recentes -->
<div class="pnl-card">
  <div class="pnl-card-head">
    <h5 class="pnl-card-title">Encomendas recentes</h5>
    <a href="<?= BASE_URL ?>/painel/encomendas" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todas</a>
  </div>
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($recenteEncomendas as $e): ?>
        <?php $statusColors=['pendente'=>'hx-badge-warning','pago'=>'hx-badge-success','processando'=>'hx-badge-info','enviado'=>'hx-badge-accent','entregue'=>'hx-badge-success','cancelado'=>'hx-badge-danger','reembolsado'=>'hx-badge-muted']; ?>
        <tr>
          <td><strong>#<?= $e['id'] ?></strong></td>
          <td><?= htmlspecialchars($e['nome']) ?></td>
          <td style="font-family:'Rajdhani',sans-serif;font-weight:700;color:var(--accent);"><?= number_format((float)$e['total'],2,',','.') ?>€</td>
          <td><span class="hx-badge <?= $statusColors[$e['status']] ?? 'hx-badge-muted' ?>"><?= ucfirst($e['status']) ?></span></td>
          <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y H:i', strtotime($e['created_at'])) ?></td>
          <td><a href="<?= BASE_URL ?>/painel/encomenda/<?= $e['id'] ?>" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;">Ver</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
// prepara os dados para o gráfico de barras do Chart.js
$labels  = [];
$values  = [];
$diasMap = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $diasMap[$d] = 0;
}
foreach ($vendasSemana as $v) $diasMap[$v['dia']] = (float)$v['total'];
foreach ($diasMap as $d => $val) {
    $labels[] = date('d/m', strtotime($d));
    $values[] = $val;
}
// o $extraJs é injectado como <script> inline no footer.php do painel
$extraJs[] = "
(function(){
const ctx = document.getElementById('vendasChart').getContext('2d');
const accent = getComputedStyle(document.documentElement).getPropertyValue('--accent').trim() || '#00E5FF';
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: ".json_encode($labels).",
    datasets: [{
      label: 'Receita (€)',
      data: ".json_encode(array_values($values)).",
      backgroundColor: accent+'33',
      borderColor: accent,
      borderWidth: 2,
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
      x: { grid: { color: 'rgba(255,255,255,.05)' }, ticks: { color: '#888' } },
      y: { grid: { color: 'rgba(255,255,255,.05)' }, ticks: { color: '#888', callback: v => v+'€' } }
    }
  }
});
})();
";
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
