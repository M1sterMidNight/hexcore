<?php
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/includes/validation.php';

// ============================================================
// PainelController.php — painel de administração interno
// TUDO do /painel/* passa por aqui
// sistema de roles: trabalhador < gerente < gerente_geral < admin
// checkAccess() controla quem pode ver o quê
// ============================================================

class PainelController {

    private function db() { return getDB(); }

    // helpers

    // verifica se tem acesso ao painel com role mínimo necessário
    // hierarquia: trabalhador < gerente < gerente_geral < admin — um admin passa em qualquer checkAccess
    private function checkAccess(string $minRole = ROLE_TRABALHADOR): void {
        requirePainel();
        $hierarchy = [ROLE_TRABALHADOR => 1, ROLE_GERENTE => 2, ROLE_GERENTE_GERAL => 3, ROLE_ADMIN => 4];
        $userLevel = $hierarchy[currentRole()] ?? 0;
        $minLevel  = $hierarchy[$minRole]      ?? 1;
        if ($userLevel < $minLevel) {
            http_response_code(403);
            require BASE_PATH . '/views/errors/403.php';
            exit;
        }
    }

    // helper para renderizar views do painel com layout completo (header + footer)
    // o extract($data) injeta as variáveis directamente no scope da view
    private function render(string $view, array $data = []): void {
        extract($data);
        require BASE_PATH . '/views/painel/layout/header.php';
        require BASE_PATH . "/views/painel/{$view}.php";
        require BASE_PATH . '/views/painel/layout/footer.php';
    }

