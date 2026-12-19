<?php
// ============================================================
// includes/email.php — envio de emails via PHPMailer + Gmail SMTP
// credenciais em config/config.php (MAIL_SMTP_*)
// ficheiros PHPMailer em includes/phpmailer/ (sem Composer)
// ============================================================

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// função base — todas as outras chamam esta
// $attachment = ['content' => string, 'filename' => 'fatura.pdf'] ou null
function sendMail(string $to, string $subject, string $body, bool $isHtml = true, ?array $attachment = null): bool {
    $mail = new PHPMailer(true); // true = lança excepções em vez de return false silencioso
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_SMTP_USER;
        $mail->Password   = MAIL_SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // porta 587
        $mail->Port       = MAIL_SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);

        if ($attachment) {
            $mail->addStringAttachment($attachment['content'], $attachment['filename'], 'base64', 'application/pdf');
        }

        $mail->isHTML($isHtml);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        // versão texto simples para clientes de email que não renderizam HTML
        if ($isHtml) {
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $body));
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Email error: ' . $mail->ErrorInfo);
        return false;
    }
}

// email com o link de recuperação de password
// token válido 1h — gerado em AuthController::recuperar()
function sendPasswordRecovery(string $to, string $nome, string $token): bool {
    $link    = BASE_URL . '/recuperar-password/' . $token;
    $subject = 'Recuperação de password — HEXCORE';
    $body = '
    <div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nome) . '</strong>,</p>
      <p>Recebemos um pedido de recuperação de password para a tua conta.</p>
      <p>Clica no botão abaixo para definir uma nova password.
         O link é válido durante <strong>1 hora</strong>.</p>
      <p style="text-align:center;margin:2rem 0;">
        <a href="' . $link . '"
           style="background:#00E5FF;color:#000;padding:.8rem 1.8rem;border-radius:8px;
                  text-decoration:none;font-weight:700;font-size:1rem;">
          Redefinir password
        </a>
      </p>
      <p style="color:#666;font-size:.85rem;">
        Se não pediste isto, ignora este email — a tua password não será alterada.
      </p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>';
    return sendMail($to, $subject, $body);
}

// email 1 — confirmação de pagamento (sem fatura, enviado imediatamente após o pagamento)
function sendOrderConfirmation(string $to, string $nome, int $encId): bool {
    $link    = BASE_URL . '/conta/encomenda/' . $encId;
    $subject = "Encomenda #HX-$encId confirmada — HEXCORE";
    $body = '
    <div style="font-family:sans-serif;max-width:600px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nome) . '</strong>,</p>
      <p>O teu pagamento foi recebido com sucesso! 🎉</p>
      <p>A encomenda <strong>#HX-' . $encId . '</strong> está confirmada e será processada assim que possível.</p>
      <div style="background:#f5f5f5;border-left:3px solid #00E5FF;padding:1rem 1.2rem;border-radius:0 8px 8px 0;margin:1.5rem 0;">
        <p style="margin:0;font-size:.9rem;color:#555;">
          Receberás em breve um segundo email com a fatura em PDF.
        </p>
      </div>
      <p style="text-align:center;margin:2rem 0;">
        <a href="' . $link . '"
           style="background:#00E5FF;color:#000;padding:.8rem 1.8rem;border-radius:8px;
                  text-decoration:none;font-weight:700;font-size:1rem;">
          Ver encomenda
        </a>
      </p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>';
    return sendMail($to, $subject, $body);
}

// mantém o nome antigo para retrocompatibilidade se usado noutro sítio
function sendOrderConfirmationWithInvoice(string $to, string $nome, int $encId, ?array $fatura): bool {
    return sendOrderConfirmation($to, $nome, $encId);
}

// prepara uma resposta escrita no editor do painel (Quill) para ir dentro de um email:
// mantém só a formatação que o editor permite e tira todos os atributos (onclick, style, ...)
function htmlDoEditor(string $html): string {
    $html = strip_tags($html, '<p><br><strong><b><em><i><u><ol><ul><li>');
    return preg_replace('#<(/?[a-z]+)\b[^>]*>#i', '<$1>', $html) ?? '';
}

