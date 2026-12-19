<?php
// ============================================================
// ContaController.php — área privada do cliente
// tudo o que é /conta/* passa por aqui
// todas as funções têm requireLogin() — sem login sem acesso
// ============================================================

require_once BASE_PATH . '/models/Produto.php';

class ContaController {

    // dashboard da conta — resumo das últimas actividades
    public function index(): void {
        requireLogin();
        $db  = getDB();
        $uid = currentUserId();

        // se a sessão ainda diz não verificado, re-confirma na BD — cobre o caso de o utilizador
        // ter clicado o link noutro browser ou dispositivo e voltar aqui sem re-fazer login
        if (!currentUser()['email_verificado']) {
            $row = $db->prepare('SELECT email_verificado FROM utilizadores WHERE id = ? LIMIT 1');
            $row->execute([$uid]);
            if ((bool)$row->fetchColumn()) {
                $_SESSION['user']['email_verificado'] = true;
            }
        }

        // mostro só os últimos 5 de cada para o dashboard não ficar pesado
        $encomendas = $db->prepare(
            'SELECT * FROM encomendas WHERE user_id = ? ORDER BY created_at DESC LIMIT 5'
        ); $encomendas->execute([$uid]); $encomendas = $encomendas->fetchAll();

        $reparacoes = $db->prepare(
            'SELECT r.*, td.nome AS tipo_dispositivo, m.nome AS marca
             FROM reparacoes r
             JOIN tipos_dispositivo td ON td.id = r.tipo_dispositivo_id
             JOIN marcas m ON m.id = r.marca_id
             WHERE r.cliente_id = ? ORDER BY r.data_entrada DESC LIMIT 5'
        ); $reparacoes->execute([$uid]); $reparacoes = $reparacoes->fetchAll();

        $tickets = $db->prepare(
            'SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC LIMIT 5'
        ); $tickets->execute([$uid]); $tickets = $tickets->fetchAll();

        $pageTitle = 'A minha conta';
        require BASE_PATH . '/views/conta/index.php';
    }

