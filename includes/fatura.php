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

function gerarFaturaHtml(array $fatura): string {
    $d    = getFaturaData($fatura);
    $cli  = $d['cliente'];
    $data = date('d/m/Y', strtotime($fatura['data'] ?? $fatura['created_at'] ?? 'now'));
    $t    = _faturaIva((float)$fatura['total']);
    ob_start();
    ?>
    <div style="font-family:Arial,sans-serif;max-width:750px;margin:0 auto;padding:2rem;color:#222;">

      <!-- cabeçalho: vendedor (esq) + info fatura (dir) -->
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.5rem;padding-bottom:1.2rem;border-bottom:2px solid #00AACC;">
        <div>
          <div style="font-size:1.8rem;font-weight:700;color:#00AACC;letter-spacing:.04em;">HEXCORE</div>
          <div style="font-size:.78rem;color:#555;margin-top:.3rem;line-height:1.6;">
            Rua da Tecnologia, 42 · 3810-000 Aveiro, Portugal<br>
            NIF: <?= EMPRESA_NIF ?> · Capital Social: <?= EMPRESA_CAPITAL ?><br>
            <?= EMPRESA_TELEFONE ?> · <?= htmlspecialchars(MAIL_FROM) ?><br>
            <?= EMPRESA_WEBSITE ?>
          </div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:1.3rem;font-weight:700;text-transform:uppercase;border:2px solid #00AACC;padding:.3rem .9rem;border-radius:6px;color:#00AACC;">FATURA</div>
          <div style="font-size:.82rem;color:#555;margin-top:.5rem;">
            <strong>#<?= $d['nr_fmt'] ?></strong><br>
            Emissão: <?= $data ?><br>
            Via: Original · Moeda: EUR
          </div>
        </div>
      </div>

      <!-- dados do cliente -->
      <div style="display:flex;gap:1.5rem;margin-bottom:1.5rem;">
        <div style="flex:1;background:#f7f7f7;padding:.9rem 1.1rem;border-radius:6px;">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#888;margin-bottom:.4rem;">Faturado a</div>
          <div style="font-weight:700;"><?= htmlspecialchars($cli['nome'] ?? '') ?></div>
          <div style="font-size:.83rem;color:#555;line-height:1.6;">
            <?= htmlspecialchars($cli['morada'] ?? '') ?><br>
            <?= htmlspecialchars(trim(($cli['codigo_postal'] ?? '') . ' ' . ($cli['cidade'] ?? ''))) ?>, <?= htmlspecialchars($cli['pais'] ?? '') ?><br>
            <?= htmlspecialchars($cli['email'] ?? '') ?>
            <?php if (!empty($cli['nif'])): ?><br>NIF: <?= htmlspecialchars($cli['nif']) ?><?php endif; ?>
          </div>
        </div>
        <?php if (!empty($cli['morada_envio']) && $cli['morada_envio'] !== $cli['morada']): ?>
        <div style="flex:1;background:#f7f7f7;padding:.9rem 1.1rem;border-radius:6px;">
          <div style="font-size:.7rem;font-weight:700;text-transform:uppercase;color:#888;margin-bottom:.4rem;">Enviado para</div>
          <div style="font-size:.83rem;color:#555;line-height:1.6;">
            <?= htmlspecialchars($cli['morada_envio']) ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- tabela de itens -->
      <table style="width:100%;border-collapse:collapse;margin-bottom:1.5rem;font-size:.88rem;">
        <thead>
          <tr style="background:#00AACC;color:#fff;">
            <th style="text-align:left;padding:.5rem .7rem;">Descrição</th>
            <th style="text-align:center;padding:.5rem;">Qtd</th>
            <th style="text-align:right;padding:.5rem;">Preço unit.</th>
            <th style="text-align:right;padding:.5rem;">Base s/IVA</th>
            <th style="text-align:center;padding:.5rem;">IVA</th>
            <th style="text-align:right;padding:.5rem .7rem;">Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($d['items'] as $i => $item):
            $lineBase  = round((float)$item['preco_unit'] * (int)$item['quantidade'] / 1.23, 2);
            $lineIva   = round((float)$item['preco_unit'] * (int)$item['quantidade'] - $lineBase, 2);
            $lineTotal = (float)$item['preco_unit'] * (int)$item['quantidade'];
          ?>
          <tr style="background:<?= $i % 2 === 0 ? '#fff' : '#f9f9f9' ?>;border-bottom:1px solid #eee;">
            <td style="padding:.45rem .7rem;"><?= htmlspecialchars($item['titulo'] ?? '') ?></td>
            <td style="text-align:center;padding:.45rem;"><?= (int)$item['quantidade'] ?></td>
            <td style="text-align:right;padding:.45rem;"><?= number_format((float)$item['preco_unit'], 2, ',', '.') ?>€</td>
            <td style="text-align:right;padding:.45rem;"><?= number_format($lineBase, 2, ',', '.') ?>€</td>
            <td style="text-align:center;padding:.45rem;">23%</td>
            <td style="text-align:right;padding:.45rem .7rem;font-weight:600;"><?= number_format($lineTotal, 2, ',', '.') ?>€</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- totais -->
      <div style="display:flex;justify-content:flex-end;margin-bottom:1.5rem;">
        <table style="font-size:.88rem;border-collapse:collapse;min-width:260px;">
          <tr>
            <td style="padding:.3rem .7rem;color:#666;">Valor ilíquido</td>
            <td style="text-align:right;padding:.3rem .7rem;"><?= number_format($t['base'], 2, ',', '.') ?>€</td>
          </tr>
          <tr>
            <td style="padding:.3rem .7rem;color:#666;">IVA 23%</td>
            <td style="text-align:right;padding:.3rem .7rem;"><?= number_format($t['iva'], 2, ',', '.') ?>€</td>
          </tr>
          <tr style="background:#00AACC;color:#fff;font-weight:700;">
            <td style="padding:.5rem .7rem;">Valor a pagar</td>
            <td style="text-align:right;padding:.5rem .7rem;"><?= number_format($t['total'], 2, ',', '.') ?>€</td>
          </tr>
        </table>
      </div>

      <!-- rodapé -->
      <div style="border-top:1px solid #ddd;padding-top:.8rem;font-size:.72rem;color:#999;text-align:center;line-height:1.6;">
        HEXCORE — Projeto Escolar CNW · NIF <?= EMPRESA_NIF ?> · Capital Social <?= EMPRESA_CAPITAL ?> · <?= EMPRESA_WEBSITE ?><br>
        Documento processado por software informático.
      </div>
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

    // --- cabeçalho: HEXCORE (esq) + FATURA (dir) ---
    $pdf->SetFont('Arial', 'B', 20);
    $pdf->SetTextColor(0, 150, 200);
    $pdf->Cell(110, 10, 'HEXCORE', 0, 0, 'L');
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->SetDrawColor(0, 150, 200);
    $pdf->Cell(60, 10, 'FATURA', 'TB', 1, 'R');

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(110, 5, $enc('Rua da Tecnologia, 42 - 3810-000 Aveiro, Portugal'), 0, 0, 'L');
    $pdf->Cell(60,  5, '#' . $d['nr_fmt'], 0, 1, 'R');
    $pdf->Cell(110, 5, $enc('NIF: ' . EMPRESA_NIF . ' | Capital Social: ' . EMPRESA_CAPITAL), 0, 0, 'L');
    $pdf->Cell(60,  5, $enc('Emissão: ' . $dt), 0, 1, 'R');
    $pdf->Cell(110, 5, $enc(EMPRESA_TELEFONE . ' | ' . MAIL_FROM), 0, 0, 'L');
    $pdf->Cell(60,  5, $enc('Via: Original | Moeda: EUR'), 0, 1, 'R');
    $pdf->Ln(5);

    // --- linha separadora ---
    $pdf->SetDrawColor(0, 150, 200);
    $pdf->SetLineWidth(0.5);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(4);
    $pdf->SetLineWidth(0.2);
    $pdf->SetDrawColor(200, 200, 200);

    // --- bloco do cliente ---
    $pdf->SetFillColor(247, 247, 247);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetTextColor(120, 120, 120);
    $pdf->Cell(83, 5, $enc('FATURADO A'), 0, 0, 'L', true);
    if (!empty($cli['morada_envio']) && $cli['morada_envio'] !== $cli['morada']) {
        $pdf->Cell(2, 5, '', 0, 0);
        $pdf->Cell(83, 5, $enc('ENVIADO PARA'), 0, 1, 'L', true);
    } else {
        $pdf->Ln(5);
    }

    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(83, 6, $enc($cli['nome'] ?? ''), 'LTR', 0, 'L', true);
    if (!empty($cli['morada_envio']) && $cli['morada_envio'] !== $cli['morada']) {
        $pdf->Cell(2, 6, '', 0, 0);
        $pdf->Cell(83, 6, $enc($cli['morada_envio']), 'LTR', 1, 'L', true);
    } else {
        $pdf->Ln(6);
    }

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(90, 90, 90);
    foreach ([
        $enc($cli['morada'] ?? ''),
        $enc(trim(($cli['codigo_postal'] ?? '') . ' ' . ($cli['cidade'] ?? '')) . ', ' . ($cli['pais'] ?? '')),
        $enc($cli['email'] ?? ''),
        !empty($cli['nif']) ? $enc('NIF: ' . $cli['nif']) : null,
    ] as $linha) {
        if ($linha === null) continue;
        $pdf->Cell(83, 5, $linha, 'LR', 1, 'L', true);
    }
    $pdf->Cell(83, 2, '', 'LBR', 1, 'L', true);
    $pdf->Ln(6);

    // --- cabeçalho da tabela ---
    $pdf->SetFillColor(0, 150, 200);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(76, 7, $enc('DESCRIÇÃO'),    0, 0, 'L', true);
    $pdf->Cell(12, 7, 'QTD',               0, 0, 'C', true);
    $pdf->Cell(24, 7, $enc('BASE S/IVA'),  0, 0, 'R', true);
    $pdf->Cell(10, 7, 'IVA',               0, 0, 'C', true);
    $pdf->Cell(24, 7, 'TOTAL',             0, 0, 'R', true);
    $pdf->Cell(24, 7, chr(128),            0, 1, 'R', true);

    // --- linhas de itens ---
    $pdf->SetTextColor(30, 30, 30);
    foreach ($d['items'] as $idx => $item) {
        $lineTotal = (float)$item['preco_unit'] * (int)$item['quantidade'];
        $lineBase  = round($lineTotal / 1.23, 2);
        $titulo    = $enc($item['titulo'] ?? '');
        if (strlen($titulo) > 42) $titulo = substr($titulo, 0, 39) . '...';
        $fill = $idx % 2 === 0;
        $pdf->SetFillColor(255, 255, 255);
        if ($fill) $pdf->SetFillColor(249, 249, 249);
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(76, 6, $titulo,                                                             'B', 0, 'L', true);
        $pdf->Cell(12, 6, (string)(int)$item['quantidade'],                                    'B', 0, 'C', true);
        $pdf->Cell(24, 6, number_format($lineBase, 2, ',', '.') . chr(128),                    'B', 0, 'R', true);
        $pdf->Cell(10, 6, '23%',                                                               'B', 0, 'C', true);
        $pdf->Cell(24, 6, number_format($lineTotal, 2, ',', '.') . chr(128),                   'B', 0, 'R', true);
        $pdf->Cell(24, 6, number_format($lineTotal, 2, ',', '.') . chr(128),                   'B', 1, 'R', true);
    }

    $pdf->Ln(4);

    // --- totais com IVA ---
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(110, 6, '', 0, 0);
    $pdf->Cell(35,  6, $enc('Valor ilíquido'), 0, 0, 'L');
    $pdf->Cell(25,  6, number_format($t['base'], 2, ',', '.') . chr(128), 0, 1, 'R');

    $pdf->Cell(110, 6, '', 0, 0);
    $pdf->Cell(35,  6, 'IVA 23%', 0, 0, 'L');
    $pdf->Cell(25,  6, number_format($t['iva'], 2, ',', '.') . chr(128), 0, 1, 'R');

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
