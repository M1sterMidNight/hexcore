<?php
// ============================================================
// painel/produtos/index.php — listagem de todos os produtos
// filtra por texto livre e por categoria; toggle ativo/inativo inline
// variáveis: $produtos, $categorias, $total, $totalPaginas, $p, $q, $cat
// ============================================================
$pageTitle = 'Produtos'; ?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <h1 class="pnl-page-title">Produtos</h1>
  <a href="<?= BASE_URL ?>/painel/produto/criar" class="btn-hex btn-hex-primary"><i class="bi bi-plus"></i> Novo produto</a>
</div>

<!-- filtro GET — $categorias vem do controller com todas as categorias para popular o dropdown -->
<div class="pnl-card mb-4">
  <form method="GET" class="d-flex flex-wrap gap-2 p-3">
    <input type="text" name="q" class="hx-input" placeholder="Título ou SKU..." value="<?= htmlspecialchars($q) ?>" style="max-width:220px;">
    <select name="cat" class="hx-input" style="max-width:180px;">
      <option value="">Todas as categorias</option>
      <?php foreach ($categorias as $c): ?>
      <option value="<?=$c['id']?>" <?=$cat==$c['id']?'selected':''?>><?= htmlspecialchars($c['nome']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn-hex btn-hex-primary" style="padding:.4rem 1rem;">Filtrar</button>
  </form>
</div>

<div class="pnl-card overflow-hidden">
  <div class="table-responsive">
    <table class="hx-table">
      <thead><tr><th>Produto</th><th>SKU</th><th>Categoria</th><th>Preço</th><th>Stock</th><th>Estado</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($produtos as $pr): ?>
        <tr>
          <td>
            <div class="d-flex align-items-center gap-2">
              <?php if ($pr['imagem_principal']): ?>
              <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($pr['imagem_principal']) ?>" alt="" style="width:36px;height:36px;object-fit:contain;border-radius:4px;">
              <?php endif; ?>
              <span style="font-size:.9rem;"><?= htmlspecialchars($pr['titulo']) ?></span>
            </div>
          </td>
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($pr['sku'] ?? '—') ?></td>
          <td class="text-muted" style="font-size:.8rem;"><?= htmlspecialchars($pr['cat'] ?? '—') ?></td>
          <td style="font-family:'Rajdhani',sans-serif;font-weight:600;"><?= number_format((float)$pr['preco'],2,',','.') ?>€</td>
          <!-- pnl-stock-val danger aparece quando stock <= stock_minimo — fica vermelho como aviso -->
          <td><span class="<?= $pr['stock']<=$pr['stock_minimo'] ? 'pnl-stock-val danger' : '' ?>"><?= $pr['stock'] ?></span></td>
          <td><span class="hx-badge <?=$pr['ativo']?'hx-badge-success':'hx-badge-muted'?>"><?=$pr['ativo']?'Ativo':'Inativo'?></span></td>
          <td>
            <div class="d-flex gap-1">
              <a href="<?= BASE_URL ?>/painel/produto/<?=$pr['id']?>/preview" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Preview" target="_blank"><i class="bi bi-eye"></i></a>
              <a href="<?= BASE_URL ?>/painel/produto/<?=$pr['id']?>/editar" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"><i class="bi bi-pencil"></i></a>
              <?php if (hasRole(ROLE_GERENTE, ROLE_GERENTE_GERAL, ROLE_ADMIN)): ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/produto/<?=$pr['id']?>/toggle">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex <?=$pr['ativo']?'btn-hex-ghost':'btn-hex-primary'?>" style="padding:.2rem .6rem;font-size:.8rem;" title="<?=$pr['ativo']?'Desativar':'Ativar'?>">
                  <i class="bi bi-<?=$pr['ativo']?'eye-slash':'eye'?>"></i>
                </button>
              </form>
              <?php endif; ?>
              <?php if (hasRole(ROLE_GERENTE, ROLE_GERENTE_GERAL, ROLE_ADMIN)): ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/produto/<?=$pr['id']?>/eliminar"
                    onsubmit="return confirmarEliminarProduto('<?= addslashes(htmlspecialchars($pr['titulo'])) ?>')">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex btn-hex-ghost"
                        style="padding:.2rem .6rem;font-size:.8rem;color:var(--danger);"
                        title="Eliminar — so para produtos sem vendas. Se deixaste de vender este produto usa Desativar.">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function confirmarEliminarProduto(nome) {
  var aviso1 = confirm(
    '⚠️  ATENÇÃO — AÇÃO DESTRUTIVA\n' +
    '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n' +
    'Está prestes a eliminar permanentemente o produto:\n' +
    '  → ' + nome + '\n\n' +
    'Serão removidos da base de dados:\n' +
    '  • Especificações e variantes do produto\n' +
    '  • Avaliações de clientes\n' +
    '  • Entradas no carrinho e na wishlist\n\n' +
    '⚠️  Se o produto tiver encomendas associadas,\n' +
    'a eliminação será bloqueada automaticamente.\n\n' +
    'O procedimento recomendado é DESATIVAR o produto\n' +
    '(botão do olho) em vez de eliminar.\n\n' +
    'Deseja mesmo continuar?'
  );
  if (!aviso1) return false;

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

<!-- paginação compacta — array_merge mantém filtros activos ao mudar de página -->
<?php if ($totalPaginas>1): ?><nav class="mt-3"><ul class="hx-pagination"><?php for($i=1;$i<=$totalPaginas;$i++): ?><li class="<?=$i===$p?'active':''?>"><a href="?<?=http_build_query(array_merge($_GET,['p'=>$i]))?>"><?=$i?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
