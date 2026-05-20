<?php
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';

// ============================================================
// ReparacaoController.php — formulário público de pedido de reparação
// qualquer pessoa pode submeter (guest ou logado)
// a gestão interna fica no PainelController
// ============================================================

class ReparacaoController {

    // página com o formulário de pedido de reparação
    public function index(): void {
        $errors  = [];
        $success = '';
        require BASE_PATH . '/views/reparacoes/index.php';
    }

    // processa o formulário submetido
    public function submeter(): void {
        if (!verifyCsrfToken($_POST[CSRF_TOKEN_NAME] ?? '')) return;

        $tipo     = trim($_POST['tipo_dispositivo']  ?? '');
        $marca    = trim($_POST['marca']             ?? '');
        $modelo   = trim($_POST['modelo']            ?? '');
        $problema = trim($_POST['problema_descrito'] ?? '');
        $errors   = [];

        if (!$tipo)     $errors[] = 'Tipo de dispositivo obrigatório.';
        if (!$marca)    $errors[] = 'Marca obrigatória.';
        if (!$modelo)   $errors[] = 'Modelo obrigatório.';
        if (!$problema) $errors[] = 'Descrição do problema obrigatória.';

        if ($errors) {
            require BASE_PATH . '/views/reparacoes/index.php';
            return;
        }

        $db     = getDB();
        $userId = isLoggedIn() ? currentUserId() : null;

        // guest recebe cliente_id=0 (a schema tem NOT NULL)
        // se um dia quiser mudar isto ajusta a migração da BD
        $clienteId = $userId ?: 0;
        $db->prepare("INSERT INTO reparacoes (cliente_id, tipo_dispositivo, marca, modelo, problema_descrito) VALUES (?,?,?,?,?)")
           ->execute([$clienteId, $tipo, $marca, $modelo, $problema]);

        $newId = (int)$db->lastInsertId();
        auditLog('reparacao_nova', 'reparacoes', $newId);

        require_once BASE_PATH . '/includes/email.php';
        sendAlertaNovaReparacao($newId, $tipo, $marca, $modelo);

        // se estava logado vai para a área de conta para ver o estado
        // se era guest mostra mensagem de confirmação na mesma página
        if ($userId) {
            redirect(BASE_URL . '/conta/reparacoes');
        }
        $success = 'Pedido de reparação submetido! Entraremos em contacto em breve.';
        require BASE_PATH . '/views/reparacoes/index.php';
    }
}
