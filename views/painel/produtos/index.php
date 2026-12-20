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
      <thead><tr><th>Produto</th><th>SKU</th><th>Categoria</th><th>Preço</th><th>Stock</th><th title="Unidades já pagas à espera de restock">Reservado</th><th>Estado</th><th></th></tr></thead>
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
          <!-- unidades já pagas que o armazém não tinha — as próximas que entrarem vão para estas encomendas -->
          <td><?php if ($pr['stock_reservado'] > 0): ?><span style="color:var(--warning);font-weight:700;" title="Já pagas, à espera de restock"><?= (int)$pr['stock_reservado'] ?></span><?php else: ?><span class="text-muted">0</span><?php endif; ?></td>
          <td><span class="hx-badge <?=$pr['ativo']?'hx-badge-success':'hx-badge-muted'?>"><?=$pr['ativo']?'Ativo':'Inativo'?></span></td>
          <td>
            <div class="d-flex gap-1">
              <a href="<?= BASE_URL ?>/painel/produto/<?=$pr['id']?>/preview" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Preview" target="_blank"><i class="bi bi-eye"></i></a>
              <a href="<?= BASE_URL ?>/painel/produto/<?=$pr['id']?>/editar" class="btn-hex btn-hex-ghost" style="padding:.2rem .6rem;font-size:.8rem;" title="Editar"><i class="bi bi-pencil"></i></a>
              <?php if (temPermissao('produtos.publicar')): ?>
              <form method="POST" action="<?= BASE_URL ?>/painel/produto/<?=$pr['id']?>/toggle">
                <?= csrfInput() ?>
                <button type="submit" class="btn-hex <?=$pr['ativo']?'btn-hex-ghost':'btn-hex-primary'?>" style="padding:.2rem .6rem;font-size:.8rem;" title="<?=$pr['ativo']?'Desativar':'Ativar'?>">
                  <i class="bi bi-<?=$pr['ativo']?'eye-slash':'eye'?>"></i>
                </button>
              </form>
              <?php endif; ?>
              <?php if (temPermissao('produtos.publicar')): ?>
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

<?php
$_qs = array_diff_key($_GET, ['p' => '']);
$_pg = fn(int $pg) => '?' . http_build_query(array_merge($_qs, ['p' => $pg]));
$_ini = ($p - 1) * 20 + 1; $_fim = min($p * 20, $total);
?>
<div class="mt-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
  <span style="font-size:.82rem;color:var(--text-muted);">
    <?= $total > 0 ? "A mostrar {$_ini}–{$_fim} de {$total} produto" . ($total !== 1 ? 's' : '') : '0 produtos encontrados' ?>
  </span>
  <?php if ($totalPaginas > 1): ?>
  <ul class="hx-pagination">
    <li><?php if ($p > 1): ?><a href="<?= $_pg($p - 1) ?>" class="hx-page-btn" title="Anterior"><i class="bi bi-chevron-left" style="font-size:.8rem;"></i></a><?php else: ?><span class="hx-page-btn" style="opacity:.3;cursor:not-allowed;pointer-events:none;"><i class="bi bi-chevron-left" style="font-size:.8rem;"></i></span><?php endif; ?></li>
    <?php
    $pages2 = []; for ($i=1;$i<=$totalPaginas;$i++) { if ($i===1||$i===$totalPaginas||($i>=$p-2&&$i<=$p+2)) $pages2[]=$i; }
    $prevP = null;
    foreach ($pages2 as $pg):
        if ($prevP !== null && $pg - $prevP > 1): ?><li><span class="hx-page-btn" style="cursor:default;border:none;pointer-events:none;color:var(--text-muted);">…</span></li><?php endif; ?>
    <li><a href="<?= $_pg($pg) ?>" class="hx-page-btn <?= $pg===$p?'active':'' ?>"><?= $pg ?></a></li>
    <?php $prevP=$pg; endforeach; ?>
    <li><?php if ($p < $totalPaginas): ?><a href="<?= $_pg($p + 1) ?>" class="hx-page-btn" title="Próxima"><i class="bi bi-chevron-right" style="font-size:.8rem;"></i></a><?php else: ?><span class="hx-page-btn" style="opacity:.3;cursor:not-allowed;pointer-events:none;"><i class="bi bi-chevron-right" style="font-size:.8rem;"></i></span><?php endif; ?></li>
  </ul>
  <?php endif; ?>
</div>
