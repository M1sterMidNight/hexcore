<?php
// ============================================================
// ChatController.php — chat interno do painel entre departamentos
// canais: 'geral' (todos) + 'dept_1..4' (por departamento)
// SSE para recepção em tempo real, POST AJAX para envio
// ============================================================
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';

class ChatController {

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

    private static function todosDeptos(): array {
        return [DEPT_MARKETING, DEPT_VENDAS, DEPT_ARMAZEM, DEPT_TECNICO];
    }

    private static function todosCrossCanais(): array {
        $depts = self::todosDeptos();
        $cross = [];
        for ($i = 0; $i < count($depts); $i++) {
            for ($j = $i + 1; $j < count($depts); $j++) {
                $cross[] = 'cross_' . $depts[$i] . '_' . $depts[$j];
            }
        }
        return $cross;
    }

    // canais que o utilizador pode VER (receber mensagens)
    private function canaisVisiveis(): array {
        if (temPermissao('chat.todos_canais')) {
            return array_merge(
                ['geral', 'dept_1', 'dept_2', 'dept_3', 'dept_4'],
                self::todosCrossCanais()
            );
        }
        $dept   = (int)(currentUser()['departamento_id'] ?? 0);
        $canais = ['geral'];
        if ($dept === 0) return $canais;
        $canais[] = 'dept_' . $dept;
        foreach (self::todosDeptos() as $other) {
            if ($other === $dept) continue;
            $key = $dept < $other ? "cross_{$dept}_{$other}" : "cross_{$other}_{$dept}";
            $canais[] = $key;
        }
        return $canais;
    }

