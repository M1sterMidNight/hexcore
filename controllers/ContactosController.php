<?php
// ============================================================
// ContactosController.php — página de contactos e envio de mensagem
// ============================================================

class ContactosController {

    private function gerarCaptcha(): void {
        $a = rand(1, 9);
        $b = rand(1, 9);
        $_SESSION['captcha_q'] = "$a + $b";
        $_SESSION['captcha_a'] = $a + $b;
    }

    public function index(): void {
        $pageTitle = 'Contactos';
        $this->gerarCaptcha();
        require BASE_PATH . '/views/contactos/index.php';
    }

    // processa o formulário de contacto
    public function enviar(): void {
        $csrf     = $_POST['csrf_token'] ?? '';
        $nome     = trim($_POST['nome']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $assunto  = trim($_POST['assunto']  ?? '');
        $mensagem = trim($_POST['mensagem'] ?? '');

        verifyCsrfToken($csrf);

        if (empty($nome) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || empty($assunto) || empty($mensagem)) {
            $this->gerarCaptcha();
            $errors    = ['Preenche todos os campos correctamente.'];
            $formData  = compact('nome', 'email', 'assunto', 'mensagem');
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }

        // validar captcha
        $captchaResp = (int)($_POST['captcha'] ?? -1);
        if ($captchaResp !== (int)($_SESSION['captcha_a'] ?? -999)) {
            $this->gerarCaptcha();
            $errors    = ['Verificação de segurança incorreta. Tenta novamente.'];
            $formData  = compact('nome', 'email', 'assunto', 'mensagem');
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }

        // rate limit: máximo 3 mensagens por hora por sessão
        $now      = time();
        $history  = array_filter($_SESSION['contact_ts'] ?? [], fn($t) => $now - $t < 3600);
        if (count($history) >= 3) {
            $this->gerarCaptcha();
            $errors   = ['Enviaste demasiadas mensagens. Aguarda uma hora antes de tentar novamente.'];
            $formData = compact('nome', 'email', 'assunto', 'mensagem');
            $pageTitle = 'Contactos';
            require BASE_PATH . '/views/contactos/index.php';
            return;
        }
        $history[] = $now;
        $_SESSION['contact_ts'] = array_values($history);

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

        $this->gerarCaptcha();
        sendMail(MAIL_FROM, "Contacto: $assunto — $nome", $corpo);

        $db = getDB();
        $db->prepare(
            'INSERT INTO emails_log (destinatario, assunto, template, status) VALUES (?, ?, "contacto", "enviado")'
        )->execute([MAIL_FROM, $assunto]);

        $success   = true;
        $pageTitle = 'Contactos';
        require BASE_PATH . '/views/contactos/index.php';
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
