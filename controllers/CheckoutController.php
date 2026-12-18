<?php
// ============================================================
// CheckoutController.php — fluxo completo de checkout
// index → processar → PayPal → sucesso/cancelado
// também trata o IPN (webhook do PayPal) e códigos de desconto
// ============================================================
require_once BASE_PATH . '/models/Produto.php';

class CheckoutController {

    // página de checkout — mostra resumo + formulário de morada
    public function index(): void {
        requireLogin();
        if (!currentUser()['email_verificado']) {
            setFlash('warning', 'Tens de confirmar o teu email antes de fazer uma encomenda. Verifica a caixa de entrada (e o spam) ou <a href="' . BASE_URL . '/conta">reenvia o email de verificação</a>.');
            redirect('/carrinho');
        }
        $db    = getDB();
        $items = $this->getCartItems($db);

        if (empty($items)) redirect('/carrinho');

        $subtotal      = array_sum(array_map(fn($i) => $i['preco_final'] * $i['qt'], $items));
        $desconto      = (float)($_SESSION['checkout_desconto'] ?? 0);
        $afterDiscount = max(0, $subtotal - $desconto);
        $portes        = $afterDiscount < PORTES_GRATIS_ACIMA ? PORTES_VALOR : 0.0;
        $total         = $afterDiscount + $portes;
        $user          = currentUser();

        $userData = $db->prepare('SELECT * FROM utilizadores WHERE id = ? LIMIT 1');
        $userData->execute([$user['id']]);
        $userData = $userData->fetch();

        $moradasStmt = $db->prepare('SELECT * FROM moradas WHERE user_id = ? ORDER BY id ASC');
        $moradasStmt->execute([$user['id']]);
        $moradasGuardadas = $moradasStmt->fetchAll();

        $codigoDesconto = $_SESSION['checkout_codigo'] ?? '';
        $pageTitle = 'Checkout';
        require BASE_PATH . '/views/checkout/index.php';
    }