// notifica o cliente quando o suporte responde ao ticket
function sendTicketReply(string $to, string $nome, int $ticketId, string $resposta): bool {
    $link    = BASE_URL . '/conta/ticket/' . $ticketId;
    $subject = "Resposta ao teu ticket #$ticketId — HEXCORE";
    $body = '
    <div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nome) . '</strong>,</p>
      <p>A nossa equipa respondeu ao teu ticket <strong>#' . $ticketId . '</strong>:</p>
      <blockquote style="border-left:3px solid #00E5FF;padding:.8rem 1.2rem;
                         background:#f5f5f5;margin:1rem 0;border-radius:0 8px 8px 0;">
        ' . htmlDoEditor($resposta) . '
      </blockquote>
      <p style="text-align:center;margin:2rem 0;">
        <a href="' . $link . '"
           style="background:#00E5FF;color:#000;padding:.8rem 1.8rem;border-radius:8px;
                  text-decoration:none;font-weight:700;font-size:1rem;">
          Ver ticket
        </a>
      </p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>';
    return sendMail($to, $subject, $body);
}

// email de verificação de conta enviado após o registo
function sendEmailVerificacao(string $to, string $nome, string $token): bool {
    $link    = BASE_URL . '/verificar-email/' . $token;
    $subject = 'Confirma o teu email — HEXCORE';
    $body = '
    <div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nome) . '</strong>, bem-vindo(a)!</p>
      <p>Clica no botão abaixo para confirmar o teu endereço de email e activar a conta.</p>
      <p style="text-align:center;margin:2rem 0;">
        <a href="' . $link . '"
           style="background:#00E5FF;color:#000;padding:.8rem 1.8rem;border-radius:8px;
                  text-decoration:none;font-weight:700;font-size:1rem;">
          Confirmar email
        </a>
      </p>
      <p style="color:#666;font-size:.85rem;">Se não criaste uma conta na HEXCORE, por favor entra em contacto connosco através da secção <a href="' . BASE_URL . '/contactos" style="color:#00E5FF;">Contactos</a> no nosso site em <a href="' . BASE_URL . '" style="color:#00E5FF;">hexcore.pt</a>.</p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>';
    return sendMail($to, $subject, $body);
}

// envia a newsletter a um único destinatário
// chamada em loop pelo controller para cada subscritor
// inclui automaticamente o link de cancelamento (obrigatório por RGPD)
function sendNewsletter(string $to, string $assunto, string $corpo): bool {
    // busca o token de cancelamento para este email
    $db    = getDB();
    $token = $db->prepare('SELECT token_cancelamento FROM newsletter WHERE email = ? LIMIT 1');
    $token->execute([$to]);
    $row   = $token->fetch();
    $cancelLink = $row && $row['token_cancelamento']
        ? BASE_URL . '/newsletter/cancelar/' . $row['token_cancelamento']
        : BASE_URL . '/newsletter/cancelar/invalid';

    $body = '
    <div style="font-family:sans-serif;max-width:600px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1.5rem;">HEXCORE</h2>
      ' . $corpo . '
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
      <p style="color:#ccc;font-size:.72rem;text-align:center;margin-top:.5rem;">
        Não queres receber mais emails?
        <a href="' . $cancelLink . '" style="color:#aaa;">Cancelar subscrição</a>
      </p>
    </div>';
    return sendMail($to, $assunto, $body);
}

