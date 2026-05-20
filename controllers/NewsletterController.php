<?php
require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/config/auth.php';

// ============================================================
// NewsletterController.php — subscrição de newsletter
// funciona via AJAX (JSON) ou form POST normal
// ============================================================

class NewsletterController {

    public function subscrever(): void {
        $email  = trim($_POST['email'] ?? '');
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($isAjax) { header('Content-Type: application/json'); echo json_encode(['success' => false, 'message' => 'Email inválido.']); exit; }
            redirect(BASE_URL . '/?newsletter=erro');
        }

        $db    = getDB();
        $token = bin2hex(random_bytes(24)); // token único para cancelamento
        try {
            $db->prepare("INSERT IGNORE INTO newsletter (email, token_cancelamento) VALUES (?, ?)")
               ->execute([$email, $token]);
        } catch (PDOException $e) {}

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
            $db->prepare('UPDATE newsletter SET ativo = 0, token_cancelamento = NULL WHERE id = ?')
               ->execute([$sub['id']]);
        }

        $pageTitle = 'Newsletter cancelada';
        $cancelado = (bool)$sub;
        require BASE_PATH . '/views/newsletter/cancelado.php';
    }
}
