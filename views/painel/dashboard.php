<?php
// ============================================================
// painel/dashboard.php — página inicial do painel interno
// variáveis: $stats, $fullDash, $dept, $deptData,
//            $vendasSemana, $recenteEncomendas
// ============================================================
$pageTitle = 'Dashboard';

$deptNomes = [DEPT_MARKETING=>'Marketing', DEPT_VENDAS=>'Vendas', DEPT_ARMAZEM=>'Armazém', DEPT_TECNICO=>'Técnico'];
$deptNome  = $deptNomes[$dept] ?? '';

$diasPT   = ['Sunday'=>'Domingo','Monday'=>'Segunda-feira','Tuesday'=>'Terça-feira','Wednesday'=>'Quarta-feira','Thursday'=>'Quinta-feira','Friday'=>'Sexta-feira','Saturday'=>'Sábado'];
$mesesPT  = ['January'=>'Janeiro','February'=>'Fevereiro','March'=>'Março','April'=>'Abril','May'=>'Maio','June'=>'Junho','July'=>'Julho','August'=>'Agosto','September'=>'Setembro','October'=>'Outubro','November'=>'Novembro','December'=>'Dezembro'];
$dataHoje = $diasPT[date('l')] . ', ' . date('d') . ' de ' . $mesesPT[date('F')] . ' de ' . date('Y');
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <div>
    <h1 class="pnl-page-title">Dashboard</h1>
    <?php if (!$fullDash && $deptNome): ?>
    <p style="font-size:.8rem;color:var(--text-muted);margin:-4px 0 0;">Departamento de <?= $deptNome ?></p>
    <?php endif; ?>
  </div>
  <span class="text-muted" style="font-size:.85rem;"><?= $dataHoje ?> &nbsp;<span id="pnl-clock"></span></span>
  <script>
    (function(){
      function tick(){
        const now=new Date();
        document.getElementById('pnl-clock').textContent=String(now.getHours()).padStart(2,'0')+':'+String(now.getMinutes()).padStart(2,'0');
      }
      tick(); setInterval(tick,10000);
    })();
  </script>
</div>

<?php if ($fullDash): ?>
<!-- ====================================================
     DASHBOARD COMPLETO — admin / gerente_geral
     ==================================================== -->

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
  <div class="col-12 col-lg-7">
    <div class="pnl-card">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Vendas – últimos 7 dias</h5></div>
      <div style="position:relative;height:220px;padding:0 1rem 1rem;"><canvas id="vendasChart"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-5">
    <div class="pnl-card h-100">
      <div class="pnl-card-head"><h5 class="pnl-card-title">Alertas rápidos</h5></div>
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

<div class="pnl-card">
  <div class="pnl-card-head">
    <h5 class="pnl-card-title">Encomendas recentes</h5>
    <a href="<?= BASE_URL ?>/painel/encomendas" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todas</a>
  </div>
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php
        $statusColors=['pendente'=>'hx-badge-warning','pago'=>'hx-badge-success','processando'=>'hx-badge-info','enviado'=>'hx-badge-accent','entregue'=>'hx-badge-success','cancelado'=>'hx-badge-danger','reembolsado'=>'hx-badge-muted'];
        foreach ($recenteEncomendas as $e): ?>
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
// prepara dados para o gráfico Chart.js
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
$extraJs[] = _dashVendasChart(json_encode($labels), json_encode(array_values($values)));
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<?php elseif ($dept === DEPT_VENDAS): ?>
<!-- ====================================================
     DASHBOARD VENDAS
     ==================================================== -->

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(0,229,255,.1);"><i class="bi bi-currency-euro" style="color:var(--accent);"></i></div>
      <div>
        <p class="pnl-stat-label">Vendas hoje</p>
        <p class="pnl-stat-value"><?= number_format((float)$stats['vendas_hoje'],2,',','.') ?>€</p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(116,192,252,.1);"><i class="bi bi-bag-check" style="color:#74c0fc;"></i></div>
      <div>
        <p class="pnl-stat-label">Encomendas hoje</p>
        <p class="pnl-stat-value"><?= $stats['encomendas_hoje'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,152,0,.1);"><i class="bi bi-hourglass-split" style="color:var(--warning);"></i></div>
      <div>
        <p class="pnl-stat-label">Pendentes</p>
        <p class="pnl-stat-value"><?= $stats['encomendas_pendentes'] ?></p>
      </div>
    </div>
  </div>
