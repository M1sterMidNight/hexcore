<?php
// ============================================================
// includes/fatura.php — helper para dados e envio de faturas
// a view conta/fatura.php trata da renderização para o browser
// este ficheiro trata de:
//   - descodificar os JSON guardados na BD
//   - gerar HTML da fatura para email
//   - gerar PDF da fatura (requer includes/fpdf/fpdf.php)
//   - enviar a fatura por email ao cliente
// ============================================================

// calcula base tributável e IVA 23% a partir do total (que inclui IVA)
function _faturaIva(float $total): array {
    $base = round($total / 1.23, 2);
    $iva  = round($total - $base,  2);
    return ['base' => $base, 'iva' => $iva, 'total' => $total];
}

// descodifica os campos JSON da fatura e devolve um array pronto a usar
// separa dados_cliente e items (guardados como JSON na BD para snapshot histórico)
function getFaturaData(array $fatura): array {
    return [
        ...$fatura,
        'cliente' => json_decode($fatura['dados_cliente'], true) ?? [],
        'items'   => json_decode($fatura['items'],         true) ?? [],
        'nr_fmt'  => str_pad((string)$fatura['nr_fatura'], 6, '0', STR_PAD_LEFT),
    ];
}

// gera o HTML da fatura como string — igual à view mas sem o header/footer do site
// usado para envio por email ou futura geração de PDF
function gerarFaturaHtml(array $fatura): string {
    $d    = getFaturaData($fatura);
    $cli  = $d['cliente'];
    $data = date('d/m/Y', strtotime($fatura['data'] ?? $fatura['created_at'] ?? 'now'));
    ob_start();
    ?>
    <div style="font-family:sans-serif;max-width:700px;margin:0 auto;padding:2rem;">

      <!-- cabeçalho: logo + número de fatura -->
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:2rem;">
        <div>
          <h1 style="font-family:'Rajdhani',sans-serif;font-size:2rem;color:#00E5FF;margin:0;">HEXCORE</h1>
          <p style="color:#666;font-size:.85rem;margin:.3rem 0 0;">Aveiro, Portugal · <?= MAIL_FROM ?></p>
        </div>
        <div style="text-align:right;">
          <h2 style="margin:0;font-size:1.4rem;">FATURA</h2>
          <p style="color:#666;margin:.2rem 0;">#<?= $d['nr_fmt'] ?></p>
          <p style="color:#666;font-size:.85rem;margin:0;"><?= $data ?></p>
        </div>
      </div>

      <!-- dados do cliente (snapshot guardado no momento da compra) -->
      <div style="background:#f9f9f9;padding:1rem;border-radius:8px;margin-bottom:1.5rem;">
        <p style="font-weight:700;margin:0 0 .2rem;"><?= htmlspecialchars($cli['nome'] ?? '') ?></p>
        <p style="color:#666;font-size:.85rem;margin:0;"><?= htmlspecialchars($cli['email'] ?? '') ?></p>
        <p style="color:#666;font-size:.85rem;margin:0;"><?= htmlspecialchars($cli['morada'] ?? '') ?></p>
        <p style="color:#666;font-size:.85rem;margin:0;">
          <?= htmlspecialchars(($cli['codigo_postal'] ?? '') . ' ' . ($cli['cidade'] ?? '') . ', ' . ($cli['pais'] ?? '')) ?>
        </p>
        <?php if (!empty($cli['nif'])): ?>
        <p style="color:#666;font-size:.85rem;margin:.2rem 0 0;">NIF: <?= htmlspecialchars($cli['nif']) ?></p>
        <?php endif; ?>
      </div>

      <!-- tabela de itens -->
      <table style="width:100%;border-collapse:collapse;margin-bottom:1.5rem;">
        <thead>
          <tr style="border-bottom:2px solid #eee;">
            <th style="text-align:left;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Produto</th>
            <th style="text-align:center;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Qtd</th>
            <th style="text-align:right;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Preço unit.</th>
            <th style="text-align:right;padding:.5rem;font-size:.82rem;color:#666;text-transform:uppercase;">Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($d['items'] as $item): ?>
          <tr style="border-bottom:1px solid #eee;">
            <td style="padding:.5rem .5rem;"><?= htmlspecialchars($item['titulo'] ?? '') ?></td>
            <td style="text-align:center;padding:.5rem;"><?= (int)$item['quantidade'] ?></td>
            <td style="text-align:right;padding:.5rem;">
              <?= number_format((float)$item['preco_unit'], 2, ',', '.') ?>€
            </td>
            <td style="text-align:right;padding:.5rem;font-weight:600;">
              <?= number_format((float)$item['preco_unit'] * (int)$item['quantidade'], 2, ',', '.') ?>€
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <?php $t = _faturaIva((float)$fatura['total']); ?>
          <tr>
            <td colspan="3" style="text-align:right;padding:.4rem .5rem;color:#888;font-size:.85rem;">Base s/IVA</td>
            <td style="text-align:right;padding:.4rem .5rem;color:#888;font-size:.85rem;">
              <?= number_format($t['base'], 2, ',', '.') ?>€
            </td>
          </tr>
          <tr>
            <td colspan="3" style="text-align:right;padding:.4rem .5rem;color:#888;font-size:.85rem;">IVA 23%</td>
            <td style="text-align:right;padding:.4rem .5rem;color:#888;font-size:.85rem;">
              <?= number_format($t['iva'], 2, ',', '.') ?>€
            </td>
          </tr>
          <tr>
            <td colspan="3" style="text-align:right;padding:.8rem .5rem;font-weight:700;">Total c/IVA</td>
            <td style="text-align:right;padding:.8rem .5rem;font-weight:700;color:#00AACC;">
              <?= number_format($t['total'], 2, ',', '.') ?>€
            </td>
          </tr>
        </tfoot>
      </table>

      <p style="color:#bbb;font-size:.75rem;text-align:center;">
        HEXCORE &mdash; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>
    <?php
    return ob_get_clean();
}

