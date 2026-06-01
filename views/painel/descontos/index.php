<?php $pageTitle = 'Códigos de Desconto'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Códigos de Desconto</h1>
  <a href="<?= BASE_URL ?>/painel/descontos/criar" class="btn-hex btn-hex-primary"><i class="bi bi-plus"></i> Novo código</a>
</div>

<?php foreach (getFlash() as $f): ?>
<div class="hx-alert hx-alert-<?= $f['type'] === 'error' ? 'danger' : $f['type'] ?> mb-3"><?= htmlspecialchars($f['msg']) ?></div>
<?php endforeach; ?>

<div class="pnl-card overflow-hidden">
  <table class="hx-table">
    <thead>
      <tr>
        <th>Código</th>
        <th>Desconto</th>
        <th>Usos</th>
        <th>Por conta</th>
        <th>Validade</th>
        <th>Estado</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($codigos as $c): ?>
      <?php
        $expirado = $c['validade'] && $c['validade'] < date('Y-m-d');
        $esgotado = $c['usos_max'] && $c['usos_atuais'] >= $c['usos_max'];
      ?>
      <tr>
        <td><strong style="font-family:'Rajdhani',sans-serif;font-size:1rem;letter-spacing:.05em;"><?= htmlspecialchars($c['codigo']) ?></strong></td>
        <td>
          <?php if ($c['tipo'] === 'percentagem'): ?>
            <span class="hx-badge hx-badge-accent"><?= number_format($c['desconto'], 0) ?>%</span>
          <?php else: ?>
            <span class="hx-badge hx-badge-accent"><?= number_format($c['desconto'], 2, ',', '.') ?>€</span>
          <?php endif; ?>
        </td>
        <td>
          <?= $c['usos_atuais'] ?>
          <?php if ($c['usos_max']): ?><span class="text-muted">/ <?= $c['usos_max'] ?></span><?php else: ?><span class="text-muted">/ ∞</span><?php endif; ?>
        </td>
        <td>
          <?php if ($c['usos_max_por_conta']): ?>
            <span class="hx-badge hx-badge-muted"><?= $c['usos_max_por_conta'] ?>x</span>
          <?php else: ?>
            <span class="text-muted">—</span>
          <?php endif; ?>
        </td>
        <td style="font-size:.85rem;">
          <?php if ($c['validade']): ?>
            <span style="color:<?= $expirado ? 'var(--danger)' : 'var(--text)' ?>;">
              <?= date('d/m/Y', strtotime($c['validade'])) ?>
              <?= $expirado ? '<small>(expirado)</small>' : '' ?>
            </span>
          <?php else: ?>
            <span class="text-muted">—</span>
          <?php endif; ?>
        </td>
        <td>
          <?php if (!$c['ativo']): ?>
            <span class="hx-badge hx-badge-muted">Inativo</span>
          <?php elseif ($expirado || $esgotado): ?>
            <span class="hx-badge hx-badge-danger">Esgotado</span>
          <?php else: ?>
            <span class="hx-badge hx-badge-success">Ativo</span>
          <?php endif; ?>
        </td>
        <td><div class="d-flex gap-2">
          <a href="<?= BASE_URL ?>/painel/desconto/<?= $c['id'] ?>/editar" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"><i class="bi bi-pencil"></i></a>
          <form method="POST" action="<?= BASE_URL ?>/painel/desconto/<?= $c['id'] ?>/eliminar"
                onsubmit="return confirmarEliminar('<?= addslashes(htmlspecialchars($c['codigo'])) ?>', '')">
            <?= csrfInput() ?>
            <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;color:var(--danger);" title="Eliminar"><i class="bi bi-trash"></i></button>
          </form>
        </div></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($codigos)): ?>
      <tr><td colspan="7" class="text-center text-muted" style="padding:2rem;">Sem códigos — cria o primeiro.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