</div>

<div class="pnl-card mb-4">
  <div class="pnl-card-head"><h5 class="pnl-card-title">Vendas – últimos 7 dias</h5></div>
  <div style="position:relative;height:200px;padding:0 1rem 1rem;"><canvas id="vendasChart"></canvas></div>
</div>

<div class="pnl-card">
  <div class="pnl-card-head">
    <h5 class="pnl-card-title">Encomendas recentes</h5>
    <a href="<?= BASE_URL ?>/painel/encomendas" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todas</a>
  </div>
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>#</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php
        $statusColors=['pendente'=>'hx-badge-warning','pago'=>'hx-badge-success','processando'=>'hx-badge-info','enviado'=>'hx-badge-accent','entregue'=>'hx-badge-success','cancelado'=>'hx-badge-danger','reembolsado'=>'hx-badge-muted'];
        foreach ($recenteEncomendas as $e): ?>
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
$extraJs[] = _dashVendasChart(json_encode($labels), json_encode(array_values($values)));
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<?php elseif ($dept === DEPT_ARMAZEM): ?>
<!-- ====================================================
     DASHBOARD ARMAZÉM
     ==================================================== -->

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,107,107,.1);"><i class="bi bi-exclamation-triangle" style="color:#ff6b6b;"></i></div>
      <div>
        <p class="pnl-stat-label">Stock baixo</p>
        <p class="pnl-stat-value"><?= $stats['stock_baixo'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,152,0,.1);"><i class="bi bi-arrow-repeat" style="color:var(--warning);"></i></div>
      <div>
        <p class="pnl-stat-label">Restock pendente</p>
        <p class="pnl-stat-value"><?= $stats['restock_pendentes'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(130,204,124,.1);"><i class="bi bi-boxes" style="color:#82cc7c;"></i></div>
      <div>
        <p class="pnl-stat-label">SKUs ativos</p>
        <p class="pnl-stat-value"><?= $stats['total_skus'] ?></p>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Stock crítico</h5>
        <a href="<?= BASE_URL ?>/painel/stock?filtro=baixo" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver stock</a>
      </div>
      <?php if (empty($deptData['baixo_stock'])): ?>
      <p class="p-3 text-muted" style="font-size:.85rem;"><i class="bi bi-check-circle text-success"></i> Sem produtos em stock crítico.</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>Produto</th><th>Stock</th><th>Mínimo</th></tr></thead>
          <tbody>
            <?php foreach ($deptData['baixo_stock'] as $p): ?>
            <tr>
              <td><?= htmlspecialchars($p['titulo']) ?></td>
              <td><strong style="color:var(--danger);"><?= $p['stock'] ?></strong></td>
              <td class="text-muted"><?= $p['stock_minimo'] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Pedidos de restock pendentes</h5>
        <a href="<?= BASE_URL ?>/painel/restock" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todos</a>
      </div>
      <?php if (empty($deptData['restock'])): ?>
      <p class="p-3 text-muted" style="font-size:.85rem;"><i class="bi bi-check-circle text-success"></i> Sem pedidos de restock pendentes.</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>Produto</th><th>Qtd.</th><th>Data</th></tr></thead>
          <tbody>
            <?php foreach ($deptData['restock'] as $r): ?>
            <tr>
              <td><?= htmlspecialchars($r['titulo']) ?></td>
              <td><?= $r['qt_pedida'] ?></td>
              <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y', strtotime($r['criado_em'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php elseif ($dept === DEPT_TECNICO): ?>
<!-- ====================================================
     DASHBOARD TÉCNICO
     ==================================================== -->

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(0,229,255,.1);"><i class="bi bi-tools" style="color:var(--accent);"></i></div>
      <div>
        <p class="pnl-stat-label">Reparações em curso</p>
        <p class="pnl-stat-value"><?= $stats['reparacoes_abertas'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,107,107,.1);"><i class="bi bi-headset" style="color:#ff6b6b;"></i></div>
      <div>
        <p class="pnl-stat-label">Tickets abertos</p>
        <p class="pnl-stat-value"><?= $stats['tickets_abertos'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(130,204,124,.1);"><i class="bi bi-check2-circle" style="color:#82cc7c;"></i></div>
      <div>
        <p class="pnl-stat-label">Entregues hoje</p>
        <p class="pnl-stat-value"><?= $stats['entregues_hoje'] ?></p>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Reparações em aberto</h5>
        <a href="<?= BASE_URL ?>/painel/reparacoes" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todas</a>
      </div>
      <?php if (empty($deptData['reparacoes'])): ?>
      <p class="p-3 text-muted" style="font-size:.85rem;"><i class="bi bi-check-circle text-success"></i> Sem reparações em aberto.</p>
      <?php else: ?>
      <?php
      $repColors=['aguarda_equipamento'=>'hx-badge-muted','recebido'=>'hx-badge-info','em_diagnostico'=>'hx-badge-warning','aguarda_aprovacao'=>'hx-badge-warning','em_reparacao'=>'hx-badge-accent','aguarda_pecas'=>'hx-badge-danger','concluido'=>'hx-badge-success'];
      ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>#</th><th>Equipamento</th><th>Cliente</th><th>Estado</th></tr></thead>
          <tbody>
            <?php foreach ($deptData['reparacoes'] as $r): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/painel/reparacao/<?= $r['id'] ?>" style="color:var(--accent);">#<?= $r['id'] ?></a></td>
              <td><?= htmlspecialchars($r['marca'].' '.$r['modelo']) ?></td>
              <td><?= htmlspecialchars($r['nome']) ?></td>
              <td><span class="hx-badge <?= $repColors[$r['status']] ?? 'hx-badge-muted' ?>" style="font-size:.7rem;"><?= ucfirst(str_replace('_',' ',$r['status'])) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Tickets abertos</h5>
        <a href="<?= BASE_URL ?>/painel/tickets" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todos</a>
      </div>
      <?php if (empty($deptData['tickets'])): ?>
      <p class="p-3 text-muted" style="font-size:.85rem;"><i class="bi bi-check-circle text-success"></i> Sem tickets abertos.</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>#</th><th>Assunto</th><th>Cliente</th><th>Data</th></tr></thead>
          <tbody>
            <?php foreach ($deptData['tickets'] as $t): ?>
            <tr>
              <td><a href="<?= BASE_URL ?>/painel/ticket/<?= $t['id'] ?>" style="color:var(--accent);">#<?= $t['id'] ?></a></td>
              <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($t['assunto']) ?></td>
              <td><?= htmlspecialchars($t['nome']) ?></td>
              <td class="text-muted" style="font-size:.8rem;"><?= date('d/m H:i', strtotime($t['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php elseif ($dept === DEPT_MARKETING): ?>
<!-- ====================================================
     DASHBOARD MARKETING
     ==================================================== -->

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(0,229,255,.1);"><i class="bi bi-newspaper" style="color:var(--accent);"></i></div>
      <div>
        <p class="pnl-stat-label">Posts publicados</p>
        <p class="pnl-stat-value"><?= $stats['posts_total'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,152,0,.1);"><i class="bi bi-star-half" style="color:var(--warning);"></i></div>
      <div>
        <p class="pnl-stat-label">Avaliações pendentes</p>
        <p class="pnl-stat-value"><?= $stats['avaliacoes_pendentes'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(130,204,124,.1);"><i class="bi bi-star-fill" style="color:#82cc7c;"></i></div>
      <div>
        <p class="pnl-stat-label">Total avaliações</p>
        <p class="pnl-stat-value"><?= $stats['avaliacoes_total'] ?></p>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Últimos posts</h5>
        <a href="<?= BASE_URL ?>/painel/blog" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todos</a>
      </div>
      <?php if (empty($deptData['posts'])): ?>
      <p class="p-3 text-muted" style="font-size:.85rem;">Nenhum post criado ainda.</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>Título</th><th>Estado</th><th>Data</th></tr></thead>
          <tbody>
            <?php foreach ($deptData['posts'] as $p): ?>
            <tr>
              <td style="max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <a href="<?= BASE_URL ?>/painel/blog/editar/<?= $p['id'] ?>" style="color:var(--accent);"><?= htmlspecialchars($p['titulo']) ?></a>
              </td>
              <td><span class="hx-badge <?= $p['status']==='publicado' ? 'hx-badge-success' : 'hx-badge-muted' ?>"><?= ucfirst($p['status']) ?></span></td>
              <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-12 col-lg-6">
    <div class="pnl-card">
      <div class="pnl-card-head">
        <h5 class="pnl-card-title">Avaliações para aprovar</h5>
        <a href="<?= BASE_URL ?>/painel/avaliacoes?filtro=pendente" class="btn-hex btn-hex-ghost" style="font-size:.8rem;padding:.2rem .7rem;">Ver todas</a>
      </div>
      <?php if (empty($deptData['avaliacoes'])): ?>
      <p class="p-3 text-muted" style="font-size:.85rem;"><i class="bi bi-check-circle text-success"></i> Sem avaliações pendentes.</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="hx-table">
          <thead><tr><th>Produto</th><th>Cliente</th><th>Nota</th><th>Data</th></tr></thead>
          <tbody>
            <?php foreach ($deptData['avaliacoes'] as $a): ?>
            <tr>
              <td style="max-width:130px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($a['produto']) ?></td>
              <td><?= htmlspecialchars($a['nome']) ?></td>
              <td><?= str_repeat('★', (int)$a['rating']) ?><span style="color:var(--text-dim);"><?= str_repeat('☆', 5-(int)$a['rating']) ?></span></td>
              <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y', strtotime($a['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ====================================================
     SEM DEPARTAMENTO DEFINIDO
     ==================================================== -->

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(0,229,255,.1);"><i class="bi bi-tools" style="color:var(--accent);"></i></div>
      <div>
        <p class="pnl-stat-label">Reparações em curso</p>
        <p class="pnl-stat-value"><?= $stats['reparacoes_abertas'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,107,107,.1);"><i class="bi bi-headset" style="color:#ff6b6b;"></i></div>
      <div>
        <p class="pnl-stat-label">Tickets abertos</p>
        <p class="pnl-stat-value"><?= $stats['tickets_abertos'] ?></p>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-4">
    <div class="pnl-stat-card">
      <div class="pnl-stat-icon" style="background:rgba(255,107,107,.1);"><i class="bi bi-exclamation-triangle" style="color:#ff6b6b;"></i></div>
      <div>
        <p class="pnl-stat-label">Stock baixo</p>
        <p class="pnl-stat-value"><?= $stats['stock_baixo'] ?></p>
      </div>
    </div>
  </div>
</div>

<div class="pnl-card">
  <div class="p-4 text-center" style="color:var(--text-muted);">
    <i class="bi bi-person-gear" style="font-size:2.5rem;display:block;margin-bottom:.75rem;"></i>
    <p style="font-size:.9rem;">O teu departamento ainda não está definido.<br>Pede ao teu gestor que configure a tua conta.</p>
  </div>
</div>

<?php endif; ?>
<?php
function _dashVendasChart(string $labels, string $values): string {
    return "(function(){
const ctx=document.getElementById('vendasChart').getContext('2d');
const accent=getComputedStyle(document.documentElement).getPropertyValue('--accent').trim()||'#00E5FF';
new Chart(ctx,{
  type:'bar',
  data:{labels:{$labels},datasets:[{label:'Receita (€)',data:{$values},backgroundColor:accent+'33',borderColor:accent,borderWidth:2,borderRadius:6}]},
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'#888'}},y:{grid:{color:'rgba(255,255,255,.05)'},ticks:{color:'#888',callback:v=>v+'€'}}}}
});
})();";
}
?>