// notifica o cliente quando o estado da reparação muda
function sendReparacaoUpdate(string $to, string $nome, int $repId, string $novoEstado): bool {
    $link        = BASE_URL . '/conta/reparacao/' . $repId;
    $subject     = "Actualização da tua reparação #REP-$repId — HEXCORE";
    $estadoLabel = ucwords(str_replace('_', ' ', $novoEstado));
    $body = '
    <div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nome) . '</strong>,</p>
      <p>O estado da tua reparação <strong>#REP-' . $repId . '</strong> foi actualizado para:</p>
      <p style="text-align:center;margin:1.5rem 0;">
        <span style="background:#00E5FF;color:#000;padding:.5rem 1.2rem;border-radius:6px;
                     font-weight:700;font-size:1.1rem;">' . htmlspecialchars($estadoLabel) . '</span>
      </p>
      <p style="text-align:center;margin:2rem 0;">
        <a href="' . $link . '"
           style="background:#111;color:#00E5FF;border:1px solid #00E5FF;padding:.8rem 1.8rem;
                  border-radius:8px;text-decoration:none;font-weight:700;font-size:1rem;">
          Ver detalhes
        </a>
      </p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>';
    return sendMail($to, $subject, $body);
}

// notifica o cliente quando o admin muda o estado da encomenda
function sendEncomendaStatusUpdate(string $to, string $nome, int $encId, string $status): bool {
    $labels = [
        'pendente'     => ['Pendente',          '#888',         'bi-clock'],
        'pago'         => ['Pago',               '#00E5FF',      'bi-check-circle'],
        'processando'  => ['Em processamento',   '#ff9800',      'bi-arrow-repeat'],
        'enviado'      => ['Enviado',            '#4caf50',      'bi-truck'],
        'entregue'     => ['Entregue',           '#4caf50',      'bi-box-seam'],
        'cancelado'    => ['Cancelado',          '#f44336',      'bi-x-circle'],
        'reembolsado'  => ['Reembolsado',        '#9c27b0',      'bi-arrow-counterclockwise'],
    ];
    $info    = $labels[$status] ?? ['Atualizado', '#00E5FF', 'bi-info-circle'];
    $link    = BASE_URL . '/conta/encomenda/' . $encId;
    $subject = "Encomenda #HX-$encId — Estado atualizado: {$info[0]}";
    $body = '
    <div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nome) . '</strong>,</p>
      <p>O estado da tua encomenda <strong>#HX-' . $encId . '</strong> foi atualizado:</p>
      <p style="text-align:center;margin:1.5rem 0;">
        <span style="background:' . $info[1] . ';color:' . ($info[1] === '#00E5FF' ? '#000' : '#fff') . ';
                     padding:.5rem 1.4rem;border-radius:6px;font-weight:700;font-size:1.05rem;">
          ' . $info[0] . '
        </span>
      </p>
      <p style="text-align:center;margin:2rem 0;">
        <a href="' . $link . '"
           style="background:#00E5FF;color:#000;padding:.8rem 1.8rem;border-radius:8px;
                  text-decoration:none;font-weight:700;font-size:1rem;">
          Ver encomenda
        </a>
      </p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>';
    return sendMail($to, $subject, $body);
}

// envia alerta a todos os utilizadores de um departamento
function sendDeptAlert(int $deptId, string $assunto, string $corpo): void {
    $db   = getDB();
    $stmt = $db->prepare('SELECT email, nome FROM utilizadores WHERE departamento_id = ? AND ativo = 1');
    $stmt->execute([$deptId]);
    foreach ($stmt->fetchAll() as $u) {
        sendMail($u['email'], $assunto, $corpo);
    }
}

function sendAlertaStockBaixo(string $produto, int $stockAtual, int $stockMinimo): void {
    $corpo = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:Rajdhani,sans-serif;color:#ff9800;margin:0 0 1rem;">Stock Baixo - HEXCORE</h2>
      <p>O produto <strong>' . htmlspecialchars($produto) . '</strong> atingiu o stock minimo.</p>
      <table style="width:100%;border-collapse:collapse;margin:1rem 0;font-size:.92rem;">
        <tr style="background:#fff8e1;"><td style="padding:.5rem .8rem;color:#888;">Stock atual</td><td style="padding:.5rem .8rem;font-weight:700;color:#e65100;">' . $stockAtual . ' unidades</td></tr>
        <tr><td style="padding:.5rem .8rem;color:#888;">Stock minimo</td><td style="padding:.5rem .8rem;">' . $stockMinimo . ' unidades</td></tr>
      </table>
      <p>Verifica a seccao de Restock no painel para criar um pedido de reposicao.</p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">HEXCORE - Projeto Escolar CNW - Aveiro, Portugal</p>
    </div>';
    sendDeptAlert(DEPT_ARMAZEM, "Stock baixo: $produto", $corpo);
}