    // helper para respostas JSON (AJAX do painel)
    private function json(mixed $data): void {
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    // dashboard

    public function dashboard(): void {
        $this->checkAccess();
        $db   = $this->db();
        $role = currentRole();
        $dept = (int)(currentUser()['departamento_id'] ?? 0);

        // admin e gerente_geral vêem dashboard completo com todos os KPIs
        $fullDash = in_array($role, [ROLE_ADMIN, ROLE_GERENTE_GERAL], true);

        $stats             = [];
        $vendasSemana      = [];
        $recenteEncomendas = [];
        $deptData          = [];

        if ($fullDash) {
            $stats['vendas_hoje']        = $db->query("SELECT COALESCE(SUM(total),0) FROM encomendas WHERE DATE(created_at)=CURDATE() AND status='pago'")->fetchColumn();
            $stats['encomendas_hoje']    = $db->query("SELECT COUNT(*) FROM encomendas WHERE DATE(created_at)=CURDATE()")->fetchColumn();
            $stats['clientes_total']     = $db->query("SELECT COUNT(*) FROM utilizadores WHERE role='cliente'")->fetchColumn();
            $stats['reparacoes_abertas'] = $db->query("SELECT COUNT(*) FROM reparacoes WHERE status NOT IN('pendente_verificacao','entregue','cancelado')")->fetchColumn();
            $stats['tickets_abertos']    = $db->query("SELECT COUNT(*) FROM tickets WHERE status='aberto'")->fetchColumn();
            try { $stats['stock_baixo'] = $db->query("SELECT COUNT(*) FROM produtos WHERE stock <= stock_minimo AND ativo=1")->fetchColumn(); }
            catch (Throwable) { $stats['stock_baixo'] = 0; }
            $vendasSemana = $db->query("
                SELECT DATE(created_at) AS dia, COALESCE(SUM(total),0) AS total
                FROM encomendas WHERE created_at >= DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND status='pago'
                GROUP BY DATE(created_at) ORDER BY dia
            ")->fetchAll();
            $recenteEncomendas = $db->query("
                SELECT e.id, e.total, e.status, e.created_at, u.nome
                FROM encomendas e JOIN utilizadores u ON e.user_id=u.id
                ORDER BY e.created_at DESC LIMIT 10
            ")->fetchAll();
        } else {
            switch ($dept) {
                case DEPT_VENDAS:
                    $stats['vendas_hoje']          = $db->query("SELECT COALESCE(SUM(total),0) FROM encomendas WHERE DATE(created_at)=CURDATE() AND status='pago'")->fetchColumn();
                    $stats['encomendas_hoje']       = $db->query("SELECT COUNT(*) FROM encomendas WHERE DATE(created_at)=CURDATE()")->fetchColumn();
                    $stats['encomendas_pendentes']  = $db->query("SELECT COUNT(*) FROM encomendas WHERE status='pendente'")->fetchColumn();
                    $vendasSemana = $db->query("
                        SELECT DATE(created_at) AS dia, COALESCE(SUM(total),0) AS total
                        FROM encomendas WHERE created_at >= DATE_SUB(CURDATE(),INTERVAL 6 DAY) AND status='pago'
                        GROUP BY DATE(created_at) ORDER BY dia
                    ")->fetchAll();
                    $recenteEncomendas = $db->query("
                        SELECT e.id, e.total, e.status, e.created_at, u.nome
                        FROM encomendas e JOIN utilizadores u ON e.user_id=u.id
                        ORDER BY e.created_at DESC LIMIT 8
                    ")->fetchAll();
                    break;

                case DEPT_ARMAZEM:
                    try { $stats['stock_baixo'] = $db->query("SELECT COUNT(*) FROM produtos WHERE stock <= stock_minimo AND ativo=1")->fetchColumn(); }
                    catch (Throwable) { $stats['stock_baixo'] = 0; }
                    $stats['restock_pendentes'] = $db->query("SELECT COUNT(*) FROM restock_pedidos WHERE status='pendente'")->fetchColumn();
                    $stats['total_skus']        = $db->query("SELECT COUNT(*) FROM produtos WHERE ativo=1")->fetchColumn();
                    try {
                        $deptData['baixo_stock'] = $db->query("SELECT titulo, stock, stock_minimo FROM produtos WHERE stock<=stock_minimo AND ativo=1 ORDER BY stock ASC LIMIT 8")->fetchAll();
                        $deptData['restock']     = $db->query("
                            SELECT r.id, p.titulo, r.qt_pedida, r.criado_em
                            FROM restock_pedidos r JOIN produtos p ON p.id=r.produto_id
                            WHERE r.status='pendente' ORDER BY r.criado_em DESC LIMIT 8
                        ")->fetchAll();
                    } catch (Throwable) { $deptData['baixo_stock'] = []; $deptData['restock'] = []; }
                    break;

                case DEPT_TECNICO:
                    $stats['reparacoes_abertas'] = $db->query("SELECT COUNT(*) FROM reparacoes WHERE status NOT IN('pendente_verificacao','entregue','cancelado')")->fetchColumn();
                    $stats['tickets_abertos']    = $db->query("SELECT COUNT(*) FROM tickets WHERE status='aberto'")->fetchColumn();
                    $stats['entregues_hoje']     = $db->query("SELECT COUNT(*) FROM reparacoes WHERE status='entregue' AND DATE(data_conclusao)=CURDATE()")->fetchColumn();
                    $deptData['reparacoes'] = $db->query("
                        SELECT r.id, r.marca, r.modelo, r.status, r.data_entrada, COALESCE(u.nome,'(guest)') AS nome
                        FROM reparacoes r LEFT JOIN utilizadores u ON u.id=r.cliente_id
                        WHERE r.status NOT IN('pendente_verificacao','entregue','cancelado') ORDER BY r.data_entrada DESC LIMIT 8
                    ")->fetchAll();
                    $deptData['tickets'] = $db->query("
                        SELECT t.id, t.assunto, t.status, t.created_at, u.nome
                        FROM tickets t JOIN utilizadores u ON u.id=t.user_id
                        WHERE t.status='aberto' ORDER BY t.created_at DESC LIMIT 8
                    ")->fetchAll();
                    break;

                case DEPT_MARKETING:
                    $stats['posts_total']         = $db->query("SELECT COUNT(*) FROM blog_posts WHERE status='publicado'")->fetchColumn();
                    $stats['avaliacoes_pendentes'] = $db->query("SELECT COUNT(*) FROM avaliacoes WHERE aprovado=0")->fetchColumn();
                    $stats['avaliacoes_total']     = $db->query("SELECT COUNT(*) FROM avaliacoes")->fetchColumn();
                    $deptData['posts'] = $db->query("
                        SELECT p.id, p.titulo, p.status, p.created_at
                        FROM blog_posts p ORDER BY p.created_at DESC LIMIT 6
                    ")->fetchAll();
                    $deptData['avaliacoes'] = $db->query("
                        SELECT a.id, a.titulo, a.rating, a.created_at, u.nome, pr.titulo AS produto
                        FROM avaliacoes a
                        JOIN utilizadores u  ON u.id=a.user_id
                        JOIN produtos pr     ON pr.id=a.produto_id
                        WHERE a.aprovado=0 ORDER BY a.created_at DESC LIMIT 6
                    ")->fetchAll();
                    break;

                default:
                    // trabalhador sem departamento atribuído — KPIs básicos
                    $stats['reparacoes_abertas'] = $db->query("SELECT COUNT(*) FROM reparacoes WHERE status NOT IN('pendente_verificacao','entregue','cancelado')")->fetchColumn();
                    $stats['tickets_abertos']    = $db->query("SELECT COUNT(*) FROM tickets WHERE status='aberto'")->fetchColumn();
                    try { $stats['stock_baixo'] = $db->query("SELECT COUNT(*) FROM produtos WHERE stock <= stock_minimo AND ativo=1")->fetchColumn(); }
                    catch (Throwable) { $stats['stock_baixo'] = 0; }
                    break;
            }
        }

        $this->render('dashboard', compact('stats', 'vendasSemana', 'recenteEncomendas', 'fullDash', 'dept', 'deptData'));
    }

    // encomendas

    public function encomendas(): void {
        $this->checkAccess();
        $db     = $this->db();
        $status = $_GET['status'] ?? '';
        $q      = trim($_GET['q'] ?? '');
        $p      = max(1, (int)($_GET['p'] ?? 1));
        $limit  = 20;

        // filtros dinâmicos — por status e por pesquisa de nome/email/id
        $where  = '1=1';
        $params = [];
        if ($status) { $where .= ' AND e.status=?'; $params[] = $status; }
        if ($q) {
            $where .= ' AND (u.nome LIKE ? OR u.email LIKE ? OR e.id=?)';
            $params = array_merge($params, ["%$q%", "%$q%", is_numeric($q) ? (int)$q : 0]);
        }

        $total = $db->prepare("SELECT COUNT(*) FROM encomendas e JOIN utilizadores u ON e.user_id=u.id WHERE $where");
        $total->execute($params);
        $total        = (int)$total->fetchColumn();
        $totalPaginas = (int)ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $st = $db->prepare("
            SELECT e.*, u.nome, u.email
            FROM encomendas e JOIN utilizadores u ON e.user_id=u.id
            WHERE $where ORDER BY e.created_at DESC LIMIT $limit OFFSET $offset
        ");
        $st->execute($params);
        $encomendas = $st->fetchAll();

        $this->render('encomendas/index', compact('encomendas', 'total', 'totalPaginas', 'p', 'status', 'q'));
    }

    public function encomenda(int $id): void {
        $this->checkAccess();
        $db  = $this->db();
        $enc = $db->prepare("SELECT e.*, u.nome, u.email, u.contacto FROM encomendas e JOIN utilizadores u ON e.user_id=u.id WHERE e.id=?");
        $enc->execute([$id]);
        $encomenda = $enc->fetch();
        if (!$encomenda) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }

        $itens = $db->prepare("SELECT ei.id, ei.produto_id, ei.quantidade, ei.preco_unit, COALESCE(ei.titulo_snapshot, p.titulo) AS titulo, COALESCE(ei.imagem_snapshot, p.imagem_principal) AS imagem_principal FROM encomendas_itens ei LEFT JOIN produtos p ON ei.produto_id=p.id WHERE ei.encomenda_id=?");
        $itens->execute([$id]);
        $itens = $itens->fetchAll();

        $this->render('encomendas/detalhe', compact('encomenda', 'itens'));
    }

    public function reenviarFatura(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();
        require_once BASE_PATH . '/includes/email.php';
        require_once BASE_PATH . '/includes/fatura.php';
        $faturaRow = $db->prepare("SELECT * FROM faturas WHERE encomenda_id=? LIMIT 1");
        $faturaRow->execute([$id]);
        $fatura = $faturaRow->fetch();
        $owner  = $db->prepare("SELECT u.email, u.nome FROM encomendas e JOIN utilizadores u ON u.id=e.user_id WHERE e.id=? LIMIT 1");
        $owner->execute([$id]);
        $row = $owner->fetch();
        if ($fatura && $row) {
            enviarFaturaEmail($fatura, $row['email'], $row['nome']);
            auditLog('fatura_reenviada', 'encomendas', $id);
            setFlash('success', 'Fatura reenviada para ' . $row['email'] . '.');
        } else {
            setFlash('danger', 'Fatura não encontrada para esta encomenda.');
        }
        redirect(BASE_URL . '/painel/encomenda/' . $id);
    }

    // mudar o status de uma encomenda (pendente → pago → processando → enviado → entregue)
    public function atualizarEncomenda(int $id): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $status     = $_POST['status'] ?? '';
        $statusVals = ['pendente', 'pago', 'processando', 'enviado', 'entregue', 'cancelado', 'reembolsado'];
        if (!in_array($status, $statusVals)) { redirect(BASE_URL . "/painel/encomenda/$id"); return; }
        $db = $this->db();
        $db->prepare("UPDATE encomendas SET status=? WHERE id=?")->execute([$status, $id]);
        auditLog('encomenda_status', 'encomendas', $id);

        // notifica o cliente sobre a mudança de estado
        $enc = $db->prepare(
            'SELECT e.total, u.email, u.nome FROM encomendas e JOIN utilizadores u ON u.id=e.user_id WHERE e.id=? LIMIT 1'
        );
        $enc->execute([$id]);
        if ($row = $enc->fetch()) {
            require_once BASE_PATH . '/includes/email.php';
            sendEncomendaStatusUpdate($row['email'], $row['nome'], $id, $status);
        }

        redirect(BASE_URL . "/painel/encomenda/$id");
    }

    // stock / produtos

    // gestão de stock — listagem com filtro de "stock baixo"
    public function stock(): void {
        $this->checkAccess();
        $db     = $this->db();
        $q      = trim($_GET['q'] ?? '');
        $filtro = $_GET['filtro'] ?? '';
        $p      = max(1, (int)($_GET['p'] ?? 1));
        $limit  = 25;

        $where  = 'p.ativo=1';
        $params = [];
        if ($q)              { $where .= ' AND (p.titulo LIKE ? OR p.sku LIKE ?)'; $params = array_merge($params, ["%$q%", "%$q%"]); }
        if ($filtro === 'baixo') { $where .= ' AND p.stock <= p.stock_minimo'; }

        $total = $db->prepare("SELECT COUNT(*) FROM produtos p WHERE $where");
        $total->execute($params);
        $total        = (int)$total->fetchColumn();
        $totalPaginas = (int)ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $st = $db->prepare("SELECT p.id,p.titulo,p.sku,p.stock,p.stock_minimo,p.preco,p.imagem_principal,c.titulo AS cat FROM produtos p LEFT JOIN categorias c ON p.categoria_id=c.id WHERE $where ORDER BY p.stock ASC LIMIT $limit OFFSET $offset");
        $st->execute($params);
        $produtos = $st->fetchAll();

        $this->render('stock/index', compact('produtos', 'total', 'totalPaginas', 'p', 'q', 'filtro'));
    }

    // AJAX — actualizar stock e/ou stock_minimo de um produto
    public function atualizarStock(): void {
        $this->checkAccess();
        if (!hasDept(DEPT_ARMAZEM) && !hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            http_response_code(403); exit('Sem permissao.');
        }
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id      = (int)($_POST['produto_id'] ?? 0);
        $qt      = (int)($_POST['quantidade'] ?? 0);
        $tipo    = $_POST['tipo'] ?? 'set';
        $minimo  = isset($_POST['stock_minimo']) ? max(0, (int)$_POST['stock_minimo']) : null;
        $db      = $this->db();

        if ($tipo === 'add') {
            $db->prepare("UPDATE produtos SET stock=stock+? WHERE id=?")->execute([$qt, $id]);
        } else {
            $db->prepare("UPDATE produtos SET stock=? WHERE id=?")->execute([$qt, $id]);
        }
        if ($minimo !== null) {
            $db->prepare("UPDATE produtos SET stock_minimo=? WHERE id=?")->execute([$minimo, $id]);
        }

        $row = $db->prepare("SELECT stock, stock_minimo FROM produtos WHERE id=?");
        $row->execute([$id]);
        $row = $row->fetch();
        auditLog('stock_update', 'produtos', $id);
        $this->json(['ok' => true, 'stock' => (int)$row['stock'], 'minimo' => (int)$row['stock_minimo']]);
    }

    // produtos (CRUD)

    // listagem de produtos do painel com pesquisa e filtro por categoria
    public function produtos(): void {
        $this->checkAccess();
        $db    = $this->db();
        $q     = trim($_GET['q'] ?? '');
        $cat   = (int)($_GET['cat'] ?? 0);
        $p     = max(1, (int)($_GET['p'] ?? 1));
        $limit = 20;

        $where  = '1=1';
        $params = [];
        if ($q)   { $where .= ' AND (p.titulo LIKE ? OR p.sku LIKE ?)'; $params = array_merge($params, ["%$q%", "%$q%"]); }
        if ($cat) { $where .= ' AND p.categoria_id=?'; $params[] = $cat; }

        $total = $db->prepare("SELECT COUNT(*) FROM produtos p WHERE $where");
        $total->execute($params);
        $total        = (int)$total->fetchColumn();
        $totalPaginas = ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $st = $db->prepare("SELECT p.*,c.titulo AS cat FROM produtos p LEFT JOIN categorias c ON p.categoria_id=c.id WHERE $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset");
        $st->execute($params);
        $produtos   = $st->fetchAll();
        $categorias = $db->query("SELECT id,titulo AS nome FROM categorias ORDER BY titulo")->fetchAll();

        $this->render('produtos/index', compact('produtos', 'total', 'totalPaginas', 'p', 'q', 'cat', 'categorias'));
    }

    // formulário de criação de produto — qualquer utilizador do painel
    public function criarProdutoForm(): void {
        $this->checkAccess();
        $db = $this->db();
        $categorias    = $db->query("SELECT id,titulo AS nome FROM categorias ORDER BY titulo")->fetchAll();
        $marcas        = $db->query("SELECT id,nome FROM marcas WHERE ativo=1 ORDER BY ordem,nome")->fetchAll();
        $subcategorias = $db->query("SELECT id,titulo,categoria_id FROM subcategorias WHERE ativo=1 ORDER BY titulo")->fetchAll();
        $this->render('produtos/form', ['produto' => null, 'categorias' => $categorias, 'marcas' => $marcas, 'subcategorias' => $subcategorias, 'variantes' => [], 'especificacoes' => [], 'errors' => []]);
    }

    // formulário de edição — qualquer utilizador do painel
    public function editarProdutoForm(int $id): void {
        $this->checkAccess();
        $db = $this->db();
        $st = $db->prepare("SELECT * FROM produtos WHERE id=?"); $st->execute([$id]);
        $produto = $st->fetch();
        if (!$produto) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }

        $variantes = $db->prepare("SELECT * FROM produto_variantes WHERE produto_id=? ORDER BY nome,valor");
        $variantes->execute([$id]);
        $variantes  = $variantes->fetchAll();

        $especStmt = $db->prepare("SELECT * FROM produto_especificacoes WHERE produto_id=? ORDER BY grupo,ordem,id");
        $especStmt->execute([$id]);
        $especificacoes = $especStmt->fetchAll();

        $categorias    = $db->query("SELECT id,titulo AS nome FROM categorias ORDER BY titulo")->fetchAll();
        $marcas        = $db->query("SELECT id,nome FROM marcas WHERE ativo=1 ORDER BY ordem,nome")->fetchAll();
        $subcategorias = $db->query("SELECT id,titulo,categoria_id FROM subcategorias WHERE ativo=1 ORDER BY titulo")->fetchAll();

        $this->render('produtos/form', compact('produto', 'variantes', 'especificacoes', 'categorias', 'marcas', 'subcategorias') + ['errors' => []]);
    }

    // guarda produto — qualquer utilizador do painel
    public function guardarProduto(?int $id = null): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $errors = [];

        $titulo          = trim($_POST['titulo']           ?? '');
        $descricao       = trim($_POST['descricao']        ?? '');
        $conformidades   = trim($_POST['conformidades']    ?? '');
        $keywords        = trim($_POST['keywords']         ?? '');
        $preco           = str_replace(',', '.', $_POST['preco'] ?? '0');
        $preco_promo     = ($_POST['preco_promo'] ?? '') !== '' ? str_replace(',', '.', $_POST['preco_promo']) : null;
        $stock           = (int)($_POST['stock']           ?? 0);
        $stock_min       = (int)($_POST['stock_minimo']    ?? 5);
        $sku             = trim($_POST['sku']              ?? '');
        $categoria_id    = (int)($_POST['categoria_id']   ?? 0) ?: null;
        $subcategoria_id = (int)($_POST['subcategoria_id'] ?? 0) ?: null;
        $marca_id        = (int)($_POST['marca_id']        ?? 0) ?: null;
        // produto novo fica sempre inativo — só gerente+ pode ativar
        $ativo = $id ? (isset($_POST['ativo']) ? 1 : 0) : 0;
        $destaque        = isset($_POST['destaque']) ? 1 : 0;
        $promo_inicio    = $_POST['promo_inicio'] ?: null;
        $promo_fim       = $_POST['promo_fim']    ?: null;
        $dispValidos     = ['em_stock','3_5_dias','por_encomenda','esgotado','em_transito'];
        $disponibilidade = in_array($_POST['disponibilidade'] ?? '', $dispValidos) ? $_POST['disponibilidade'] : 'em_stock';
        $especificacoes_mini = trim($_POST['especificacoes_mini'] ?? '');
        $energia_classe  = trim($_POST['energia_classe'] ?? '') ?: null;
        $energia_kwh     = ($_POST['energia_kwh'] ?? '') !== '' ? (float)$_POST['energia_kwh'] : null;

        if (!$titulo)                          $errors[] = 'Título obrigatório.';
        if (!is_numeric($preco) || $preco < 0) $errors[] = 'Preço inválido.';

        $errors = array_merge($errors, validateMaxLength($_POST, [
            'titulo'              => 200,
            'sku'                 => 50,
            'descricao'           => 5000,
            'conformidades'       => 2000,
            'keywords'            => 500,
            'especificacoes_mini' => 300,
        ]));

        // auto-gera SKU se vazio: CAT3-TITLE6-RAND4 (maiúsculas)
        if (!$sku) {
            $catAbbr = '';
            if ($categoria_id) {
                $cr = $db->prepare("SELECT slug FROM categorias WHERE id=? LIMIT 1");
                $cr->execute([$categoria_id]);
                $catSlug = $cr->fetchColumn() ?: '';
                $catAbbr = strtoupper(substr(preg_replace('/[^a-z]/i', '', $catSlug), 0, 3)) . '-';
            }
            $titleClean = strtoupper(preg_replace('/[^A-Z0-9]/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', $titulo)));
            $sku = $catAbbr . substr($titleClean, 0, 6) . '-' . strtoupper(bin2hex(random_bytes(2)));
        }

        // slug: usa o do POST se preenchido, senão gera a partir do título
        $slugInput = trim($_POST['slug'] ?? '');
        $slugBase  = $slugInput
            ? strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $slugInput)), '-'))
            : strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $titulo)), '-'));
        $slug = $slugBase;
        $i    = 2;
        while (true) {
            $st = $db->prepare('SELECT id FROM produtos WHERE slug = ? AND id != ?');
            $st->execute([$slug, $id ?? 0]);
            if (!$st->fetch()) break;
            $slug = $slugBase . '-' . $i++;
        }

        // upload das imagens — principal + até 4 adicionais
        require_once BASE_PATH . '/includes/upload.php';
        $uploadErr = null;
        $imagem    = handleUpload('imagem',  'produtos', $uploadErr); if ($uploadErr) $errors[] = $uploadErr;
        $uploadErr = null;
        $imagem2   = handleUpload('imagem2', 'produtos', $uploadErr); if ($uploadErr) $errors[] = $uploadErr;
        $uploadErr = null;
        $imagem3   = handleUpload('imagem3', 'produtos', $uploadErr); if ($uploadErr) $errors[] = $uploadErr;
        $uploadErr = null;
        $imagem4   = handleUpload('imagem4', 'produtos', $uploadErr); if ($uploadErr) $errors[] = $uploadErr;
        $uploadErr = null;
        $imagem5   = handleUpload('imagem5', 'produtos', $uploadErr); if ($uploadErr) $errors[] = $uploadErr;

        if ($errors) {
            $categorias    = $db->query("SELECT id,titulo AS nome FROM categorias ORDER BY titulo")->fetchAll();
            $marcas        = $db->query("SELECT id,nome FROM marcas WHERE ativo=1 ORDER BY ordem,nome")->fetchAll();
            $subcategorias = $db->query("SELECT id,titulo,categoria_id FROM subcategorias WHERE ativo=1 ORDER BY titulo")->fetchAll();
            $variantes     = [];
            $especificacoes = [];
            if ($id) {
                $stv = $db->prepare("SELECT * FROM produto_variantes WHERE produto_id=? ORDER BY nome,valor");
                $stv->execute([$id]); $variantes = $stv->fetchAll();
                $ste = $db->prepare("SELECT * FROM produto_especificacoes WHERE produto_id=? ORDER BY grupo,ordem,id");
                $ste->execute([$id]); $especificacoes = $ste->fetchAll();
            }
            $produto = $id ? ['id' => $id] + $_POST : null;
            $this->render('produtos/form', compact('produto', 'categorias', 'marcas', 'subcategorias', 'variantes', 'especificacoes', 'errors'));
            return;
        }

        if ($id) {
            // carrega imagens actuais para poder apagar ficheiros se necessário
            $curRow = $db->prepare("SELECT imagem_principal,imagem2,imagem3,imagem4,imagem5 FROM produtos WHERE id=? LIMIT 1");
            $curRow->execute([$id]);
            $curRow = $curRow->fetch() ?: [];

            $imgDefs = [
                ['col' => 'imagem_principal', 'del' => 'del_imagem',  'new' => $imagem],
                ['col' => 'imagem2',          'del' => 'del_imagem2', 'new' => $imagem2],
                ['col' => 'imagem3',          'del' => 'del_imagem3', 'new' => $imagem3],
                ['col' => 'imagem4',          'del' => 'del_imagem4', 'new' => $imagem4],
                ['col' => 'imagem5',          'del' => 'del_imagem5', 'new' => $imagem5],
            ];

            $sql    = "UPDATE produtos SET titulo=?,slug=?,descricao=?,conformidades=?,keywords=?,preco=?,preco_promo=?,stock=?,stock_minimo=?,sku=?,categoria_id=?,subcategoria_id=?,marca_id=?,ativo=?,destaque=?,promo_inicio=?,promo_fim=?,disponibilidade=?,especificacoes_mini=?,energia_classe=?,energia_kwh=?";
            $params = [$titulo, $slug, $descricao, $conformidades, $keywords, $preco, $preco_promo, $stock, $stock_min, $sku, $categoria_id, $subcategoria_id, $marca_id, $ativo, $destaque, $promo_inicio, $promo_fim, $disponibilidade, $especificacoes_mini, $energia_classe, $energia_kwh];

            foreach ($imgDefs as $img) {
                if ($img['new']) {
                    if (!empty($curRow[$img['col']])) {
                        $p = BASE_PATH . '/uploads/' . $curRow[$img['col']];
                        if (file_exists($p)) unlink($p);
                    }
                    $sql .= ",{$img['col']}=?"; $params[] = $img['new'];
                } elseif (isset($_POST[$img['del']]) && !empty($curRow[$img['col']])) {
                    $p = BASE_PATH . '/uploads/' . $curRow[$img['col']];
                    if (file_exists($p)) unlink($p);
                    $sql .= ",{$img['col']}=NULL";
                }
            }

            $sql .= " WHERE id=?"; $params[] = $id;
            $db->prepare($sql)->execute($params);
            auditLog('produto_edit', 'produtos', $id);
        } else {
            $db->prepare("INSERT INTO produtos (titulo,slug,descricao,conformidades,keywords,preco,preco_promo,stock,stock_minimo,sku,categoria_id,subcategoria_id,marca_id,ativo,destaque,imagem_principal,imagem2,imagem3,imagem4,imagem5,promo_inicio,promo_fim,disponibilidade,especificacoes_mini,energia_classe,energia_kwh) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
               ->execute([$titulo, $slug, $descricao, $conformidades, $keywords, $preco, $preco_promo, $stock, $stock_min, $sku, $categoria_id, $subcategoria_id, $marca_id, $ativo, $destaque, $imagem, $imagem2, $imagem3, $imagem4, $imagem5, $promo_inicio, $promo_fim, $disponibilidade, $especificacoes_mini, $energia_classe, $energia_kwh]);
            $id = $db->lastInsertId();
            auditLog('produto_create', 'produtos', (int)$id);
        }

        // guardar variantes — apaga as existentes e re-insere do POST
        $db->prepare("DELETE FROM produto_variantes WHERE produto_id = ?")->execute([$id]);
        $varNomes  = $_POST['var_nome']  ?? [];
        $varVals   = $_POST['var_valor'] ?? [];
        $varPrecos = $_POST['var_preco'] ?? [];
        $vstmt     = $db->prepare("INSERT INTO produto_variantes (produto_id, nome, valor, preco) VALUES (?,?,?,?)");
        foreach ($varNomes as $k => $n) {
            $n = trim($n); $v = trim($varVals[$k] ?? '');
            if ($n !== '' && $v !== '') {
                $vp = ($varPrecos[$k] ?? '') !== '' ? (float)str_replace(',', '.', $varPrecos[$k]) : null;
                $vstmt->execute([$id, $n, $v, $vp]);
            }
        }

        // guardar especificações — apaga e re-insere do POST
        $db->prepare("DELETE FROM produto_especificacoes WHERE produto_id=?")->execute([$id]);
        $espGrupos = $_POST['spec_grupo'] ?? [];
        $espChaves = $_POST['spec_chave'] ?? [];
        $espVals   = $_POST['spec_valor'] ?? [];
        $espstmt   = $db->prepare("INSERT INTO produto_especificacoes (produto_id,grupo,chave,valor,ordem) VALUES (?,?,?,?,?)");
        foreach ($espChaves as $k => $chave) {
            $chave = trim($chave);
            $valor = trim($espVals[$k] ?? '');
            $grupo = trim($espGrupos[$k] ?? 'Geral');
            if ($chave !== '' && $valor !== '') {
                $espstmt->execute([$id, $grupo ?: 'Geral', $chave, $valor, $k]);
            }
        }

        redirect(BASE_URL . "/painel/produto/$id/editar");
    }

    // ativar/desativar produto com um clique (toggle)
    public function previewProduto(int $id): void {
        $this->checkAccess();
        $db   = $this->db();
        $stmt = $db->prepare(
            'SELECT p.*, c.titulo AS cat_titulo, c.slug AS cat_slug, m.nome AS marca_nome, m.logo AS marca_logo, m.website AS marca_website, m.mostrar_nome AS marca_mostrar_nome, m.clicavel AS marca_clicavel
             FROM produtos p
             JOIN categorias c ON p.categoria_id = c.id
             LEFT JOIN marcas m ON m.id = p.marca_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $produto = $stmt->fetch();
        if (!$produto) { http_response_code(404); include BASE_PATH . '/views/errors/404.php'; return; }

        $varStmt = $db->prepare('SELECT * FROM produto_variantes WHERE produto_id = ? ORDER BY nome, valor');
        $varStmt->execute([$id]);
        $varGrupos = [];
        foreach ($varStmt->fetchAll() as $v) { $varGrupos[$v['nome']][] = $v; }

        $specStmt = $db->prepare('SELECT * FROM produto_especificacoes WHERE produto_id = ? ORDER BY grupo, ordem, id');
        $specStmt->execute([$id]);
        $especGrupos = [];
        foreach ($specStmt->fetchAll() as $s) { $especGrupos[$s['grupo']][] = $s; }

        $avaliacoes  = [];
        $ratingAvg   = 0;
        $ratingCount = 0;
        $ratingDist  = array_fill(1, 5, 0);
        $hasPurchased = false;
        $isWishlisted = false;
        $produtosRelacionados = [];

        $hasPromo   = !empty($produto['preco_promo'])
                      && (empty($produto['promo_inicio']) || $produto['promo_inicio'] <= date('Y-m-d'))
                      && (empty($produto['promo_fim'])    || $produto['promo_fim']    >= date('Y-m-d'));
        $precoFinal = $hasPromo ? $produto['preco_promo'] : $produto['preco'];
        $inWishlist  = false;
        $wishlistIds = [];
        $jaAvaliou   = false;
        $podeAvaliar = false;
        $pageTitle   = $produto['titulo'];

        $isPreview      = true;
        $previewEditUrl = BASE_URL . '/painel/produto/' . $id . '/editar';

        require BASE_PATH . '/views/produto/index.php';
    }

    public function toggleAtivoProduto(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->db()->prepare("UPDATE produtos SET ativo=NOT ativo WHERE id=?")->execute([$id]);
        redirect(BASE_URL . '/painel/produtos');
    }

    public function removerImagemProduto(int $id): void {
        header('Content-Type: application/json');
        $this->checkAccess(ROLE_GERENTE);
        if (!isset($_POST['csrf_token']) || !isset($_POST['campo'])) {
            echo json_encode(['ok' => false, 'erro' => 'Dados em falta']); return;
        }
        verifyCsrfToken($_POST['csrf_token']);
        $campos = ['imagem_principal','imagem2','imagem3','imagem4','imagem5'];
        $campo  = $_POST['campo'];
        if (!in_array($campo, $campos, true)) {
            echo json_encode(['ok' => false, 'erro' => 'Campo inválido']); return;
        }
        $db  = $this->db();
        $row = $db->prepare("SELECT $campo FROM produtos WHERE id=? LIMIT 1");
        $row->execute([$id]);
        $row = $row->fetch();
        if (!$row) { echo json_encode(['ok' => false, 'erro' => 'Produto não encontrado']); return; }
        if (!empty($row[$campo])) {
            $path = BASE_PATH . '/uploads/' . $row[$campo];
            if (file_exists($path)) unlink($path);
        }
        $db->prepare("UPDATE produtos SET $campo=NULL WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
    }

    public function eliminarProduto(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();
        $pr = $db->prepare("SELECT imagem_principal,imagem2,imagem3,imagem4,imagem5 FROM produtos WHERE id=?");
        $pr->execute([$id]);
        $row = $pr->fetch();
        if (!$row) { redirect(BASE_URL . '/painel/produtos'); return; }

        // verificar se tem encomendas ou restock — ambos têm ON DELETE RESTRICT
        $temEncomendas = $db->prepare("SELECT 1 FROM encomendas_itens WHERE produto_id=? LIMIT 1");
        $temEncomendas->execute([$id]);
        $temRestock = $db->prepare("SELECT 1 FROM restock_pedidos WHERE produto_id=? LIMIT 1");
        $temRestock->execute([$id]);
        if ($temEncomendas->fetch() || $temRestock->fetch()) {
            setFlash('error', 'Não é possível eliminar este produto porque tem encomendas ou pedidos de restock associados. Desativa-o em vez disso.');
            redirect(BASE_URL . '/painel/produtos');
            return;
        }

        foreach (['imagem_principal','imagem2','imagem3','imagem4','imagem5'] as $col) {
            if (!empty($row[$col])) {
                $path = BASE_PATH . '/uploads/' . $row[$col];
                if (file_exists($path)) unlink($path);
            }
        }
        try {
            $db->prepare("DELETE FROM produtos WHERE id=?")->execute([$id]);
            auditLog('produto_eliminado', 'produtos', $id);
            setFlash('success', 'Produto eliminado com sucesso.');
        } catch (Throwable $e) {
            setFlash('error', 'Não foi possível eliminar o produto. Verifica se tem dados associados.');
        }
        redirect(BASE_URL . '/painel/produtos');
    }

    // reparações

    public function reparacoes(): void {
        $this->checkAccess();
        $db     = $this->db();
        $status = $_GET['status'] ?? '';
        $p      = max(1, (int)($_GET['p'] ?? 1));
        $limit  = 20;

        $where  = "r.status != 'pendente_verificacao'";
        $params = [];
        if ($status) { $where .= ' AND r.status=?'; $params[] = $status; }

        $total = $db->prepare("SELECT COUNT(*) FROM reparacoes r WHERE $where");
        $total->execute($params);
        $total        = (int)$total->fetchColumn();
        $totalPaginas = ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $st = $db->prepare("SELECT r.*, u.nome AS cliente FROM reparacoes r LEFT JOIN utilizadores u ON r.cliente_id=u.id WHERE $where ORDER BY r.data_entrada DESC LIMIT $limit OFFSET $offset");
        $st->execute($params);
        $reparacoes = $st->fetchAll();

        $this->render('reparacoes/index', compact('reparacoes', 'total', 'totalPaginas', 'p', 'status'));
    }

    public function reparacao(int $id): void {
        $this->checkAccess();
        $db = $this->db();
        $st = $db->prepare("SELECT r.*, u.nome AS cliente, u.email FROM reparacoes r LEFT JOIN utilizadores u ON r.cliente_id=u.id WHERE r.id=?");
        $st->execute([$id]);
        $reparacao = $st->fetch();
        if (!$reparacao) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }
        $this->render('reparacoes/detalhe', compact('reparacao'));
    }

    // actualizar diagnóstico, orçamento e status de uma reparação
    public function atualizarReparacao(int $id): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db          = $this->db();
        $statusRep   = ['aguarda_equipamento','recebido','em_diagnostico','aguarda_aprovacao','em_reparacao','aguarda_pecas','concluido','entregue','cancelado'];
        $status      = in_array($_POST['status'] ?? '', $statusRep, true) ? $_POST['status'] : 'recebido';
        $diagnostico = trim($_POST['diagnostico']    ?? '');
        $orcamento   = $_POST['orcamento'] ? (float)str_replace(',', '.', $_POST['orcamento']) : null;
        $tracking    = trim($_POST['tracking_devolucao'] ?? '');

        $lenErrors = validateMaxLength($_POST, [
            'diagnostico'        => 2000,
            'tracking_devolucao' => 100,
        ]);
        if ($lenErrors) {
            setFlash('error', implode(' ', $lenErrors));
            redirect(BASE_URL . "/painel/reparacao/$id");
            return;
        }

        $db->prepare("UPDATE reparacoes SET status=?,diagnostico=?,orcamento=?,tracking_devolucao=? WHERE id=?")
           ->execute([$status, $diagnostico, $orcamento, $tracking, $id]);
        auditLog('reparacao_update', 'reparacoes', $id);

        // notifica o cliente por email quando o estado muda
        if ($status) {
            $cli = $db->prepare("SELECT u.email, u.nome FROM reparacoes r JOIN utilizadores u ON u.id=r.cliente_id WHERE r.id=? LIMIT 1");
            $cli->execute([$id]);
            if ($row = $cli->fetch()) {
                require_once BASE_PATH . '/includes/email.php';
                sendReparacaoUpdate($row['email'], $row['nome'], $id, $status);
            }
        }

        redirect(BASE_URL . "/painel/reparacao/$id");
    }

    // tickets de suporte

    // devolve os tipos de ticket visíveis para o utilizador atual
    private function tiposTicketVisiveis(): ?array {
        if (hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) return null; // null = todos
        if (hasDept(DEPT_TECNICO)) return ['suporte'];
        if (hasDept(DEPT_VENDAS))  return ['reclamacao', 'devolucao'];
        return null; // gerente sem dept específico vê tudo
    }

    public function tickets(): void {
        $this->checkAccess();
        $db     = $this->db();
        $status = $_GET['status'] ?? '';
        $tipo   = $_GET['tipo']   ?? '';
        $p      = max(1, (int)($_GET['p'] ?? 1));
        $limit  = 20;

        $where  = '1=1';
        $params = [];

        // filtra por departamento automaticamente
        $tiposVisiveis = $this->tiposTicketVisiveis();
        if ($tiposVisiveis !== null) {
            $in     = implode(',', array_fill(0, count($tiposVisiveis), '?'));
            $where .= " AND t.tipo IN ($in)";
            $params = array_merge($params, $tiposVisiveis);
        }

        if ($status) { $where .= ' AND t.status=?'; $params[] = $status; }
        if ($tipo)   { $where .= ' AND t.tipo=?';   $params[] = $tipo; }

        $total = $db->prepare("SELECT COUNT(*) FROM tickets t WHERE $where");
        $total->execute($params);
        $total        = (int)$total->fetchColumn();
        $totalPaginas = ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $st = $db->prepare("SELECT t.*, u.nome AS cliente FROM tickets t LEFT JOIN utilizadores u ON t.user_id=u.id WHERE $where ORDER BY t.created_at DESC LIMIT $limit OFFSET $offset");
        $st->execute($params);
        $tickets = $st->fetchAll();

        $this->render('tickets/index', compact('tickets', 'total', 'totalPaginas', 'p', 'status', 'tipo'));
    }

    public function ticket(int $id): void {
        $this->checkAccess();
        $db = $this->db();
        $st = $db->prepare("SELECT t.*, u.nome AS cliente, u.email FROM tickets t LEFT JOIN utilizadores u ON t.user_id=u.id WHERE t.id=?");
        $st->execute([$id]);
        $ticket = $st->fetch();
        if (!$ticket) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }

        // verifica se o utilizador tem acesso a este tipo de ticket
        $tiposVisiveis = $this->tiposTicketVisiveis();
        if ($tiposVisiveis !== null && !in_array($ticket['tipo'], $tiposVisiveis, true)) {
            http_response_code(403); exit('Sem permissao.');
        }

        $this->render('tickets/detalhe', compact('ticket'));
    }

    // responder a um ticket e mudar o seu status
    public function responderTicket(int $id): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        // verifica acesso ao tipo deste ticket
        $db  = $this->db();
        $row = $db->prepare("SELECT tipo FROM tickets WHERE id=? LIMIT 1");
        $row->execute([$id]);
        $tipoTicket    = $row->fetchColumn();
        $tiposVisiveis = $this->tiposTicketVisiveis();
        if ($tiposVisiveis !== null && !in_array($tipoTicket, $tiposVisiveis, true)) {
            http_response_code(403); exit('Sem permissao.');
        }
        $resposta      = trim($_POST['resposta'] ?? '');
        $statusTicket  = ['aberto','em_analise','resolvido','fechado'];
        $status        = in_array($_POST['status'] ?? '', $statusTicket, true) ? $_POST['status'] : 'em_analise';
        $db       = $this->db();
        // atribuído_a = quem respondeu (para saber qual trabalhador tratou)
        $db->prepare("UPDATE tickets SET resposta=?,status=?,atribuido_a=? WHERE id=?")
           ->execute([$resposta, $status, currentUserId(), $id]);

        // notificar o cliente por email se houver resposta
        if ($resposta) {
            $tk = $db->prepare("SELECT t.id, u.email, u.nome FROM tickets t JOIN utilizadores u ON t.user_id=u.id WHERE t.id=? LIMIT 1");
            $tk->execute([$id]);
            if ($row = $tk->fetch()) {
                require_once BASE_PATH . '/includes/email.php';
                sendTicketReply($row['email'], $row['nome'], $id, $resposta);
            }
        }

        auditLog('ticket_resposta', 'tickets', $id);
        redirect(BASE_URL . "/painel/ticket/$id");
    }

    // blog

    private function checkMarketing(): void {
        $this->checkAccess();
        if (!hasDept(DEPT_MARKETING) && !hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            http_response_code(403); exit('Sem permissao.');
        }
    }

    public function blogPosts(): void {
        $this->checkMarketing();
        $db    = $this->db();
        $p     = max(1, (int)($_GET['p'] ?? 1));
        $limit = 20;

        $total        = (int)$db->query("SELECT COUNT(*) FROM blog_posts")->fetchColumn();
        $totalPaginas = ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $posts = $db->prepare("SELECT bp.*,u.nome AS autor, bc.nome AS categoria FROM blog_posts bp LEFT JOIN utilizadores u ON bp.autor_id=u.id LEFT JOIN blog_categorias bc ON bp.cat_id=bc.id ORDER BY bp.created_at DESC LIMIT $limit OFFSET $offset");
        $posts->execute();
        $posts = $posts->fetchAll();

        $this->render('blog/index', compact('posts', 'total', 'totalPaginas', 'p'));
    }

    public function criarPostForm(): void {
        $this->checkMarketing();
        $categorias = $this->db()->query("SELECT id,nome FROM blog_categorias ORDER BY nome")->fetchAll();
        $this->render('blog/form', ['post' => null, 'categorias' => $categorias, 'errors' => []]);
    }

    public function editarPostForm(int $id): void {
        $this->checkMarketing();
        $db = $this->db();
        $st = $db->prepare("SELECT * FROM blog_posts WHERE id=?"); $st->execute([$id]);
        $post = $st->fetch();
        if (!$post) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }
        $categorias = $db->query("SELECT id,nome FROM blog_categorias ORDER BY nome")->fetchAll();
        $errors = [];
        $this->render('blog/form', compact('post', 'categorias', 'errors'));
    }

    // guarda post — cria ou edita conforme $id
    public function guardarPost(?int $id = null): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db       = $this->db();
        $titulo   = trim($_POST['titulo']   ?? '');
        $resumo   = trim($_POST['resumo']   ?? '');
        // strip_tags com allowlist — remove <script> e event handlers; mantém formatação rich text
        $conteudo = strip_tags(
            $_POST['conteudo'] ?? '',
            '<p><br><h1><h2><h3><h4><ul><ol><li><strong><em><b><i><u><a><img><blockquote><pre><code><table><thead><tbody><tr><td><th><hr><figure><figcaption>'
        );
        $slug     = trim($_POST['slug']     ?? '');
        $cat_id   = $_POST['categoria_id']  ?: null;
        $status   = isset($_POST['publicado']) ? 'publicado' : 'rascunho';
        $errors   = [];

        if (!$titulo) $errors[] = 'Título obrigatório.';

        $errors = array_merge($errors, validateMaxLength($_POST, [
            'titulo'   => 200,
            'slug'     => 200,
            'resumo'   => 500,
            'conteudo' => 50000,
        ]));

        // se não preencher o slug, gero automaticamente a partir do título
        if (!$slug) $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $titulo)));

        require_once BASE_PATH . '/includes/upload.php';
        $imagem    = handleUpload('imagem', 'blog');
        $uploadErr = null;
        $video     = handleUploadMedia('video', 'blog', $uploadErr);
        if ($uploadErr) $errors[] = $uploadErr;
        $video_url = trim($_POST['video_url'] ?? '');

        if ($errors) {
            $categorias = $db->query("SELECT id,nome FROM blog_categorias ORDER BY nome")->fetchAll();
            // preserva imagem e vídeo existentes ao re-renderizar com erros
            $existing = [];
            if ($id) {
                $ex = $db->prepare("SELECT imagem_destaque, video, video_url FROM blog_posts WHERE id=? LIMIT 1");
                $ex->execute([$id]);
                $existing = $ex->fetch() ?: [];
            }
            $post = array_merge($existing, ['id' => $id], $_POST);
            $this->render('blog/form', compact('post', 'categorias', 'errors'));
            return;
        }

        if ($id) {
            $curPost = $db->prepare("SELECT imagem_destaque, video FROM blog_posts WHERE id=? LIMIT 1");
            $curPost->execute([$id]);
            $curPost = $curPost->fetch() ?: [];
            if ($imagem && !empty($curPost['imagem_destaque'])) {
                $p = BASE_PATH . '/uploads/' . $curPost['imagem_destaque'];
                if (file_exists($p)) unlink($p);
            }
            if ($video && !empty($curPost['video'])) {
                $p = BASE_PATH . '/uploads/' . $curPost['video'];
                if (file_exists($p)) unlink($p);
            }

            $sql    = "UPDATE blog_posts SET titulo=?,resumo=?,conteudo=?,slug=?,cat_id=?,status=?,video_url=?";
            $params = [$titulo, $resumo, $conteudo, $slug, $cat_id, $status, $video_url ?: null];
            if ($imagem) { $sql .= ",imagem_destaque=?"; $params[] = $imagem; }
            if ($video)  { $sql .= ",video=?";           $params[] = $video; }
            if ($status === 'publicado') { $sql .= ",published_at=COALESCE(published_at,NOW())"; }
            $sql .= " WHERE id=?"; $params[] = $id;
            $db->prepare($sql)->execute($params);
        } else {
            $db->prepare("INSERT INTO blog_posts (titulo,resumo,conteudo,slug,cat_id,autor_id,status,imagem_destaque,video,video_url,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
               ->execute([$titulo, $resumo, $conteudo, $slug, $cat_id, currentUserId(), $status, $imagem, $video, $video_url ?: null, $status === 'publicado' ? date('Y-m-d H:i:s') : null]);
            $id = $db->lastInsertId();
        }
        auditLog('blog_post_save', 'blog_posts', (int)$id);
        redirect(BASE_URL . '/painel/blog');
    }

    public function previewPost(int $id): void {
        $this->checkAccess();
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT bp.*, u.nome AS autor_nome, u.imagem AS autor_img,
                    bc.nome AS cat_nome, bc.slug AS cat_slug
             FROM blog_posts bp
             JOIN utilizadores u ON u.id = bp.autor_id
             LEFT JOIN blog_categorias bc ON bc.id = bp.cat_id
             WHERE bp.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $post = $stmt->fetch();
        if (!$post) { http_response_code(404); include BASE_PATH . '/views/errors/404.php'; return; }
        $relacionados = [];
        $pageTitle    = '[Preview] ' . $post['titulo'];
        $pageDesc     = $post['resumo'] ?? '';
        require BASE_PATH . '/views/blog/post.php';
    }

    public function eliminarPost(int $id): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();
        $st = $db->prepare("SELECT imagem_destaque, video FROM blog_posts WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $post = $st->fetch();
        if (!$post) { redirect(BASE_URL . '/painel/blog'); return; }
        foreach (['imagem_destaque', 'video'] as $col) {
            if (!empty($post[$col])) {
                $path = BASE_PATH . '/uploads/' . $post[$col];
                if (file_exists($path)) unlink($path);
            }
        }
        $db->prepare("DELETE FROM blog_posts WHERE id=?")->execute([$id]);
        auditLog('blog_post_eliminar', 'blog_posts', $id);
        setFlash('success', 'Post eliminado.');
        redirect(BASE_URL . '/painel/blog');
    }

    // avaliações

    // moderação de avaliações — pendentes, aprovadas ou todas
    public function avaliacoes(): void {
        $this->checkMarketing();
        $db     = $this->db();
        $filtro = $_GET['filtro'] ?? 'pendente';
        $where  = $filtro === 'pendente' ? 'a.aprovado=0' : ($filtro === 'aprovado' ? 'a.aprovado=1' : '1=1');
        $avs    = $db->query("SELECT a.*,u.nome AS cliente,p.titulo AS produto FROM avaliacoes a JOIN utilizadores u ON a.user_id=u.id JOIN produtos p ON a.produto_id=p.id WHERE $where ORDER BY a.created_at DESC")->fetchAll();
        $this->render('avaliacoes/index', compact('avs', 'filtro'));
    }

    public function aprovarAvaliacao(int $id): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->db()->prepare("UPDATE avaliacoes SET aprovado=1 WHERE id=?")->execute([$id]);
        redirect(BASE_URL . '/painel/avaliacoes');
    }

    public function eliminarAvaliacao(int $id): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->db()->prepare("DELETE FROM avaliacoes WHERE id=?")->execute([$id]);
        redirect(BASE_URL . '/painel/avaliacoes');
    }

    // categorias

    public function categorias(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $db = $this->db();
        $categorias = $db->query(
            "SELECT c.*, COUNT(p.id) AS total_produtos
             FROM categorias c LEFT JOIN produtos p ON p.categoria_id=c.id AND p.ativo=1
             GROUP BY c.id ORDER BY c.titulo"
        )->fetchAll();
        $this->render('categorias/index', compact('categorias'));
    }

    public function guardarCategoria(?int $id = null): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $titulo = trim($_POST['titulo'] ?? '');
        $ativo  = isset($_POST['ativo']) ? 1 : 0;

        if (!$titulo) {
            setFlash('error', 'Título obrigatório.');
            redirect(BASE_URL . '/painel/categorias');
            return;
        }

        // gera slug único
        $slugBase = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $titulo)), '-'));
        $slug = $slugBase; $i = 2;
        while (true) {
            $st = $db->prepare('SELECT id FROM categorias WHERE slug=? AND id!=?');
            $st->execute([$slug, $id ?? 0]);
            if (!$st->fetch()) break;
            $slug = $slugBase . '-' . $i++;
        }

        // upload imagem
        $imagem = null;
        if (!empty($_FILES['imagem']['name'])) {
            require_once BASE_PATH . '/includes/upload.php';
            $err = null;
            $imagem = handleUpload('imagem', 'categorias', $err);
            if ($err) { setFlash('error', $err); redirect(BASE_URL . '/painel/categorias'); return; }
        }

        if ($id) {
            if ($imagem) {
                $curImg = $db->prepare("SELECT imagem FROM categorias WHERE id=? LIMIT 1");
                $curImg->execute([$id]);
                $oldImg = $curImg->fetchColumn();
                if ($oldImg) { $p = BASE_PATH . '/uploads/' . $oldImg; if (file_exists($p)) unlink($p); }
            }
            $sql    = "UPDATE categorias SET titulo=?,slug=?,ativo=?";
            $params = [$titulo, $slug, $ativo];
            if ($imagem) { $sql .= ",imagem=?"; $params[] = $imagem; }
            $sql .= " WHERE id=?"; $params[] = $id;
            $db->prepare($sql)->execute($params);
        } else {
            $db->prepare("INSERT INTO categorias (titulo,slug,ativo,imagem) VALUES (?,?,?,?)")
               ->execute([$titulo, $slug, $ativo, $imagem]);
        }

        setFlash('success', 'Categoria guardada.');
        redirect(BASE_URL . '/painel/categorias');
    }

    public function eliminarCategoria(int $id): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();
        // verifica se tem produtos associados
        $count = $db->prepare("SELECT COUNT(*) FROM produtos WHERE categoria_id=?");
        $count->execute([$id]);
        if ((int)$count->fetchColumn() > 0) {
            setFlash('error', 'Não é possível eliminar — existem produtos nesta categoria.');
            redirect(BASE_URL . '/painel/categorias');
            return;
        }
        $curImg = $db->prepare("SELECT imagem FROM categorias WHERE id=? LIMIT 1");
        $curImg->execute([$id]);
        $oldImg = $curImg->fetchColumn();
        if ($oldImg) { $p = BASE_PATH . '/uploads/' . $oldImg; if (file_exists($p)) unlink($p); }
        $db->prepare("DELETE FROM categorias WHERE id=?")->execute([$id]);
        setFlash('success', 'Categoria eliminada.');
        redirect(BASE_URL . '/painel/categorias');
    }

    // subcategorias

    public function subcategorias(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $db = $this->db();
        $subcategorias = $db->query(
            "SELECT s.*, c.titulo AS categoria_nome,
                    COUNT(p.id) AS total_produtos
             FROM subcategorias s
             JOIN categorias c ON c.id = s.categoria_id
             LEFT JOIN produtos p ON p.subcategoria_id = s.id
             GROUP BY s.id
             ORDER BY c.titulo, s.ordem, s.titulo"
        )->fetchAll();
        $categorias = $db->query("SELECT id, titulo FROM categorias ORDER BY titulo")->fetchAll();
        $this->render('subcategorias/index', compact('subcategorias', 'categorias'));
    }

    public function guardarSubcategoria(?int $id = null): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db           = $this->db();
        $titulo       = trim($_POST['titulo'] ?? '');
        $categoria_id = (int)($_POST['categoria_id'] ?? 0);
        $ativo        = isset($_POST['ativo']) ? 1 : 0;
        $ordem        = (int)($_POST['ordem'] ?? 0);

        if (!$titulo || !$categoria_id) {
            setFlash('error', 'Título e categoria são obrigatórios.');
            redirect(BASE_URL . '/painel/subcategorias');
            return;
        }

        $slugBase = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $titulo)), '-'));
        $slug = $slugBase; $i = 2;
        while (true) {
            $st = $db->prepare('SELECT id FROM subcategorias WHERE slug=? AND id!=?');
            $st->execute([$slug, $id ?? 0]);
            if (!$st->fetch()) break;
            $slug = $slugBase . '-' . $i++;
        }

        if ($id) {
            $db->prepare("UPDATE subcategorias SET titulo=?,slug=?,categoria_id=?,ativo=?,ordem=? WHERE id=?")
               ->execute([$titulo, $slug, $categoria_id, $ativo, $ordem, $id]);
        } else {
            $db->prepare("INSERT INTO subcategorias (titulo,slug,categoria_id,ativo,ordem) VALUES (?,?,?,?,?)")
               ->execute([$titulo, $slug, $categoria_id, $ativo, $ordem]);
        }

        setFlash('success', 'Subcategoria guardada.');
        redirect(BASE_URL . '/painel/subcategorias');
    }

    public function eliminarSubcategoria(int $id): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->db()->prepare("DELETE FROM subcategorias WHERE id=?")->execute([$id]);
        setFlash('success', 'Subcategoria eliminada.');
        redirect(BASE_URL . '/painel/subcategorias');
    }

    // utilizadores

    // gestão de utilizadores — só gerentes e acima
    public function utilizadores(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $db     = $this->db();
        $q      = trim($_GET['q'] ?? '');
        $role   = $_GET['role']    ?? '';
        $p      = max(1, (int)($_GET['p'] ?? 1));
        $limit  = 25;

        $where  = '1=1';
        $params = [];
        if ($q)    { $where .= ' AND (nome LIKE ? OR email LIKE ?)'; $params = array_merge($params, ["%$q%", "%$q%"]); }
        if ($role) { $where .= ' AND role=?'; $params[] = $role; }

        $total = $db->prepare("SELECT COUNT(*) FROM utilizadores WHERE $where");
        $total->execute($params);
        $total        = (int)$total->fetchColumn();
        $totalPaginas = ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $st = $db->prepare("SELECT id,nome,email,role,ativo,created_at FROM utilizadores WHERE $where ORDER BY created_at DESC LIMIT $limit OFFSET $offset");
        $st->execute($params);
        $utilizadores = $st->fetchAll();

        $this->render('utilizadores/index', compact('utilizadores', 'total', 'totalPaginas', 'p', 'q', 'role'));
    }

    public function perfilUtilizador(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        $db = $this->db();

        $st = $db->prepare("SELECT * FROM utilizadores WHERE id=?");
        $st->execute([$id]);
        $user = $st->fetch();
        if (!$user) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }

        $stGasto = $db->prepare("SELECT COALESCE(SUM(total),0) FROM encomendas WHERE user_id=? AND status='pago'");
        $stGasto->execute([$id]);
        $stEnc   = $db->prepare("SELECT COUNT(*) FROM encomendas WHERE user_id=?");
        $stEnc->execute([$id]);
        $stRep   = $db->prepare("SELECT COUNT(*) FROM reparacoes WHERE cliente_id=?");
        $stRep->execute([$id]);
        $stTck   = $db->prepare("SELECT COUNT(*) FROM tickets WHERE user_id=?");
        $stTck->execute([$id]);
        $stats = [
            'total_gasto' => (float)$stGasto->fetchColumn(),
            'encomendas'  => (int)$stEnc->fetchColumn(),
            'reparacoes'  => (int)$stRep->fetchColumn(),
            'tickets'     => (int)$stTck->fetchColumn(),
        ];

        $stUltEnc = $db->prepare("SELECT id, total, status, created_at FROM encomendas WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
        $stUltEnc->execute([$id]);
        $ultEncomendas = $stUltEnc->fetchAll();

        $stUltRep = $db->prepare("SELECT id, marca, modelo, tipo_dispositivo, status, data_entrada FROM reparacoes WHERE cliente_id=? ORDER BY data_entrada DESC LIMIT 5");
        $stUltRep->execute([$id]);
        $ultReparacoes = $stUltRep->fetchAll();

        $stUltTck = $db->prepare("SELECT id, assunto, status, created_at FROM tickets WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
        $stUltTck->execute([$id]);
        $ultTickets = $stUltTck->fetchAll();

        $this->render('utilizadores/perfil', compact('user', 'stats', 'ultEncomendas', 'ultReparacoes', 'ultTickets'));
    }

    public function editarUtilizador(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        $db = $this->db();
        $st = $db->prepare("SELECT * FROM utilizadores WHERE id=?"); $st->execute([$id]);
        $user = $st->fetch();
        if (!$user) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }
        $departamentos = $db->query("SELECT * FROM departamentos ORDER BY nome")->fetchAll();
        $errors = [];
        $this->render('utilizadores/editar', compact('user', 'departamentos', 'errors'));
    }

    public function guardarUtilizador(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db           = $this->db();
        $rolesValidos = [ROLE_CLIENTE, ROLE_TRABALHADOR, ROLE_GERENTE, ROLE_GERENTE_GERAL, ROLE_ADMIN];
        $role         = in_array($_POST['role'] ?? '', $rolesValidos, true) ? $_POST['role'] : ROLE_CLIENTE;
        $ativo        = isset($_POST['ativo']) ? 1 : 0;
        $dept_id      = $_POST['departamento_id'] ?: null;
        $nome         = trim($_POST['nome'] ?? '');
        $email        = trim(strtolower($_POST['email'] ?? ''));

        $errors = [];
        if (strlen($nome) < 2) $errors[] = 'Nome deve ter pelo menos 2 caracteres.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email inválido.';

        // verificar duplicado de email (excluindo o próprio utilizador)
        if (empty($errors)) {
            $dup = $db->prepare("SELECT id FROM utilizadores WHERE email=? AND id!=? LIMIT 1");
            $dup->execute([$email, $id]);
            if ($dup->fetch()) $errors[] = 'Já existe outro utilizador com este email.';
        }

        if (!empty($errors)) {
            $st = $db->prepare("SELECT * FROM utilizadores WHERE id=?"); $st->execute([$id]);
            $user = $st->fetch();
            $departamentos = $db->query("SELECT * FROM departamentos ORDER BY nome")->fetchAll();
            $this->render('utilizadores/editar', compact('user', 'departamentos', 'errors'));
            return;
        }

        // só incrementa session_version se mudaram campos de segurança (role, ativo, departamento)
        // alterações de nome/email não invalidam sessões de outros devices
        $anterior = $db->prepare('SELECT role, ativo, departamento_id FROM utilizadores WHERE id = ? LIMIT 1');
        $anterior->execute([$id]);
        $ant = $anterior->fetch();
        // só role e ativo disparam logout — departamento actualiza silenciosamente no próximo request
        $permissoesAlteraram = $ant && (
            $ant['role']       !== $role  ||
            (int)$ant['ativo'] !== $ativo
        );

        $sql = $permissoesAlteraram
            ? "UPDATE utilizadores SET nome=?,email=?,role=?,ativo=?,departamento_id=?, session_version = session_version + 1 WHERE id=?"
            : "UPDATE utilizadores SET nome=?,email=?,role=?,ativo=?,departamento_id=? WHERE id=?";
        $db->prepare($sql)->execute([$nome, $email, $role, $ativo, $dept_id, $id]);
        auditLog('user_edit', 'utilizadores', $id);

        // se for o próprio utilizador logado, actualiza a sessão com os novos dados e versão
        // assim não faz logout a si próprio ao gravar
        if (isLoggedIn() && currentUserId() === $id) {
            $novo = $db->prepare('SELECT session_version FROM utilizadores WHERE id = ? LIMIT 1');
            $novo->execute([$id]);
            $_SESSION['user']['nome']            = $nome;
            $_SESSION['user']['email']           = $email;
            $_SESSION['user']['role']            = $role;
            $_SESSION['user']['departamento_id'] = $dept_id;
            $_SESSION['user']['session_version'] = (int)$novo->fetchColumn();
        }

        setFlash('success', 'Utilizador atualizado com sucesso.');
        redirect(BASE_URL . '/painel/utilizadores');
    }

    public function eliminarUtilizador(int $id): void {
        $this->checkAccess(ROLE_ADMIN);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        if ($id === currentUserId()) {
            setFlash('error', 'Não podes eliminar a tua própria conta.');
            redirect(BASE_URL . '/painel/utilizadores');
            return;
        }
        $db = $this->db();
        try {
            $db->beginTransaction();
            // apagar pela ordem certa para respeitar as foreign keys RESTRICT
            $db->prepare("DELETE FROM tickets WHERE user_id=?")->execute([$id]);
            $db->prepare("DELETE FROM encomendas WHERE user_id=?")->execute([$id]);
            $db->prepare("DELETE FROM reparacoes WHERE cliente_id=?")->execute([$id]);
            $db->prepare("DELETE FROM blog_posts WHERE autor_id=?")->execute([$id]);
            $db->prepare("DELETE FROM restock_pedidos WHERE criado_por=?")->execute([$id]);
            // o DELETE do utilizador faz CASCADE em: avaliacoes, wishlist, carrinho, social_posts
            // e SET NULL em: audit_log, reparacoes.tecnico_id, tickets.atribuido_a, restock.aprovado_por
            $db->prepare("DELETE FROM utilizadores WHERE id=?")->execute([$id]);
            $db->commit();
            auditLog('user_eliminado_total', 'utilizadores', $id);
            setFlash('success', 'Utilizador e todos os dados associados eliminados com sucesso.');
        } catch (Throwable $e) {
            $db->rollBack();
            setFlash('error', 'Erro inesperado ao eliminar utilizador.');
        }
        redirect(BASE_URL . '/painel/utilizadores');
    }

    // relatórios

    // relatórios de vendas com filtro de datas — só gerentes e acima
    public function relatorios(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $db  = $this->db();
        $de  = $_GET['de']  ?? date('Y-m-01'); // primeiro dia do mês actual por omissão
        $ate = $_GET['ate'] ?? date('Y-m-t');  // último dia do mês actual por omissão

        // vendas por dia para o gráfico
        $vendasPorDia = $db->prepare("SELECT DATE(created_at) AS dia, COUNT(*) AS total_enc, SUM(total) AS receita FROM encomendas WHERE status IN('pago','enviado','entregue') AND DATE(created_at) BETWEEN ? AND ? GROUP BY dia ORDER BY dia");
        $vendasPorDia->execute([$de, $ate]);
        $vendasPorDia = $vendasPorDia->fetchAll();

        // top 10 produtos mais vendidos no período
        $topProdutos = $db->prepare("SELECT p.titulo, SUM(ei.quantidade) AS vendas, SUM(ei.preco_unit*ei.quantidade) AS receita FROM encomendas_itens ei JOIN produtos p ON ei.produto_id=p.id JOIN encomendas e ON ei.encomenda_id=e.id WHERE e.status IN('pago','enviado','entregue') AND DATE(e.created_at) BETWEEN ? AND ? GROUP BY p.id ORDER BY vendas DESC LIMIT 10");
        $topProdutos->execute([$de, $ate]);
        $topProdutos = $topProdutos->fetchAll();

        $totalReceita = array_sum(array_column($vendasPorDia, 'receita'));
        $totalEnc     = array_sum(array_column($vendasPorDia, 'total_enc'));

        $this->render('relatorios/index', compact('vendasPorDia', 'topProdutos', 'totalReceita', 'totalEnc', 'de', 'ate'));
    }

    // configurações

    // configurações do site guardadas na tabela 'configuracoes' (chave-valor)
    // só admins podem ver e mudar
    public function configuracoes(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $db      = $this->db();
        $configs = $db->query("SELECT chave, valor FROM configuracoes ORDER BY chave")->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        // desencriptar chaves sensíveis antes de passar à view (para pré-preencher os campos)
        foreach (ENCRYPTED_CONFIG_KEYS as $k) {
            if (isset($configs[$k])) $configs[$k] = decryptVal($configs[$k]);
        }
        $this->render('configuracoes/index', compact('configs'));
    }

    public function guardarConfiguracoes(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();
        // whitelist explícita — só estas chaves podem ser escritas na tabela configuracoes
        $chavesPermitidas = [
            'site_nome', 'site_descricao', 'email_contacto', 'telefone', 'morada',
            'envio_custo', 'envio_gratis_acima',
            'social_instagram', 'social_instagram_ativo',
            'social_tiktok',    'social_tiktok_ativo',
            'social_facebook',  'social_facebook_ativo',
            'social_twitter',   'social_twitter_ativo',
            'social_youtube',   'social_youtube_ativo',
            'modo_manutencao', 'registos_abertos',
            'buffer_api_key',
            'buffer_channel_instagram', 'buffer_channel_facebook',
            'buffer_channel_tiktok',    'buffer_channel_x',
            // dados fiscais — usados nas faturas
            'empresa_nome', 'empresa_nif', 'empresa_capital',
            'empresa_cae', 'empresa_matricula', 'empresa_iban', 'empresa_website',
        ];
        foreach ($chavesPermitidas as $chave) {
            $valor = $_POST[$chave] ?? null;
            if ($valor === null) continue;
            // encriptar chaves API antes de guardar na BD
            if (in_array($chave, ENCRYPTED_CONFIG_KEYS, true) && $valor !== '') {
                $valor = encryptVal($valor);
            }
            $db->prepare("INSERT INTO configuracoes (chave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=?")->execute([$chave, $valor, $valor]);
        }
        auditLog('config_save', 'configuracoes');
        redirect(BASE_URL . '/painel/configuracoes?saved=1');
    }

    // audit log

    // registo de todas as acções importantes no sistema — gerente_geral e admin
    public function auditLog(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $db    = $this->db();
        $p     = max(1, (int)($_GET['p'] ?? 1));
        $limit = 50;

        $total        = (int)$db->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
        $totalPaginas = ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $logs = $db->prepare("SELECT al.*,u.nome FROM audit_log al LEFT JOIN utilizadores u ON al.user_id=u.id ORDER BY al.created_at DESC LIMIT $limit OFFSET $offset");
        $logs->execute();
        $logs = $logs->fetchAll();

        $this->render('audit/index', compact('logs', 'total', 'totalPaginas', 'p'));
    }

    // AJAX — dados do bell dropdown em JSON (para refresh periódico)
    public function alertasJson(): void {
        $this->checkAccess();
        $db = $this->db();
        $stock = $tickets = $restock = $mensagens = $reparacoes = [];
        $ticketsLabel = 'Tickets Abertos';

        if (hasDept(DEPT_ARMAZEM) || hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            try { $stock = $db->query("SELECT id, titulo, stock, stock_minimo FROM produtos WHERE stock<=stock_minimo AND ativo=1 ORDER BY stock ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
        }
        $verTickets = hasRole(ROLE_GERENTE, ROLE_GERENTE_GERAL, ROLE_ADMIN) || hasDept(DEPT_TECNICO) || hasDept(DEPT_VENDAS);
        if ($verTickets) {
            try {
                if (hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN) || (hasRole(ROLE_GERENTE) && !hasDept(DEPT_TECNICO) && !hasDept(DEPT_VENDAS))) {
                    $tipoWhere = ''; $ticketsLabel = 'Tickets Abertos';
                } elseif (hasDept(DEPT_VENDAS)) {
                    $tipoWhere = "AND t.tipo IN ('reclamacao','devolucao')"; $ticketsLabel = 'Tickets Vendas';
                } else {
                    $tipoWhere = "AND t.tipo = 'suporte'"; $ticketsLabel = 'Tickets Suporte';
                }
                $tickets = $db->query("SELECT t.id, t.assunto, u.nome FROM tickets t JOIN utilizadores u ON u.id=t.user_id WHERE t.status='aberto' $tipoWhere ORDER BY t.created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {}
        }
        if ((hasDept(DEPT_ARMAZEM) && hasRole(ROLE_GERENTE, ROLE_GERENTE_GERAL, ROLE_ADMIN)) || hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            try { $restock = $db->query("SELECT rp.id, p.titulo, rp.qt_pedida FROM restock_pedidos rp JOIN produtos p ON p.id=rp.produto_id WHERE rp.status='pendente' ORDER BY rp.criado_em ASC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
        }
        if (hasRole(ROLE_GERENTE, ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            try { $mensagens = $db->query("SELECT id, nome, assunto FROM contactos WHERE status='nova' ORDER BY created_at DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
        }
        if (hasDept(DEPT_TECNICO) || hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            try { $reparacoes = $db->query("SELECT r.id, r.tipo_dispositivo, r.marca, r.modelo, r.status FROM reparacoes r WHERE r.status IN ('recebido','aguarda_aprovacao','aguarda_pecas') ORDER BY r.data_entrada DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
        }

        $this->json([
            'stock'        => $stock,
            'tickets'      => $tickets,
            'ticketsLabel' => $ticketsLabel,
            'restock'      => $restock,
            'mensagens'    => $mensagens,
            'reparacoes'   => $reparacoes,
            'total'        => count($stock) + count($tickets) + count($restock) + count($mensagens) + count($reparacoes),
        ]);
    }

    // newsletter

    // lista de subscritores da newsletter — só gerentes e acima
    public function newsletter(): void {
        $this->checkMarketing();
        $db          = $this->db();
        $subscribers = $db->query("SELECT * FROM newsletter WHERE ativo=1 ORDER BY created_at DESC")->fetchAll();
        $this->render('newsletter/index', compact('subscribers'));
    }

    // envia a newsletter a todos os subscritores activos
    public function enviarNewsletter(): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();

        $assunto = trim($_POST['assunto'] ?? '');
        $corpo   = trim($_POST['corpo']   ?? '');

        if (!$assunto || !$corpo) {
            $subscribers = $db->query("SELECT * FROM newsletter WHERE ativo=1 ORDER BY created_at DESC")->fetchAll();
            $errors = ['O assunto e o corpo são obrigatórios.'];
            $this->render('newsletter/index', compact('subscribers', 'errors'));
            return;
        }

        $subscribers = $db->query("SELECT email FROM newsletter WHERE ativo=1")->fetchAll();

        require_once BASE_PATH . '/includes/email.php';
        $enviados = 0;
        $falhas   = 0;
        foreach ($subscribers as $sub) {
            sendNewsletter($sub['email'], $assunto, nl2br(htmlspecialchars($corpo))) ? $enviados++ : $falhas++;
        }

        auditLog('newsletter_enviar', 'newsletter', null, null, ['assunto' => $assunto, 'enviados' => $enviados]);
        redirect(BASE_URL . '/painel/newsletter?enviados=' . $enviados . '&falhas=' . $falhas);
    }

    // restock

    // lista de pedidos de reabastecimento com paginação e filtro por estado
    public function restock(): void {
        $this->checkAccess();
        $db     = $this->db();
        $statusValidos = ['', 'pendente', 'aprovado', 'recebido', 'cancelado', 'rejeitado'];
        $status = in_array($_GET['status'] ?? '', $statusValidos) ? ($_GET['status'] ?? '') : '';
        $p      = max(1, (int)($_GET['p'] ?? 1));
        $limit  = 20;

        $where  = $status ? 'WHERE rp.status = ?' : '';
        $params = $status ? [$status] : [];

        $countSt = $db->prepare("SELECT COUNT(*) FROM restock_pedidos rp $where");
        $countSt->execute($params);
        $total        = (int)$countSt->fetchColumn();
        $totalPaginas = (int)ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $pedidos = $db->prepare(
            "SELECT rp.*, p.titulo, p.stock AS stock_atual
             FROM restock_pedidos rp
             JOIN produtos p ON p.id = rp.produto_id
             $where
             ORDER BY rp.criado_em DESC
             LIMIT $limit OFFSET $offset"
        );
        $pedidos->execute($params);
        $pedidos = $pedidos->fetchAll();

        $this->render('restock/index', compact('pedidos', 'total', 'totalPaginas', 'p', 'status'));
    }

    // formulário para criar novo pedido de restock
    public function criarRestockForm(): void {
        $this->checkAccess();
        $db = $this->db();
        $categorias = $db->query("SELECT id, titulo FROM categorias ORDER BY titulo")->fetchAll();
        $subcategorias = $db->query("SELECT id, categoria_id, titulo FROM subcategorias ORDER BY titulo")->fetchAll();
        $produtos = $db->query("
            SELECT p.id, p.titulo, p.stock, p.stock_minimo, p.categoria_id, p.subcategoria_id
            FROM produtos p WHERE p.ativo=1 ORDER BY p.titulo
        ")->fetchAll();
        $errors = [];
        $this->render('restock/form', compact('categorias', 'subcategorias', 'produtos', 'errors'));
    }

    // guarda um novo pedido de restock submetido pelo formulário
    public function guardarRestock(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $errors = [];

        $produtoId          = (int)($_POST['produto_id'] ?? 0);
        $qtPedida           = (int)($_POST['qt_pedida'] ?? 0);
        $precoUnitario      = (float)($_POST['preco_unitario'] ?? 0);
        $fornecedor         = trim($_POST['fornecedor'] ?? '');
        $dataEntregaEstimada = trim($_POST['data_entrega_estimada'] ?? '');

        if (!$produtoId) $errors[] = 'Selecciona um produto.';
        if ($qtPedida < 1) $errors[] = 'A quantidade tem de ser pelo menos 1.';

        if ($errors) {
            $categorias    = $db->query("SELECT id, titulo FROM categorias ORDER BY titulo")->fetchAll();
            $subcategorias = $db->query("SELECT id, categoria_id, titulo FROM subcategorias ORDER BY titulo")->fetchAll();
            $produtos      = $db->query(
                "SELECT p.id, p.titulo, p.stock, p.stock_minimo, p.categoria_id, p.subcategoria_id FROM produtos p WHERE p.ativo=1 ORDER BY p.titulo"
            )->fetchAll();
            $this->render('restock/form', compact('categorias', 'subcategorias', 'produtos', 'errors'));
            return;
        }

        $total = ($precoUnitario > 0) ? round($qtPedida * $precoUnitario, 2) : null;

        $db->prepare(
            "INSERT INTO restock_pedidos (produto_id, qt_pedida, preco_unitario, total, fornecedor, data_entrega_estimada, status, criado_por)
             VALUES (?, ?, ?, ?, ?, ?, 'pendente', ?)"
        )->execute([
            $produtoId,
            $qtPedida,
            $precoUnitario ?: null,
            $total,
            $fornecedor ?: null,
            $dataEntregaEstimada ?: null,
            currentUserId(),
        ]);

        auditLog('restock_criar', 'restock_pedidos', (int)$db->lastInsertId());
        redirect(BASE_URL . '/painel/restock?saved=1');
    }

    // página de revisão — gerente vê detalhes, pode modificar e aprovar/rejeitar
    public function reverRestockForm(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        if (!hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN) && !hasDept(DEPT_ARMAZEM)) {
            http_response_code(403); exit('Sem permissão.');
        }
        $db     = $this->db();
        $pedido = $db->prepare("
            SELECT r.*, p.titulo, p.stock, COALESCE(p.preco_promo, p.preco) AS preco_venda,
                   u.nome AS criado_por_nome
            FROM restock_pedidos r
            JOIN produtos p ON p.id = r.produto_id
            JOIN utilizadores u ON u.id = r.criado_por
            WHERE r.id = ?
        ");
        $pedido->execute([$id]);
        $pedido = $pedido->fetch();
        if (!$pedido || $pedido['status'] !== 'pendente') {
            redirect(BASE_URL . '/painel/restock');
            return;
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyCsrfToken($_POST['csrf_token'] ?? '');
            $qtAprovada    = (int)($_POST['qt_aprovada'] ?? $pedido['qt_pedida']);
            $precoAprovado = (float)str_replace(',', '.', $_POST['preco_aprovado'] ?? '');
            $notas         = trim($_POST['notas_gerente'] ?? '');
            $sugestaoPreco = (float)str_replace(',', '.', $_POST['sugestao_preco_venda'] ?? '');

            if ($qtAprovada < 1) $errors[] = 'Quantidade aprovada tem de ser pelo menos 1.';

            if (!$errors) {
                $db->prepare("
                    UPDATE restock_pedidos SET
                        status='aprovado', aprovado_por=?, aprovado_em=NOW(),
                        qt_aprovada=?, preco_aprovado=?, notas_gerente=?, sugestao_preco_venda=?
                    WHERE id=? AND status='pendente'
                ")->execute([
                    currentUserId(), $qtAprovada,
                    $precoAprovado ?: null, $notas ?: null,
                    $sugestaoPreco ?: null, $id
                ]);
                auditLog('restock_aprovar', 'restock_pedidos', $id);
                redirect(BASE_URL . '/painel/restock?aprovado=1');
                return;
            }
        }
        $this->render('restock/rever', compact('pedido', 'errors'));
    }

    // aprovacao direta da lista — sem modificacoes, usa valores originais do pedido
    public function aprovarRestockDireto(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        if (!hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN) && !hasDept(DEPT_ARMAZEM)) {
            http_response_code(403); exit('Sem permissao.');
        }
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->db()->prepare("
            UPDATE restock_pedidos SET status='aprovado', aprovado_por=?, aprovado_em=NOW()
            WHERE id=? AND status='pendente'
        ")->execute([currentUserId(), $id]);
        auditLog('restock_aprovar', 'restock_pedidos', $id);
        redirect(BASE_URL . '/painel/restock?aprovado=1');
    }

    // rejeitar pedido pendente
    public function rejeitarRestock(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        if (!hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN) && !hasDept(DEPT_ARMAZEM)) {
            http_response_code(403); exit('Sem permissão.');
        }
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $notas = trim($_POST['notas_gerente'] ?? '');
        $this->db()->prepare("
            UPDATE restock_pedidos SET status='rejeitado', aprovado_por=?, aprovado_em=NOW(), notas_gerente=?
            WHERE id=? AND status='pendente'
        ")->execute([currentUserId(), $notas ?: null, $id]);
        auditLog('restock_rejeitar', 'restock_pedidos', $id);
        redirect(BASE_URL . '/painel/restock?rejeitado=1');
    }

    // armazém marca como recebido — incrementa o stock do produto automaticamente
    public function receberRestock(int $id): void {
        $this->checkAccess();
        if (!hasDept(DEPT_ARMAZEM) && !hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            http_response_code(403); exit('Sem permissão.');
        }
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();

        // lê o pedido para saber a quantidade e o produto
        $pedido = $db->prepare("SELECT * FROM restock_pedidos WHERE id=? AND status='aprovado' LIMIT 1");
        $pedido->execute([$id]);
        $pedido = $pedido->fetch();

        if (!$pedido) {
            redirect(BASE_URL . '/painel/restock');
            return;
        }

        // marca como recebido e actualiza o stock do produto numa transaccao
        $db->beginTransaction();
        $db->prepare(
            "UPDATE restock_pedidos SET status='recebido', recebido_em=NOW() WHERE id=?"
        )->execute([$id]);
        $qtReal = $pedido['qt_aprovada'] ?? $pedido['qt_pedida'];
        $db->prepare(
            "UPDATE produtos SET stock = stock + ? WHERE id=?"
        )->execute([$qtReal, $pedido['produto_id']]);
        $db->commit();

        // se o stock voltou ao normal, limpa os alertas pendentes para este produto
        $novoProd = $db->prepare('SELECT stock, stock_minimo FROM produtos WHERE id=? LIMIT 1');
        $novoProd->execute([$pedido['produto_id']]);
        $np = $novoProd->fetch();
        if ($np && $np['stock'] > $np['stock_minimo']) {
            $db->prepare('DELETE FROM stock_alertas WHERE produto_id=?')->execute([$pedido['produto_id']]);
        }

        auditLog('restock_receber', 'restock_pedidos', $id);
        redirect(BASE_URL . '/painel/restock');
    }

    // upload da fatura do distribuidor — so apos pedido recebido
    public function uploadFaturaRestock(int $id): void {
        $this->checkAccess();
        if (!hasDept(DEPT_ARMAZEM) && !hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            http_response_code(403); exit('Sem permissao.');
        }
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $pedido = $db->prepare("SELECT id FROM restock_pedidos WHERE id=? AND status='recebido' LIMIT 1");
        $pedido->execute([$id]);
        if (!$pedido->fetch()) { redirect(BASE_URL . '/painel/restock'); return; }

        if (empty($_FILES['fatura']['tmp_name'])) {
            redirect(BASE_URL . '/painel/restock?fatura_erro=1');
            return;
        }
        $allowed = ['application/pdf', 'image/jpeg', 'image/png'];
        $mime    = mime_content_type($_FILES['fatura']['tmp_name']);
        if (!in_array($mime, $allowed)) {
            redirect(BASE_URL . '/painel/restock?fatura_erro=1');
            return;
        }
        $ext  = $mime === 'application/pdf' ? 'pdf' : ($mime === 'image/png' ? 'png' : 'jpg');
        $nome = 'restock_' . $id . '_' . time() . '.' . $ext;
        $dest = BASE_PATH . '/uploads/faturas_restock/';
        if (!is_dir($dest)) mkdir($dest, 0755, true);
        if (move_uploaded_file($_FILES['fatura']['tmp_name'], $dest . $nome)) {
            $db->prepare("UPDATE restock_pedidos SET fatura_path=? WHERE id=?")->execute(['faturas_restock/' . $nome, $id]);
            auditLog('restock_fatura', 'restock_pedidos', $id);
        }
        redirect(BASE_URL . '/painel/restock?fatura_ok=1');
    }

    // cancela um pedido pendente — só armazém e gerente_geral/admin
    public function cancelarRestock(int $id): void {
        $this->checkAccess();
        if (!hasDept(DEPT_ARMAZEM) && !hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            http_response_code(403); exit('Sem permissão.');
        }
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();

        $db->prepare(
            "UPDATE restock_pedidos SET status='cancelado' WHERE id=? AND status='pendente'"
        )->execute([$id]);

        auditLog('restock_cancelar', 'restock_pedidos', $id);
        redirect(BASE_URL . '/painel/restock');
    }

    // social media

    // lista de posts sociais com paginação e filtro por plataforma
    public function socialPosts(): void {
        $this->checkMarketing();
        $db         = $this->db();
        $plataformasValidas = ['', 'instagram', 'tiktok', 'x', 'facebook'];
        $plataforma = in_array($_GET['plataforma'] ?? '', $plataformasValidas) ? ($_GET['plataforma'] ?? '') : '';
        $p          = max(1, (int)($_GET['p'] ?? 1));
        $limit      = 20;

        $where  = $plataforma ? 'WHERE sp.plataforma = ?' : '';
        $params = $plataforma ? [$plataforma] : [];

        $countSt = $db->prepare("SELECT COUNT(*) FROM social_posts sp $where");
        $countSt->execute($params);
        $total        = (int)$countSt->fetchColumn();
        $totalPaginas = (int)ceil($total / $limit);
        $offset       = ($p - 1) * $limit;

        $posts = $db->prepare(
            "SELECT sp.*, u.nome AS criado_por
             FROM social_posts sp
             LEFT JOIN utilizadores u ON u.id = sp.user_id
             $where
             ORDER BY sp.created_at DESC
             LIMIT $limit OFFSET $offset"
        );
        $posts->execute($params);
        $posts = $posts->fetchAll();

        $this->render('social/index', compact('posts', 'total', 'totalPaginas', 'p', 'plataforma'));
    }

    // formulário para criar post social
    public function criarSocialForm(): void {
        $this->checkMarketing();
        $post   = null;
        $errors = [];
        $this->render('social/form', compact('post', 'errors'));
    }

    // formulário para editar post social existente
    public function editarSocialForm(int $id): void {
        $this->checkMarketing();
        $post = $this->db()->prepare("SELECT * FROM social_posts WHERE id=? LIMIT 1");
        $post->execute([$id]);
        $post   = $post->fetch() ?: null;
        $errors = [];
        if (!$post) { redirect(BASE_URL . '/painel/social'); return; }
        $this->render('social/form', compact('post', 'errors'));
    }

    // guarda um post social (criação ou edição)
    public function guardarSocial(?int $id = null): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $errors = [];

        $plataforma         = trim($_POST['plataforma'] ?? '');
        $status             = trim($_POST['status'] ?? 'rascunho');
        $titulo             = trim($_POST['titulo'] ?? '');
        $legenda            = trim($_POST['legenda'] ?? '');
        $urlPost            = trim($_POST['url_post'] ?? '');
        $dataPublicacao     = trim($_POST['data_publicacao'] ?? '');
        $tipoConteudo       = trim($_POST['tipo_conteudo'] ?? 'post');
        $primeiroComentario = trim($_POST['primeiro_comentario'] ?? '');

        // 'agora' é opção UI — converte para 'programado' e activa envio imediato
        $publishNow = ($status === 'agora');
        if ($publishNow) $status = 'programado';

        $plataformasValidas = ['instagram', 'tiktok', 'x', 'facebook'];
        // 'erro' não é seleccionável no form — só setado pelo cron/sincronizar
        $statusValidos = ['rascunho', 'programado', 'publicado'];

        if (!in_array($plataforma, $plataformasValidas)) $errors[] = 'Plataforma inválida.';
        if (!in_array($status, $statusValidos))           $errors[] = 'Estado inválido.';
        if (!$titulo)                                     $errors[] = 'O título é obrigatório.';
        if (!$legenda)                                    $errors[] = 'A legenda é obrigatória.';
        if ($status === 'programado' && !$publishNow && !$dataPublicacao) $errors[] = 'Data de publicação obrigatória para posts programados.';

        // upload de imagem/vídeo
        $imagem = null;
        if (!empty($_FILES['media']['name'])) {
            require_once BASE_PATH . '/includes/upload.php';
            $uploadErr = null;
            $imagem    = handleUploadMedia('media', 'social', $uploadErr);
            if ($uploadErr) $errors[] = $uploadErr;
        }

        if ($errors) {
            $post = null;
            if ($id) {
                $st = $db->prepare("SELECT * FROM social_posts WHERE id=? LIMIT 1");
                $st->execute([$id]);
                $post = $st->fetch() ?: null;
            }
            $this->render('social/form', compact('post', 'errors'));
            return;
        }

        // Buffer: cancela agendamento anterior se mudou plataforma/data/legenda/imagem
        $bufferPostId = null;
        if ($id) {
            $stOld = $db->prepare("SELECT * FROM social_posts WHERE id=? LIMIT 1");
            $stOld->execute([$id]);
            $old = $stOld->fetch() ?: [];
            $bufferPostId = $old['buffer_post_id'] ?? null;

            $mudou = $bufferPostId && $old['status'] === 'programado' && (
                $old['plataforma']      !== $plataforma ||
                $old['legenda']         !== $legenda    ||
                $old['data_publicacao'] !== $dataPublicacao ||
                $imagem !== null
            );
            if ($mudou) {
                require_once BASE_PATH . '/includes/buffer.php';
                $apiKey = decryptVal($db->query("SELECT valor FROM configuracoes WHERE chave='buffer_api_key' LIMIT 1")->fetchColumn() ?: '');
                if ($apiKey) bufferDeletePost($bufferPostId, $apiKey);
                $bufferPostId = null;
            }
        }

        // Envia ao Buffer se for programado e ainda não tiver buffer_post_id
        if ($status === 'programado' && !$bufferPostId) {
            require_once BASE_PATH . '/includes/buffer.php';
            $configs = $db->query(
                "SELECT chave, valor FROM configuracoes WHERE chave LIKE 'buffer_%'"
            )->fetchAll(PDO::FETCH_KEY_PAIR);

            $apiKey    = decryptVal($configs['buffer_api_key'] ?? '');
            $channelId = decryptVal($configs['buffer_channel_' . $plataforma] ?? '');

            if ($apiKey && $channelId) {
                $mediaExistente = $imagem;
                if (!$mediaExistente && $id) {
                    $stImg = $db->prepare("SELECT imagem FROM social_posts WHERE id=? LIMIT 1");
                    $stImg->execute([$id]);
                    $mediaExistente = $stImg->fetchColumn() ?: null;
                }
                $mediaUrl = $mediaExistente ? BASE_URL . '/uploads/' . $mediaExistente : null;

                $bufferPostId = bufferCreatePost($channelId, $plataforma, $legenda, $dataPublicacao, $tipoConteudo, $apiKey, $mediaUrl, $titulo, $publishNow, $primeiroComentario ?: null);
            }
        }

        if ($id) {
            if ($imagem) {
                $curImg = $db->prepare("SELECT imagem FROM social_posts WHERE id=? LIMIT 1");
                $curImg->execute([$id]);
                $oldImg = $curImg->fetchColumn();
                if ($oldImg) { $p = BASE_PATH . '/uploads/' . $oldImg; if (file_exists($p)) unlink($p); }
            }
            $imgSql   = $imagem ? ', imagem=?' : '';
            $imgParam = $imagem ? [$imagem] : [];
            $params   = array_merge(
                [$plataforma, $tipoConteudo, $status, $titulo, $legenda, $primeiroComentario ?: null, $urlPost ?: null, $dataPublicacao ?: null, $bufferPostId],
                $imgParam, [$id]
            );
            $db->prepare(
                "UPDATE social_posts SET plataforma=?,tipo_conteudo=?,status=?,titulo=?,legenda=?,primeiro_comentario=?,url_post=?,data_publicacao=?,buffer_post_id=?$imgSql WHERE id=?"
            )->execute($params);
            auditLog('social_editar', 'social_posts', $id);
        } else {
            $db->prepare(
                "INSERT INTO social_posts (plataforma,tipo_conteudo,status,titulo,legenda,primeiro_comentario,url_post,data_publicacao,imagem,user_id,buffer_post_id)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)"
            )->execute([
                $plataforma, $tipoConteudo, $status, $titulo, $legenda, $primeiroComentario ?: null,
                $urlPost ?: null, $dataPublicacao ?: null,
                $imagem, currentUserId(), $bufferPostId,
            ]);
            auditLog('social_criar', 'social_posts', (int)$db->lastInsertId());
        }

        redirect(BASE_URL . '/painel/social?saved=1');
    }

    // sincroniza todos os posts programados cuja data já passou (equivalente ao cron manual)
    public function sincronizarTodosSocial(): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();

        require_once BASE_PATH . '/includes/buffer.php';
        $apiKey = decryptVal($db->query("SELECT valor FROM configuracoes WHERE chave='buffer_api_key' LIMIT 1")->fetchColumn() ?: '');

        if (!$apiKey) {
            setFlash('error', 'Chave API do Buffer não configurada.');
            redirect(BASE_URL . '/painel/social');
            return;
        }

        $posts = $db->query(
            "SELECT id, buffer_post_id FROM social_posts
             WHERE status IN ('programado','erro')
               AND data_publicacao <= NOW()
               AND buffer_post_id IS NOT NULL"
        )->fetchAll();

        if (!$posts) {
            setFlash('info', 'Nenhum post para sincronizar.');
            redirect(BASE_URL . '/painel/social');
            return;
        }

        $atualizados = 0;
        foreach ($posts as $post) {
            $bufferStatus = bufferGetPostStatus($post['buffer_post_id'], $apiKey);
            if (!$bufferStatus) continue;
            $newStatus = bufferStatusToHexcore($bufferStatus);
            if ($newStatus === 'programado') continue;
            $db->prepare("UPDATE social_posts SET status=? WHERE id=?")->execute([$newStatus, $post['id']]);
            auditLog('social_sincronizar', 'social_posts', $post['id']);
            $atualizados++;
        }

        setFlash('success', $atualizados > 0
            ? "$atualizados post(s) sincronizado(s) com o Buffer."
            : 'Nenhum post foi actualizado (ainda pendentes no Buffer).');
        redirect(BASE_URL . '/painel/social');
    }

    // sincroniza o status de um post individual com o Buffer (botão por linha)
    public function sincronizarSocial(int $id): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db   = $this->db();
        $stmt = $db->prepare("SELECT * FROM social_posts WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $post = $stmt->fetch();

        if (!$post || empty($post['buffer_post_id'])) {
            redirect(BASE_URL . '/painel/social');
            return;
        }

        require_once BASE_PATH . '/includes/buffer.php';
        $apiKey = decryptVal($db->query("SELECT valor FROM configuracoes WHERE chave='buffer_api_key' LIMIT 1")->fetchColumn() ?: '');

        if ($apiKey) {
            $bufferStatus = bufferGetPostStatus($post['buffer_post_id'], $apiKey);
            if ($bufferStatus) {
                $newStatus = bufferStatusToHexcore($bufferStatus);
                $db->prepare("UPDATE social_posts SET status=? WHERE id=?")->execute([$newStatus, $id]);
                auditLog('social_sincronizar', 'social_posts', $id);
            }
        }

        redirect(BASE_URL . '/painel/social');
    }

    // elimina um post social (e cancela no Buffer se ainda estiver programado)
    public function eliminarSocial(int $id): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db   = $this->db();
        $stmt = $db->prepare("SELECT buffer_post_id, status, imagem FROM social_posts WHERE id=? LIMIT 1");
        $stmt->execute([$id]);
        $post = $stmt->fetch();

        if ($post && $post['buffer_post_id'] && $post['status'] === 'programado') {
            require_once BASE_PATH . '/includes/buffer.php';
            $apiKey = decryptVal($db->query("SELECT valor FROM configuracoes WHERE chave='buffer_api_key' LIMIT 1")->fetchColumn() ?: '');
            if ($apiKey) bufferDeletePost($post['buffer_post_id'], $apiKey);
        }

        if ($post && !empty($post['imagem'])) {
            $p = BASE_PATH . '/uploads/' . $post['imagem'];
            if (file_exists($p)) unlink($p);
        }
        $db->prepare("DELETE FROM social_posts WHERE id=?")->execute([$id]);
        auditLog('social_eliminar', 'social_posts', $id);
        redirect(BASE_URL . '/painel/social');
    }

    // marcas

    public function marcas(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $db = $this->db();
        $marcas = $db->query("
            SELECT m.*, COUNT(p.id) AS total_produtos
            FROM marcas m LEFT JOIN produtos p ON p.marca_id=m.id
            GROUP BY m.id ORDER BY m.ordem, m.nome
        ")->fetchAll();
        $this->render('marcas/index', compact('marcas'));
    }

    public function criarMarcaForm(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $this->render('marcas/form', ['marca' => null, 'errors' => []]);
    }

    public function editarMarcaForm(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        $st = $this->db()->prepare("SELECT * FROM marcas WHERE id=?");
        $st->execute([$id]);
        $marca = $st->fetch();
        if (!$marca) { http_response_code(404); require BASE_PATH . '/views/errors/404.php'; exit; }
        $this->render('marcas/form', ['marca' => $marca, 'errors' => []]);
    }

    public function guardarMarca(?int $id = null): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $errors = [];

        $nome         = trim($_POST['nome']    ?? '');
        $website      = trim($_POST['website'] ?? '');
        $ordem        = (int)($_POST['ordem']  ?? 0);
        $ativo        = isset($_POST['ativo'])        ? 1 : 0;
        $mostrar_nome = isset($_POST['mostrar_nome']) ? 1 : 0;
        $clicavel     = isset($_POST['clicavel'])     ? 1 : 0;

        if (!$nome) $errors[] = 'Nome obrigatório.';
        $errors = array_merge($errors, validateMaxLength($_POST, ['nome' => 100, 'website' => 255]));

        $logo    = null;
        $logoErr = null;
        if (!empty($_FILES['logo']['name'])) {
            require_once BASE_PATH . '/includes/upload.php';
            $logo = handleUpload('logo', 'marcas', $logoErr);
            if ($logoErr) $errors[] = $logoErr;
        }

        if ($errors) {
            $marca = $id ? ['id' => $id] + $_POST : null;
            $this->render('marcas/form', ['marca' => $marca, 'errors' => $errors]);
            return;
        }

        if ($id && isset($_POST['del_logo'])) {
            $cur = $db->prepare("SELECT logo FROM marcas WHERE id=? LIMIT 1");
            $cur->execute([$id]);
            $curLogo = $cur->fetchColumn();
            if ($curLogo && !$logo) {
                $path = BASE_PATH . '/uploads/' . $curLogo;
                if (file_exists($path)) unlink($path);
                $db->prepare("UPDATE marcas SET logo=NULL WHERE id=?")->execute([$id]);
            } elseif ($curLogo && $logo) {
                $path = BASE_PATH . '/uploads/' . $curLogo;
                if (file_exists($path)) unlink($path);
            }
        }

        if ($id) {
            $sql    = "UPDATE marcas SET nome=?,website=?,ordem=?,ativo=?,mostrar_nome=?,clicavel=?";
            $params = [$nome, $website ?: null, $ordem, $ativo, $mostrar_nome, $clicavel];
            if ($logo) { $sql .= ",logo=?"; $params[] = $logo; }
            $sql .= " WHERE id=?"; $params[] = $id;
            $db->prepare($sql)->execute($params);
            auditLog('marca_edit', 'marcas', $id);
        } else {
            $db->prepare("INSERT INTO marcas (nome,website,logo,ordem,ativo,mostrar_nome,clicavel) VALUES (?,?,?,?,?,?,?)")
               ->execute([$nome, $website ?: null, $logo, $ordem, $ativo, $mostrar_nome, $clicavel]);
            $id = (int)$db->lastInsertId();
            auditLog('marca_create', 'marcas', $id);
        }

        setFlash('success', 'Marca guardada.');
        redirect(BASE_URL . '/painel/marcas');
    }

    public function eliminarMarca(int $id): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();
        $st = $db->prepare("SELECT logo FROM marcas WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $marca = $st->fetch();
        if (!$marca) { redirect(BASE_URL . '/painel/marcas'); return; }
        if ($marca['logo']) {
            $path = BASE_PATH . '/uploads/' . $marca['logo'];
            if (file_exists($path)) unlink($path);
        }
        $db->prepare("DELETE FROM marcas WHERE id=?")->execute([$id]);
        auditLog('marca_eliminar', 'marcas', $id);
        setFlash('success', 'Marca eliminada.');
        redirect(BASE_URL . '/painel/marcas');
    }

    // ============================================================
    // CÓDIGOS DE DESCONTO
    // ============================================================

    public function descontos(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $codigos = $this->db()->query("SELECT * FROM codigos_desconto ORDER BY id DESC")->fetchAll();
        $this->render('descontos/index', ['codigos' => $codigos]);
    }

    public function criarDescontoForm(): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $this->render('descontos/form', ['codigo' => null, 'errors' => []]);
    }

    public function editarDescontoForm(int $id): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        $st = $this->db()->prepare("SELECT * FROM codigos_desconto WHERE id=?");
        $st->execute([$id]);
        $codigo = $st->fetch();
        if (!$codigo) { http_response_code(404); exit('Não encontrado.'); }
        $this->render('descontos/form', ['codigo' => $codigo, 'errors' => []]);
    }

    public function guardarDesconto(?int $id = null): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $errors = [];

        $codigo            = strtoupper(trim($_POST['codigo'] ?? ''));
        $tipo              = in_array($_POST['tipo'] ?? '', ['percentagem','valor']) ? $_POST['tipo'] : 'percentagem';
        $desconto          = (float)($_POST['desconto'] ?? 0);
        $usos_max          = $_POST['usos_max'] !== '' ? (int)$_POST['usos_max'] : null;
        $usos_max_conta    = $_POST['usos_max_por_conta'] !== '' ? (int)$_POST['usos_max_por_conta'] : null;
        $validade          = $_POST['validade'] ?: null;
        $ativo             = isset($_POST['ativo']) ? 1 : 0;

        if (!$codigo)          $errors[] = 'Código obrigatório.';
        if (!preg_match('/^[A-Z0-9_-]+$/', $codigo)) $errors[] = 'Código só pode ter letras maiúsculas, números, _ e -.';
        if ($desconto <= 0)    $errors[] = 'Desconto tem de ser maior que zero.';
        if ($tipo === 'percentagem' && $desconto > 100) $errors[] = 'Percentagem não pode ser superior a 100.';

        if (!$errors) {
            if ($id) {
                $db->prepare("UPDATE codigos_desconto SET codigo=?,tipo=?,desconto=?,usos_max=?,usos_max_por_conta=?,validade=?,ativo=? WHERE id=?")
                   ->execute([$codigo, $tipo, $desconto, $usos_max, $usos_max_conta, $validade, $ativo, $id]);
                auditLog('desconto_edit', 'codigos_desconto', $id);
            } else {
                $db->prepare("INSERT INTO codigos_desconto (codigo,tipo,desconto,usos_max,usos_max_por_conta,validade,ativo) VALUES (?,?,?,?,?,?,?)")
                   ->execute([$codigo, $tipo, $desconto, $usos_max, $usos_max_conta, $validade, $ativo]);
                auditLog('desconto_create', 'codigos_desconto', (int)$db->lastInsertId());
            }
            setFlash('success', 'Código guardado.');
            redirect(BASE_URL . '/painel/descontos');
        }

        $codigoData = $id ? array_merge(['id' => $id], $_POST) : null;
        $this->render('descontos/form', ['codigo' => $codigoData, 'errors' => $errors]);
    }

    public function eliminarDesconto(int $id): void {
        $this->checkAccess(ROLE_GERENTE_GERAL);
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->db()->prepare("DELETE FROM codigos_desconto WHERE id=?")->execute([$id]);
        auditLog('desconto_eliminar', 'codigos_desconto', $id);
        setFlash('success', 'Código eliminado.');
        redirect(BASE_URL . '/painel/descontos');
    }

    // slides da homepage

    public function slides(): void {
        $this->checkMarketing();
        $slides = $this->db()->query("SELECT * FROM slides ORDER BY ordem ASC, id ASC")->fetchAll();
        $this->render('slides/index', compact('slides'));
    }

    public function criarSlideForm(): void {
        $this->checkMarketing();
        $slide  = null;
        $errors = [];
        $this->render('slides/form', compact('slide', 'errors'));
    }

    public function editarSlideForm(int $id): void {
        $this->checkMarketing();
        $st = $this->db()->prepare("SELECT * FROM slides WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $slide  = $st->fetch() ?: null;
        $errors = [];
        if (!$slide) { redirect(BASE_URL . '/painel/slides'); return; }
        $this->render('slides/form', compact('slide', 'errors'));
    }

    public function guardarSlide(?int $id = null): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = $this->db();
        $errors = [];

        $nome       = trim($_POST['nome']        ?? '');
        $subtitulo  = trim($_POST['subtitulo']   ?? '');
        $link       = trim($_POST['link']        ?? '');
        $textoBotao = trim($_POST['texto_botao'] ?? '');
        $ordem      = (int)($_POST['ordem']      ?? 0);
        $ativo      = isset($_POST['ativo']) ? 1 : 0;

        if (!$nome) $errors[] = 'O nome do slide é obrigatório.';

        $imagem = null;
        if (!empty($_FILES['imagem']['name'])) {
            require_once BASE_PATH . '/includes/upload.php';
            $uploadErr = null;
            $imagem    = handleUpload('imagem', 'slides', $uploadErr);
            if ($uploadErr) $errors[] = $uploadErr;
        } elseif (!$id) {
            $errors[] = 'A imagem é obrigatória.';
        }

        if ($errors) {
            $slide = null;
            if ($id) {
                $st = $db->prepare("SELECT * FROM slides WHERE id=? LIMIT 1");
                $st->execute([$id]);
                $slide = $st->fetch() ?: null;
            }
            $this->render('slides/form', compact('slide', 'errors'));
            return;
        }

        if ($id) {
            if ($imagem) {
                $curImg = $db->prepare("SELECT imagem FROM slides WHERE id=? LIMIT 1");
                $curImg->execute([$id]);
                $oldImg = $curImg->fetchColumn();
                if ($oldImg) { $p = BASE_PATH . '/uploads/' . $oldImg; if (file_exists($p)) unlink($p); }
            }
            $imgSql   = $imagem ? ', imagem=?' : '';
            $imgParam = $imagem ? [$imagem] : [];
            $params   = array_merge([$nome, $subtitulo ?: null, $link ?: null, $textoBotao ?: null, $ordem, $ativo], $imgParam, [$id]);
            $db->prepare(
                "UPDATE slides SET nome=?,subtitulo=?,link=?,texto_botao=?,ordem=?,ativo=?$imgSql WHERE id=?"
            )->execute($params);
            auditLog('slide_editar', 'slides', $id);
        } else {
            $db->prepare(
                "INSERT INTO slides (nome,subtitulo,imagem,link,texto_botao,ordem,ativo) VALUES (?,?,?,?,?,?,?)"
            )->execute([$nome, $subtitulo ?: null, $imagem, $link ?: null, $textoBotao ?: null, $ordem, $ativo]);
            auditLog('slide_criar', 'slides', (int)$db->lastInsertId());
        }

        setFlash('success', $id ? 'Slide atualizado.' : 'Slide criado com sucesso.');
        redirect(BASE_URL . '/painel/slides');
    }

    public function toggleSlide(int $id): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $this->db()->prepare("UPDATE slides SET ativo = 1 - ativo WHERE id=?")->execute([$id]);
        auditLog('slide_toggle', 'slides', $id);
        redirect(BASE_URL . '/painel/slides');
    }

    public function eliminarSlide(int $id): void {
        $this->checkMarketing();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db = $this->db();
        $st = $db->prepare("SELECT imagem FROM slides WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $slide = $st->fetch();
        if ($slide && $slide['imagem']) {
            require_once BASE_PATH . '/includes/upload.php';
            deleteUpload($slide['imagem']);
        }
        $db->prepare("DELETE FROM slides WHERE id=?")->execute([$id]);
        auditLog('slide_eliminar', 'slides', $id);
        setFlash('success', 'Slide eliminado.');
        redirect(BASE_URL . '/painel/slides');
    }

    public function cleanup(): void {
        $this->checkAccess(ROLE_ADMIN);
        verifyCsrfToken($_POST['csrf_token'] ?? '');

        require_once BASE_PATH . '/includes/cleanup.php';
        $result = runCleanup();

        setFlash('success', "Limpeza concluída: {$result['encomendas']} encomenda(s) cancelada(s), {$result['reparacoes']} pedido(s) e {$result['contas']} conta(s) removidos.");
        redirect(BASE_URL . '/painel/configuracoes');
    }

    public function mensagens(): void {
        $this->checkAccess(ROLE_GERENTE);
        $db          = $this->db();
        $mensagens   = $db->query("SELECT * FROM contactos ORDER BY status ASC, created_at DESC")->fetchAll();
        $totalNovas  = $db->query("SELECT COUNT(*) FROM contactos WHERE status = 'nova'")->fetchColumn();
        $pageTitle   = 'Mensagens';
        require BASE_PATH . '/views/painel/mensagens/index.php';
    }

    public function mensagemDetalhe(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        $db   = $this->db();
        $stmt = $db->prepare("
            SELECT c.*, u.nome as user_nome
            FROM contactos c
            LEFT JOIN utilizadores u ON u.id = c.user_id
            WHERE c.id = ? LIMIT 1
        ");
        $stmt->execute([$id]);
        $mensagem = $stmt->fetch();
        if (!$mensagem) { http_response_code(404); exit('Mensagem não encontrada.'); }

        $pageTitle = 'Mensagem #' . $id;
        require BASE_PATH . '/views/painel/mensagens/detalhe.php';
    }

    public function responderMensagem(int $id): void {
        $this->checkAccess(ROLE_GERENTE);
        verifyCsrfToken($_POST['csrf_token'] ?? '');

        $db   = $this->db();
        $stmt = $db->prepare("SELECT * FROM contactos WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $msg = $stmt->fetch();
        if (!$msg || $msg['status'] === 'respondida') redirect(BASE_URL . '/painel/mensagens');

        $resposta = trim($_POST['resposta'] ?? '');
        if (empty($resposta)) {
            setFlash('danger', 'A resposta não pode estar vazia.');
            redirect(BASE_URL . '/painel/mensagens/' . $id);
        }

        require_once BASE_PATH . '/includes/email.php';

        $corpo = '
        <div style="font-family:sans-serif;max-width:560px;margin:0 auto;padding:2rem;">
          <h2 style="font-family:\'Rajdhani\',sans-serif;color:#00E5FF;margin:0 0 .5rem;">HEXCORE</h2>
          <p style="color:#888;font-size:.85rem;margin:0 0 1.5rem;">Resposta ao teu contacto</p>
          <p style="font-size:.9rem;margin:0 0 1rem;">Olá <strong>' . htmlspecialchars($msg['nome']) . '</strong>,</p>
          <div style="padding:1rem 1.2rem;background:#f5f5f5;border-left:3px solid #00E5FF;border-radius:0 6px 6px 0;font-size:.92rem;line-height:1.7;white-space:pre-wrap;">'
            . htmlspecialchars($resposta) .
          '</div>
          <hr style="border:none;border-top:1px solid #eee;margin:1.5rem 0;">
          <p style="color:#aaa;font-size:.78rem;margin:0;">Em resposta à tua mensagem de ' . date('d/m/Y', strtotime($msg['created_at'])) . ' — assunto: <em>' . htmlspecialchars($msg['assunto']) . '</em></p>
          <p style="color:#aaa;font-size:.78rem;margin:.5rem 0 0;">HEXCORE · ' . LOJA_MORADA . '</p>
        </div>';

        sendMail($msg['email'], 'Re: ' . $msg['assunto'] . ' — HEXCORE', $corpo);

        $db->prepare("UPDATE contactos SET status = 'respondida', resposta = ?, respondido_em = NOW(), respondido_por = ? WHERE id = ?")
           ->execute([$resposta, currentUserId(), $id]);

        auditLog('contacto_respondido', 'contactos', $id);
        setFlash('success', 'Resposta enviada para ' . $msg['email'] . '.');
        redirect(BASE_URL . '/painel/mensagens/' . $id);
    }
}
