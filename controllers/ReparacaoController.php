<?php
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/includes/validation.php';
require_once BASE_PATH . '/models/Reparacao.php';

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
        // logado mas sem email verificado — bloqueia
        if (isLoggedIn() && !currentUser()['email_verificado']) {
            setFlash('warning', 'Tens de confirmar o teu email antes de submeter um pedido de reparação. <a href="' . BASE_URL . '/conta">Reenvia o email de verificação</a>.');
            redirect('/reparacoes');
        }

        verifyCsrfToken($_POST['csrf_token'] ?? '');

        $tipoId        = (int)($_POST['tipo_dispositivo_id'] ?? 0);
        $marca         = trim($_POST['marca']             ?? '');
        $modelo        = trim($_POST['modelo']            ?? '');
        $problema      = trim($_POST['problema_descrito'] ?? '');
        $metodoEntrega = in_array($_POST['metodo_entrega'] ?? '', ['presencial','correio']) ? $_POST['metodo_entrega'] : 'presencial';
        $errors        = [];

        $db     = getDB();
        $stTipo = $db->prepare('SELECT nome FROM tipos_dispositivo WHERE id = ?');
        $stTipo->execute([$tipoId]);
        $tipo = (string)$stTipo->fetchColumn();

        if (!$tipo)     $errors[] = 'Tipo de dispositivo obrigatório.';
        if (!$marca)    $errors[] = 'Marca obrigatória.';
        if (!$modelo)   $errors[] = 'Modelo obrigatório.';
        if (!$problema) $errors[] = 'Descrição do problema obrigatória.';

        $errors = array_merge($errors, validateMaxLength($_POST, [
            'marca'             => 100,
            'modelo'            => 100,
            'problema_descrito' => 1000,
            'observacoes'       => 500,
        ]));

        if (!$this->verificarRecaptcha($_POST['g-recaptcha-response'] ?? '')) {
            $errors[] = 'Verificação de segurança falhou. Confirma que não és um robot.';
        }

        if ($errors) {
            $success = '';
            require BASE_PATH . '/views/reparacoes/index.php';
            return;
        }

        $marcaId = Reparacao::idDaMarca($marca);
        $userId  = isLoggedIn() ? currentUserId() : null;

        if (!$userId) {
            // guest: guarda na BD como pendente e redireciona para login/registo
            $token = bin2hex(random_bytes(32));
            $db->prepare("INSERT INTO reparacoes
                (cliente_id, temp_token, tipo_dispositivo_id, marca_id, modelo, problema_descrito, metodo_entrega, status)
                VALUES (NULL, ?, ?, ?, ?, ?, ?, 'pendente_verificacao')")
               ->execute([$token, $tipoId, $marcaId, $modelo, $problema, $metodoEntrega]);

            $_SESSION['pending_reparacao_token'] = $token;
            setFlash('info', registosAbertos()
                ? 'O teu pedido foi guardado. Entra ou cria uma conta para confirmar a submissão.'
                : 'O teu pedido foi guardado. Entra na tua conta para confirmar a submissão.');
            redirect('/login?from=reparacao');
        }

        // utilizador logado e verificado — submete directamente
        $db->prepare("INSERT INTO reparacoes
            (cliente_id, tipo_dispositivo_id, marca_id, modelo, problema_descrito, metodo_entrega, status)
            VALUES (?, ?, ?, ?, ?, ?, 'aguarda_equipamento')")
           ->execute([$userId, $tipoId, $marcaId, $modelo, $problema, $metodoEntrega]);

        $newId = (int)$db->lastInsertId();
        auditLog('reparacao_nova', 'reparacoes', $newId);

        require_once BASE_PATH . '/includes/email.php';
        sendAlertaNovaReparacao($newId, $tipo, $marca, $modelo);

        redirect('/conta/reparacoes');
    }

    // AJAX — marcas do catálogo para um tipo de dispositivo (cascading dropdown)
    public function marcasJson(): void {
        header('Content-Type: application/json');
        $tipoId = (int)($_GET['tipo_id'] ?? 0);
        if (!$tipoId) { echo json_encode([]); return; }

        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT m.id, m.nome FROM tipo_dispositivo_marcas tm
             JOIN marcas m ON m.id = tm.marca_id
             WHERE tm.tipo_dispositivo_id = ? ORDER BY m.nome'
        );
        $stmt->execute([$tipoId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    // AJAX — modelos do catálogo para uma marca dentro de um tipo (cascading dropdown)
    public function modelosJson(): void {
        header('Content-Type: application/json');
        $tipoId  = (int)($_GET['tipo_id']  ?? 0);
        $marcaId = (int)($_GET['marca_id'] ?? 0);
        if (!$tipoId || !$marcaId) { echo json_encode([]); return; }

        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT id, nome FROM dispositivo_modelos WHERE tipo_dispositivo_id = ? AND marca_id = ? ORDER BY id'
        );
        $stmt->execute([$tipoId, $marcaId]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
}