// gera o PDF da fatura como string — requer includes/fpdf/fpdf.php (download em fpdf.org)
// devolve null se FPDF não estiver instalado (email usa fallback HTML)
function gerarFaturaPdf(array $fatura): ?string {
    $fpdfPath = BASE_PATH . '/includes/fpdf/fpdf.php';
    if (!file_exists($fpdfPath)) return null;
    require_once $fpdfPath;

    $d   = getFaturaData($fatura);
    $cli = $d['cliente'];
    $dt  = date('d/m/Y', strtotime($fatura['data'] ?? $fatura['created_at'] ?? 'now'));
    $t   = _faturaIva((float)$fatura['total']);
    // FPDF usa ISO-8859-1; converter texto UTF-8 para evitar caracteres quebrados
    $enc = fn(string $s): string => mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins(20, 20, 20);
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 20);

    // --- cabeçalho ---
    $pdf->SetFont('Arial', 'B', 22);
    $pdf->SetTextColor(0, 150, 200);
    $pdf->Cell(100, 10, 'HEXCORE', 0, 0, 'L');
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(70, 10, 'FATURA', 0, 1, 'R');

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(120, 120, 120);
    $pdf->Cell(100, 5, $enc('Aveiro, Portugal · ') . MAIL_FROM, 0, 0, 'L');
    $pdf->Cell(70,  5, '#' . $d['nr_fmt'], 0, 1, 'R');
    $pdf->Cell(100, 5, '', 0, 0);
    $pdf->Cell(70,  5, $dt, 0, 1, 'R');
    $pdf->Ln(6);

    // --- dados do cliente ---
    $pdf->SetFillColor(249, 249, 249);
    $pdf->SetDrawColor(220, 220, 220);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(170, 7, $enc($cli['nome'] ?? ''), 'LTR', 1, 'L', true);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(170, 5, $enc($cli['email'] ?? ''), 'LR', 1, 'L', true);
    $pdf->Cell(170, 5, $enc($cli['morada'] ?? ''), 'LR', 1, 'L', true);
    $cpCidade = trim(($cli['codigo_postal'] ?? '') . ' ' . ($cli['cidade'] ?? '')) . ', ' . ($cli['pais'] ?? '');
    $border = empty($cli['nif']) ? 'LBR' : 'LR';
    $pdf->Cell(170, 5, $enc($cpCidade), $border, 1, 'L', true);
    if (!empty($cli['nif'])) {
        $pdf->Cell(170, 5, $enc('NIF: ' . $cli['nif']), 'LBR', 1, 'L', true);
    }
    $pdf->Ln(8);

    // --- cabeçalho da tabela ---
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(90, 7, 'PRODUTO',             'B', 0, 'L', true);
    $pdf->Cell(15, 7, 'QTD',                 'B', 0, 'C', true);
    $pdf->Cell(33, 7, $enc('PREÇO UNIT.'),   'B', 0, 'R', true);
    $pdf->Cell(32, 7, 'TOTAL',               'B', 1, 'R', true);

    // --- linhas de itens ---
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(30, 30, 30);
    foreach ($d['items'] as $item) {
        $lineTotal = (float)$item['preco_unit'] * (int)$item['quantidade'];
        $titulo    = $enc($item['titulo'] ?? '');
        if (strlen($titulo) > 47) $titulo = substr($titulo, 0, 44) . '...';
        $pdf->Cell(90, 7, $titulo,                                                           'B', 0, 'L');
        $pdf->Cell(15, 7, (string)(int)$item['quantidade'],                                  'B', 0, 'C');
        $pdf->Cell(33, 7, number_format((float)$item['preco_unit'], 2, ',', '.') . chr(128), 'B', 0, 'R');
        $pdf->Cell(32, 7, number_format($lineTotal, 2, ',', '.') . chr(128),                 'B', 1, 'R');
    }

    $pdf->Ln(5);

    // --- totais com IVA ---
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(110, 6, '', 0, 0);
    $pdf->Cell(30,  6, $enc('Base s/IVA'), 0, 0, 'L');
    $pdf->Cell(30,  6, number_format($t['base'], 2, ',', '.') . chr(128), 0, 1, 'R');

    $pdf->Cell(110, 6, '', 0, 0);
    $pdf->Cell(30,  6, 'IVA 23%', 0, 0, 'L');
    $pdf->Cell(30,  6, number_format($t['iva'], 2, ',', '.') . chr(128), 0, 1, 'R');

    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(0, 120, 180);
    $pdf->Cell(110, 8, '', 0, 0);
    $pdf->Cell(30,  8, 'Total c/IVA', 0, 0, 'L');
    $pdf->Cell(30,  8, number_format($t['total'], 2, ',', '.') . chr(128), 0, 1, 'R');

    // --- rodapé ---
    $pdf->Ln(10);
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(180, 180, 180);
    $pdf->Cell(170, 5, $enc('HEXCORE - Projeto Escolar CNW · Aveiro, Portugal'), 0, 1, 'C');

    return $pdf->Output('', 'S');
}

