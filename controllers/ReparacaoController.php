<?php
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';

// ============================================================
// ReparacaoController.php — formulário público de pedido de reparação
// qualquer pessoa pode submeter (guest ou logado)
// a gestão interna fica no PainelController
// ============================================================

class ReparacaoController {

    private function verificarRecaptcha(string $token): bool {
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

    // página com o formulário de pedido de reparação
    public function index(): void {
        $errors  = [];
        $success = '';
        require BASE_PATH . '/views/reparacoes/index.php';
    }

    // processa o formulário submetido
    public function submeter(): void {
        verifyCsrfToken($_POST['csrf_token'] ?? '');

        $tipo     = trim($_POST['tipo_dispositivo']  ?? '');
        $marca    = trim($_POST['marca']             ?? '');
        $modelo   = trim($_POST['modelo']            ?? '');
        $problema = trim($_POST['problema_descrito'] ?? '');
        $errors   = [];

        if (!$tipo)     $errors[] = 'Tipo de dispositivo obrigatório.';
        if (!$marca)    $errors[] = 'Marca obrigatória.';
        if (!$modelo)   $errors[] = 'Modelo obrigatório.';
        if (!$problema) $errors[] = 'Descrição do problema obrigatória.';

        if (!$this->verificarRecaptcha($_POST['g-recaptcha-response'] ?? '')) {
            $errors[] = 'Verificação de segurança falhou. Confirma que não és um robot.';
        }

        if ($errors) {
            $success = '';
            require BASE_PATH . '/views/reparacoes/index.php';
            return;
        }

        $db     = getDB();
        $userId = isLoggedIn() ? currentUserId() : null;

        $clienteId = $userId ?: 0;
        $db->prepare("INSERT INTO reparacoes (cliente_id, tipo_dispositivo, marca, modelo, problema_descrito) VALUES (?,?,?,?,?)")
           ->execute([$clienteId, $tipo, $marca, $modelo, $problema]);

        $newId = (int)$db->lastInsertId();
        auditLog('reparacao_nova', 'reparacoes', $newId);

        require_once BASE_PATH . '/includes/email.php';
        sendAlertaNovaReparacao($newId, $tipo, $marca, $modelo);

        if ($userId) {
            redirect(BASE_URL . '/conta/reparacoes');
        }
        $success = 'Pedido de reparação submetido! Entraremos em contacto em breve.';
        $errors  = [];
        require BASE_PATH . '/views/reparacoes/index.php';
    }
}
