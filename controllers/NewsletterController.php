<?php
require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/config/auth.php';

// ============================================================
// NewsletterController.php — subscrição de newsletter
// funciona via AJAX (JSON) ou form POST normal
// ============================================================

class NewsletterController {

    public function subscrever(): void {
        verifyCsrfToken(csrfDoPedido());
        $email  = trim($_POST['email'] ?? '');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => 'Email inválido.']); exit; }
            redirect(BASE_URL . '/?newsletter=erro');
        }

        $db    = getDB();
        $token = bin2hex(random_bytes(24));
        try {
            $st = $db->prepare("INSERT IGNORE INTO newsletter (email, token_cancelamento) VALUES (?, ?)");
            $st->execute([$email, $token]);
            $novo = $st->rowCount() > 0; // false se o email já estava subscrito
        } catch (PDOException $e) { $novo = false; }

        if ($novo) {
            require_once BASE_PATH . '/includes/email.php';
            $cancelLink = BASE_URL . '/newsletter/cancelar/' . $token;
            $corpo = '
            <div style="font-family:sans-serif;max-width:560px;margin:0 auto;padding:2rem;">
              <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 .5rem;">Bem-vindo à newsletter HEXCORE!</h2>
              <p style="color:#aaa;font-size:.85rem;margin:0 0 1.5rem;">Subscrição confirmada para <strong style="color:#fff;">' . htmlspecialchars($email) . '</strong></p>
              <p style="font-size:.92rem;line-height:1.7;color:#ccc;">
                Obrigado por te subscreveres! Vais receber as nossas novidades, promoções exclusivas e lançamentos de produtos em primeira mão.
              </p>
              <div style="margin:1.5rem 0;padding:1rem 1.2rem;background:#111;border-left:3px solid #00E5FF;border-radius:0 6px 6px 0;">
                <p style="margin:0;font-size:.85rem;color:#aaa;">
                  Não foste tu a subscrever?
                  <a href="' . $cancelLink . '" style="color:#00E5FF;">Cancela aqui a subscrição</a>.
                </p>
              </div>
              <p style="color:#666;font-size:.75rem;margin:1.5rem 0 0;">© HEXCORE · ' . date('Y') . '</p>
            </div>';
            sendMail($email, 'Subscrição confirmada — HEXCORE Newsletter', $corpo);
            try {
                $db->prepare('INSERT INTO emails_log (destinatario, assunto, template, status) VALUES (?, ?, "newsletter_boas_vindas", "enviado")')
                   ->execute([$email, 'Subscrição confirmada — HEXCORE Newsletter']);
            } catch (PDOException $e) {}
        }

        if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => true, 'message' => 'Subscrito com sucesso!']); exit; }
        redirect(BASE_URL . '/?newsletter=ok');
    }

    // cancela a subscrição via link do email — não precisa de login
    public function cancelar(string $token): void {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id, email FROM newsletter WHERE token_cancelamento = ? LIMIT 1');
        $stmt->execute([$token]);
        $sub  = $stmt->fetch();

        if ($sub) {
            $db->prepare('DELETE FROM newsletter WHERE id = ?')
               ->execute([$sub['id']]);
        }

        $pageTitle = 'Newsletter cancelada';
        $cancelado = (bool)$sub;
        require BASE_PATH . '/views/newsletter/cancelado.php';
    }
}
