<?php
// ============================================================
// painel/blog/index.php — listagem de posts do blog no painel
// sem filtro de texto — navegação simples por paginação
// variáveis: $posts, $totalPaginas, $p
// ============================================================
$pageTitle = 'Blog'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Posts do Blog</h1>
  <a href="<?= BASE_URL ?>/painel/blog/criar" class="btn-hex btn-hex-primary"><i class="bi bi-plus"></i> Novo post</a>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>Título</th><th>Categoria</th><th>Autor</th><th>Estado</th><th>Data</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($posts as $p): ?>
        <tr>
          <td><?= htmlspecialchars($p['titulo']) ?></td>
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($p['categoria'] ?? '—') ?></td>
          <!-- autor = nome do utilizador que criou o post via JOIN -->
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($p['autor'] ?? '—') ?></td>
          <!-- só dois estados: publicado (visível no blog) ou rascunho (invisível) -->
          <td><span class="hx-badge <?= $p['status']==='publicado' ? 'hx-badge-success' : 'hx-badge-muted' ?>"><?= $p['status']==='publicado' ? 'Publicado' : 'Rascunho' ?></span></td>
          <td class="text-muted" style="font-size:.8rem;"><?= date('d/m/Y',strtotime($p['created_at'])) ?></td>
          <td><div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/painel/blog/<?=$p['id']?>/editar" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;"><i class="bi bi-pencil"></i></a>
            <a href="<?= BASE_URL . ($p['status'] === 'publicado' ? '/blog/'.htmlspecialchars($p['slug']) : '/painel/blog/'.$p['id'].'/preview') ?>" target="_blank" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="<?= $p['status'] === 'rascunho' ? 'Pré-visualizar' : 'Ver no blog' ?>"><i class="bi bi-eye"></i></a>
            <form method="POST" action="<?= BASE_URL ?>/painel/blog/<?=$p['id']?>/eliminar"
                  onsubmit="return confirmarEliminarPost('<?= addslashes(htmlspecialchars($p['titulo'])) ?>')">
              <?= csrfInput() ?>
              <button type="submit" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;color:var(--danger);" title="Eliminar"><i class="bi bi-trash"></i></button>
            </form>
          </div></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function confirmarEliminarPost(nome) {
  if (!confirm(
    '⚠️  ATENÇÃO — AÇÃO DESTRUTIVA\n' +
    '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
    'Está prestes a eliminar permanentemente o post:\n' +
    '  → ' + nome + '\n\n' +
    'Esta ação remove o post e a sua imagem de destaque.\n\n' +
    'Deseja mesmo continuar?'
  )) return false;
  return confirm(
    '🔴  CONFIRMAÇÃO FINAL\n' +
    '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
    'Tem a certeza ABSOLUTA que quer eliminar\n' +
    'permanentemente "' + nome + '"?\n\n' +
    'Esta ação é IRREVERSÍVEL.\n\n' +
    'Clique OK para confirmar a eliminação definitiva.'
  );
}
</script>

<!-- paginação simples — blog não tem filtros, só ?p= -->
<?php if ($totalPaginas>1): ?><nav class="mt-3"><ul class="hx-pagination"><?php for($i=1;$i<=$totalPaginas;$i++): ?><li class="<?=$i===$p?'active':''?>"><a href="?p=<?=$i?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