function sendAlertaNovaReparacao(int $repId, string $tipo, string $marca, string $modelo): void {
    $link  = BASE_URL . '/painel/reparacao/' . $repId;
    $corpo = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:Rajdhani,sans-serif;color:#00E5FF;margin:0 0 1rem;">Nova Reparação - HEXCORE</h2>
      <p>Foi submetido um novo pedido de reparação.</p>
      <table style="width:100%;border-collapse:collapse;margin:1rem 0;font-size:.92rem;">
        <tr style="background:#f5f5f5;"><td style="padding:.5rem .8rem;color:#888;">Referência</td><td style="padding:.5rem .8rem;font-weight:700;">#REP-' . $repId . '</td></tr>
        <tr><td style="padding:.5rem .8rem;color:#888;">Dispositivo</td><td style="padding:.5rem .8rem;">' . htmlspecialchars($tipo) . '</td></tr>
        <tr style="background:#f5f5f5;"><td style="padding:.5rem .8rem;color:#888;">Marca / Modelo</td><td style="padding:.5rem .8rem;">' . htmlspecialchars($marca) . ' ' . htmlspecialchars($modelo) . '</td></tr>
      </table>
      <p style="text-align:center;margin:1.5rem 0;"><a href="' . $link . '" style="background:#00E5FF;color:#000;padding:.7rem 1.6rem;border-radius:8px;text-decoration:none;font-weight:700;">Ver reparação</a></p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">HEXCORE - Projeto Escolar CNW - Aveiro, Portugal</p>
    </div>';
    sendDeptAlert(DEPT_TECNICO, "Nova reparação #REP-$repId: $marca $modelo", $corpo);
}

function sendAlertaNovoTicket(int $ticketId, string $assunto, string $nomeCliente): void {
    $link  = BASE_URL . '/painel/ticket/' . $ticketId;
    $corpo = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:Rajdhani,sans-serif;color:#00E5FF;margin:0 0 1rem;">Novo Ticket - HEXCORE</h2>
      <p>O cliente <strong>' . htmlspecialchars($nomeCliente) . '</strong> abriu um novo ticket de suporte.</p>
      <table style="width:100%;border-collapse:collapse;margin:1rem 0;font-size:.92rem;">
        <tr style="background:#f5f5f5;"><td style="padding:.5rem .8rem;color:#888;">Ticket</td><td style="padding:.5rem .8rem;">#' . $ticketId . '</td></tr>
        <tr><td style="padding:.5rem .8rem;color:#888;">Assunto</td><td style="padding:.5rem .8rem;font-weight:600;">' . htmlspecialchars($assunto) . '</td></tr>
      </table>
      <p style="text-align:center;margin:1.5rem 0;"><a href="' . $link . '" style="background:#00E5FF;color:#000;padding:.7rem 1.6rem;border-radius:8px;text-decoration:none;font-weight:700;">Ver ticket</a></p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">HEXCORE - Projeto Escolar CNW - Aveiro, Portugal</p>
    </div>';
    sendDeptAlert(DEPT_TECNICO, "Novo ticket #$ticketId: $assunto", $corpo);
}

