<?php
// ============================================================
// models/Reembolso.php — regras e estados dos reembolsos
//
// pendente → processando → concluido
//          ↘ rejeitado    ↘ falhou (pode voltar a ser aprovado ou ser rejeitado)
//          ↘ cancelado (pelo próprio cliente)
//
// erros de regra de negócio são lançados como DomainException, com uma mensagem
// que os controllers podem mostrar directamente ao utilizador
// as contas são feitas em cêntimos (int) para não haver erros de arredondamento
// ============================================================
require_once BASE_PATH . '/models/Produto.php';

class Reembolso {

    // estado => [texto, classe do badge]
    const ESTADOS = [
        'pendente'    => ['Pendente',         'hx-badge-warning'],
        'processando' => ['Em processamento', 'hx-badge-info'],
        'concluido'   => ['Concluído',        'hx-badge-success'],
        'falhou'      => ['Falhou',           'hx-badge-danger'],
        'rejeitado'   => ['Rejeitado',        'hx-badge-danger'],
        'cancelado'   => ['Cancelado',        'hx-badge-muted'],
    ];

    const MOTIVOS = [
        'arrependimento' => 'Mudei de ideias',
        'defeito'        => 'Produto com defeito',
        'produto_errado' => 'Recebi o produto errado',
        'nao_recebido'   => 'Não recebi a encomenda',
        'cancelamento'   => 'Quero cancelar antes do envio',
        'outro'          => 'Outro motivo',
    ];

    // estados que ainda precisam de uma decisão ou de resposta do PayPal
    const ABERTOS = ['pendente', 'processando', 'falhou'];

    // estados da encomenda em que faz sentido devolver dinheiro
    const ESTADOS_ENCOMENDA = ['pago', 'processando', 'enviado', 'entregue', 'cancelado'];

    // ---------- consultas ----------

    // um reembolso com os dados da encomenda, do cliente, do pagamento e de quem decidiu
    public static function encontrar(int $id): ?array {
        $st = getDB()->prepare(
            'SELECT r.*, e.user_id AS cliente_id, e.total AS encomenda_total, e.status AS encomenda_status,
                    u.nome AS cliente_nome, u.email AS cliente_email,
                    p.paypal_tx_id, p.valor AS pagamento_valor,
                    ped.nome AS pedido_por_nome, dec_.nome AS decidido_por_nome
             FROM reembolsos r
             JOIN encomendas e         ON e.id = r.encomenda_id
             JOIN utilizadores u       ON u.id = e.user_id
             JOIN pagamentos p         ON p.id = r.pagamento_id
             LEFT JOIN utilizadores ped  ON ped.id = r.pedido_por
             LEFT JOIN utilizadores dec_ ON dec_.id = r.decidido_por
             WHERE r.id = ? LIMIT 1'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function daEncomenda(int $encId): array {
        $st = getDB()->prepare('SELECT * FROM reembolsos WHERE encomenda_id = ? ORDER BY id DESC');
        $st->execute([$encId]);
        return $st->fetchAll();
    }

    public static function itens(int $id): array {
        $st = getDB()->prepare(
            'SELECT ri.quantidade, ei.produto_id, ei.preco_unit, COALESCE(ei.titulo_snapshot, p.titulo) AS titulo
             FROM reembolsos_itens ri
             JOIN encomendas_itens ei ON ei.id = ri.encomenda_item_id
             LEFT JOIN produtos p     ON p.id = ei.produto_id
             WHERE ri.reembolso_id = ? ORDER BY ei.id'
        );
        $st->execute([$id]);
        return $st->fetchAll();
    }

    // todos os pedidos de um cliente, do mais recente para o mais antigo, cada um com os seus produtos em 'itens'
    public static function doCliente(int $clienteId): array {
        $db = getDB();
        $st = $db->prepare(
            'SELECT r.* FROM reembolsos r
             JOIN encomendas e ON e.id = r.encomenda_id
             WHERE e.user_id = ? ORDER BY r.id DESC'
        );
        $st->execute([$clienteId]);
        $pedidos = [];
        foreach ($st->fetchAll() as $r) $pedidos[(int)$r['id']] = $r + ['itens' => []];

        // os produtos de todos os pedidos de uma vez, em vez de uma consulta por pedido
        $st = $db->prepare(
            'SELECT ri.reembolso_id, ri.quantidade, COALESCE(ei.titulo_snapshot, p.titulo) AS titulo
             FROM reembolsos_itens ri
             JOIN reembolsos r        ON r.id = ri.reembolso_id
             JOIN encomendas e        ON e.id = r.encomenda_id
             JOIN encomendas_itens ei ON ei.id = ri.encomenda_item_id
             LEFT JOIN produtos p     ON p.id = ei.produto_id
             WHERE e.user_id = ? ORDER BY ei.id'
        );
        $st->execute([$clienteId]);
        foreach ($st->fetchAll() as $it) $pedidos[(int)$it['reembolso_id']]['itens'][] = $it;

        return array_values($pedidos);
    }

    // encomendas do cliente em que ainda pode pedir um reembolso, da mais recente para a mais antiga
    // usa as mesmas regras do formulário da página da encomenda; 'artigos' = unidades que ainda pode devolver
    public static function encomendasPorDevolver(int $clienteId): array {
        // primeiro um filtro barato na BD, para só calcular a situação das que têm hipótese
        $marcas = implode(',', array_fill(0, count(self::ESTADOS_ENCOMENDA), '?'));
        $st = getDB()->prepare(
            "SELECT e.id FROM encomendas e
             WHERE e.user_id = ? AND e.status IN ($marcas)
               AND EXISTS (SELECT 1 FROM pagamentos p WHERE p.encomenda_id = e.id AND p.status IN ('pago','reembolsado'))
             ORDER BY e.id DESC"
        );
        $st->execute([$clienteId, ...self::ESTADOS_ENCOMENDA]);

        $lista = [];
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $encId) {
            $sit     = self::situacao((int)$encId);
            $artigos = array_sum(array_column($sit['itens'], 'quantidade_disponivel'));
            if (!$sit['elegivel'] || $artigos === 0) continue;
            $lista[] = $sit['encomenda'] + ['artigos' => $artigos];
        }
        return $lista;
    }

