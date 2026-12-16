<?php
// ============================================================
// ChatController.php — chat interno do painel entre departamentos
// canais: geral, um por departamento e os partilhados entre departamentos (models/ChatCanal.php)
// SSE para recepção em tempo real, POST AJAX para envio
// ============================================================
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/models/ChatCanal.php';

class ChatController {

    // dados de uma mensagem tal como o JavaScript do chat os espera
    private const SELECT_MENSAGEM = '
        SELECT m.id, m.conteudo, m.created_at,
               u.id AS uid, u.nome, u.imagem, r.nome AS role_nome, u.departamento_id
        FROM chat_mensagens m
        JOIN utilizadores u ON u.id = m.user_id
        JOIN roles r ON r.id = u.role_id';

    private function db() { return getDB(); }

    private function render(string $view, array $data = []): void {
        extract($data);
        require BASE_PATH . '/views/painel/layout/header.php';
        require BASE_PATH . "/views/painel/{$view}.php";
        require BASE_PATH . '/views/painel/layout/footer.php';
    }

    private function json(mixed $data): void {
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // id de um canal a partir do código que vem do browser — null se não existir ou não for visível
    private function idDoCanal(mixed $codigo): ?int {
        return is_string($codigo) ? (ChatCanal::visiveis()[$codigo]['id'] ?? null) : null;
    }

    private function marcarLidaInterno(int $canalId, int $lastId): void {
        $this->db()->prepare("
            INSERT INTO chat_lidas (user_id, canal_id, ultima_lida_id) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE ultima_lida_id = GREATEST(ultima_lida_id, VALUES(ultima_lida_id))
        ")->execute([currentUserId(), $canalId, $lastId]);
    }

    // --------------------------------------------------------

    public function index(): void {
        requirePermissao('chat.usar');
        $db     = $this->db();
        $canais = ChatCanal::visiveis();
        $codigo = $_GET['canal'] ?? 'geral';
        $canal  = (is_string($codigo) ? ($canais[$codigo] ?? null) : null) ?? $canais['geral'];

        // mensagens mais recentes (50) — renderizadas via JS
        $stmt = $db->prepare(self::SELECT_MENSAGEM . ' WHERE m.canal_id = ? ORDER BY m.id DESC LIMIT 50');
        $stmt->execute([$canal['id']]);
        $mensagens = array_reverse($stmt->fetchAll());

        $unread = ChatCanal::naoLidas($canais, currentUserId());

        if (!empty($mensagens)) {
            $lastId = (int)end($mensagens)['id'];
            $this->marcarLidaInterno($canal['id'], $lastId);
            $unread[$canal['codigo']] = 0;
        }

        $departamentos = $db->query("SELECT id, nome FROM departamentos ORDER BY id")->fetchAll();
        $deptMap       = array_column($departamentos, 'nome', 'id');

        $this->render('chat/index', compact('canal', 'canais', 'mensagens', 'unread', 'departamentos', 'deptMap'));
    }

    public function enviar(): void {
        requirePermissao('chat.usar');
        verifyCsrfToken($_POST['csrf_token'] ?? '');

        $canalId  = $this->idDoCanal($_POST['canal'] ?? '');
        $conteudo = trim($_POST['conteudo'] ?? '');

        if (!$conteudo || mb_strlen($conteudo) > 2000) {
            $this->json(['ok' => false, 'err' => 'Mensagem inválida.']);
            return;
        }
        if (!$canalId) {
            $this->json(['ok' => false, 'err' => 'Canal inválido.']);
            return;
        }

        $db = $this->db();
        $db->prepare("INSERT INTO chat_mensagens (user_id, canal_id, conteudo) VALUES (?,?,?)")
           ->execute([currentUserId(), $canalId, $conteudo]);
        $id = (int)$db->lastInsertId();

        $stmt = $db->prepare(self::SELECT_MENSAGEM . ' WHERE m.id = ?');
        $stmt->execute([$id]);
        $this->json(['ok' => true, 'msg' => $stmt->fetch()]);
    }

    public function escrever(): void {
        requirePermissao('chat.usar');
        $canalId = $this->idDoCanal($_POST['canal'] ?? '');
        if (!$canalId) {
            $this->json(['ok' => false]); return;
        }
        $this->db()->prepare("
            INSERT INTO chat_typing (user_id, canal_id) VALUES (?,?)
            ON DUPLICATE KEY UPDATE updated_at=NOW()
        ")->execute([currentUserId(), $canalId]);
        $this->json(['ok' => true]);
    }

    public function sse(): void {
        requirePermissao('chat.usar');
        $canalId = $this->idDoCanal($_GET['canal'] ?? 'geral');
        $since   = (int)($_GET['since'] ?? 0);
        $uid     = currentUserId();
        if (!$canalId) { http_response_code(403); exit; }

        // fecha a sessão para não bloquear outros pedidos do mesmo utilizador
        session_write_close();
        ignore_user_abort(true);
        set_time_limit(0);

        // limpa buffers para garantir que os dados chegam ao cliente imediatamente
        while (ob_get_level()) ob_end_clean();

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $db     = $this->db();
        $lastId = $since;
        $ticks  = 0;
        $prevTyping = [];

        while (true) {
            $stmt = $db->prepare(self::SELECT_MENSAGEM . ' WHERE m.canal_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT 20');
            $stmt->execute([$canalId, $lastId]);
            foreach ($stmt->fetchAll() as $row) {
                $lastId = $row['id'];
                echo 'data: ' . json_encode($row, JSON_UNESCAPED_UNICODE) . "\n\n";
            }

            // typing indicator — emite quando muda
            $tStmt = $db->prepare("
                SELECT u.nome FROM chat_typing t
                JOIN utilizadores u ON u.id = t.user_id
                WHERE t.canal_id = ? AND t.user_id != ? AND t.updated_at > DATE_SUB(NOW(), INTERVAL 4 SECOND)
            ");
            $tStmt->execute([$canalId, $uid]);
            $typing = $tStmt->fetchAll(PDO::FETCH_COLUMN);
            if ($typing !== $prevTyping) {
                echo 'event: typing' . "\n" . 'data: ' . json_encode($typing, JSON_UNESCAPED_UNICODE) . "\n\n";
                $prevTyping = $typing;
            }

            // heartbeat a cada 30s para manter a ligação viva através de proxies
            if (++$ticks % 15 === 0) echo ": heartbeat\n\n";

            flush();
            if (connection_aborted()) break;
            sleep(2);
        }
        exit;
    }

    public function historico(): void {
        requirePermissao('chat.usar');
        $canalId = $this->idDoCanal($_GET['canal'] ?? 'geral');
        $before  = (int)($_GET['before'] ?? 2147483647);
        if (!$canalId) {
            $this->json(['ok' => false]);
            return;
        }
        $stmt = $this->db()->prepare(self::SELECT_MENSAGEM . ' WHERE m.canal_id = ? AND m.id < ? ORDER BY m.id DESC LIMIT 30');
        $stmt->execute([$canalId, $before]);
        $this->json(['ok' => true, 'msgs' => array_reverse($stmt->fetchAll())]);
    }

    public function naoLidas(): void {
        requirePermissao('chat.usar');
        $this->json(ChatCanal::naoLidas(ChatCanal::visiveis(), currentUserId()));
    }

    public function marcarLida(): void {
        requirePermissao('chat.usar');
        $canalId = $this->idDoCanal($_POST['canal'] ?? '');
        $lastId  = (int)($_POST['last_id'] ?? 0);
        if ($canalId && $lastId > 0) $this->marcarLidaInterno($canalId, $lastId);
        $this->json(['ok' => true]);
    }
}
