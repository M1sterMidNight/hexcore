<?php
// ============================================================
// ContactosController.php — página de contactos e envio de mensagem
// ============================================================
require_once BASE_PATH . '/includes/validation.php';

class ContactosController {

    private function verificarRecaptcha(string $token): bool {
        // se as chaves não estiverem configuradas, deixa passar (dev/sem config)
        if (!RECAPTCHA_SECRET_KEY) return true;
        if (!$token) return false;
        $ctx = stream_context_create(['http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query([
                'secret'   => RECAPTCHA_SECRET_KEY,
                'response' => $token,
                'remoteip' => $_SERVER['REMOTE_ADDR'] ?? ''
            ])
        ]]);
        $res = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $ctx);
        if (!$res) return false;
        $data = json_decode($res, true);
        return !empty($data['success']);
    }

    public function index(): void {
        $pageTitle = 'Contactos';
        require BASE_PATH . '/views/contactos/index.php';
    }

    // processa o formulário de contacto
    public function enviar(): void {
        $csrf     = $_POST['csrf_token'] ?? '';
        $nome     = trim($_POST['nome']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $assunto = trim($_POST['assunto'] ?? '');
        if ($assunto === 'Outro') {
            $assunto = trim($_POST['assunto_outro'] ?? '');
        }
        $mensagem = trim($_POST['mensagem'] ?? '');

        verifyCsrfToken($csrf);

        if (empty($nome) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || empty($assunto) || empty($mensagem)) {
            $errors    = ['Preenche todos os campos correctamente.'];
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }

        $lenErrors = validateMaxLength($_POST, [
            'nome'         => 100,
            'mensagem'     => 1000,
            'assunto_outro' => 200,
        ]);
        if ($lenErrors) {
            $errors    = $lenErrors;
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }

        // verificar reCAPTCHA
        $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
        if (!$this->verificarRecaptcha($recaptchaToken)) {
            $errors    = ['Verificação de segurança falhou. Confirma que não és um robot.'];
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }

        // rate limit: máximo 3 mensagens por hora por sessão
        $now      = time();
        $history  = array_filter($_SESSION['contact_ts'] ?? [], fn($t) => $now - $t < 3600);
        if (count($history) >= 3) {
            $errors   = ['Enviaste demasiadas mensagens. Aguarda uma hora antes de tentar novamente.'];
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }
        $history[] = $now;
        $_SESSION['contact_ts'] = array_values($history);

        // guarda na BD antes de enviar o email
        $db = getDB();
        $db->prepare(
            'INSERT INTO contactos (user_id, nome, email, assunto, mensagem) VALUES (?, ?, ?, ?, ?)'
        )->execute([isLoggedIn() ? currentUserId() : null, $nome, $email, $assunto, $mensagem]);

        require_once BASE_PATH . '/includes/email.php';

        $corpo = '
        <div style="font-family:sans-serif;max-width:560px;margin:0 auto;padding:2rem;">
          <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 1rem;">HEXCORE — Novo contacto</h2>
          <table style="width:100%;border-collapse:collapse;font-size:.92rem;">
            <tr><td style="padding:.4rem .8rem;color:#888;width:90px;">Nome</td><td style="padding:.4rem .8rem;"><strong>' . htmlspecialchars($nome) . '</strong></td></tr>
            <tr style="background:#f9f9f9;"><td style="padding:.4rem .8rem;color:#888;">Email</td><td style="padding:.4rem .8rem;"><a href="mailto:' . htmlspecialchars($email) . '">' . htmlspecialchars($email) . '</a></td></tr>
            <tr><td style="padding:.4rem .8rem;color:#888;">Assunto</td><td style="padding:.4rem .8rem;">' . htmlspecialchars($assunto) . '</td></tr>
          </table>
          <div style="margin:1.5rem 0;padding:1rem 1.2rem;background:#f5f5f5;border-left:3px solid #00E5FF;border-radius:0 6px 6px 0;font-size:.92rem;line-height:1.7;">
            ' . nl2br(htmlspecialchars($mensagem)) . '
          </div>
          <p style="color:#aaa;font-size:.75rem;">Recebido em ' . date('d/m/Y \à\s H:i') . '</p>
        </div>';

        sendMail(MAIL_FROM, "Contacto: $assunto — $nome", $corpo);

        // email de confirmação ao remetente
        $corpoConfirmacao = '
        <div style="font-family:sans-serif;max-width:560px;margin:0 auto;padding:2rem;">
          <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 .5rem;">Recebemos a tua mensagem!</h2>
          <p style="color:#555;margin:0 0 1.5rem;">Olá ' . htmlspecialchars($nome) . ',</p>
          <p style="color:#555;line-height:1.7;margin:0 0 1rem;">Obrigado por entrares em contacto com a HEXCORE. Recebemos a tua mensagem e iremos responder o mais brevemente possível.</p>
          <p style="color:#555;line-height:1.7;margin:0 0 1.5rem;">Em dias úteis, o tempo de resposta habitual é de <strong>até 24 horas</strong>.</p>
          <div style="padding:1rem 1.2rem;background:#f5f5f5;border-left:3px solid #00E5FF;border-radius:0 6px 6px 0;font-size:.9rem;color:#444;line-height:1.7;">
            <strong>Assunto:</strong> ' . htmlspecialchars($assunto) . '<br>
            <strong>Mensagem:</strong><br>' . nl2br(htmlspecialchars($mensagem)) . '
          </div>
          <p style="color:#aaa;font-size:.78rem;margin:1.5rem 0 0;">Se não foste tu a enviar esta mensagem, ignora este email.<br>— Equipa HEXCORE</p>
        </div>';

        sendMail($email, 'Recebemos a tua mensagem — HEXCORE', $corpoConfirmacao);

        setFlash('success', 'Mensagem enviada! Receberás uma confirmação por email. Respondemos em até 24h em dias úteis.');
        redirect('/contactos');
    }

    public function termos(): void {
        $pageTitle = 'Termos e Condições';
        require BASE_PATH . '/views/legal/termos.php';
    }

    public function privacidade(): void {
        $pageTitle = 'Política de Privacidade';
        require BASE_PATH . '/views/legal/privacidade.php';
    }
}