    // tudo o que é preciso para decidir se uma encomenda pode ser reembolsada e em quanto
    // pago / reembolsado / disponivel vêm em cêntimos
    public static function situacao(int $encId): array {
        $db = getDB();

        $st = $db->prepare('SELECT * FROM encomendas WHERE id = ? LIMIT 1');
        $st->execute([$encId]);
        $encomenda = $st->fetch() ?: null;

        $st = $db->prepare(
            "SELECT * FROM pagamentos WHERE encomenda_id = ? AND status IN ('pago','reembolsado') ORDER BY id LIMIT 1"
        );
        $st->execute([$encId]);
        $pagamento = $st->fetch() ?: null;

        $st = $db->prepare(
            "SELECT COALESCE(SUM(valor_aprovado), 0) FROM reembolsos WHERE encomenda_id = ? AND status = 'concluido'"
        );
        $st->execute([$encId]);
        $reembolsado = self::centimos($st->fetchColumn());

        $st = $db->prepare(
            "SELECT * FROM reembolsos WHERE encomenda_id = ? AND status IN ('pendente','processando','falhou') ORDER BY id DESC LIMIT 1"
        );
        $st->execute([$encId]);
        $aberto = $st->fetch() ?: null;

        $st = $db->prepare(
            "SELECT ei.id, ei.produto_id, ei.quantidade, ei.preco_unit,
                    COALESCE(ei.titulo_snapshot, p.titulo) AS titulo,
                    COALESCE((SELECT SUM(ri.quantidade)
                                FROM reembolsos_itens ri
                                JOIN reembolsos r ON r.id = ri.reembolso_id
                               WHERE ri.encomenda_item_id = ei.id AND r.status = 'concluido'), 0) AS quantidade_reembolsada
             FROM encomendas_itens ei
             LEFT JOIN produtos p ON p.id = ei.produto_id
             WHERE ei.encomenda_id = ? ORDER BY ei.id"
        );
        $st->execute([$encId]);
        $itens = [];
        foreach ($st->fetchAll() as $it) {
            $it['quantidade_disponivel'] = max(0, (int)$it['quantidade'] - (int)$it['quantidade_reembolsada']);
            $itens[(int)$it['id']] = $it;
        }

        $pago       = $pagamento ? self::centimos($pagamento['valor']) : 0;
        $disponivel = max(0, $pago - $reembolsado);

        $bloqueio = null;
        if (!$encomenda) {
            $bloqueio = 'Encomenda não encontrada.';
        } elseif (!$pagamento) {
            $bloqueio = 'Esta encomenda não tem nenhum pagamento registado.';
        } elseif ($disponivel <= 0) {
            $bloqueio = 'O valor desta encomenda já foi todo devolvido.';
        } elseif (!in_array($encomenda['status'], self::ESTADOS_ENCOMENDA, true)) {
            $bloqueio = 'O estado atual da encomenda não permite reembolsos.';
        } elseif ($aberto) {
            $bloqueio = 'Já existe um pedido de reembolso em aberto para esta encomenda.';
        }

        return [
            'encomenda'   => $encomenda,
            'pagamento'   => $pagamento,
            'pago'        => $pago,
            'reembolsado' => $reembolsado,
            'disponivel'  => $disponivel,
            'aberto'      => $aberto,
            'itens'       => $itens,
            'elegivel'    => $bloqueio === null,
            'bloqueio'    => $bloqueio,
        ];
    }

