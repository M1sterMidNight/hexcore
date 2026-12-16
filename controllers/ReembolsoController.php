<?php
// ============================================================
// ReembolsoController.php — reembolsos no painel
// reembolsos.gerir   → ver e registar pedidos
// reembolsos.aprovar → aprovar, rejeitar e voltar a contactar o PayPal
// as regras (valores, estados, stock) estão em models/Reembolso.php
// ============================================================

require_once BASE_PATH . '/models/Reembolso.php';

class ReembolsoController {

    private function render(string $view, array $data = []): void {
        extract($data);
        require BASE_PATH . '/views/painel/layout/header.php';
        require BASE_PATH . "/views/painel/{$view}.php";
        require BASE_PATH . '/views/painel/layout/footer.php';
    }

    public function index(): void {
        requirePermissao('reembolsos.gerir', 'reembolsos.aprovar');
        $db     = getDB();
        $status = $_GET['status'] ?? '';
        if (!isset(Reembolso::ESTADOS[$status])) $status = '';
        $where  = $status ? 'WHERE r.status = ?' : '';
        $params = $status ? [$status] : [];

        $st = $db->prepare("SELECT COUNT(*) FROM reembolsos r $where");
        $st->execute($params);
        $total        = (int)$st->fetchColumn();
        $porPagina    = 20;
        $totalPaginas = max(1, (int)ceil($total / $porPagina));
        $p            = min($totalPaginas, max(1, (int)($_GET['p'] ?? 1)));
        $offset       = ($p - 1) * $porPagina;

        // os que precisam de atenção aparecem primeiro
        $st = $db->prepare(
            "SELECT r.*, u.nome AS cliente_nome
             FROM reembolsos r
             JOIN encomendas e   ON e.id = r.encomenda_id
             JOIN utilizadores u ON u.id = e.user_id
             $where
             ORDER BY r.status IN ('pendente','processando','falhou') DESC, r.id DESC
             LIMIT $porPagina OFFSET $offset"
        );
        $st->execute($params);
        $reembolsos = $st->fetchAll();

        $this->render('reembolsos/index', compact('reembolsos', 'status', 'total', 'totalPaginas', 'p'));
    }

    public function detalhe(string $id): void {
        requirePermissao('reembolsos.gerir', 'reembolsos.aprovar');
        $reembolso = Reembolso::encontrar((int)$id);
        if (!$reembolso) {
            http_response_code(404);
            require BASE_PATH . '/views/errors/404.php';
            exit;
        }
        $itens    = Reembolso::itens((int)$id);
        $situacao = Reembolso::situacao((int)$reembolso['encomenda_id']);
        $this->render('reembolsos/detalhe', compact('reembolso', 'itens', 'situacao'));
    }

    // POST — a equipa regista um pedido a partir do detalhe da encomenda
    public function criar(string $encId): void {
        requirePermissao('reembolsos.gerir');
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        try {
            $id = Reembolso::criar(
                (int)$encId, 'painel', currentUserId(),
                (string)($_POST['motivo'] ?? ''), trim($_POST['descricao'] ?? ''),
                (array)($_POST['itens'] ?? []), Reembolso::lerValor($_POST['valor'] ?? '')
            );
        } catch (DomainException $e) {
            setFlash('error', $e->getMessage());
            redirect('/painel/encomenda/' . (int)$encId);
        }
        setFlash('success', 'Pedido de reembolso registado. Falta a aprovação.');
        redirect('/painel/reembolso/' . $id);
    }

    public function aprovar(string $id): void {
        requirePermissao('reembolsos.aprovar');
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->executarEVoltar((int)$id, fn() => Reembolso::aprovar(
            (int)$id,
            Reembolso::lerValor($_POST['valor'] ?? '') ?? 0,
            isset($_POST['repor_stock']),
            mb_substr(trim($_POST['notas'] ?? ''), 0, 1000),
            currentUserId()
        ));
    }

    // POST — volta a perguntar ao PayPal por um reembolso que ficou em processamento
    public function verificar(string $id): void {
        requirePermissao('reembolsos.aprovar');
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->executarEVoltar((int)$id, fn() => Reembolso::executar((int)$id));
    }

    public function rejeitar(string $id): void {
        requirePermissao('reembolsos.aprovar');
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        try {
            Reembolso::rejeitar((int)$id, mb_substr(trim($_POST['notas'] ?? ''), 0, 1000), currentUserId());
            setFlash('success', 'Pedido rejeitado. O cliente foi avisado por email.');
        } catch (DomainException $e) {
            setFlash('error', $e->getMessage());
        }
        redirect('/painel/reembolso/' . (int)$id);
    }

    private function executarEVoltar(int $id, callable $acao): void {
        try {
            match ($acao()) {
                'concluido'   => setFlash('success', 'Reembolso concluído. O cliente foi avisado por email.'),
                'processando' => setFlash('warning', 'O PayPal ainda não confirmou o reembolso. Volta a verificar daqui a pouco.'),
                'falhou'      => setFlash('error', 'O PayPal recusou o reembolso. Vê o motivo abaixo.'),
                default       => setFlash('warning', 'Este reembolso já tinha sido tratado.'),
            };
        } catch (DomainException $e) {
            setFlash('error', $e->getMessage());
        }
        redirect('/painel/reembolso/' . $id);
    }
}