    // listagem completa de encomendas com paginação
    public function encomendas(): void {
        requireLogin();
        $db   = getDB();
        $page = max(1, (int)($_GET['p'] ?? 1));
        $per  = 10;

        $stmt = $db->prepare('SELECT COUNT(*) FROM encomendas WHERE user_id = ?');
        $stmt->execute([currentUserId()]);
        $total      = (int)$stmt->fetchColumn();
        $totalPages = max(1, ceil($total / $per));

        $stmt = $db->prepare(
            'SELECT e.*, f.nr_fatura AS fatura_nr FROM encomendas e
             LEFT JOIN faturas f ON f.encomenda_id = e.id
             WHERE e.user_id = ? ORDER BY e.created_at DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute([currentUserId(), $per, ($page - 1) * $per]);
        $encomendas = $stmt->fetchAll();

        $pageTitle = 'As minhas encomendas';
        require BASE_PATH . '/views/conta/encomendas.php';
    }

    // detalhe de uma encomenda específica
    // garanto que o user_id bate para não ver encomendas de outros
    public function encomenda(string $id): void {
        requireLogin();
        $db  = getDB();
        $enc = $db->prepare(
            'SELECT e.*, f.nr_fatura AS fatura_nr FROM encomendas e
             LEFT JOIN faturas f ON f.encomenda_id = e.id
             WHERE e.id = ? AND e.user_id = ? LIMIT 1'
        ); $enc->execute([(int)$id, currentUserId()]); $encomenda = $enc->fetch();
        if (!$encomenda) redirect('/conta/encomendas');

        $items = $db->prepare(
            'SELECT ei.*,
                    COALESCE(ei.titulo_snapshot, p.titulo) AS titulo,
                    COALESCE(ei.imagem_snapshot, p.imagem_principal) AS imagem_principal
             FROM encomendas_itens ei
             LEFT JOIN v_produtos p ON p.id = ei.produto_id WHERE ei.encomenda_id = ?'
        ); $items->execute([(int)$id]); $items = $items->fetchAll();

        require_once BASE_PATH . '/models/Reembolso.php';
        $reembolsos   = Reembolso::daEncomenda((int)$id);
        $sitReembolso = Reembolso::situacao((int)$id);

        $pageTitle = 'Encomenda #' . $id;
        require BASE_PATH . '/views/conta/encomenda.php';
    }

    // POST — o cliente pede o reembolso de uma encomenda sua
    // o valor é sempre calculado no servidor a partir dos produtos escolhidos
    public function pedirReembolso(string $id): void {
        requireLogin();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $encId = (int)$id;
        $chk   = getDB()->prepare('SELECT id FROM encomendas WHERE id = ? AND user_id = ? LIMIT 1');
        $chk->execute([$encId, currentUserId()]);
        if (!$chk->fetch()) redirect('/conta/encomendas');

        require_once BASE_PATH . '/models/Reembolso.php';
        try {
            $reembolsoId = Reembolso::criar(
                $encId, 'cliente', currentUserId(),
                (string)($_POST['motivo'] ?? ''), trim($_POST['descricao'] ?? ''), (array)($_POST['itens'] ?? [])
            );
        } catch (DomainException $e) {
            setFlash('error', $e->getMessage());
            redirect('/conta/encomenda/' . $encId . '#reembolso');
        }
        require_once BASE_PATH . '/includes/email.php';
        sendAlertaNovoReembolso($reembolsoId, $encId, currentUser()['nome']);
        setFlash('success', 'Pedido de reembolso enviado. Vamos analisá-lo e respondemos por email.');
        redirect('/conta/encomenda/' . $encId);
    }

    // POST — o cliente desiste de um pedido que ainda não foi analisado
    public function cancelarReembolso(string $id): void {
        requireLogin();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        require_once BASE_PATH . '/models/Reembolso.php';
        // quem cancelou a partir da página das devoluções volta para lá
        $voltarDevolucoes = ($_POST['voltar'] ?? '') === 'devolucoes';
        try {
            Reembolso::cancelar((int)$id, currentUserId());
            setFlash('success', 'Pedido de reembolso cancelado.');
            $encId = (int)Reembolso::encontrar((int)$id)['encomenda_id'];
        } catch (DomainException $e) {
            setFlash('error', $e->getMessage());
            redirect($voltarDevolucoes ? '/conta/devolucoes' : '/conta/encomendas');
        }
        redirect($voltarDevolucoes ? '/conta/devolucoes' : '/conta/encomenda/' . $encId);
    }

    // página das devoluções — os pedidos de reembolso do cliente e as encomendas em que ainda pode fazer um
    // o pedido em si continua a fazer-se na página da encomenda (pedirReembolso)
    public function devolucoes(): void {
        requireLogin();
        require_once BASE_PATH . '/models/Reembolso.php';
        $pedidos     = Reembolso::doCliente(currentUserId());
        $porDevolver = Reembolso::encomendasPorDevolver(currentUserId());

        $pageTitle = 'Devoluções';
        require BASE_PATH . '/views/conta/devolucoes.php';
    }

    // fatura de uma encomenda — faz download do PDF; só o dono consegue aceder
    public function fatura(string $id): void {
        requireLogin();
        $db  = getDB();
        $fat = $db->prepare(
            'SELECT f.* FROM faturas f
             JOIN encomendas e ON e.id = f.encomenda_id
             WHERE f.encomenda_id = ? AND e.user_id = ? LIMIT 1'
        ); $fat->execute([(int)$id, currentUserId()]); $fatura = $fat->fetch();
        if (!$fatura) redirect('/conta/encomendas');

        require_once BASE_PATH . '/includes/fatura.php';
        $pdf      = gerarFaturaPdf($fatura);
        $filename = 'fatura-HX-' . (int)$id . '.pdf';

        if ($pdf) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($pdf));
            header('Cache-Control: private, no-cache');
            echo $pdf;
            exit;
        }

