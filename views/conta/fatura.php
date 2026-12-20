<?php
// ============================================================
// conta/fatura.php — versão imprimível da fatura
// NÃO usa o header/footer normal do site — é uma página limpa para imprimir
// os dados do cliente e os itens estão guardados em JSON na tabela faturas
// variáveis: $fatura (row completa incluindo dados_cliente JSON e items JSON)
// ============================================================

$cli   = json_decode($fatura['dados_cliente'], true) ?? [];
$items = json_decode($fatura['items'], true) ?? [];
$nr    = str_pad((string)$fatura['nr_fatura'], 6, '0', STR_PAD_LEFT);
$data  = date('d/m/Y', strtotime($fatura['data'] ?? $fatura['created_at'] ?? 'now'));
$encId = (int)($fatura['encomenda_id'] ?? 0);

$portes   = (float)($cli['portes']   ?? 0);
$desconto = (float)($cli['desconto'] ?? 0);
$total    = (float)$fatura['total'];
$base     = round($total / 1.23, 2);
$iva      = round($total - $base, 2);
$tipoEntrega = ($cli['tipo_entrega'] ?? 'envio') === 'levantamento' ? 'Levantamento em loja' : 'Envio postal';
?>
<!DOCTYPE html>
<html lang="pt" data-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Fatura #<?= $nr ?> — HEXCORE</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=<?= filemtime(BASE_PATH.'/assets/css/style.css') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background: #fff !important; color: #111 !important; font-family: 'Inter', Arial, sans-serif; }
    @media print {
      .no-print { display: none !important; }
      body { padding: 0; margin: 0; }
      .fatura-wrap { max-width: 100% !important; padding: 0 !important; }
    }
    .fatura-wrap { max-width: 740px; margin: 0 auto; padding: 2rem 1.5rem; }
    .fatura-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.8rem; padding-bottom: 1.2rem; border-bottom: 2.5px solid #00AACC; }
    .fatura-logo { font-size: 2.2rem; font-weight: 800; color: #00AACC; letter-spacing: .04em; line-height: 1; }
    .fatura-logo-sub { font-size: .78rem; color: #666; margin-top: .35rem; line-height: 1.65; }
    .fatura-badge { font-size: 1.2rem; font-weight: 700; text-transform: uppercase; border: 2px solid #00AACC; padding: .3rem 1rem; border-radius: 6px; color: #00AACC; text-align: center; }
    .fatura-meta { font-size: .82rem; color: #555; margin-top: .5rem; text-align: right; line-height: 1.65; }
    .fatura-blocks { display: flex; gap: 1.5rem; margin-bottom: 1.6rem; }
    .fatura-block { flex: 1; background: #f7f7f7; padding: .9rem 1.1rem; border-radius: 8px; }
    .fatura-block-label { font-size: .68rem; font-weight: 700; text-transform: uppercase; color: #999; margin-bottom: .4rem; letter-spacing: .04em; }
    .fatura-block-name { font-weight: 700; font-size: .95rem; margin-bottom: .2rem; }
    .fatura-block-detail { font-size: .83rem; color: #555; line-height: 1.65; }
    table.fatura-itens { width: 100%; border-collapse: collapse; margin-bottom: 1.5rem; font-size: .87rem; }
    table.fatura-itens thead tr { background: #00AACC; color: #fff; }
    table.fatura-itens thead th { padding: .55rem .7rem; font-weight: 600; }
    table.fatura-itens tbody tr:nth-child(even) { background: #f9f9f9; }
    table.fatura-itens tbody td { padding: .5rem .7rem; border-bottom: 1px solid #eee; }
    .fatura-totals { display: flex; justify-content: flex-end; margin-bottom: 1.5rem; }
    .fatura-totals table { font-size: .88rem; border-collapse: collapse; min-width: 300px; }
    .fatura-totals td { padding: .32rem .7rem; }
    .fatura-totals .total-row { background: #00AACC; color: #fff; font-weight: 700; }
    .fatura-totals .total-row td { padding: .55rem .7rem; }
    .fatura-legal { background: #f7f7f7; border-left: 3px solid #00AACC; padding: .75rem 1rem; font-size: .78rem; color: #666; margin-bottom: 1.5rem; line-height: 1.7; border-radius: 0 6px 6px 0; }
    .fatura-footer { border-top: 1px solid #e0e0e0; padding-top: .7rem; font-size: .72rem; color: #aaa; text-align: center; line-height: 1.6; margin-bottom: 1.5rem; }
  </style>
</head>
<body>
<div class="fatura-wrap">

  <?php if (!empty($pdfFallback)): ?>
  <div class="no-print" style="background:#fff8e1;border:1px solid #ffe082;border-radius:8px;padding:.9rem 1.2rem;margin-bottom:1.5rem;font-size:.88rem;color:#5f4100;display:flex;align-items:center;gap:.7rem;">
    <i class="bi bi-exclamation-triangle-fill" style="font-size:1.1rem;flex-shrink:0;"></i>
    <span>
      O download automático do PDF não está disponível neste momento.
      Usa <strong>Imprimir → Guardar como PDF</strong> no teu browser para guardar uma cópia.
    </span>
  </div>
  <?php endif; ?>

  <!-- cabeçalho: HEXCORE (esq) + FATURA badge (dir) -->
  <div class="fatura-header">
    <div>
      <div class="fatura-logo"><?= htmlspecialchars(_configVal('empresa_nome', EMPRESA_NOME)) ?></div>
      <div class="fatura-logo-sub">
        <?= htmlspecialchars(_configVal('morada', LOJA_MORADA)) ?>, Portugal<br>
        NIF: <?= htmlspecialchars(_configVal('empresa_nif', EMPRESA_NIF)) ?> · Capital Social: <?= htmlspecialchars(_configVal('empresa_capital', EMPRESA_CAPITAL)) ?><br>
        CAE: <?= htmlspecialchars(_configVal('empresa_cae', EMPRESA_CAE)) ?> · Matrícula CRC: <?= htmlspecialchars(_configVal('empresa_matricula', EMPRESA_MATRICULA)) ?><br>
        <?= htmlspecialchars(_configVal('telefone', EMPRESA_TELEFONE)) ?> · <?= htmlspecialchars(MAIL_FROM) ?><br>
        <?= htmlspecialchars(_configVal('empresa_website', EMPRESA_WEBSITE)) ?>
      </div>
    </div>
    <div>
      <div class="fatura-badge">FATURA</div>
      <div class="fatura-meta">
        <strong>#<?= $nr ?></strong><br>
        Encomenda: <strong>#HX-<?= $encId ?></strong><br>
        Emissão: <?= $data ?><br>
        Entrega: <?= htmlspecialchars($tipoEntrega) ?><br>
        Moeda: EUR
      </div>
    </div>
  </div>

  <!-- blocos de cliente e envio -->
  <div class="fatura-blocks">
    <!-- bloco de faturação -->
    <div class="fatura-block">
      <div class="fatura-block-label">Faturado a</div>
      <div class="fatura-block-name"><?= htmlspecialchars($cli['nome'] ?? '') ?></div>
      <div class="fatura-block-detail">
        <?= htmlspecialchars($cli['morada'] ?? '') ?><br>
        <?= htmlspecialchars(trim(($cli['codigo_postal'] ?? '') . ' ' . ($cli['cidade'] ?? ''))) ?>, <?= htmlspecialchars($cli['pais'] ?? 'Portugal') ?><br>
        <?= htmlspecialchars($cli['email'] ?? '') ?>
        <?php if (!empty($cli['nif'])): ?><br>NIF: <?= htmlspecialchars($cli['nif']) ?><?php endif; ?>
        <?php if (!empty($cli['contacto'])): ?><br>Tel.: <?= htmlspecialchars($cli['contacto']) ?><?php endif; ?>
      </div>
    </div>
    <!-- bloco de envio — só aparece se morada de envio for diferente da de faturação -->
    <?php if (!empty($cli['morada_envio']) && $cli['morada_envio'] !== $cli['morada']): ?>
    <div class="fatura-block">
      <div class="fatura-block-label">Enviado para</div>
      <div class="fatura-block-detail"><?= htmlspecialchars($cli['morada_envio']) ?></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- tabela de itens com coluna Base s/IVA -->
  <table class="fatura-itens">
    <thead>
      <tr>
        <th style="text-align:left;">Descrição</th>
        <th style="text-align:center;">Qtd</th>
        <th style="text-align:right;">Preço unit.</th>
        <th style="text-align:right;">Base s/IVA</th>
        <th style="text-align:center;">IVA</th>
        <th style="text-align:right;">Total</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $item):
        $lineTotal = (float)$item['preco_unit'] * (int)$item['quantidade'];
        $lineBase  = round($lineTotal / 1.23, 2);
      ?>
      <tr>
        <td>
          <?= htmlspecialchars($item['titulo'] ?? '') ?>
          <?php if (!empty($item['variante_id'])): ?>
            <span style="font-size:.75rem;color:#999;"> · Variante #<?= (int)$item['variante_id'] ?></span>
          <?php endif; ?>
        </td>
        <td style="text-align:center;"><?= (int)$item['quantidade'] ?></td>
        <td style="text-align:right;"><?= number_format((float)$item['preco_unit'], 2, ',', '.') ?>€</td>
        <td style="text-align:right;color:#777;"><?= number_format($lineBase, 2, ',', '.') ?>€</td>
        <td style="text-align:center;color:#777;">23%</td>
        <td style="text-align:right;font-weight:600;"><?= number_format($lineTotal, 2, ',', '.') ?>€</td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <!-- totais com breakdown completo -->
  <div class="fatura-totals">
    <table>
      <?php if ($desconto > 0): ?>
      <tr>
        <td style="color:#666;">
          Desconto<?= !empty($cli['codigo_desconto']) ? ' <span style="font-size:.78rem;color:#aaa;">(' . htmlspecialchars($cli['codigo_desconto']) . ')</span>' : '' ?>
        </td>
        <td style="text-align:right;color:#c0392b;">-<?= number_format($desconto, 2, ',', '.') ?>€</td>
      </tr>
      <?php endif; ?>
      <?php if ($portes > 0): ?>
      <tr>
        <td style="color:#666;">Portes de envio</td>
        <td style="text-align:right;"><?= number_format($portes, 2, ',', '.') ?>€</td>
      </tr>
      <?php endif; ?>
      <tr>
        <td style="color:#666;">Base tributável</td>
        <td style="text-align:right;color:#555;"><?= number_format($base, 2, ',', '.') ?>€</td>
      </tr>
      <tr>
        <td style="color:#666;">IVA 23%</td>
        <td style="text-align:right;color:#555;"><?= number_format($iva, 2, ',', '.') ?>€</td>
      </tr>
      <tr class="total-row">
        <td>Total c/ IVA</td>
        <td style="text-align:right;"><?= number_format($total, 2, ',', '.') ?>€</td>
      </tr>
    </table>
  </div>

  <!-- IBAN -->
  <div style="font-size:.82rem;color:#555;margin-bottom:1.2rem;">
    <strong>Dados bancários:</strong> <?= htmlspecialchars(_configVal('empresa_nome', EMPRESA_NOME)) ?> &nbsp;·&nbsp; IBAN: <strong><?= htmlspecialchars(_configVal('empresa_iban', EMPRESA_IBAN)) ?></strong>
  </div>

  <!-- aviso legal: direitos do consumidor -->
  <div class="fatura-legal">
    <strong>Direitos do consumidor:</strong> Tem direito a devolver os artigos no prazo de <strong>14 dias</strong> a contar
    da data de entrega, sem necessidade de indicar motivo (art. 10.º DL 24/2014). Os produtos beneficiam de
    <strong>2 anos de garantia legal</strong> de conformidade (Diretiva UE 2019/771). Para assistência técnica ou devoluções:
    <?= htmlspecialchars(_configVal('telefone', EMPRESA_TELEFONE)) ?> · <?= htmlspecialchars(MAIL_FROM) ?>
  </div>

  <!-- rodapé -->
  <div class="fatura-footer">
    <?= htmlspecialchars(_configVal('empresa_nome', EMPRESA_NOME)) ?> · NIF <?= htmlspecialchars(_configVal('empresa_nif', EMPRESA_NIF)) ?> · CAE <?= htmlspecialchars(_configVal('empresa_cae', EMPRESA_CAE)) ?> · Matrícula CRC <?= htmlspecialchars(_configVal('empresa_matricula', EMPRESA_MATRICULA)) ?><br>
    Capital Social <?= htmlspecialchars(_configVal('empresa_capital', EMPRESA_CAPITAL)) ?> · <?= htmlspecialchars(_configVal('empresa_website', EMPRESA_WEBSITE)) ?><br>
    Documento processado por software informático. IVA incluído à taxa de 23%. Conserve este documento.
  </div>

  <!-- botões: só visíveis no browser -->
  <div class="no-print d-flex gap-3 justify-content-center mt-2 mb-4">
    <button onclick="window.print()" class="btn-hex btn-hex-primary">
      <i class="bi bi-printer"></i> Imprimir / Guardar PDF
    </button>
    <a href="<?= BASE_URL ?>/conta/encomendas" class="btn-hex btn-hex-ghost">
      <i class="bi bi-arrow-left"></i> Voltar às encomendas
    </a>
  </div>

</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