    private function unreadCounts(array $canais): array {
        $uid = currentUserId();
        $db  = $this->db();
        // uma query agrupada em vez de N queries separadas
        if (empty($canais)) return [];
        $in  = implode(',', array_fill(0, count($canais), '?'));
        $stmt = $db->prepare("
            SELECT m.canal, COUNT(*) AS cnt
            FROM chat_mensagens m
            LEFT JOIN chat_lidas l ON l.user_id = ? AND l.canal = m.canal
            WHERE m.canal IN ($in)
              AND m.id > COALESCE(l.ultima_lida_id, 0)
              AND m.user_id != ?
            GROUP BY m.canal
        ");
        $stmt->execute(array_merge([$uid], $canais, [$uid]));
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $result = [];
        foreach ($canais as $c) $result[$c] = (int)($rows[$c] ?? 0);
        return $result;
    }

    private function marcarLidaInterno(string $canal, int $lastId): void {
        $this->db()->prepare("
            INSERT INTO chat_lidas (user_id, canal, ultima_lida_id) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE ultima_lida_id = GREATEST(ultima_lida_id, VALUES(ultima_lida_id))
        ")->execute([currentUserId(), $canal, $lastId]);
    }

    // --------------------------------------------------------

    public function index(): void {
        requirePermissao('chat.usar');
        $db     = $this->db();
        $canais = $this->canaisVisiveis();
        $canal  = $_GET['canal'] ?? 'geral';
        if (!in_array($canal, $canais, true)) $canal = 'geral';

        // mensagens mais recentes (50) — renderizadas via JS
        $stmt = $db->prepare("
            SELECT m.id, m.conteudo, m.created_at, m.dept_origem, m.canal,
                   u.id AS uid, u.nome, u.imagem, r.nome AS role_nome, u.departamento_id
            FROM chat_mensagens m
            JOIN utilizadores u ON u.id = m.user_id JOIN roles r ON r.id = u.role_id
            WHERE m.canal = ?
            ORDER BY m.id DESC LIMIT 50
        ");
        $stmt->execute([$canal]);
        $mensagens = array_reverse($stmt->fetchAll());

        $unread = $this->unreadCounts($canais);

        if (!empty($mensagens)) {
            $lastId = (int)end($mensagens)['id'];
            $this->marcarLidaInterno($canal, $lastId);
            $unread[$canal] = 0;
        }

        $departamentos = $db->query("SELECT id, nome FROM departamentos ORDER BY id")->fetchAll();
        $deptMap       = array_column($departamentos, 'nome', 'id');

        $this->render('chat/index', compact('canal', 'canais', 'mensagens', 'unread', 'departamentos', 'deptMap'));
    }

    public function enviar(): void {
        requirePermissao('chat.usar');
        verifyCsrfToken($_POST['csrf_token'] ?? '');

        $canal   = trim($_POST['canal']   ?? '');
        $conteudo = trim($_POST['conteudo'] ?? '');

        if (!$conteudo || mb_strlen($conteudo) > 2000) {
            $this->json(['ok' => false, 'err' => 'Mensagem inválida.']);
            return;
        }
        if (!in_array($canal, $this->canaisVisiveis(), true)) {
            $this->json(['ok' => false, 'err' => 'Canal inválido.']);
            return;
        }

        $deptOrigem = (int)(currentUser()['departamento_id'] ?? 0) ?: null;
        $db = $this->db();
        $db->prepare("INSERT INTO chat_mensagens (user_id, canal, dept_origem, conteudo) VALUES (?,?,?,?)")
           ->execute([currentUserId(), $canal, $deptOrigem, $conteudo]);
        $id = (int)$db->lastInsertId();

        $stmt = $db->prepare("
            SELECT m.id, m.conteudo, m.created_at, m.dept_origem, m.canal,
                   u.id AS uid, u.nome, u.imagem, r.nome AS role_nome, u.departamento_id
            FROM chat_mensagens m JOIN utilizadores u ON u.id = m.user_id JOIN roles r ON r.id = u.role_id
            WHERE m.id = ?
        ");
        $stmt->execute([$id]);
        $this->json(['ok' => true, 'msg' => $stmt->fetch()]);
    }

    public function escrever(): void {
        requirePermissao('chat.usar');
        $canal = $_POST['canal'] ?? '';
        if (!$canal || !in_array($canal, $this->canaisVisiveis(), true)) {
            $this->json(['ok' => false]); return;
        }
        $user = currentUser();
        $nome = $user['nome'] ?? 'Alguém';
        $this->db()->prepare("
            INSERT INTO chat_typing (user_id, user_nome, canal) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE user_nome=VALUES(user_nome), updated_at=NOW()
        ")->execute([currentUserId(), $nome, $canal]);
        $this->json(['ok' => true]);
    }

    public function sse(): void {
        requirePermissao('chat.usar');
        $canal  = $_GET['canal'] ?? 'geral';
        $since  = (int)($_GET['since'] ?? 0);
        $uid    = currentUserId();
        $canais = $this->canaisVisiveis();
        if (!in_array($canal, $canais, true)) { http_response_code(403); exit; }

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
            $stmt = $db->prepare("
                SELECT m.id, m.conteudo, m.created_at, m.dept_origem, m.canal,
                       u.id AS uid, u.nome, u.imagem, r.nome AS role_nome, u.departamento_id
                FROM chat_mensagens m JOIN utilizadores u ON u.id = m.user_id JOIN roles r ON r.id = u.role_id
                WHERE m.canal = ? AND m.id > ?
                ORDER BY m.id ASC LIMIT 20
            ");
            $stmt->execute([$canal, $lastId]);
            foreach ($stmt->fetchAll() as $row) {
                $lastId = $row['id'];
                echo 'data: ' . json_encode($row, JSON_UNESCAPED_UNICODE) . "\n\n";
            }

            // typing indicator — emite quando muda
            $tStmt = $db->prepare("
                SELECT user_nome FROM chat_typing
                WHERE canal = ? AND user_id != ? AND updated_at > DATE_SUB(NOW(), INTERVAL 4 SECOND)
            ");
            $tStmt->execute([$canal, $uid]);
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
        $canal  = $_GET['canal'] ?? 'geral';
        $before = (int)($_GET['before'] ?? 2147483647);
        if (!in_array($canal, $this->canaisVisiveis(), true)) {
            $this->json(['ok' => false]);
            return;
        }
        $stmt = $this->db()->prepare("
            SELECT m.id, m.conteudo, m.created_at, m.dept_origem, m.canal,
                   u.id AS uid, u.nome, u.imagem, r.nome AS role_nome, u.departamento_id
            FROM chat_mensagens m JOIN utilizadores u ON u.id = m.user_id JOIN roles r ON r.id = u.role_id
            WHERE m.canal = ? AND m.id < ?
            ORDER BY m.id DESC LIMIT 30
        ");
        $stmt->execute([$canal, $before]);
        $this->json(['ok' => true, 'msgs' => array_reverse($stmt->fetchAll())]);
    }

    public function naoLidas(): void {
        requirePermissao('chat.usar');
        $this->json($this->unreadCounts($this->canaisVisiveis()));
    }

    public function marcarLida(): void {
        requirePermissao('chat.usar');
        $canal  = $_POST['canal']   ?? '';
        $lastId = (int)($_POST['last_id'] ?? 0);
        if ($canal && $lastId > 0) $this->marcarLidaInterno($canal, $lastId);
        $this->json(['ok' => true]);
    }
}