        // fallback: FPDF não disponível — mostra HTML imprimível com aviso
        $pdfFallback = true;
        $pageTitle   = 'Fatura #' . $fatura['nr_fatura'];
        require BASE_PATH . '/views/conta/fatura.php';
    }

    // lista de reparações do cliente
    public function reparacoes(): void {
        requireLogin();
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT r.*, td.nome AS tipo_dispositivo, m.nome AS marca
             FROM reparacoes r
             JOIN tipos_dispositivo td ON td.id = r.tipo_dispositivo_id
             JOIN marcas m ON m.id = r.marca_id
             WHERE r.cliente_id = ? ORDER BY r.data_entrada DESC'
        );
        $stmt->execute([currentUserId()]);
        $reparacoes = $stmt->fetchAll();
        $pageTitle  = 'As minhas reparações';
        require BASE_PATH . '/views/conta/reparacoes.php';
    }

    // detalhe de uma reparação
    public function reparacao(string $id): void {
        requireLogin();
        require_once BASE_PATH . '/models/Reparacao.php';
        $reparacao = Reparacao::findById((int)$id, currentUserId());
        if (!$reparacao) redirect('/conta/reparacoes');
        $pageTitle = 'Reparação #' . $id;
        require BASE_PATH . '/views/conta/reparacao_detalhe.php';
    }

    // lista de tickets de suporte do cliente
    public function tickets(): void {
        requireLogin();
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM tickets WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([currentUserId()]);
        $tickets   = $stmt->fetchAll();

        // encomendas do cliente, para o campo "Encomenda (opcional)" do novo ticket
        $stmt = $db->prepare('SELECT id, total, created_at FROM encomendas WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
        $stmt->execute([currentUserId()]);
        $encomendasCliente = $stmt->fetchAll();
        // vindo do botão "Suporte" de uma encomenda (?encomenda=ID), o novo ticket abre já com ela escolhida
        $encomendaEscolhida = (int)($_GET['encomenda'] ?? 0);
        if (!in_array($encomendaEscolhida, array_map('intval', array_column($encomendasCliente, 'id')), true)) $encomendaEscolhida = 0;

        require_once BASE_PATH . '/models/Ticket.php';
        $pageTitle = 'Os meus tickets';
        require BASE_PATH . '/views/conta/tickets.php';
    }

    // detalhe de um ticket
    public function ticket(string $id): void {
        requireLogin();
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM tickets WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([(int)$id, currentUserId()]);
        $ticket = $stmt->fetch();
        if (!$ticket) redirect('/conta/tickets');
        require_once BASE_PATH . '/models/Ticket.php';
        $respostas = Ticket::mensagens((int)$ticket['id']);
        $pageTitle = 'Ticket #' . $id;
        require BASE_PATH . '/views/conta/ticket_detalhe.php';
    }

    // criar novo ticket de suporte
    public function criarTicket(): void {
        requireLogin();

        if (!currentUser()['email_verificado']) {
            setFlash('warning', 'Tens de confirmar o teu email antes de abrir um ticket de suporte. <a href="' . BASE_URL . '/conta">Reenvia o email de verificação</a>.');
            redirect('/conta/tickets');
        }

        $csrf = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($csrf)) redirect('/conta/tickets');

        $tipo      = $_POST['tipo']         ?? 'suporte';
        $assunto   = trim($_POST['assunto']  ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        // encomenda_id é opcional; se fornecido, valida que pertence ao utilizador actual
        $encIdRaw  = (int)($_POST['encomenda_id'] ?? 0);
        $encId     = null;
        if ($encIdRaw > 0) {
            $chk = getDB()->prepare('SELECT id FROM encomendas WHERE id = ? AND user_id = ? LIMIT 1');
            $chk->execute([$encIdRaw, currentUserId()]);
            if ($chk->fetch()) $encId = $encIdRaw;
        }

        $tiposValidos = ['reclamacao', 'devolucao', 'suporte'];
        if (!in_array($tipo, $tiposValidos) || empty($assunto) || empty($descricao)) {
            redirect('/conta/tickets');
        }

        $db = getDB();
        $db->prepare(
            'INSERT INTO tickets (user_id, encomenda_id, tipo, assunto, descricao) VALUES (?, ?, ?, ?, ?)'
        )->execute([currentUserId(), $encId, $tipo, $assunto, $descricao]);

        $ticketId = (int)$db->lastInsertId();
        require_once BASE_PATH . '/includes/email.php';
        sendAlertaNovoTicket($ticketId, $assunto, currentUser()['nome']);

        redirect('/conta/tickets');
    }

    // página da wishlist — produtos guardados para comprar depois
    public function wishlist(): void {
        requireLogin();
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT p.*, w.created_at AS adicionado_em,
                    COALESCE(p.preco_promo, p.preco) AS preco_final
             FROM wishlist w JOIN v_produtos p ON p.id = w.produto_id
             WHERE w.user_id = ? ORDER BY w.created_at DESC'
        );
        $stmt->execute([currentUserId()]);
        $produtos    = Produto::comImagens($stmt->fetchAll());
        $wishlistIds = array_column($produtos, 'id'); // para o _product_card.php marcar os corações
        $pageTitle   = 'Wishlist';
        require BASE_PATH . '/views/conta/wishlist.php';
    }

    // AJAX — adicionar/remover da wishlist (toggle)
    public function toggleWishlist(): void {
        header('Content-Type: application/json');
        if (!isLoggedIn()) {
            // flash guardado na sessão — aparece na página de login após o redirect feito pelo JS
            setFlash('info', 'Tens de entrar na tua conta ou criar uma para guardar produtos na wishlist.');
            echo json_encode(['success' => false, 'redirect' => BASE_URL . '/login']); return;
        }
        $data   = json_decode(file_get_contents('php://input'), true) ?? [];
        $csrf   = $data['csrf_token'] ?? (getallheaders()['X-CSRF-Token'] ?? '');
        $prodId = (int)($data['produto_id'] ?? 0);

        if (!verifyCsrfToken($csrf) || !$prodId) {
            echo json_encode(['success' => false]); return;
        }

        $db   = getDB();
        $stmt = $db->prepare('SELECT id FROM wishlist WHERE user_id = ? AND produto_id = ? LIMIT 1');
        $stmt->execute([currentUserId(), $prodId]);
        $exists = $stmt->fetch();

        if ($exists) {
            $db->prepare('DELETE FROM wishlist WHERE user_id = ? AND produto_id = ?')
               ->execute([currentUserId(), $prodId]);
            echo json_encode(['success' => true, 'in_wishlist' => false]);
        } else {
            // ON DUPLICATE KEY UPDATE para proteger contra race condition (duplo clique rápido)
            $db->prepare('INSERT INTO wishlist (user_id, produto_id) VALUES (?, ?)
                          ON DUPLICATE KEY UPDATE created_at = created_at')
               ->execute([currentUserId(), $prodId]);
            echo json_encode(['success' => true, 'in_wishlist' => true]);
        }
    }

    // avaliações que o utilizador fez (todas, incluindo pendentes de aprovação)
    public function avaliacoes(): void {
        requireLogin();
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT a.*, p.titulo AS produto_titulo, p.slug AS produto_slug, p.imagem_principal AS produto_img
             FROM avaliacoes a JOIN v_produtos p ON p.id = a.produto_id
             WHERE a.user_id = ? ORDER BY a.created_at DESC'
        );
        $stmt->execute([currentUserId()]);
        $avaliacoes = $stmt->fetchAll();
        $pageTitle  = 'As minhas avaliações';
        require BASE_PATH . '/views/conta/avaliacoes.php';
    }

    // formulário de edição de perfil
    public function editarForm(): void {
        requireLogin();
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM utilizadores WHERE id = ? LIMIT 1');
        $stmt->execute([currentUserId()]);
        $userData = $stmt->fetch();

        $mStmt = $db->prepare('SELECT * FROM moradas WHERE user_id = ? ORDER BY id ASC');
        $mStmt->execute([currentUserId()]);
        $moradas   = $mStmt->fetchAll();
        $pageTitle = 'Editar perfil';
        require BASE_PATH . '/views/conta/editar.php';
    }

    // POST — adicionar nova morada ao livro de endereços
    public function adicionarMorada(): void {
        requireLogin();
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirect('/conta/editar');

        $morada = trim($_POST['morada'] ?? '');
        $cp     = trim($_POST['codigo_postal'] ?? '');
        $cidade = trim($_POST['cidade'] ?? '');
        $pais   = trim($_POST['pais'] ?? 'Portugal');

        if (empty($morada) || empty($cidade)) {
            setFlash('error', 'Preenche a morada e a cidade.');
            redirect('/conta/editar');
        }

        getDB()->prepare(
            'INSERT INTO moradas (user_id, morada, codigo_postal, cidade, pais) VALUES (?,?,?,?,?)'
        )->execute([currentUserId(), $morada, $cp ?: null, $cidade, $pais]);

        setFlash('success', 'Morada adicionada.');
        redirect('/conta/editar#moradas');
    }

    // POST — eliminar morada do livro de endereços (verifica ownership)
    public function eliminarMorada(string $id): void {
        requireLogin();
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirect('/conta/editar');

        getDB()->prepare('DELETE FROM moradas WHERE id = ? AND user_id = ?')
               ->execute([(int)$id, currentUserId()]);

        setFlash('success', 'Morada removida.');
        redirect('/conta/editar#moradas');
    }

    // processa apenas os dados pessoais (nome, morada, contacto, avatar)
    public function editar(): void {
        requireLogin();
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirect('/conta/editar');

        $nome         = trim($_POST['nome']          ?? '');
        $cidade       = trim($_POST['cidade']        ?? '');
        $morada       = trim($_POST['morada']        ?? '');
        $pais         = trim($_POST['pais']          ?? 'Portugal');
        $contacto     = trim($_POST['contacto']      ?? '');
        $nif          = preg_replace('/\D/', '', $_POST['nif'] ?? '');
        $codigoPostal = trim($_POST['codigo_postal'] ?? '');
        $nomePublico  = trim($_POST['nome_publico']  ?? '');

        if (strlen($nome) < 2) {
            setFlash('error', 'Nome inválido.');
            redirect('/conta/editar');
        }

        $db   = getDB();
        $stmt = $db->prepare('SELECT imagem FROM utilizadores WHERE id = ? LIMIT 1');
        $stmt->execute([currentUserId()]);
        $imagem = $stmt->fetchColumn();

        if (!empty($_FILES['imagem']['tmp_name'])) {
            $upload = $this->uploadImagem($_FILES['imagem']);
            if ($upload['success']) {
                if ($imagem) {
                    $old = BASE_PATH . '/uploads/' . $imagem;
                    if (file_exists($old)) unlink($old);
                }
                $imagem = $upload['filename'];
            }
        }

        $db->prepare('UPDATE utilizadores SET nome=?, cidade=?, morada=?, pais=?, contacto=?, nif=?, codigo_postal=?, imagem=?, nome_publico=? WHERE id=?')
           ->execute([$nome, $cidade, $morada, $pais, $contacto ?: null, $nif ?: null, $codigoPostal ?: null, $imagem, $nomePublico ?: null, currentUserId()]);

        $_SESSION['user']['nome']   = $nome;
        $_SESSION['user']['imagem'] = $imagem;
        auditLog('editar_perfil', 'utilizadores', currentUserId());
        setFlash('success', 'Informações pessoais atualizadas.');
        redirect('/conta/editar');
    }

    // altera a password — requer password atual + nova + confirmação
    public function alterarPassword(): void {
        requireLogin();
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirect('/conta/editar');

        $passAtual    = $_POST['pass_atual']    ?? '';
        $passNova     = $_POST['pass_nova']     ?? '';
        $passConfirma = $_POST['pass_confirma'] ?? '';

        $db   = getDB();
        $stmt = $db->prepare('SELECT password_hash FROM utilizadores WHERE id = ? LIMIT 1');
        $stmt->execute([currentUserId()]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($passAtual, $hash)) {
            setFlash('error', 'Password atual incorreta.');
            redirect('/conta/editar');
        }
        if (strlen($passNova) < 8) {
            setFlash('error', 'A nova password deve ter pelo menos 8 caracteres.');
            redirect('/conta/editar');
        }
        if (strlen($passNova) > 128) {
            setFlash('error', 'A nova password é demasiado longa (máximo 128 caracteres).');
            redirect('/conta/editar');
        }
        if ($passNova !== $passConfirma) {
            setFlash('error', 'A confirmação da nova password não coincide.');
            redirect('/conta/editar');
        }

        $db->prepare('UPDATE utilizadores SET password_hash=? WHERE id=?')
           ->execute([password_hash($passNova, PASSWORD_BCRYPT), currentUserId()]);

        auditLog('alterar_password', 'utilizadores', currentUserId());
        setFlash('success', 'Password alterada com sucesso.');
        redirect('/conta/editar');
    }

    // altera o email — requer password atual + novo email único
    public function alterarEmail(): void {
        requireLogin();
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) redirect('/conta/editar');

        $passAtual = $_POST['pass_atual'] ?? '';
        $novoEmail = strtolower(trim($_POST['novo_email'] ?? ''));

        if (!filter_var($novoEmail, FILTER_VALIDATE_EMAIL)) {
            setFlash('error', 'Endereço de email inválido.');
            redirect('/conta/editar');
        }

        $db   = getDB();
        $stmt = $db->prepare('SELECT password_hash, email FROM utilizadores WHERE id = ? LIMIT 1');
        $stmt->execute([currentUserId()]);
        $user = $stmt->fetch();

        if (!password_verify($passAtual, $user['password_hash'])) {
            setFlash('error', 'Password atual incorreta.');
            redirect('/conta/editar');
        }
        if ($novoEmail === strtolower($user['email'])) {
            setFlash('error', 'O novo email é igual ao atual.');
            redirect('/conta/editar');
        }

        $existe = $db->prepare('SELECT COUNT(*) FROM utilizadores WHERE email = ? AND id != ?');
        $existe->execute([$novoEmail, currentUserId()]);
        if ($existe->fetchColumn() > 0) {
            setFlash('error', 'Este email já está registado noutra conta.');
            redirect('/conta/editar');
        }

        $db->prepare('UPDATE utilizadores SET email=?, email_verificado=0 WHERE id=?')
           ->execute([$novoEmail, currentUserId()]);

        $_SESSION['user']['email'] = $novoEmail;
        auditLog('alterar_email', 'utilizadores', currentUserId());
        setFlash('success', 'Email atualizado para ' . htmlspecialchars($novoEmail) . '.');
        redirect('/conta/editar');
    }

    // upload de avatar — valida tipo MIME e tamanho, guarda em uploads/avatars/
    private function uploadImagem(array $file): array {
        if ($file['error'] !== UPLOAD_ERR_OK)         return ['success' => false];
        if ($file['size'] > UPLOAD_MAX_SIZE)           return ['success' => false];
        $mime = mime_content_type($file['tmp_name']);
        if (!in_array($mime, UPLOAD_ALLOWED_TYPES))    return ['success' => false];

        $mimeExt = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $ext  = $mimeExt[$mime] ?? 'jpg';
        $name = bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = UPLOADS_PATH . '/avatars/' . $name;

        if (!is_dir(UPLOADS_PATH . '/avatars')) mkdir(UPLOADS_PATH . '/avatars', 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $dest)) return ['success' => false];

        return ['success' => true, 'filename' => 'avatars/' . $name];
    }
}
