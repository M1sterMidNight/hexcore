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
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']); // pedido feito por JS?

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => false, 'msg' => 'Email inválido.']);
                exit;
            }
            redirect(BASE_URL . '/?newsletter=erro');
        }

        $db = getDB();
        try {
            // INSERT IGNORE — se o email já existe não dá erro, simplesmente não insere
            $db->prepare("INSERT IGNORE INTO newsletter (email) VALUES (?)")->execute([$email]);
        } catch (PDOException $e) {
            // duplicado ignorado pela cláusula IGNORE, mas fica aqui por segurança
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'msg' => 'Subscrito com sucesso!']);
            exit;
        }
        redirect(BASE_URL . '/?newsletter=ok');
    }
}