function sendAlertaNovaEncomenda(int $encId, float $total): void {
    $link  = BASE_URL . '/painel/encomenda/' . $encId;
    $corpo = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:Rajdhani,sans-serif;color:#00E5FF;margin:0 0 1rem;">Nova Encomenda - HEXCORE</h2>
      <p>Foi recebida uma nova encomenda com pagamento confirmado.</p>
      <table style="width:100%;border-collapse:collapse;margin:1rem 0;font-size:.92rem;">
        <tr style="background:#f5f5f5;"><td style="padding:.5rem .8rem;color:#888;">Referencia</td><td style="padding:.5rem .8rem;font-weight:700;">#HX-' . $encId . '</td></tr>
        <tr><td style="padding:.5rem .8rem;color:#888;">Total</td><td style="padding:.5rem .8rem;font-weight:700;color:#00E5FF;">' . number_format($total,2,',','.') . 'EUR</td></tr>
      </table>
      <p style="text-align:center;margin:1.5rem 0;"><a href="' . $link . '" style="background:#00E5FF;color:#000;padding:.7rem 1.6rem;border-radius:8px;text-decoration:none;font-weight:700;">Ver encomenda</a></p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">HEXCORE - Projeto Escolar CNW - Aveiro, Portugal</p>
    </div>';
    sendDeptAlert(DEPT_VENDAS, "Nova encomenda #HX-$encId - " . number_format($total,2,',','.') . 'EUR', $corpo);
}

// avisa o cliente do resultado do pedido de reembolso — $status é 'concluido' ou 'rejeitado'
function sendReembolsoUpdate(string $to, string $nome, int $encId, string $status, string $valor, string $notas = ''): bool {
    $link      = BASE_URL . '/conta/encomenda/' . $encId;
    $concluido = $status === 'concluido';
    $subject   = ($concluido ? 'Reembolso efetuado' : 'Pedido de reembolso recusado') . " — encomenda #HX-$encId";
    $texto     = $concluido
        ? 'Devolvemos <strong>' . $valor . '</strong> da encomenda <strong>#HX-' . $encId . '</strong> para a tua conta PayPal.'
        : 'O pedido de reembolso da encomenda <strong>#HX-' . $encId . '</strong> não foi aceite.';
    $body = '
    <div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE</h2>
      <p>Olá <strong>' . htmlspecialchars($nome) . '</strong>,</p>
      <p>' . $texto . '</p>' . ($notas !== '' ? '
      <blockquote style="border-left:3px solid #00E5FF;padding:.8rem 1.2rem;
                         background:#f5f5f5;margin:1rem 0;border-radius:0 8px 8px 0;">
        ' . nl2br(htmlspecialchars($notas)) . '
      </blockquote>' : '') . '
      <p style="text-align:center;margin:2rem 0;">
        <a href="' . $link . '"
           style="background:#00E5FF;color:#000;padding:.8rem 1.8rem;border-radius:8px;
                  text-decoration:none;font-weight:700;font-size:1rem;">
          Ver encomenda
        </a>
      </p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">
        HEXCORE &middot; Projeto Escolar CNW &middot; Aveiro, Portugal
      </p>
    </div>';
    return sendMail($to, $subject, $body);
}

// avisa a equipa de vendas de um novo pedido de reembolso feito por um cliente
function sendAlertaNovoReembolso(int $reembolsoId, int $encId, string $nomeCliente): void {
    $link  = BASE_URL . '/painel/reembolso/' . $reembolsoId;
    $corpo = '<div style="font-family:sans-serif;max-width:520px;margin:0 auto;padding:2rem;">
      <h2 style="font-family:Rajdhani,sans-serif;color:#00E5FF;margin:0 0 1rem;">Pedido de Reembolso - HEXCORE</h2>
      <p>O cliente <strong>' . htmlspecialchars($nomeCliente) . '</strong> pediu o reembolso da encomenda <strong>#HX-' . $encId . '</strong>.</p>
      <p style="text-align:center;margin:1.5rem 0;"><a href="' . $link . '" style="background:#00E5FF;color:#000;padding:.7rem 1.6rem;border-radius:8px;text-decoration:none;font-weight:700;">Ver pedido</a></p>
      <hr style="border:none;border-top:1px solid #eee;margin:2rem 0;">
      <p style="color:#aaa;font-size:.75rem;text-align:center;">HEXCORE - Projeto Escolar CNW - Aveiro, Portugal</p>
    </div>';
    sendDeptAlert(DEPT_VENDAS, "Pedido de reembolso - encomenda #HX-$encId", $corpo);
}
