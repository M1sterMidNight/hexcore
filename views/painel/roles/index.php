<?php
// ============================================================
// painel/roles/index.php — lista de roles
// variáveis: $roles (com totais), $ehAdmin
// ============================================================
$pageTitle = 'Roles e permissões'; ?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
  <h1 class="pnl-page-title">Roles e permissões</h1>
  <div class="d-flex gap-2">
    <?php if ($ehAdmin): ?>
    <a href="<?= BASE_URL ?>/painel/roles/departamentos" class="btn-hex btn-hex-ghost"><i class="bi bi-diagram-3"></i> Departamentos</a>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/painel/roles/criar" class="btn-hex btn-hex-primary"><i class="bi bi-plus-lg"></i> Novo role</a>
  </div>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>Role</th><th>Descrição</th><th>Nível</th><th>Permissões</th><th>Utilizadores</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($roles as $r): $podeGerir = podeGerirNivel((int)$r['nivel']); ?>
        <tr>
          <td><span class="hx-badge <?= htmlspecialchars($r['cor']) ?>"><?= htmlspecialchars($r['nome']) ?></span></td>
          <td class="text-muted" style="font-size:.85rem;">
            <?= htmlspecialchars($r['descricao'] ?? '') ?>
            <?php if ($r['usa_departamento']): ?><br><small>Limitado pelo departamento</small><?php endif; ?>
          </td>
          <td><?= (int)$r['nivel'] ?></td>
          <td><?= (int)$r['total_permissoes'] ?></td>
          <td><?= (int)$r['total_utilizadores'] ?></td>
          <td><div class="d-flex gap-1">
            <?php if ($podeGerir): ?>
            <a href="<?= BASE_URL ?>/painel/role/<?= $r['id'] ?>/editar" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"><i class="bi bi-pencil"></i></a>
            <?php if (!$r['protegido'] && !$r['total_utilizadores']): ?>
            <form method="POST" action="<?= BASE_URL ?>/painel/role/<?= $r['id'] ?>/eliminar" onsubmit="return confirm('Eliminar este role?');">
              <?= csrfInput() ?>
              <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;color:var(--danger);" title="Eliminar"><i class="bi bi-trash"></i></button>
            </form>
            <?php endif; ?>
            <?php endif; ?>
          </div></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<p class="text-muted mt-3" style="font-size:.85rem;">Cada pessoa só gere contas e roles de nível inferior ao seu. Um role só pode ser eliminado quando ninguém o usa.</p>