    // ---------- transições ----------

    // regista um pedido e devolve o id
    // $quantidades — [id do item da encomenda => quantidade]; $valor — em cêntimos, null = calcular pelos itens
    public static function criar(int $encId, string $origem, ?int $userId, string $motivo, string $descricao, array $quantidades, ?int $valor = null): int {
        if (!isset(self::MOTIVOS[$motivo])) throw new DomainException('Escolhe o motivo do reembolso.');
        if (mb_strlen($descricao) > 1000)   throw new DomainException('A descrição não pode ter mais de 1000 caracteres.');

        $id = self::transacao(function (PDO $db) use ($encId, $origem, $userId, $motivo, $descricao, $quantidades, $valor): int {
            // bloquear a encomenda primeiro impede dois pedidos em simultâneo (ex: duplo clique)
            $db->prepare('SELECT id FROM encomendas WHERE id = ? FOR UPDATE')->execute([$encId]);
            $sit = self::situacao($encId);
            if (!$sit['elegivel']) throw new DomainException($sit['bloqueio']);

            $qtds = [];
            foreach ($quantidades as $itemId => $qtd) {
                $qtd = (int)$qtd;
                if ($qtd === 0) continue;
                $item = $sit['itens'][(int)$itemId] ?? null;
                if (!$item || $qtd < 0 || $qtd > $item['quantidade_disponivel']) {
                    throw new DomainException('A quantidade escolhida não é válida.');
                }
                $qtds[(int)$itemId] = $qtd;
            }

            if ($valor === null) {
                if (!$qtds) throw new DomainException('Escolhe pelo menos um produto.');
                $valor = self::calcularValor($sit, $qtds);
            }
            self::validarValor($valor, $sit['disponivel']);

            $db->prepare(
                'INSERT INTO reembolsos (encomenda_id, pagamento_id, origem, pedido_por, motivo, descricao, valor_pedido)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$encId, $sit['pagamento']['id'], $origem, $userId, $motivo, $descricao ?: null, self::decimal($valor)]);
            $id = (int)$db->lastInsertId();

            $ins = $db->prepare('INSERT INTO reembolsos_itens (reembolso_id, encomenda_item_id, quantidade) VALUES (?, ?, ?)');
            foreach ($qtds as $itemId => $qtd) $ins->execute([$id, $itemId, $qtd]);
            return $id;
        });

        auditLog('reembolso_pedido', 'reembolsos', $id);
        return $id;
    }

    // aprova e envia logo para o PayPal; também serve para repetir um que falhou
    // devolve o estado em que o reembolso ficou
    public static function aprovar(int $id, int $valor, bool $reporStock, string $notas, int $userId): string {
        self::comBloqueio($id, function (PDO $db, array $r) use ($id, $valor, $reporStock, $notas, $userId): void {
            if (!in_array($r['status'], ['pendente', 'falhou'], true)) {
                throw new DomainException('Este reembolso já foi tratado.');
            }
            self::validarValor($valor, self::situacao((int)$r['encomenda_id'])['disponivel']);

            // chave nova em cada aprovação: a anterior só é abandonada quando o PayPal recusou de vez
            $db->prepare(
                "UPDATE reembolsos
                 SET status = 'processando', valor_aprovado = ?, repor_stock = ?, notas_decisao = ?,
                     decidido_por = ?, decidido_em = NOW(), paypal_request_id = ?, paypal_refund_id = NULL, erro = NULL
                 WHERE id = ?"
            )->execute([self::decimal($valor), (int)$reporStock, $notas ?: null, $userId, 'hx-reemb-' . $id . '-' . bin2hex(random_bytes(6)), $id]);
        });
        auditLog('reembolso_aprovado', 'reembolsos', $id, null, ['valor' => self::decimal($valor), 'repor_stock' => $reporStock]);
        return self::executar($id);
    }

    public static function rejeitar(int $id, string $notas, int $userId): void {
        if ($notas === '') throw new DomainException('Explica ao cliente porque é que o pedido foi rejeitado.');
        self::comBloqueio($id, function (PDO $db, array $r) use ($id, $notas, $userId): void {
            if (!in_array($r['status'], ['pendente', 'falhou'], true)) {
                throw new DomainException('Este reembolso já não pode ser rejeitado.');
            }
            $db->prepare(
                "UPDATE reembolsos SET status = 'rejeitado', notas_decisao = ?, decidido_por = ?, decidido_em = NOW() WHERE id = ?"
            )->execute([$notas, $userId, $id]);
        });
        auditLog('reembolso_rejeitado', 'reembolsos', $id);
        self::avisarCliente($id);
    }

    // o cliente desiste do seu próprio pedido
    public static function cancelar(int $id, int $clienteId): void {
        $st = getDB()->prepare(
            "UPDATE reembolsos r JOIN encomendas e ON e.id = r.encomenda_id
             SET r.status = 'cancelado'
             WHERE r.id = ? AND e.user_id = ? AND r.origem = 'cliente' AND r.status = 'pendente'"
        );
        $st->execute([$id, $clienteId]);
        if (!$st->rowCount()) throw new DomainException('Este pedido já não pode ser cancelado.');
        auditLog('reembolso_cancelado', 'reembolsos', $id);
    }

    // fala com o PayPal sobre um reembolso em processamento e actualiza o estado
    // repetir é seguro: enquanto estiver 'processando' vai sempre a mesma chave de idempotência
    public static function executar(int $id): string {
        $r = self::encontrar($id);
        if (!$r) throw new DomainException('Reembolso não encontrado.');
        if ($r['status'] !== 'processando') return $r['status'];

        require_once BASE_PATH . '/includes/paypal_orders.php';

        if (PAYPAL_REEMBOLSO_SIMULADO) {
            $http  = 201;
            $dados = ['id' => 'SIMULADO-' . $id . '-' . bin2hex(random_bytes(4)), 'status' => 'COMPLETED'];
        } else {
            $token = paypalGetAccessToken();
            if ($token === '') {
                return self::guardarErro($id, $r['paypal_request_id'], 'Não foi possível autenticar no PayPal. Verifica as credenciais e tenta novamente.');
            }
            [$http, $dados] = $r['paypal_refund_id']
                ? paypalGetRefund($r['paypal_refund_id'], $token)
                : paypalRefundCapture((string)$r['paypal_tx_id'], (string)$r['valor_aprovado'], $r['paypal_request_id'], $token, 'HEXCORE - encomenda HX-' . $r['encomenda_id']);
        }

        $estado   = $dados['status'] ?? '';
        $refundId = $dados['id'] ?? $r['paypal_refund_id'];

        if (in_array($http, [200, 201], true)) {
            if ($estado === 'COMPLETED' && $refundId) {
                self::concluir($id, $refundId);
                return 'concluido';
            }
            if (in_array($estado, ['FAILED', 'CANCELLED'], true)) {
                return self::falhar($id, $r['paypal_request_id'], 'O PayPal não concluiu o reembolso (' . $estado . ').');
            }
            // PENDING — o PayPal aceitou mas ainda não terminou; guardo o id para consultar depois
            if ($refundId) {
                getDB()->prepare("UPDATE reembolsos SET paypal_refund_id = ? WHERE id = ? AND status = 'processando'")
                       ->execute([$refundId, $id]);
            }
            return self::guardarErro($id, $r['paypal_request_id'], 'O PayPal ainda está a processar o reembolso.');
        }

        $detalhe = $dados['details'][0]['description'] ?? $dados['message'] ?? 'sem resposta';
        // só estes códigos são uma recusa definitiva; nos outros (timeout, 5xx...) o dinheiro pode já ter saído
        if (!$r['paypal_refund_id'] && in_array($http, [400, 403, 404, 422], true)) {
            return self::falhar($id, $r['paypal_request_id'], "O PayPal recusou o reembolso: $detalhe");
        }
        return self::guardarErro($id, $r['paypal_request_id'], "Sem confirmação do PayPal (HTTP $http): $detalhe");
    }

    // ---------- internos ----------

    // o dinheiro já foi devolvido — actualiza reembolso, stock, pagamento e encomenda de uma vez
    private static function concluir(int $id, string $refundId): void {
        $fechou = self::comBloqueio($id, function (PDO $db, array $r) use ($id, $refundId): bool {
            if ($r['status'] !== 'processando') return false; // outro pedido concluiu-o entretanto

            $db->prepare(
                "UPDATE reembolsos SET status = 'concluido', paypal_refund_id = ?, erro = NULL, concluido_em = NOW() WHERE id = ?"
            )->execute([$refundId, $id]);

            if ($r['repor_stock']) {
                foreach (self::itens($id) as $it) {
                    // as unidades devolvidas servem primeiro quem já pagou e estava à espera
                    Produto::darEntrada((int)$it['produto_id'], (int)$it['quantidade']);
                    // o alerta de stock baixo deixa de fazer sentido se o produto voltou acima do mínimo
                    $db->prepare(
                        'DELETE FROM stock_alertas
                         WHERE produto_id = ? AND (SELECT stock > stock_minimo FROM produtos WHERE id = ?)'
                    )->execute([$it['produto_id'], $it['produto_id']]);
                }
            }

            $sit          = self::situacao((int)$r['encomenda_id']);
            $tudoPago     = $sit['disponivel'] === 0;
            $semItens     = $sit['itens'] && !array_filter($sit['itens'], fn($i) => $i['quantidade_disponivel'] > 0);
            if ($tudoPago) {
                $db->prepare("UPDATE pagamentos SET status = 'reembolsado' WHERE id = ?")->execute([$r['pagamento_id']]);
            }
            if ($tudoPago || $semItens) {
                $db->prepare("UPDATE encomendas SET status = 'reembolsado' WHERE id = ?")->execute([$r['encomenda_id']]);
            }
            return true;
        });

        if ($fechou) {
            auditLog('reembolso_concluido', 'reembolsos', $id, null, ['paypal_refund_id' => $refundId]);
            self::avisarCliente($id);
        }
    }

    // a chave no WHERE garante que uma resposta atrasada não estraga uma tentativa mais recente
    private static function falhar(int $id, string $requestId, string $erro): string {
        getDB()->prepare("UPDATE reembolsos SET status = 'falhou', erro = ? WHERE id = ? AND status = 'processando' AND paypal_request_id = ?")
               ->execute([mb_substr($erro, 0, 500), $id, $requestId]);
        auditLog('reembolso_falhou', 'reembolsos', $id, null, ['erro' => $erro]);
        return 'falhou';
    }

    private static function guardarErro(int $id, string $requestId, string $erro): string {
        getDB()->prepare("UPDATE reembolsos SET erro = ? WHERE id = ? AND status = 'processando' AND paypal_request_id = ?")
               ->execute([mb_substr($erro, 0, 500), $id, $requestId]);
        return 'processando';
    }

    // valor dos itens, em cêntimos, com o desconto da encomenda repartido proporcionalmente
    private static function calcularValor(array $sit, array $qtds): int {
        $bruto = $subtotal = 0;
        $tudo  = true;
        foreach ($sit['itens'] as $itemId => $it) {
            $preco     = self::centimos($it['preco_unit']);
            $subtotal += $preco * (int)$it['quantidade'];
            $bruto    += $preco * ($qtds[$itemId] ?? 0);
            if (($qtds[$itemId] ?? 0) < $it['quantidade_disponivel']) $tudo = false;
        }
        // encomenda inteira e nada devolvido antes → exactamente o que o cliente pagou, portes incluídos
        if ($tudo && $sit['reembolsado'] === 0) return $sit['disponivel'];

        $desconto = min($subtotal, self::centimos($sit['encomenda']['desconto']));
        $valor    = $subtotal > 0 ? (int)round($bruto * ($subtotal - $desconto) / $subtotal) : 0;
        // os portes só são devolvidos quando já não sobra nenhum produto
        if ($tudo) $valor += self::centimos($sit['encomenda']['portes']);
        return min($valor, $sit['disponivel']);
    }

    private static function validarValor(int $valor, int $disponivel): void {
        if ($valor <= 0) throw new DomainException('O valor do reembolso tem de ser maior que zero.');
        if ($valor > $disponivel) {
            throw new DomainException('O valor não pode passar de ' . self::euros($disponivel) . ', que é o que falta devolver.');
        }
    }

    private static function avisarCliente(int $id): void {
        $r = self::encontrar($id);
        if (!$r) return;
        require_once BASE_PATH . '/includes/email.php';
        sendReembolsoUpdate($r['cliente_email'], $r['cliente_nome'], (int)$r['encomenda_id'], $r['status'],
            self::euros(self::centimos($r['valor_aprovado'] ?? $r['valor_pedido'])), $r['notas_decisao'] ?? '');
    }

    // bloqueia sempre pela mesma ordem (encomenda, depois reembolso) para não haver deadlocks
    private static function comBloqueio(int $id, callable $fn): mixed {
        $st = getDB()->prepare('SELECT encomenda_id FROM reembolsos WHERE id = ?');
        $st->execute([$id]);
        $encId = $st->fetchColumn();
        if (!$encId) throw new DomainException('Reembolso não encontrado.');

        return self::transacao(function (PDO $db) use ($id, $encId, $fn): mixed {
            $db->prepare('SELECT id FROM encomendas WHERE id = ? FOR UPDATE')->execute([$encId]);
            $st = $db->prepare('SELECT * FROM reembolsos WHERE id = ? FOR UPDATE');
            $st->execute([$id]);
            return $fn($db, $st->fetch());
        });
    }

    private static function transacao(callable $fn): mixed {
        $db = getDB();
        $db->beginTransaction();
        try {
            $res = $fn($db);
            $db->commit();
            return $res;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    // ---------- dinheiro ----------

    public static function centimos(mixed $valor): int {
        return (int)round((float)$valor * 100);
    }

    // lê um valor escrito num formulário ("12,50" ou "12.50") — null se estiver vazio
    public static function lerValor(string $texto): ?int {
        $texto = str_replace(',', '.', trim($texto));
        if ($texto === '') return null;
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $texto)) throw new DomainException('O valor indicado não é válido.');
        return self::centimos($texto);
    }

    public static function decimal(int $centimos): string {
        return number_format($centimos / 100, 2, '.', '');
    }

    public static function euros(int $centimos): string {
        return number_format($centimos / 100, 2, ',', '.') . '€';
    }
}