// email 2 — fatura separada em PDF (ou HTML se FPDF não disponível)
// chamado em CheckoutController::processarPagamento() após sendOrderConfirmation()
function enviarFaturaEmail(array $fatura, string $emailCliente, string $nomeCliente): bool {
    require_once BASE_PATH . '/includes/email.php';
    $nr      = str_pad((string)$fatura['nr_fatura'], 6, '0', STR_PAD_LEFT);
    $encId   = $fatura['encomenda_id'];
    $subject = "Fatura #{$nr} — Encomenda #HX-{$encId} — HEXCORE";

    $pdf = gerarFaturaPdf($fatura);
    if ($pdf) {
        // PDF disponível: corpo simples + PDF em anexo
        $body = '
        <div style="font-family:sans-serif;max-width:600px;margin:0 auto;padding:2rem;">
          <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
          <p>Olá <strong>' . htmlspecialchars($nomeCliente) . '</strong>,</p>
          <p>Segue em anexo a fatura <strong>#' . $nr . '</strong> referente à tua encomenda <strong>#HX-' . $encId . '</strong>.</p>
          <p style="color:#888;font-size:.85rem;">Guarda este documento para os teus registos.</p>
          <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
          <p style="color:#aaa;font-size:.75rem;text-align:center;">
            HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
          </p>
        </div>';
        return sendMail($emailCliente, $subject, $body, true, ['content' => $pdf, 'filename' => "fatura-HX-{$encId}.pdf"]);
    }

    // fallback: HTML da fatura inline (FPDF não instalado)
    $body = '
    <div style="font-family:sans-serif;max-width:700px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nomeCliente) . '</strong>, segue a fatura da tua encomenda:</p>
      <hr style="border:none;border-top:1px solid #eee;margin:1.5rem 0;">
      ' . gerarFaturaHtml($fatura) . '
    </div>';
    return sendMail($emailCliente, $subject, $body);
}
