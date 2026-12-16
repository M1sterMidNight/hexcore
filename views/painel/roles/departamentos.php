<?php
// ============================================================
// painel/roles/departamentos.php — que permissões cada departamento pode usar
// variáveis: $departamentos, $grupos (grupo => permissões), $ativas[departamento][permissao]
// ============================================================
$pageTitle = 'Permissões dos departamentos'; ?>

<div class="d-flex align-items-center gap-3 mb-3">
  <a href="<?= BASE_URL ?>/painel/roles" class="btn-hex btn-hex-ghost" style="padding:.3rem .7rem;" aria-label="Voltar"><i class="bi bi-arrow-left"></i></a>
  <h1 class="pnl-page-title">Permissões dos departamentos</h1>
</div>
<p class="text-muted">Nos roles limitados ao departamento, a pessoa só tem uma permissão se o role <strong>e</strong> o departamento a tiverem.</p>

<form method="POST" action="<?= BASE_URL ?>/painel/roles/departamentos">
  <?= csrfInput() ?>
  <div class="pnl-card overflow-hidden mb-3">
    <div class="table-responsive">
      <table class="hx-table">
        <thead><tr><th>Permissão</th><?php foreach ($departamentos as $d): ?><th class="text-center"><?= htmlspecialchars($d['nome']) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($grupos as $grupo => $permissoes): ?>
          <tr><td colspan="<?= count($departamentos) + 1 ?>" style="font-weight:700;"><?= htmlspecialchars($grupo) ?></td></tr>
          <?php foreach ($permissoes as $p): ?>
          <tr>
            <td style="font-size:.88rem;"><?= htmlspecialchars($p['descricao']) ?></td>
            <?php foreach ($departamentos as $d): ?>
            <td class="text-center">
              <input type="checkbox" name="dp[<?= $d['id'] ?>][<?= $p['id'] ?>]" value="1" <?= isset($ativas[$d['id']][$p['id']]) ? 'checked' : '' ?>
                     style="width:18px;height:18px;" aria-label="<?= htmlspecialchars($p['descricao'] . ' — ' . $d['nome']) ?>">
            </td>
            <?php endforeach; ?>
          </tr>
          <?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <button type="submit" class="btn-hex btn-hex-primary"><i class="bi bi-floppy"></i> Guardar</button>
</form>
