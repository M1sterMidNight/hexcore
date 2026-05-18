<?php
// ============================================================
// conta/fatura.php — versão imprimível da fatura
// NÃO usa o header/footer normal do site — é uma página limpa para imprimir
// os dados do cliente e os itens estão guardados em JSON na tabela faturas
// variáveis: $fatura (row completa incluindo dados_cliente JSON e items JSON)
// ============================================================

$dadosCliente = json_decode($fatura['dados_cliente'], true);
$itemsFatura  = json_decode($fatura['items'], true);
?>
<!DOCTYPE html>
<html lang="pt" data-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Fatura #<?= $fatura['nr_fatura'] ?> — HEXCORE</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
  <style>
    body { background: #fff !important; color: #111 !important; font-family: 'Inter', sans-serif; }
    /* em modo de impressão esconde os botões e ajusta margens */
    @media print { .no-print { display: none !important; } body { padding: 0; } }
  </style>
</head>
<body style="padding:2rem;">
  <div style="max-width:700px;margin:0 auto;">

    <?php if (!empty($pdfFallback)): ?>
    <div class="no-print" style="background:#fff8e1;border:1px solid #ffe082;border-radius:8px;
         padding:.9rem 1.2rem;margin-bottom:1.5rem;font-size:.88rem;color:#5f4100;display:flex;
         align-items:center;gap:.7rem;">
      <i class="bi bi-exclamation-triangle-fill" style="font-size:1.1rem;flex-shrink:0;"></i>
      <span>
        O download automático do PDF não está disponível neste momento.
        Podes <strong>imprimir esta página</strong> ou guardar como PDF através do botão
        <strong>Imprimir</strong> abaixo e escolhendo <em>"Guardar como PDF"</em> no teu browser.
      </span>
    </div>
    <?php endif; ?>

    <!-- cabeçalho da fatura: logo HEXCORE + número e data -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:2rem;">
      <div>
        <h1 style="font-family:'Rajdhani',sans-serif;font-size:2.5rem;color:#00E5FF;margin:0;">HEXCORE</h1>
        <p style="color:#666;font-size:.85rem;margin:.3rem 0 0;">Aveiro, Portugal · <?= MAIL_FROM ?></p>
      </div>
      <div style="text-align:right;">
        <h2 style="font-size:1.5rem;margin:0;">FATURA</h2>
        <!-- número com zero-padding: 000042 -->
        <p style="color:#666;margin:.2rem 0;">#<?= str_pad($fatura['nr_fatura'], 6, '0', STR_PAD_LEFT) ?></p>
        <p style="color:#666;font-size:.85rem;margin:0;"><?= date('d/m/Y', strtotime($fatura['data'])) ?></p>
      </div>
    </div>

    <!-- dados do cliente guardados em JSON na altura da compra -->
    <div style="background:#f9f9f9;padding:1rem;border-radius:8px;margin-bottom:1.5rem;">
      <p style="font-weight:700;margin:0 0 .3rem;"><?= htmlspecialchars($dadosCliente['nome'] ?? '') ?></p>
      <p style="color:#666;font-size:.85rem;margin:0;"><?= htmlspecialchars($dadosCliente['email'] ?? '') ?></p>
      <p style="color:#666;font-size:.85rem;margin:0;"><?= htmlspecialchars($dadosCliente['morada'] ?? '') ?></p>
      <p style="color:#666;font-size:.85rem;margin:0;"><?= htmlspecialchars(($dadosCliente['cidade'] ?? '') . ', ' . ($dadosCliente['pais'] ?? '')) ?></p>
    </div>

    <!-- tabela de itens da fatura -->
    <table style="width:100%;border-collapse:collapse;margin-bottom:1.5rem;">
      <thead>
        <tr style="border-bottom:2px solid #eee;">
          <th style="text-align:left;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Produto</th>
          <th style="text-align:center;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Qtd</th>
          <th style="text-align:right;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Preço</th>
          <th style="text-align:right;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($itemsFatura as $item): ?>
        <tr style="border-bottom:1px solid #eee;">
          <td style="padding:.6rem .5rem;font-size:.9rem;"><?= htmlspecialchars($item['titulo'] ?? '') ?></td>
          <td style="text-align:center;padding:.6rem .5rem;font-size:.9rem;"><?= $item['quantidade'] ?></td>
          <td style="text-align:right;padding:.6rem .5rem;font-size:.9rem;"><?= number_format((float)$item['preco_unit'],2,',','.') ?>€</td>
          <td style="text-align:right;padding:.6rem .5rem;font-size:.9rem;font-weight:600;">
            <?= number_format((float)$item['preco_unit']*$item['quantidade'],2,',','.') ?>€
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <?php
          $totalComIva = (float)$fatura['total'];
          $base        = round($totalComIva / 1.23, 2);
          $iva         = round($totalComIva - $base, 2);
        ?>
        <tr>
          <td colspan="3" style="text-align:right;padding:.4rem .5rem;font-size:.88rem;color:#888;">Base s/IVA</td>
          <td style="text-align:right;padding:.4rem .5rem;font-size:.88rem;color:#888;">
            <?= number_format($base, 2, ',', '.') ?>€
          </td>
        </tr>
        <tr>
          <td colspan="3" style="text-align:right;padding:.4rem .5rem;font-size:.88rem;color:#888;">IVA 23%</td>
          <td style="text-align:right;padding:.4rem .5rem;font-size:.88rem;color:#888;">
            <?= number_format($iva, 2, ',', '.') ?>€
          </td>
        </tr>
        <tr>
          <td colspan="3" style="text-align:right;padding:.8rem .5rem;font-size:1rem;font-weight:700;">Total c/IVA</td>
          <td style="text-align:right;padding:.8rem .5rem;font-size:1.1rem;font-weight:700;color:#00AACC;">
            <?= number_format($totalComIva, 2, ',', '.') ?>€
          </td>
        </tr>
      </tfoot>
    </table>

    <p style="color:#999;font-size:.78rem;text-align:center;">HEXCORE — Projeto Escolar CNW · Aveiro, Portugal</p>

    <!-- botões — escondidos ao imprimir via .no-print -->
    <div class="no-print d-flex gap-3 justify-content-center mt-4">
      <button onclick="window.print()" class="btn-hex btn-hex-primary"><i class="bi bi-printer"></i> Imprimir</button>
      <a href="<?= BASE_URL ?>/conta/encomendas" class="btn-hex btn-hex-ghost"><i class="bi bi-arrow-left"></i> Voltar</a>
    </div>
  </div>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
