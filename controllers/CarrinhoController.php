<?php
// ============================================================
// CarrinhoController.php — gestão do carrinho de compras
// funciona para guests (via session_id) e utilizadores logados
// todas as acções de adicionar/atualizar/remover são AJAX (JSON)
// quantas unidades cabem de cada artigo vem de Produto::estadoAtual()
// ============================================================
require_once BASE_PATH . '/models/Produto.php';

class CarrinhoController {

    // preço do produto: o promocional só conta dentro das datas (data vazia = sem limite)
    private const PRECO_ATIVO = 'CASE WHEN p.preco_promo IS NOT NULL
                                       AND (p.promo_inicio IS NULL OR p.promo_inicio <= CURDATE())
                                       AND (p.promo_fim IS NULL OR p.promo_fim >= CURDATE())
                                      THEN p.preco_promo ELSE p.preco END';

    // gera ou reutiliza um ID de sessão para o carrinho de guest
    // guardado em $_SESSION para persistir durante a visita
    private function getSessionId(): string {
        if (empty($_SESSION['cart_session_id'])) {
            $_SESSION['cart_session_id'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['cart_session_id'];
    }

    // busca os itens do carrinho — query diferente conforme logado ou guest
    private function getCartItems(PDO $db): array {
        if (isLoggedIn()) {
            $stmt = $db->prepare(
                'SELECT c.*, p.titulo, p.slug AS produto_slug, p.imagem_principal, p.stock, p.ativo,
                        COALESCE(pv.preco, ' . self::PRECO_ATIVO . ') AS preco_final,
                        pv.nome AS var_nome, pv.valor AS var_valor
                 FROM carrinho c
                 JOIN v_produtos p ON p.id = c.produto_id
                 LEFT JOIN v_produto_variantes pv ON pv.id = c.variante_id
                 WHERE c.user_id = ? AND p.ativo = 1
                 ORDER BY c.created_at ASC'
            );
            $stmt->execute([currentUserId()]);
        } else {
            // guest: identifica pelo cart_session_id e sem user_id
            $stmt = $db->prepare(
                'SELECT c.*, p.titulo, p.slug AS produto_slug, p.imagem_principal, p.stock, p.ativo,
                        COALESCE(pv.preco, ' . self::PRECO_ATIVO . ') AS preco_final,
                        pv.nome AS var_nome, pv.valor AS var_valor
                 FROM carrinho c
                 JOIN v_produtos p ON p.id = c.produto_id
                 LEFT JOIN v_produto_variantes pv ON pv.id = c.variante_id
                 WHERE c.session_id = ? AND c.user_id IS NULL AND p.ativo = 1
                 ORDER BY c.created_at ASC'
            );
            $stmt->execute([$this->getSessionId()]);
        }
        return $stmt->fetchAll();
    }

    // página do carrinho — mostra os itens e o total
    public function index(): void {
        $db       = getDB();
        $items    = $this->getCartItems($db);
        $subtotal = array_sum(array_map(fn($i) => $i['preco_final'] * $i['qt'], $items));

        // máximo de cada linha: o que o artigo permite menos o que está nas outras linhas do mesmo artigo (variantes)
        $noCarrinho = [];
        foreach ($items as $i) $noCarrinho[$i['produto_id']] = ($noCarrinho[$i['produto_id']] ?? 0) + $i['qt'];
        $maxArtigo = [];
        foreach ($items as &$i) {
            $maxArtigo[$i['produto_id']] ??= Produto::estadoAtual((int)$i['produto_id'])['max'];
            $i['max_linha'] = max(0, $maxArtigo[$i['produto_id']] - ($noCarrinho[$i['produto_id']] - $i['qt']));
        }
        unset($i);
        $codigo   = $_SESSION['checkout_codigo'] ?? '';
        $desconto = 0.0;

        // recalcula desconto sempre que há código activo — garante que percentuais ficam correctos
        if ($codigo && $subtotal > 0) {
            $db2  = getDB();
            $stmt = $db2->prepare('SELECT * FROM v_codigos_desconto WHERE codigo=? AND ativo=1 AND (validade IS NULL OR validade>=CURDATE()) AND (usos_max IS NULL OR usos_atuais<usos_max) LIMIT 1');
            $stmt->execute([$codigo]);
            $cod = $stmt->fetch();
            if ($cod) {
                $desconto = $cod['tipo'] === 'percentagem'
                    ? round($subtotal * $cod['desconto'] / 100, 2)
                    : min((float)$cod['desconto'], $subtotal);
                $_SESSION['checkout_desconto'] = $desconto;
            } else {
                // código expirou entretanto — limpar
                unset($_SESSION['checkout_desconto'], $_SESSION['checkout_codigo']);
                $codigo = '';
            }
        }

        $total = max(0, $subtotal - $desconto);
        $pageTitle = 'Carrinho';
        require BASE_PATH . '/views/carrinho/index.php';
    }

    // remove o código de desconto da sessão
    public function removerDesconto(): void {
        header('Content-Type: application/json');
        verifyCsrfToken(csrfDoPedido(json_decode(file_get_contents('php://input'), true) ?? []));
        unset($_SESSION['checkout_desconto'], $_SESSION['checkout_codigo']);
        echo json_encode(['success' => true]);
    }

    // AJAX — adicionar produto ao carrinho
    // aceita JSON no body ou form POST
    public function adicionar(): void {
        header('Content-Type: application/json');

        $data    = json_decode(file_get_contents('php://input'), true) ?? [];
        $csrf    = $data['csrf_token'] ?? (getallheaders()['X-CSRF-Token'] ?? '');
        $prodId  = (int)($data['produto_id'] ?? 0);
        $varId   = !empty($data['variante_id']) ? (int)$data['variante_id'] : null;
        $qt      = max(1, min(99, (int)($data['qt'] ?? 1))); // entre 1 e 99

        if (!verifyCsrfToken($csrf)) {
            echo json_encode(['success' => false, 'error' => 'Token inválido.']); return;
        }

        $db   = getDB();
        $prod = $db->prepare('SELECT id FROM produtos WHERE id = ? AND ativo = 1 LIMIT 1');
        $prod->execute([$prodId]);
        $produto = $prod->fetch();

        if (!$produto) {
            echo json_encode(['success' => false, 'error' => 'Produto não encontrado.']); return;
        }
        $max = Produto::estadoAtual($prodId)['max'];
        if ($max <= 0) {
            echo json_encode(['success' => false, 'error' => 'Produto esgotado.']); return;
        }

        // a variante tem de ser deste produto e continuar à venda
        if ($varId) {
            $var = $db->prepare('SELECT 1 FROM produto_variantes WHERE id = ? AND produto_id = ? AND ativo = 1');
            $var->execute([$varId, $prodId]);
            if (!$var->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Esta opção já não está disponível.']); return;
            }
        }

        $userId    = isLoggedIn() ? currentUserId() : null;
        $sessionId = $userId ? null : $this->getSessionId();

        // verifico se já existe para somar a quantidade em vez de duplicar linha
        // <=> é o operador "null-safe equals" do MySQL — trata NULL = NULL como true
        if ($userId) {
            $exist = $db->prepare(
                'SELECT id, qt FROM carrinho WHERE user_id = ? AND produto_id = ? AND variante_id <=> ? LIMIT 1'
            );
            $exist->execute([$userId, $prodId, $varId]);
        } else {
            $exist = $db->prepare(
                'SELECT id, qt FROM carrinho WHERE session_id = ? AND produto_id = ? AND variante_id <=> ? AND user_id IS NULL LIMIT 1'
            );
            $exist->execute([$sessionId, $prodId, $varId]);
        }
        $row = $exist->fetch();

        // o limite é por artigo: as variantes do mesmo produto contam juntas
        $noCarrinho = $this->quantidadeNoCarrinho($db, $prodId);
        if ($noCarrinho >= $max) {
            echo json_encode(['success' => false, 'error' => "Já tens o máximo ($max) deste artigo no carrinho.", 'csrf' => generateCsrfToken()]); return;
        }
        $qt = min($qt, $max - $noCarrinho);

        if ($row) {
            // já existe → somo à linha que lá está
            $newQt = $row['qt'] + $qt;
            $db->prepare('UPDATE carrinho SET qt = ? WHERE id = ?')->execute([$newQt, $row['id']]);
        } else {
            $db->prepare(
                'INSERT INTO carrinho (user_id, session_id, produto_id, variante_id, qt) VALUES (?, ?, ?, ?, ?)'
            )->execute([$userId, $sessionId, $prodId, $varId, $qt]);
        }

        echo json_encode(['success' => true, 'count' => $this->cartCount($db), 'csrf' => generateCsrfToken()]);
    }

    // AJAX — atualizar quantidade de um item
    public function atualizar(): void {
        header('Content-Type: application/json');

        $data   = json_decode(file_get_contents('php://input'), true) ?? [];
        $csrf   = $data['csrf_token'] ?? (getallheaders()['X-CSRF-Token'] ?? '');
        $itemId = (int)($data['item_id'] ?? 0);
        $qtPed  = max(1, (int)($data['qt'] ?? 1));

        if (!verifyCsrfToken($csrf)) {
            echo json_encode(['success' => false]); return;
        }

        $db   = getDB();
        $cond = isLoggedIn()
            ? ['user_id = ?', [currentUserId()]]
            : ['session_id = ? AND user_id IS NULL', [$this->getSessionId()]];

        // busca o preço e o artigo da linha, só se pertencer a este carrinho
        $infoStmt = $db->prepare(
            'SELECT COALESCE(pv.preco, ' . self::PRECO_ATIVO . ') AS preco_final, c.produto_id, c.qt
             FROM carrinho c JOIN produtos p ON p.id = c.produto_id
             LEFT JOIN produto_variantes pv ON pv.id = c.variante_id WHERE c.id = ? AND c.' . $cond[0] . ' LIMIT 1'
        );
        $infoStmt->execute(array_merge([$itemId], $cond[1]));
        $info = $infoStmt->fetch();

        if (!$info) {
            echo json_encode(['success' => false]); return;
        }

        $max    = Produto::estadoAtual((int)$info['produto_id'])['max'];
        $outras = $this->quantidadeNoCarrinho($db, (int)$info['produto_id']) - (int)$info['qt'];
        $limite = max(0, $max - $outras);
        $qt     = max(1, min($limite, $qtPed));

        $db->prepare("UPDATE carrinho SET qt = ? WHERE id = ? AND {$cond[0]}")
           ->execute(array_merge([$qt, $itemId], $cond[1]));

        $subtotal = $this->cartSubtotal($db);
        $desc     = $this->calcDesconto($db, $subtotal);
        echo json_encode([
            'success'          => true,
            'qt'               => $qt,
            'max'              => $limite,
            'at_max'           => $qt >= $limite,
            'count'            => $this->cartCount($db),
            'item_total'       => round((float)$info['preco_final'] * $qt, 2),
            'subtotal'         => $subtotal,
            'desconto'         => $desc['desconto'],
            'desconto_removido'=> $desc['removido'],
            'csrf'             => generateCsrfToken(),
        ]);
    }

    // AJAX — remover item do carrinho
    public function remover(): void {
        header('Content-Type: application/json');

        $data   = json_decode(file_get_contents('php://input'), true) ?? [];
        $csrf   = $data['csrf_token'] ?? (getallheaders()['X-CSRF-Token'] ?? '');
        $itemId = (int)($data['item_id'] ?? 0);

        if (!verifyCsrfToken($csrf)) {
            echo json_encode(['success' => false]); return;
        }

        $db   = getDB();
        $cond = isLoggedIn()
            ? ['user_id = ?', [currentUserId()]]
            : ['session_id = ? AND user_id IS NULL', [$this->getSessionId()]];

        $db->prepare("DELETE FROM carrinho WHERE id = ? AND {$cond[0]}")
           ->execute(array_merge([$itemId], $cond[1]));

        $subtotal = $this->cartSubtotal($db);
        $desc     = $this->calcDesconto($db, $subtotal);
        echo json_encode([
            'success'          => true,
            'count'            => $this->cartCount($db),
            'subtotal'         => $subtotal,
            'desconto'         => $desc['desconto'],
            'desconto_removido'=> $desc['removido'],
            'csrf'             => generateCsrfToken(),
        ]);
    }

    // recalcula o desconto activo com base no subtotal actual
    // devolve ['desconto' => float, 'removido' => bool]
    private function calcDesconto(PDO $db, float $subtotal): array {
        $codigo = $_SESSION['checkout_codigo'] ?? '';
        if (!$codigo || $subtotal <= 0) {
            if ($codigo) { unset($_SESSION['checkout_desconto'], $_SESSION['checkout_codigo']); }
            return ['desconto' => 0.0, 'removido' => (bool)$codigo];
        }
        $stmt = $db->prepare('SELECT * FROM v_codigos_desconto WHERE codigo=? AND ativo=1 AND (validade IS NULL OR validade>=CURDATE()) AND (usos_max IS NULL OR usos_atuais<usos_max) LIMIT 1');
        $stmt->execute([$codigo]);
        $cod = $stmt->fetch();
        if (!$cod) {
            unset($_SESSION['checkout_desconto'], $_SESSION['checkout_codigo']);
            return ['desconto' => 0.0, 'removido' => true];
        }
        $desconto = $cod['tipo'] === 'percentagem'
            ? round($subtotal * $cod['desconto'] / 100, 2)
            : min((float)$cod['desconto'], $subtotal);
        $_SESSION['checkout_desconto'] = $desconto;
        return ['desconto' => $desconto, 'removido' => false];
    }

    // AJAX — devolve apenas o número de itens (para o badge do header)
    public function count(): void {
        header('Content-Type: application/json');
        $db = getDB();
        echo json_encode(['count' => $this->cartCount($db)]);
    }

    // unidades de um artigo que já estão neste carrinho
    private function quantidadeNoCarrinho(PDO $db, int $prodId): int {
        if (isLoggedIn()) {
            $s = $db->prepare('SELECT COALESCE(SUM(qt),0) FROM carrinho WHERE produto_id = ? AND user_id = ?');
            $s->execute([$prodId, currentUserId()]);
        } else {
            $s = $db->prepare('SELECT COALESCE(SUM(qt),0) FROM carrinho WHERE produto_id = ? AND session_id = ? AND user_id IS NULL');
            $s->execute([$prodId, $this->getSessionId()]);
        }
        return (int)$s->fetchColumn();
    }

    // conta o total de itens (soma das quantidades, não nº de linhas)
    private function cartCount(PDO $db): int {
        if (isLoggedIn()) {
            $s = $db->prepare('SELECT COALESCE(SUM(qt),0) FROM carrinho WHERE user_id = ?');
            $s->execute([currentUserId()]);
        } else {
            $s = $db->prepare('SELECT COALESCE(SUM(qt),0) FROM carrinho WHERE session_id = ? AND user_id IS NULL');
            $s->execute([$this->getSessionId()]);
        }
        return (int)$s->fetchColumn();
    }

    // soma do valor total do carrinho (preço × quantidade) — para devolver ao JS após cada acção
    private function cartSubtotal(PDO $db): float {
        if (isLoggedIn()) {
            $s = $db->prepare(
                'SELECT COALESCE(SUM(COALESCE(pv.preco, ' . self::PRECO_ATIVO . ') * c.qt), 0)
                 FROM carrinho c JOIN produtos p ON p.id = c.produto_id
                 LEFT JOIN produto_variantes pv ON pv.id = c.variante_id
                 WHERE c.user_id = ? AND p.ativo = 1'
            );
            $s->execute([currentUserId()]);
        } else {
            $s = $db->prepare(
                'SELECT COALESCE(SUM(COALESCE(pv.preco, ' . self::PRECO_ATIVO . ') * c.qt), 0)
                 FROM carrinho c JOIN produtos p ON p.id = c.produto_id
                 LEFT JOIN produto_variantes pv ON pv.id = c.variante_id
                 WHERE c.session_id = ? AND c.user_id IS NULL AND p.ativo = 1'
            );
            $s->execute([$this->getSessionId()]);
        }
        return (float)$s->fetchColumn();
    }
}