    // processa o POST do checkout — cria a encomenda e redireciona para o PayPal
    public function processar(): void {
        requireLogin();

        $csrf = $_POST['csrf_token'] ?? '';
        if (!verifyCsrfToken($csrf)) redirect('/checkout');

        $db    = getDB();
        $items = $this->getCartItems($db);
        if (empty($items)) redirect('/carrinho');

        if ($erro = $this->validarStock($db, $items)) {
            setFlash('error', $erro);
            redirect('/carrinho');
        }

        require_once BASE_PATH . '/includes/validation.php';
        $lenErrors = validateMaxLength($_POST, [
            'morada'              => 200,
            'cidade'              => 100,
            'pais'                => 100,
            'contacto'            => 20,
            'notas'               => 300,
            'fat_morada'          => 200,
            'fat_cidade'          => 100,
            'fat_pais'            => 100,
        ]);
        if ($lenErrors) {
            setFlash('error', implode(' ', $lenErrors));
            redirect('/checkout');
        }

        $tipoEntrega   = in_array($_POST['tipo_entrega'] ?? '', ['envio','levantamento'])
                         ? $_POST['tipo_entrega'] : 'envio';
        $morada        = trim($_POST['morada']        ?? '');
        $cidade        = trim($_POST['cidade']        ?? '');
        $pais          = trim($_POST['pais']          ?? 'Portugal');
        $contacto      = trim($_POST['contacto']      ?? '');
        $notas         = trim($_POST['notas']         ?? '');
        $nif           = preg_replace('/\D/', '', $_POST['nif'] ?? '');
        $codigoPostal  = trim($_POST['codigo_postal'] ?? '');

        if ($tipoEntrega === 'envio' && (empty($morada) || empty($cidade))) {
            setFlash('error', 'Preenche a morada e a cidade antes de continuar.');
            redirect('/checkout');
        }

        // guardar NIF e contacto no perfil se solicitado
        if (!empty($_POST['guardar_dados_pessoais'])) {
            $db->prepare('UPDATE utilizadores SET nif=?, contacto=? WHERE id=?')
               ->execute([$nif ?: null, $contacto ?: null, currentUserId()]);
        }

        // guardar morada de envio se solicitado
        if (!empty($_POST['guardar_morada_envio']) && !empty($morada) && !empty($cidade)) {
            $db->prepare('INSERT INTO moradas (user_id, morada, codigo_postal, cidade, pais) VALUES (?,?,?,?,?)')
               ->execute([currentUserId(), $morada, $codigoPostal ?: null, $cidade, $pais]);
        }

        // morada de faturação (pode ser diferente da de envio)
        $fatIgual     = !empty($_POST['fat_igual_envio']);
        $fatMorada    = $fatIgual ? $morada       : trim($_POST['fat_morada']        ?? $morada);
        $fatCp        = $fatIgual ? $codigoPostal : trim($_POST['fat_codigo_postal'] ?? $codigoPostal);
        $fatCidade    = $fatIgual ? $cidade       : trim($_POST['fat_cidade']        ?? $cidade);
        $fatPais      = $fatIgual ? $pais         : trim($_POST['fat_pais']          ?? $pais);
        $faturacaoJson = $fatIgual ? null : json_encode([
            'morada' => $fatMorada, 'codigo_postal' => $fatCp,
            'cidade' => $fatCidade, 'pais'          => $fatPais,
        ]);

        // guardar morada de faturação se solicitado
        if (!empty($_POST['guardar_morada_fat']) && !$fatIgual && !empty($fatMorada)) {
            $db->prepare('INSERT INTO moradas (user_id, morada, codigo_postal, cidade, pais) VALUES (?,?,?,?,?)')
               ->execute([currentUserId(), $fatMorada, $fatCp ?: null, $fatCidade, $fatPais]);
        }

        $subtotal      = array_sum(array_map(fn($i) => $i['preco_final'] * $i['qt'], $items));
        $desconto      = (float)($_SESSION['checkout_desconto'] ?? 0);
        $afterDiscount = max(0, $subtotal - $desconto);
        $portes        = ($tipoEntrega === 'envio' && $afterDiscount < PORTES_GRATIS_ACIMA) ? PORTES_VALOR : 0.0;
        $total         = max(0.01, $afterDiscount + $portes);
        $codigo        = $_SESSION['checkout_codigo'] ?? null;

        // crio a encomenda como "pendente" — só passa a "pago" quando o PayPal confirmar
        $db->prepare(
            'INSERT INTO encomendas (user_id, subtotal, desconto, portes, total, codigo_desconto_id,
             status, tipo_entrega, morada_entrega, cidade, codigo_postal, pais, contacto, nif, faturacao_json, notas)
             VALUES (?, ?, ?, ?, ?, (SELECT id FROM codigos_desconto WHERE codigo = ?), "pendente", ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([currentUserId(), $subtotal, $desconto, $portes, $total, $codigo,
                    $tipoEntrega,
                    $tipoEntrega === 'levantamento' ? LOJA_MORADA : $morada,
                    $tipoEntrega === 'levantamento' ? 'Aveiro' : $cidade,
                    $codigoPostal ?: null,
                    $pais, $contacto ?: null, $nif ?: null, $faturacaoJson, $notas ?: null]);

        $encId = (int)$db->lastInsertId();

        // guardar consentimento na sessão — subscrição só após pagamento confirmado
        $_SESSION['checkout_marketing'] = !empty($_POST['rgpd_marketing']);

        // guardo os itens com snapshot completo — preço, título e imagem no momento da compra
        foreach ($items as $item) {
            $db->prepare(
                'INSERT INTO encomendas_itens (encomenda_id, produto_id, variante_id, quantidade, preco_unit, titulo_snapshot, imagem_snapshot)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$encId, $item['produto_id'], $item['variante_id'], $item['qt'], $item['preco_final'], $item['titulo'], $item['imagem_principal'] ?? null]);
        }

        // guardo na sessão para o caso do sucesso() ser chamado antes do IPN chegar
        $_SESSION['pending_encomenda_id'] = $encId;

        auditLog('checkout_iniciado', 'encomendas', $encId);

        $_SESSION['pending_encomenda_total'] = $total;
        redirect('/checkout/pagamento');
    }

    // gera um form HTML que auto-submete para o PayPal
    // o PayPal precisa de cada item em separado para mostrar no resumo de pagamento
    private function redirectToPayPal(int $encId, array $items, float $total, float $desconto, float $portes = 0.0): void {
        $fields = [
            'cmd'           => '_cart',
            'upload'        => '1',
            'business'      => PAYPAL_EMAIL,
            'currency_code' => PAYPAL_CURRENCY,
            'return'        => PAYPAL_RETURN_URL . '?enc=' . $encId,   // URL de sucesso
            'cancel_return' => PAYPAL_CANCEL_URL . '?enc=' . $encId,   // URL de cancelamento
            'notify_url'    => PAYPAL_NOTIFY_URL,                       // webhook IPN
            'invoice'       => 'HX-' . $encId,                         // referência interna
            'custom'        => $encId,                                  // usado no IPN para identificar a encomenda
            'charset'       => 'UTF-8',
        ];

        $i = 1;
        foreach ($items as $item) {
            $fields["item_name_$i"] = $item['titulo'];
            $fields["amount_$i"]    = number_format((float)$item['preco_final'], 2, '.', '');
            $fields["quantity_$i"]  = $item['qt'];
            $i++;
        }

        if ($desconto > 0) {
            $fields["discount_amount_cart"] = number_format($desconto, 2, '.', '');
        }
        if ($portes > 0) {
            $fields["shipping_1"] = number_format($portes, 2, '.', '');
        }

        // form que se submete automaticamente por JavaScript
        $form = '<form id="paypal-form" action="' . PAYPAL_URL . '" method="POST">';
        foreach ($fields as $k => $v) {
            $form .= '<input type="hidden" name="' . htmlspecialchars($k) . '" value="' . htmlspecialchars($v) . '">';
        }
        $form .= '</form><script>document.getElementById("paypal-form").submit();</script>';
        echo $form;
        exit;
    }

    // AJAX — mesmo que processar() mas devolve JSON em vez de redirecionar
    public function processarAjax(): void {
        requireLogin();
        header('Content-Type: application/json');

        $db    = getDB();
        $items = $this->getCartItems($db);
        if (empty($items)) { echo json_encode(['success' => false, 'error' => 'Carrinho vazio.']); exit; }
        if ($erro = $this->validarStock($db, $items)) { echo json_encode(['success' => false, 'error' => $erro]); exit; }

        require_once BASE_PATH . '/includes/validation.php';
        $lenErrors = validateMaxLength($_POST, ['morada'=>200,'cidade'=>100,'pais'=>100,'contacto'=>20,'notas'=>300,'fat_morada'=>200,'fat_cidade'=>100,'fat_pais'=>100]);
        if ($lenErrors) { echo json_encode(['success' => false, 'error' => implode(' ', $lenErrors)]); exit; }

        $tipoEntrega  = in_array($_POST['tipo_entrega'] ?? '', ['envio','levantamento']) ? $_POST['tipo_entrega'] : 'envio';
        $morada       = trim($_POST['morada']       ?? '');
        $cidade       = trim($_POST['cidade']       ?? '');
        $pais         = trim($_POST['pais']         ?? 'Portugal');
        $contacto     = trim($_POST['contacto']     ?? '');
        $notas        = trim($_POST['notas']        ?? '');
        $nif          = preg_replace('/\D/', '', $_POST['nif'] ?? '');
        $codigoPostal = trim($_POST['codigo_postal'] ?? '');

        if ($tipoEntrega === 'envio' && (empty($morada) || empty($cidade))) {
            echo json_encode(['success' => false, 'error' => 'Preenche a morada e a cidade.']); exit;
        }

        if (!empty($_POST['guardar_dados_pessoais'])) {
            $db->prepare('UPDATE utilizadores SET nif=?, contacto=? WHERE id=?')->execute([$nif ?: null, $contacto ?: null, currentUserId()]);
        }
        if (!empty($_POST['guardar_morada_envio']) && !empty($morada) && !empty($cidade)) {
            $db->prepare('INSERT INTO moradas (user_id, morada, codigo_postal, cidade, pais) VALUES (?,?,?,?,?)')->execute([currentUserId(), $morada, $codigoPostal ?: null, $cidade, $pais]);
        }

        $fatIgual     = !empty($_POST['fat_igual_envio']);
        $fatMorada    = $fatIgual ? $morada       : trim($_POST['fat_morada']        ?? $morada);
        $fatCp        = $fatIgual ? $codigoPostal : trim($_POST['fat_codigo_postal'] ?? $codigoPostal);
        $fatCidade    = $fatIgual ? $cidade       : trim($_POST['fat_cidade']        ?? $cidade);
        $fatPais      = $fatIgual ? $pais         : trim($_POST['fat_pais']          ?? $pais);
        $faturacaoJson = $fatIgual ? null : json_encode(['morada'=>$fatMorada,'codigo_postal'=>$fatCp,'cidade'=>$fatCidade,'pais'=>$fatPais]);

        if (!empty($_POST['guardar_morada_fat']) && !$fatIgual && !empty($fatMorada)) {
            $db->prepare('INSERT INTO moradas (user_id, morada, codigo_postal, cidade, pais) VALUES (?,?,?,?,?)')->execute([currentUserId(), $fatMorada, $fatCp ?: null, $fatCidade, $fatPais]);
        }

        $subtotal      = array_sum(array_map(fn($i) => $i['preco_final'] * $i['qt'], $items));
        $desconto      = (float)($_SESSION['checkout_desconto'] ?? 0);
        $afterDiscount = max(0, $subtotal - $desconto);
        $portes        = ($tipoEntrega === 'envio' && $afterDiscount < PORTES_GRATIS_ACIMA) ? PORTES_VALOR : 0.0;
        $total         = max(0.01, $afterDiscount + $portes);
        $codigo        = $_SESSION['checkout_codigo'] ?? null;

        $db->prepare('INSERT INTO encomendas (user_id, subtotal, desconto, portes, total, codigo_desconto_id, status, tipo_entrega, morada_entrega, cidade, codigo_postal, pais, contacto, nif, faturacao_json, notas) VALUES (?,?,?,?,?,(SELECT id FROM codigos_desconto WHERE codigo = ?),"pendente",?,?,?,?,?,?,?,?,?)')
           ->execute([currentUserId(), $subtotal, $desconto, $portes, $total, $codigo, $tipoEntrega,
                      $tipoEntrega === 'levantamento' ? LOJA_MORADA : $morada,
                      $tipoEntrega === 'levantamento' ? 'Aveiro' : $cidade,
                      $codigoPostal ?: null, $pais, $contacto ?: null, $nif ?: null, $faturacaoJson, $notas ?: null]);
        $encId = (int)$db->lastInsertId();

        // guardar consentimento na sessão — subscrição só após pagamento confirmado
        $_SESSION['checkout_marketing'] = !empty($_POST['rgpd_marketing']);

        foreach ($items as $item) {
            $db->prepare('INSERT INTO encomendas_itens (encomenda_id, produto_id, variante_id, quantidade, preco_unit, titulo_snapshot, imagem_snapshot) VALUES (?,?,?,?,?,?,?)')
               ->execute([$encId, $item['produto_id'], $item['variante_id'], $item['qt'], $item['preco_final'], $item['titulo'], $item['imagem_principal'] ?? null]);
        }

        $_SESSION['pending_encomenda_id']    = $encId;
        $_SESSION['pending_encomenda_total'] = $total;
        auditLog('checkout_iniciado', 'encomendas', $encId);

        echo json_encode(['success' => true, 'enc_id' => $encId, 'total' => $total]);
        exit;
    }

    // página intermédia com o botão popup do PayPal JS SDK
    public function pagamento(): void {
        requireLogin();
        $encId = (int)($_SESSION['pending_encomenda_id'] ?? 0);
        $total = (float)($_SESSION['pending_encomenda_total'] ?? 0);
        if (!$encId || $total <= 0) redirect('/checkout');
        $db  = getDB();
        $enc = $db->prepare('SELECT status FROM encomendas WHERE id=? AND user_id=? LIMIT 1');
        $enc->execute([$encId, currentUserId()]);
        $row = $enc->fetch();
        if (!$row || $row['status'] !== 'pendente') redirect('/');
        $pageTitle = 'Pagamento';
        require BASE_PATH . '/views/checkout/pagamento.php';
    }

    // AJAX — cria ordem no PayPal e devolve o ID
    public function criarOrdemPaypal(): void {
        requireLogin();
        header('Content-Type: application/json');
        $data  = json_decode(file_get_contents('php://input'), true) ?? [];
        $encId = (int)($data['enc_id'] ?? $_SESSION['pending_encomenda_id'] ?? 0);
        $total = (float)($_SESSION['pending_encomenda_total'] ?? 0);
        if (!$encId || $total <= 0) { echo json_encode(['error' => 'Sessão inválida']); exit; }

        require_once BASE_PATH . '/includes/paypal_orders.php';
        $token   = paypalGetAccessToken();
        $orderId = $token ? paypalCreateOrder($total, $encId, $token) : '';

        if (!$orderId) { echo json_encode(['error' => 'Erro ao contactar PayPal']); exit; }
        echo json_encode(['id' => $orderId]);
        exit;
    }

    // AJAX — captura a ordem aprovada e processa o pagamento
    public function capturarOrdemPaypal(): void {
        requireLogin();
        header('Content-Type: application/json');
        $data    = json_decode(file_get_contents('php://input'), true) ?? [];
        $orderId = trim($data['order_id'] ?? '');
        $encId   = (int)($_SESSION['pending_encomenda_id'] ?? $data['enc_id'] ?? 0);
        if (!$orderId || !$encId) { echo json_encode(['error' => 'Dados inválidos']); exit; }

        require_once BASE_PATH . '/includes/paypal_orders.php';
        $token  = paypalGetAccessToken();
        $result = $token ? paypalCaptureOrder($orderId, $token) : [];
        $status = $result['status'] ?? '';

        if ($status !== 'COMPLETED') {
            echo json_encode(['error' => 'Pagamento não completado: ' . $status]);
            exit;
        }

        $db  = getDB();
        $enc = $db->prepare('SELECT * FROM encomendas WHERE id=? AND user_id=? AND status="pendente" LIMIT 1');
        $enc->execute([$encId, currentUserId()]);
        if (!$enc->fetch()) { echo json_encode(['error' => 'Encomenda inválida']); exit; }

        $txId = $result['purchase_units'][0]['payments']['captures'][0]['id'] ?? $orderId;
        $db->prepare('UPDATE encomendas SET status="pago" WHERE id=?')->execute([$encId]);
        $db->prepare('INSERT INTO pagamentos (encomenda_id, valor, metodo, paypal_tx_id, status) VALUES (?,?,"paypal",?,"pago")')
           ->execute([$encId, $_SESSION['pending_encomenda_total'] ?? 0, $txId]);

        $this->processarPagamento($encId, $db);

        unset($_SESSION['pending_encomenda_id'], $_SESSION['pending_encomenda_total'],
              $_SESSION['checkout_desconto'], $_SESSION['checkout_codigo']);

        echo json_encode(['redirect' => BASE_URL . '/checkout/sucesso?enc=' . $encId]);
        exit;
    }

    // página de sucesso — o PayPal redireciona para cá depois do pagamento
    public function sucesso(): void {
        $encId = (int)($_GET['enc'] ?? $_SESSION['pending_encomenda_id'] ?? 0);
        if (!$encId) redirect('/');

        $db  = getDB();
        // sem AND user_id porque a sessão pode estar vazia momentaneamente após redirect do PayPal
        $enc = $db->prepare('SELECT * FROM encomendas WHERE id = ? LIMIT 1');
        $enc->execute([$encId]);
        $encomenda = $enc->fetch();

        if (!$encomenda) redirect('/');

        // às vezes o redirect do PayPal chega antes do IPN (webhook)
        // nesse caso processo o pagamento aqui mesmo para não deixar o utilizador à espera
        if ($encomenda['status'] === 'pendente') {
            $db->prepare('UPDATE encomendas SET status = "pago" WHERE id = ?')->execute([$encId]);
            $this->processarPagamento($encId, $db);
        }

        // limpo a sessão de checkout
        unset($_SESSION['pending_encomenda_id'], $_SESSION['checkout_desconto'], $_SESSION['checkout_codigo']);

        $pageTitle = 'Encomenda confirmada';
        require BASE_PATH . '/views/checkout/sucesso.php';
    }

    // AJAX — cancela a encomenda pendente quando o popup é fechado
    public function cancelarEnc(): void {
        header('Content-Type: application/json');
        $data  = json_decode(file_get_contents('php://input'), true) ?? [];
        $encId = (int)($data['enc_id'] ?? $_SESSION['pending_encomenda_id'] ?? 0);
        if ($encId && isLoggedIn()) {
            getDB()->prepare('UPDATE encomendas SET status="cancelado" WHERE id=? AND user_id=? AND status="pendente"')
                   ->execute([$encId, currentUserId()]);
        }
        unset($_SESSION['pending_encomenda_id'], $_SESSION['pending_encomenda_total']);
        echo json_encode(['success' => true]);
        exit;
    }

    // página de cancelamento — o utilizador voltou atrás no PayPal
    public function cancelado(): void {
        requireLogin();
        $encId = (int)($_GET['enc'] ?? 0);
        if ($encId) {
            $db = getDB();
            // só cancelo se ainda estiver pendente — segurança contra race conditions
            $db->prepare('UPDATE encomendas SET status = "cancelado" WHERE id = ? AND user_id = ? AND status = "pendente"')
               ->execute([$encId, currentUserId()]);
        }
        $pageTitle = 'Pagamento cancelado';
        require BASE_PATH . '/views/checkout/cancelado.php';
    }

    // IPN — webhook do PayPal, chamado pelo servidor do PayPal em background
    // NÃO é chamado pelo browser do utilizador
    public function ipn(): void {
        $raw = file_get_contents('php://input');
        parse_str($raw, $data);

        // verifico a autenticidade com o PayPal antes de fazer seja o que for
        require_once BASE_PATH . '/includes/paypal.php';
        if (!verifyPayPalIPN($raw)) {
            http_response_code(200); // mesmo em caso de INVALID respondo 200 (o PayPal não volta a tentar)
            exit;
        }

        $encId  = (int)($data['custom'] ?? 0); // o 'custom' que mandei no form
        $status = $data['payment_status'] ?? '';
        $txId   = $data['txn_id'] ?? '';       // ID da transacção no PayPal
        $valor  = (float)($data['mc_gross'] ?? 0);

        if ($status === 'Completed' && $encId > 0) {
            $db  = getDB();
            $enc = $db->prepare('SELECT * FROM encomendas WHERE id = ? LIMIT 1');
            $enc->execute([$encId]);
            $encomenda = $enc->fetch();

            // só processo se ainda estiver pendente (evita processar duas vezes)
            if ($encomenda && $encomenda['status'] === 'pendente') {
                $db->prepare('UPDATE encomendas SET status = "pago" WHERE id = ?')->execute([$encId]);
                $db->prepare(
                    'INSERT INTO pagamentos (encomenda_id, valor, metodo, paypal_tx_id, status)
                     VALUES (?, ?, "paypal", ?, "pago")'
                )->execute([$encId, $valor, $txId]);
                $this->processarPagamento($encId, $db);
            }
        }
        http_response_code(200); // o PayPal precisa de 200 ou volta a tentar
        exit;
    }

    // após confirmação de pagamento: baixa o stock, limpa o carrinho, gera fatura
    private function processarPagamento(int $encId, PDO $db): void {
        require_once BASE_PATH . '/includes/email.php';

        $items = $db->prepare('SELECT * FROM encomendas_itens WHERE encomenda_id = ?');
        $items->execute([$encId]);
        foreach ($items->fetchAll() as $item) {
            // o que o armazém não cobre fica reservado nas remessas por chegar
            // a ordem importa: stock_reservado tem de ser calculado com o stock antigo
            $db->prepare('UPDATE produtos SET stock_reservado = stock_reservado + GREATEST(0, ? - stock), stock = GREATEST(0, stock - ?) WHERE id = ?')
               ->execute([$item['quantidade'], $item['quantidade'], $item['produto_id']]);

            // se o stock ficou abaixo do mínimo, crio um alerta para o painel e envio email ao armazém
            $prod = $db->prepare('SELECT stock, stock_minimo, titulo FROM produtos WHERE id = ? LIMIT 1');
            $prod->execute([$item['produto_id']]);
            $p = $prod->fetch();
            if ($p && $p['stock'] <= $p['stock_minimo']) {
                $db->prepare(
                    'INSERT INTO stock_alertas (produto_id, stock_atual, stock_minimo) VALUES (?, ?, ?)'
                )->execute([$item['produto_id'], $p['stock'], $p['stock_minimo']]);
                sendAlertaStockBaixo($p['titulo'], (int)$p['stock'], (int)$p['stock_minimo']);
            }
        }

        // limpo o carrinho do utilizador
        $enc = $db->prepare('SELECT user_id FROM encomendas WHERE id = ? LIMIT 1');
        $enc->execute([$encId]);
        $e = $enc->fetch();
        if ($e) {
            $db->prepare('DELETE FROM carrinho WHERE user_id = ?')->execute([$e['user_id']]);
        }

        $this->gerarFatura($encId, $db);

        // envia email de confirmação com a fatura incluída no corpo
        $owner = $db->prepare('SELECT u.email, u.nome, e.total FROM encomendas e JOIN utilizadores u ON u.id=e.user_id WHERE e.id=? LIMIT 1');
        $owner->execute([$encId]);
        if ($row = $owner->fetch()) {
            // email 1: confirmação de pagamento (imediato, sem PDF)
            sendOrderConfirmation($row['email'], $row['nome'], $encId);

            // email 2: fatura em PDF (ou HTML se FPDF indisponível)
            require_once BASE_PATH . '/includes/fatura.php';
            $faturaRow = $db->prepare('SELECT * FROM faturas WHERE encomenda_id = ? LIMIT 1');
            $faturaRow->execute([$encId]);
            if ($fatura = $faturaRow->fetch()) {
                enviarFaturaEmail($fatura, $row['email'], $row['nome']);
            }

            sendAlertaNovaEncomenda($encId, (float)$row['total']);
        }

        // subscrever newsletter se o utilizador consentiu durante o checkout
        if (!empty($_SESSION['checkout_marketing'])) {
            $owner2 = $db->prepare('SELECT email FROM utilizadores WHERE id=(SELECT user_id FROM encomendas WHERE id=? LIMIT 1) LIMIT 1');
            $owner2->execute([$encId]);
            $email2 = $owner2->fetchColumn();
            if ($email2 && filter_var($email2, FILTER_VALIDATE_EMAIL)) {
                $db->prepare('INSERT IGNORE INTO newsletter (email) VALUES (?)')->execute([$email2]);
            }
        }

        auditLog('pagamento_confirmado', 'encomendas', $encId);
    }

    // cria o registo da fatura na BD (número sequencial, dados em JSON)
    // a view da fatura depois lê daqui para gerar o PDF/HTML
    private function gerarFatura(int $encId, PDO $db): void {
        $stmt = $db->prepare(
            'SELECT e.*, u.nome, u.email, cd.codigo AS codigo_desconto FROM encomendas e
             JOIN utilizadores u ON u.id = e.user_id
             LEFT JOIN codigos_desconto cd ON cd.id = e.codigo_desconto_id WHERE e.id = ? LIMIT 1'
        );
        $stmt->execute([$encId]);
        $enc = $stmt->fetch();
        if (!$enc) return;

        $items = $db->prepare(
            'SELECT ei.*, COALESCE(ei.titulo_snapshot, p.titulo) AS titulo
             FROM encomendas_itens ei
             LEFT JOIN produtos p ON p.id = ei.produto_id WHERE ei.encomenda_id = ?'
        );
        $items->execute([$encId]);
        $itemsData = $items->fetchAll();

        // número de fatura sequencial — MAX + 1
        $nrMax    = (int)$db->query('SELECT COALESCE(MAX(nr_fatura), 0) FROM faturas')->fetchColumn();
        $nrFatura = $nrMax + 1;

        // guardo os dados do cliente e itens em JSON para snapshot histórico
        // mesmo que o cliente mude a morada depois, a fatura fica correcta
        $fat = $enc['faturacao_json'] ? json_decode($enc['faturacao_json'], true) : null;
        $dadosCliente = json_encode([
            'nome'            => $enc['nome'],
            'email'           => $enc['email'],
            'morada'          => $fat ? ($fat['morada'] ?? '') : $enc['morada_entrega'],
            'codigo_postal'   => $fat ? ($fat['codigo_postal'] ?? '') : ($enc['codigo_postal'] ?? ''),
            'cidade'          => $fat ? ($fat['cidade'] ?? '') : $enc['cidade'],
            'pais'            => $fat ? ($fat['pais'] ?? '') : $enc['pais'],
            'nif'             => $enc['nif'] ?? '',
            'morada_envio'    => $fat ? $enc['morada_entrega'] : null,
            'contacto'        => $enc['contacto'] ?? '',
            'tipo_entrega'    => $enc['tipo_entrega'] ?? 'envio',
            'portes'          => (float)($enc['portes'] ?? 0),
            'desconto'        => (float)($enc['desconto'] ?? 0),
            'codigo_desconto' => $enc['codigo_desconto'] ?? '',
        ]);
        $itemsJson = json_encode($itemsData);

        $db->prepare(
            'INSERT INTO faturas (encomenda_id, nr_fatura, dados_cliente, items, total)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$encId, $nrFatura, $dadosCliente, $itemsJson, $enc['total']]);
    }

    // AJAX — validar e aplicar código de desconto
    public function aplicarDesconto(): void {
        header('Content-Type: application/json');
        requireLogin();

        $data   = json_decode(file_get_contents('php://input'), true) ?? [];
        $codigo = strtoupper(trim($data['codigo'] ?? ''));
        $csrf   = $data['csrf_token'] ?? (getallheaders()['X-CSRF-Token'] ?? '');

        if (!verifyCsrfToken($csrf) || empty($codigo)) {
            echo json_encode(['success' => false, 'message' => 'Código inválido.']); return;
        }

        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT * FROM v_codigos_desconto
             WHERE codigo = ? AND ativo = 1
               AND (validade IS NULL OR validade >= CURDATE())
               AND (usos_max IS NULL OR usos_atuais < usos_max)
             LIMIT 1'
        );
        $stmt->execute([$codigo]);
        $cod = $stmt->fetch();

        if (!$cod) {
            echo json_encode(['success' => false, 'message' => 'Código inválido ou expirado.']); return;
        }

        // verificar limite por conta
        if ($cod['usos_max_por_conta'] && isLoggedIn()) {
            $usosContaStmt = $db->prepare("SELECT COUNT(*) FROM encomendas WHERE user_id=? AND codigo_desconto_id=? AND status NOT IN ('cancelado','pendente')");
            $usosContaStmt->execute([currentUserId(), $cod['id']]);
            if ((int)$usosContaStmt->fetchColumn() >= $cod['usos_max_por_conta']) {
                echo json_encode(['success' => false, 'message' => 'Já atingiste o limite de usos deste código.']); return;
            }
        }

        $items    = $this->getCartItems($db);
        $subtotal = array_sum(array_map(fn($i) => $i['preco_final'] * $i['qt'], $items));

        // tipo "percentagem" → % do subtotal; senão → valor fixo (limitado ao subtotal)
        $desconto = $cod['tipo'] === 'percentagem'
            ? round($subtotal * $cod['desconto'] / 100, 2)
            : min($cod['desconto'], $subtotal);

        // guardo na sessão para usar no processar()
        $_SESSION['checkout_desconto'] = $desconto;
        $_SESSION['checkout_codigo']   = $codigo;

        echo json_encode([
            'success'  => true,
            'message'  => "Desconto de {$desconto}€ aplicado!",
            'desconto' => $desconto,
            'total'    => max(0, $subtotal - $desconto),
            'codigo'   => $codigo,
        ]);
    }

    // confirma, antes de criar a encomenda, que cada artigo ainda pode ser vendido nessa quantidade
    // devolve a mensagem de erro, ou null se estiver tudo bem
    private function validarStock(PDO $db, array $items): ?string {
        // variantes do mesmo produto contam para o mesmo limite
        $quantidades = [];
        $titulos     = [];
        foreach ($items as $i) {
            $quantidades[$i['produto_id']] = ($quantidades[$i['produto_id']] ?? 0) + $i['qt'];
            $titulos[$i['produto_id']]     = $i['titulo'];
        }

        foreach ($quantidades as $id => $qt) {
            $max = Produto::estadoAtual((int)$id)['max'];
            if ($qt > $max) {
                return $max > 0
                    ? "Só podes encomendar $max unidade(s) de {$titulos[$id]}."
                    : "{$titulos[$id]} está esgotado.";
            }
        }
        return null;
    }

    // busca os itens do carrinho do utilizador logado (só para checkout, não suporta guest)
    private function getCartItems(PDO $db): array {
        $stmt = $db->prepare(
            'SELECT c.*, p.titulo, p.imagem_principal, p.stock,
                    COALESCE(pv.preco,
                        CASE WHEN p.preco_promo IS NOT NULL
                                  AND (p.promo_inicio IS NULL OR p.promo_inicio <= CURDATE())
                                  AND (p.promo_fim   IS NULL OR p.promo_fim   >= CURDATE())
                             THEN p.preco_promo ELSE p.preco END) AS preco_final
             FROM carrinho c
             JOIN v_produtos p ON p.id = c.produto_id
             LEFT JOIN produto_variantes pv ON pv.id = c.variante_id
             WHERE c.user_id = ? AND p.ativo = 1'
        );
        $stmt->execute([currentUserId()]);
        return $stmt->fetchAll();
    }
}
