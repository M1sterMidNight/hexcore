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

// carrega todas as configuracoes da BD numa só query e devolve o valor pedido
// se não existir na BD usa o fallback (constante ou string passada)
function _configVal(string $chave, string $fallback = ''): string {
    static $map = null;
    if ($map === null) {
        try { $map = getDB()->query('SELECT chave, valor FROM configuracoes')->fetchAll(PDO::FETCH_KEY_PAIR) ?: []; }
        catch (\Throwable $e) { $map = []; }
    }
    return (isset($map[$chave]) && $map[$chave] !== '') ? $map[$chave] : $fallback;
}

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

    // totais com breakdown
    $encId   = (int)($fatura['encomenda_id'] ?? 0);
    $portes  = (float)($cli['portes']  ?? 0);
    $desconto= (float)($cli['desconto'] ?? 0);
    $total   = (float)$fatura['total'];
    $t       = _faturaIva($total);

    ob_start();
    ?>
    <div style="font-family:Arial,sans-serif;max-width:750px;margin:0 auto;padding:2rem;color:#222;">

      <!-- cabeçalho: vendedor (esq) + info fatura (dir) -->
      <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1.5rem;padding-bottom:1.2rem;border-bottom:2px solid #00AACC;">
        <div>
          <div style="font-size:1.8rem;font-weight:700;color:#00AACC;letter-spacing:.04em;"><?= htmlspecialchars(_configVal('empresa_nome', EMPRESA_NOME)) ?></div>
          <div style="font-size:.78rem;color:#555;margin-top:.3rem;line-height:1.6;">
            <?= htmlspecialchars(_configVal('morada', LOJA_MORADA)) ?>, Portugal<br>
            NIF: <?= htmlspecialchars(_configVal('empresa_nif', EMPRESA_NIF)) ?> · Capital Social: <?= htmlspecialchars(_configVal('empresa_capital', EMPRESA_CAPITAL)) ?><br>
            CAE: <?= htmlspecialchars(_configVal('empresa_cae', EMPRESA_CAE)) ?> · Matrícula CRC: <?= htmlspecialchars(_configVal('empresa_matricula', EMPRESA_MATRICULA)) ?><br>
            <?= htmlspecialchars(_configVal('telefone', EMPRESA_TELEFONE)) ?> · <?= htmlspecialchars(MAIL_FROM) ?><br>
            <?= htmlspecialchars(_configVal('empresa_website', EMPRESA_WEBSITE)) ?>
          </div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:1.3rem;font-weight:700;text-transform:uppercase;border:2px solid #00AACC;padding:.3rem .9rem;border-radius:6px;color:#00AACC;">FATURA</div>
          <div style="font-size:.82rem;color:#555;margin-top:.5rem;">
            <strong>#<?= $d['nr_fmt'] ?></strong><br>
            Ref. encomenda: <strong>#HX-<?= $encId ?></strong><br>
            Emissão: <?= $data ?><br>
            <?php if (!empty($cli['tipo_entrega'])): ?>
            Entrega: <?= $cli['tipo_entrega'] === 'levantamento' ? 'Levantamento em loja' : 'Envio postal' ?><br>
            <?php endif; ?>
            Moeda: EUR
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
            <?php if (!empty($cli['contacto'])): ?><br>Tel.: <?= htmlspecialchars($cli['contacto']) ?><?php endif; ?>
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
            $lineTotal = (float)$item['preco_unit'] * (int)$item['quantidade'];
            $lineBase  = round($lineTotal / 1.23, 2);
          ?>
          <tr style="background:<?= $i % 2 === 0 ? '#fff' : '#f9f9f9' ?>;border-bottom:1px solid #eee;">
            <td style="padding:.45rem .7rem;">
              <?= htmlspecialchars($item['titulo'] ?? '') ?>
              <?php if (!empty($item['variante_id'])): ?>
                <span style="font-size:.75rem;color:#888;"> · Variante #<?= (int)$item['variante_id'] ?></span>
              <?php endif; ?>
            </td>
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
        <table style="font-size:.88rem;border-collapse:collapse;min-width:280px;">
          <?php if ($desconto > 0): ?>
          <tr>
            <td style="padding:.3rem .7rem;color:#666;">
              Desconto<?= !empty($cli['codigo_desconto']) ? ' (' . htmlspecialchars($cli['codigo_desconto']) . ')' : '' ?>
            </td>
            <td style="text-align:right;padding:.3rem .7rem;color:#c0392b;">-<?= number_format($desconto, 2, ',', '.') ?>€</td>
          </tr>
          <?php endif; ?>
          <?php if ($portes > 0): ?>
          <tr>
            <td style="padding:.3rem .7rem;color:#666;">Portes de envio</td>
            <td style="text-align:right;padding:.3rem .7rem;"><?= number_format($portes, 2, ',', '.') ?>€</td>
          </tr>
          <?php endif; ?>
          <tr>
            <td style="padding:.3rem .7rem;color:#666;">Base tributável</td>
            <td style="text-align:right;padding:.3rem .7rem;"><?= number_format($t['base'], 2, ',', '.') ?>€</td>
          </tr>
          <tr>
            <td style="padding:.3rem .7rem;color:#666;">IVA 23%</td>
            <td style="text-align:right;padding:.3rem .7rem;"><?= number_format($t['iva'], 2, ',', '.') ?>€</td>
          </tr>
          <tr style="background:#00AACC;color:#fff;font-weight:700;">
            <td style="padding:.5rem .7rem;">Total a pagar</td>
            <td style="text-align:right;padding:.5rem .7rem;"><?= number_format($t['total'], 2, ',', '.') ?>€</td>
          </tr>
        </table>
      </div>

      <!-- IBAN -->
      <div style="font-size:.78rem;color:#666;margin-bottom:1.2rem;line-height:1.6;">
        <strong>Dados bancários:</strong> <?= htmlspecialchars(_configVal('empresa_nome', EMPRESA_NOME)) ?> · IBAN: <strong><?= htmlspecialchars(_configVal('empresa_iban', EMPRESA_IBAN)) ?></strong>
      </div>

      <!-- aviso legal -->
      <div style="background:#f7f7f7;border-left:3px solid #00AACC;padding:.7rem 1rem;font-size:.75rem;color:#666;margin-bottom:1.5rem;line-height:1.7;">
        <strong>Direitos do consumidor:</strong> Tem direito a devolver os artigos no prazo de <strong>14 dias</strong> a contar da data de entrega,
        sem necessidade de indicar motivo (art. 10.º DL 24/2014). Os produtos beneficiam de <strong>2 anos de garantia legal</strong> de conformidade (Diretiva UE 2019/771).
        Para assistência: <?= htmlspecialchars(_configVal('telefone', EMPRESA_TELEFONE)) ?> · <?= htmlspecialchars(MAIL_FROM) ?>
      </div>

      <!-- rodapé -->
      <div style="border-top:1px solid #ddd;padding-top:.8rem;font-size:.72rem;color:#999;text-align:center;line-height:1.6;">
        <?= htmlspecialchars(_configVal('empresa_nome', EMPRESA_NOME)) ?> · NIF <?= htmlspecialchars(_configVal('empresa_nif', EMPRESA_NIF)) ?> · CAE <?= htmlspecialchars(_configVal('empresa_cae', EMPRESA_CAE)) ?> · Matrícula CRC <?= htmlspecialchars(_configVal('empresa_matricula', EMPRESA_MATRICULA)) ?><br>
        Capital Social <?= htmlspecialchars(_configVal('empresa_capital', EMPRESA_CAPITAL)) ?> · <?= htmlspecialchars(_configVal('empresa_website', EMPRESA_WEBSITE)) ?><br>
        Documento processado por software informático. IVA incluído à taxa de 23%.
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

    $d    = getFaturaData($fatura);
    $cli  = $d['cliente'];
    $dt   = date('d/m/Y', strtotime($fatura['data'] ?? $fatura['created_at'] ?? 'now'));
    $encId= (int)($fatura['encomenda_id'] ?? 0);
    $portes  = (float)($cli['portes']   ?? 0);
    $desconto= (float)($cli['desconto'] ?? 0);
    $total   = (float)$fatura['total'];
    $t       = _faturaIva($total);
    // FPDF usa ISO-8859-1; converter texto UTF-8 para evitar caracteres quebrados
    $enc = fn(string $s): string => mb_convert_encoding($s, 'ISO-8859-1', 'UTF-8');

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->SetMargins(20, 20, 20);
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 20);

    // variáveis da empresa: BD tem prioridade, constante como fallback
    $eNome      = _configVal('empresa_nome',      EMPRESA_NOME);
    $eMorada    = _configVal('morada',             LOJA_MORADA);
    $eNif       = _configVal('empresa_nif',        EMPRESA_NIF);
    $eCapital   = _configVal('empresa_capital',    EMPRESA_CAPITAL);
    $eCae       = _configVal('empresa_cae',        EMPRESA_CAE);
    $eMatricula = _configVal('empresa_matricula',  EMPRESA_MATRICULA);
    $eTelefone  = _configVal('telefone',           EMPRESA_TELEFONE);
    $eWebsite   = _configVal('empresa_website',    EMPRESA_WEBSITE);
    $eIban      = _configVal('empresa_iban',       EMPRESA_IBAN);

    // --- cabeçalho: empresa (esq) + FATURA + info (dir) ---
    $pdf->SetFont('Arial', 'B', 20);
    $pdf->SetTextColor(0, 170, 204);
    $pdf->Cell(110, 10, $enc($eNome), 0, 0, 'L');
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->SetDrawColor(0, 170, 204);
    $pdf->Cell(60, 10, 'FATURA', 'TB', 1, 'R');

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(110, 5, $enc($eMorada . ', Portugal'), 0, 0, 'L');
    $pdf->Cell(60,  5, '#' . $d['nr_fmt'], 0, 1, 'R');
    $pdf->Cell(110, 5, $enc('NIF: ' . $eNif . ' | Capital Social: ' . $eCapital), 0, 0, 'L');
    $pdf->Cell(60,  5, $enc('Encomenda: #HX-' . $encId), 0, 1, 'R');
    $pdf->Cell(110, 5, $enc('CAE: ' . $eCae . ' | Matr. CRC: ' . $eMatricula), 0, 0, 'L');
    $pdf->Cell(60,  5, $enc('Emissão: ' . $dt), 0, 1, 'R');
    $pdf->Cell(110, 5, $enc($eTelefone . ' | ' . MAIL_FROM), 0, 0, 'L');
    $pdf->Cell(60,  5, $enc('Moeda: EUR'), 0, 1, 'R');
    $tipoEntrega = ($cli['tipo_entrega'] ?? 'envio') === 'levantamento' ? 'Levantamento em loja' : 'Envio postal';
    $pdf->Cell(110, 5, $enc($eWebsite), 0, 0, 'L');
    $pdf->Cell(60,  5, $enc('Entrega: ' . $tipoEntrega), 0, 1, 'R');
    $pdf->Ln(4);

    // --- linha separadora ---
    $pdf->SetDrawColor(0, 170, 204);
    $pdf->SetLineWidth(0.5);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(4);
    $pdf->SetLineWidth(0.2);
    $pdf->SetDrawColor(200, 200, 200);

    // --- bloco do cliente ---
    $pdf->SetFillColor(247, 247, 247);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->SetTextColor(120, 120, 120);
    $hasDiffShipping = !empty($cli['morada_envio']) && $cli['morada_envio'] !== $cli['morada'];
    $colW = $hasDiffShipping ? 83 : 170;

    $pdf->Cell($colW, 5, $enc('FATURADO A'), 0, 0, 'L', true);
    if ($hasDiffShipping) {
        $pdf->Cell(2, 5, '', 0, 0);
        $pdf->Cell(83, 5, $enc('ENVIADO PARA'), 0, 1, 'L', true);
    } else {
        $pdf->Ln(5);
    }

    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell($colW, 6, $enc($cli['nome'] ?? ''), 'LTR', 0, 'L', true);
    if ($hasDiffShipping) {
        $pdf->Cell(2, 6, '', 0, 0);
        $pdf->Cell(83, 6, $enc($cli['morada_envio']), 'LTR', 1, 'L', true);
    } else {
        $pdf->Ln(6);
    }

    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(90, 90, 90);
    $clienteLinhas = array_filter([
        $enc($cli['morada'] ?? ''),
        $enc(trim(($cli['codigo_postal'] ?? '') . ' ' . ($cli['cidade'] ?? '')) . ', ' . ($cli['pais'] ?? '')),
        $enc($cli['email'] ?? ''),
        !empty($cli['nif'])      ? $enc('NIF: ' . $cli['nif']) : null,
        !empty($cli['contacto']) ? $enc('Tel.: ' . $cli['contacto']) : null,
    ]);
    foreach ($clienteLinhas as $linha) {
        $pdf->Cell($colW, 5, $linha, 'LR', 1, 'L', true);
    }
    $pdf->Cell($colW, 2, '', 'LBR', 1, 'L', true);
    $pdf->Ln(6);

    // --- cabeçalho da tabela: DESCRIÇÃO | QTD | PREÇO UNIT | BASE S/IVA | IVA | TOTAL ---
    // widths: 66 + 12 + 24 + 24 + 10 + 34 = 170
    $pdf->SetFillColor(0, 170, 204);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 8);
    $pdf->Cell(66, 7, $enc('DESCRIÇÃO'),      0, 0, 'L', true);
    $pdf->Cell(12, 7, 'QTD',                  0, 0, 'C', true);
    $pdf->Cell(24, 7, $enc('PREÇO UNIT.'),    0, 0, 'R', true);
    $pdf->Cell(24, 7, $enc('BASE S/IVA'),     0, 0, 'R', true);
    $pdf->Cell(10, 7, 'IVA',                  0, 0, 'C', true);
    $pdf->Cell(34, 7, 'TOTAL',                0, 1, 'R', true);

    // --- linhas de itens ---
    $pdf->SetTextColor(30, 30, 30);
    foreach ($d['items'] as $idx => $item) {
        $lineTotal = (float)$item['preco_unit'] * (int)$item['quantidade'];
        $lineBase  = round($lineTotal / 1.23, 2);
        $titulo    = $enc($item['titulo'] ?? '');
        if (strlen($titulo) > 38) $titulo = substr($titulo, 0, 35) . '...';
        $pdf->SetFillColor($idx % 2 === 0 ? 255 : 249, $idx % 2 === 0 ? 255 : 249, $idx % 2 === 0 ? 255 : 249);
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(66, 6, $titulo,                                                         'B', 0, 'L', true);
        $pdf->Cell(12, 6, (string)(int)$item['quantidade'],                                'B', 0, 'C', true);
        $pdf->Cell(24, 6, number_format((float)$item['preco_unit'], 2, ',', '.') . chr(128),'B', 0, 'R', true);
        $pdf->Cell(24, 6, number_format($lineBase, 2, ',', '.') . chr(128),                'B', 0, 'R', true);
        $pdf->Cell(10, 6, '23%',                                                           'B', 0, 'C', true);
        $pdf->Cell(34, 6, number_format($lineTotal, 2, ',', '.') . chr(128),               'B', 1, 'R', true);
    }

    $pdf->Ln(4);

    // --- totais ---
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 100, 100);

    if ($desconto > 0) {
        $codigoLabel = !empty($cli['codigo_desconto']) ? ' (' . $enc($cli['codigo_desconto']) . ')' : '';
        $pdf->Cell(115, 6, '', 0, 0);
        $pdf->Cell(30,  6, $enc('Desconto' . $codigoLabel), 0, 0, 'L');
        $pdf->Cell(25,  6, '-' . number_format($desconto, 2, ',', '.') . chr(128), 0, 1, 'R');
    }
    if ($portes > 0) {
        $pdf->Cell(115, 6, '', 0, 0);
        $pdf->Cell(30,  6, $enc('Portes de envio'), 0, 0, 'L');
        $pdf->Cell(25,  6, number_format($portes, 2, ',', '.') . chr(128), 0, 1, 'R');
    }
    $pdf->Cell(115, 6, '', 0, 0);
    $pdf->Cell(30,  6, $enc('Base tributável'), 0, 0, 'L');
    $pdf->Cell(25,  6, number_format($t['base'], 2, ',', '.') . chr(128), 0, 1, 'R');

    $pdf->Cell(115, 6, '', 0, 0);
    $pdf->Cell(30,  6, 'IVA 23%', 0, 0, 'L');
    $pdf->Cell(25,  6, number_format($t['iva'], 2, ',', '.') . chr(128), 0, 1, 'R');

    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetTextColor(0, 120, 180);
    $pdf->Cell(115, 8, '', 0, 0);
    $pdf->Cell(30,  8, $enc('Total a pagar'), 0, 0, 'L');
    $pdf->Cell(25,  8, number_format($total, 2, ',', '.') . chr(128), 0, 1, 'R');

    // --- IBAN ---
    $pdf->Ln(4);
    $pdf->SetFont('Arial', '', 8);
    $pdf->SetTextColor(80, 80, 80);
    $pdf->Cell(170, 5, $enc('Dados bancários: ' . $eNome . ' · IBAN: ' . $eIban), 0, 1, 'L');

    // --- aviso legal ---
    $pdf->Ln(3);
    $pdf->SetDrawColor(0, 170, 204);
    $pdf->SetLineWidth(0.4);
    $pdf->Line(20, $pdf->GetY(), 190, $pdf->GetY());
    $pdf->Ln(3);
    $pdf->SetFont('Arial', '', 7);
    $pdf->SetTextColor(130, 130, 130);
    $pdf->SetLineWidth(0.2);
    $pdf->MultiCell(170, 4, $enc(
        'Direitos do consumidor: tem direito a devolver os artigos no prazo de 14 dias a contar da data de entrega, sem necessidade de indicar motivo (art. 10.º DL 24/2014). ' .
        'Os produtos beneficiam de 2 anos de garantia legal de conformidade (Diretiva UE 2019/771). ' .
        'Para assistência: ' . $eTelefone . ' | ' . MAIL_FROM
    ), 0, 'L');

    // --- rodapé ---
    $pdf->Ln(4);
    $pdf->SetFont('Arial', '', 7);
    $pdf->SetTextColor(180, 180, 180);
    $pdf->Cell(170, 4, $enc($eNome . ' · NIF ' . $eNif . ' · CAE ' . $eCae . ' · Matr. CRC ' . $eMatricula), 0, 1, 'C');
    $pdf->Cell(170, 4, $enc('Capital Social ' . $eCapital . ' · ' . $eWebsite . ' · IVA incluído à taxa de 23%'), 0, 1, 'C');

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
          <p style="color:#888;font-size:.85rem;">Guarda este documento para os teus registos. Os produtos adquiridos têm <strong>2 anos de garantia legal</strong> e podem ser devolvidos no prazo de <strong>14 dias</strong>.</p>
          <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
          <p style="color:#aaa;font-size:.75rem;text-align:center;">
            HEXCORE &middot; NIF <?= EMPRESA_NIF ?> &middot; Aveiro, Portugal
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
