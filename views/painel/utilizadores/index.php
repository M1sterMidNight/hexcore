<?php
// ============================================================
// painel/utilizadores/index.php — gestão de utilizadores
// só gerente/admin tem acesso; filtra por nome/email e role
// variáveis: $utilizadores, $total, $totalPaginas, $p, $q, $role
// ============================================================
$pageTitle = 'Utilizadores'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Utilizadores</h1>
  <span class="text-muted"><?= number_format($total) ?> utilizador(es)</span>
</div>

<!-- filtro GET — usa as constantes ROLE_* definidas em config/config.php -->
<div class="pnl-card mb-4">
  <form method="GET" class="d-flex flex-wrap gap-2 p-3">
    <input type="text" name="q" class="hx-input" placeholder="Nome ou email..." value="<?= htmlspecialchars($q) ?>" style="max-width:220px;">
    <select name="role" class="hx-input" style="max-width:160px;">
      <option value="">Todos os roles</option>
      <?php foreach ([ROLE_CLIENTE,ROLE_TRABALHADOR,ROLE_GERENTE,ROLE_GERENTE_GERAL,ROLE_ADMIN] as $r): ?>
      <option value="<?=$r?>" <?=$role===$r?'selected':''?>><?= ucfirst($r) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Filtrar</button>
  </form>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>Nome</th><th>Email</th><th>Role</th><th>Ativo</th><th>Registado</th><th></th></tr></thead>
      <tbody>
        <?php
        // cores dos badges conforme o nível de acesso — admin fica vermelho para ser óbvio
        $rc=[ROLE_ADMIN=>'hx-badge-danger',ROLE_GERENTE_GERAL=>'hx-badge-warning',ROLE_GERENTE=>'hx-badge-accent',ROLE_TRABALHADOR=>'hx-badge-info',ROLE_CLIENTE=>'hx-badge-muted'];
        ?>
        <?php foreach ($utilizadores as $u): ?>
        <tr>
          <td><?= htmlspecialchars($u['nome']) ?></td>
          <td class="text-muted" style="font-size:.85rem;"><?= htmlspecialchars($u['email']) ?></td>
          <td><span class="hx-badge <?=$rc[$u['role']]??'hx-badge-muted'?>"><?= ucfirst($u['role']) ?></span></td>
          <!-- conta inativa = utilizador bloqueado manualmente, não consegue fazer login -->
          <td><span class="hx-badge <?=$u['ativo']?'hx-badge-success':'hx-badge-danger'?>"><?=$u['ativo']?'Sim':'Não'?></span></td>
          <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y',strtotime($u['created_at'])) ?></td>
          <td><div class="d-flex gap-1">
            <a href="<?= BASE_URL ?>/painel/utilizador/<?=$u['id']?>" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Ver perfil"><i class="bi bi-eye"></i></a>
            <a href="<?= BASE_URL ?>/painel/utilizador/<?=$u['id']?>/editar" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"><i class="bi bi-pencil"></i></a>
            <?php if (hasRole(ROLE_ADMIN) && $u['id'] !== currentUserId()): ?>
            <form method="POST" action="<?= BASE_URL ?>/painel/utilizador/<?=$u['id']?>/eliminar"
                  onsubmit="return confirmarEliminarUtilizador('<?= addslashes(htmlspecialchars($u['nome'])) ?>')">
              <?= csrfInput() ?>
              <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;color:var(--danger);" title="Eliminar utilizador permanentemente"><i class="bi bi-trash"></i></button>
            </form>
            <?php endif; ?>
          </div></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function confirmarEliminarUtilizador(nome) {
  var aviso1 = confirm(
    '⚠️  ATENÇÃO — AÇÃO EXTREMAMENTE DESTRUTIVA\n' +
    '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
    'Está prestes a eliminar permanentemente a conta de:\n' +
    '  → ' + nome + '\n\n' +
    'Serão apagados TODOS os dados ligados a este utilizador:\n' +
    '  • Encomendas e itens de encomenda\n' +
    '  • Reparações submetidas\n' +
    '  • Tickets de suporte\n' +
    '  • Avaliações de produtos\n' +
    '  • Carrinho e wishlist\n' +
    '  • Publicações de blog e social media\n' +
    '  • Pedidos de restock criados\n\n' +
    '⚠️  Esta ação NÃO pode ser revertida.\n\n' +
    'O procedimento CORRETO na maioria dos casos é\n' +
    'DESATIVAR a conta (ativo = Não) em vez de eliminar,\n' +
    'para manter o histórico de dados no sistema.\n\n' +
    'Só deve eliminar em último recurso ou em casos de emergência.\n' +
    'Apenas administradores têm esta permissão.\n\n' +
    'Deseja mesmo continuar?'
  );
  if (!aviso1) return false;

  return confirm(
    '🔴  CONFIRMAÇÃO FINAL\n' +
    '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
    'Tem a certeza ABSOLUTA que quer eliminar\n' +
    'permanentemente "' + nome + '" e TODOS os seus dados?\n\n' +
    'Esta ação é IRREVERSÍVEL.\n\n' +
    'Clique OK para confirmar a eliminação definitiva.\n' +
    'Clique Cancelar para abortar.'
  );
}
</script>

<?php if ($totalPaginas>1): ?><nav class="mt-3"><ul class="hx-pagination"><?php for($i=1;$i<=$totalPaginas;$i++): ?><li class="<?=$i===$p?'active':''?>"><a href="?<?=http_build_query(array_merge($_GET,['p'=>$i]))?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
