<?php
// ============================================================
// ChatController.php — chat interno do painel entre departamentos
// canais: geral, um por departamento e os partilhados entre departamentos (models/ChatCanal.php)
// a página pergunta de 3 em 3 segundos se há mensagens novas (novas), POST AJAX para envio
// não usa SSE: cada separador aberto prendia um processo PHP para sempre e o alojamento dava 503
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

        // a mensagem já foi enviada — os outros deixam de ver "está a escrever…"
        $db->prepare("DELETE FROM chat_typing WHERE user_id = ? AND canal_id = ?")
           ->execute([currentUserId(), $canalId]);

        $stmt = $db->prepare(self::SELECT_MENSAGEM . ' WHERE m.id = ?');
        $stmt->execute([$id]);
        $this->json(['ok' => true, 'msg' => $stmt->fetch()]);
    }

    public function escrever(): void {
        requirePermissao('chat.usar');
        verifyCsrfToken($_POST['csrf_token'] ?? '');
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

    // mensagens do canal depois de "since" e quem está a escrever — responde logo e termina
    public function novas(): void {
        requirePermissao('chat.usar');
        $canalId = $this->idDoCanal($_GET['canal'] ?? 'geral');
        $since   = (int)($_GET['since'] ?? 0);
        $uid     = currentUserId(); // antes de fechar a sessão — depois disso currentUserId() abria-a outra vez
        if (!$canalId) {
            $this->json(['ok' => false]);
            return;
        }

        // fecha a sessão para não atrasar os outros pedidos do mesmo utilizador (enviar, marcar como lida)
        session_write_close();

        $db   = $this->db();
        $stmt = $db->prepare(self::SELECT_MENSAGEM . ' WHERE m.canal_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT 50');
        $stmt->execute([$canalId, $since]);
        $msgs = $stmt->fetchAll();

        // quem escreveu nos últimos 5 segundos (o browser avisa no máximo de 3 em 3 segundos)
        $tStmt = $db->prepare("
            SELECT u.nome FROM chat_typing t
            JOIN utilizadores u ON u.id = t.user_id
            WHERE t.canal_id = ? AND t.user_id != ? AND t.updated_at > DATE_SUB(NOW(), INTERVAL 5 SECOND)
        ");
        $tStmt->execute([$canalId, $uid]);

        $this->json(['ok' => true, 'msgs' => $msgs, 'typing' => $tStmt->fetchAll(PDO::FETCH_COLUMN)]);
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
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $canalId = $this->idDoCanal($_POST['canal'] ?? '');
        $lastId  = (int)($_POST['last_id'] ?? 0);
        if ($canalId && $lastId > 0) $this->marcarLidaInterno($canalId, $lastId);
        $this->json(['ok' => true]);
    }
}
