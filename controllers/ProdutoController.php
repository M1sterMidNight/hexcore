<?php
class ProdutoController {

    public function index(string $slug): void {
        $db = getDB();

        $stmt = $db->prepare(
            'SELECT p.*, c.titulo AS cat_titulo, c.slug AS cat_slug, m.nome AS marca_nome, m.logo AS marca_logo, m.website AS marca_website, m.mostrar_nome AS marca_mostrar_nome, m.clicavel AS marca_clicavel
             FROM produtos p
             JOIN categorias c ON p.categoria_id = c.id
             LEFT JOIN marcas m ON m.id = p.marca_id
             WHERE p.slug = ? AND p.ativo = 1 LIMIT 1'
        );
        $stmt->execute([$slug]);
        $produto = $stmt->fetch();

        if (!$produto) {
            http_response_code(404);
            include BASE_PATH . '/views/errors/404.php';
            return;
        }

        $id = $produto['id'];

        // variantes agrupadas por tipo
        $varStmt = $db->prepare('SELECT * FROM produto_variantes WHERE produto_id = ? ORDER BY nome, valor');
        $varStmt->execute([$id]);
        $varGrupos = [];
        foreach ($varStmt->fetchAll() as $v) { $varGrupos[$v['nome']][] = $v; }

        // especificações detalhadas agrupadas por grupo
        $specStmt = $db->prepare('SELECT * FROM produto_especificacoes WHERE produto_id = ? ORDER BY grupo, ordem, id');
        $specStmt->execute([$id]);
        $especGrupos = [];
        foreach ($specStmt->fetchAll() as $s) { $especGrupos[$s['grupo']][] = $s; }

        // avaliações aprovadas
        $avalStmt = $db->prepare(
            'SELECT a.*,
                    COALESCE(NULLIF(u.nome_publico,""), SUBSTRING_INDEX(u.nome," ",1)) AS user_nome,
                    u.imagem AS user_img
             FROM avaliacoes a JOIN utilizadores u ON u.id = a.user_id
             WHERE a.produto_id = ? AND a.aprovado = 1 ORDER BY a.created_at DESC'
        );
        $avalStmt->execute([$id]);
        $avaliacoes  = $avalStmt->fetchAll();
        $ratingAvg   = count($avaliacoes) ? round(array_sum(array_column($avaliacoes,'rating')) / count($avaliacoes), 1) : 0;
        $ratingCount = count($avaliacoes);
        $ratingDist  = array_fill(1, 5, 0);
        foreach ($avaliacoes as $a) { $ratingDist[$a['rating']]++; }

        // já avaliou?
        $jaAvaliou = false;
        if (isLoggedIn()) {
            $s = $db->prepare('SELECT id FROM avaliacoes WHERE produto_id = ? AND user_id = ? LIMIT 1');
            $s->execute([$id, currentUserId()]);
            $jaAvaliou = (bool)$s->fetch();
        }

        // comprou o produto? (encomenda paga ou entregue com este produto)
        $podeAvaliar = false;
        if (isLoggedIn() && !$jaAvaliou) {
            $s = $db->prepare(
                'SELECT 1 FROM encomendas_itens ei
                 JOIN encomendas e ON e.id = ei.encomenda_id
                 WHERE ei.produto_id = ? AND e.user_id = ? AND e.status IN ("pago","enviado","entregue")
                 LIMIT 1'
            );
            $s->execute([$id, currentUserId()]);
            $podeAvaliar = (bool)$s->fetch();
        }

        // wishlist
        $inWishlist = false;
        if (isLoggedIn()) {
            $s = $db->prepare('SELECT id FROM wishlist WHERE user_id = ? AND produto_id = ? LIMIT 1');
            $s->execute([currentUserId(), $id]);
            $inWishlist = (bool)$s->fetch();
        }

        // produtos relacionados
        $relStmt = $db->prepare(
            'SELECT p.*, COALESCE(p.preco_promo, p.preco) AS preco_final
             FROM produtos p WHERE p.categoria_id = ? AND p.id != ? AND p.ativo = 1
             ORDER BY RAND() LIMIT 4'
        );
        $relStmt->execute([$produto['categoria_id'], $id]);
        $relacionados = $relStmt->fetchAll();

        // promoção activa
        $hasPromo = !empty($produto['preco_promo'])
                    && (empty($produto['promo_inicio']) || $produto['promo_inicio'] <= date('Y-m-d'))
                    && (empty($produto['promo_fim'])    || $produto['promo_fim']    >= date('Y-m-d'));
        $precoFinal  = $hasPromo ? $produto['preco_promo'] : $produto['preco'];
        $wishlistIds = $inWishlist ? [$id] : [];

        $pageTitle = $produto['titulo'];
        $pageDesc  = substr(strip_tags($produto['descricao'] ?? ''), 0, 160);
        require BASE_PATH . '/views/produto/index.php';
    }

    public function submitAvaliacao(): void {
        header('Content-Type: application/json');
        requireLogin();

        $csrf   = $_POST['csrf_token'] ?? (getallheaders()['X-CSRF-Token'] ?? '');
        $prodId = (int)($_POST['produto_id'] ?? 0);
        $rating = (int)($_POST['rating']     ?? 0);
        $titulo = trim($_POST['titulo']      ?? '');
        $coment = trim($_POST['comentario']  ?? '');

        if (!verifyCsrfToken($csrf) || $prodId <= 0 || $rating < 1 || $rating > 5) {
            echo json_encode(['success' => false, 'error' => 'Dados inválidos.']); return;
        }

        $db = getDB();

        // verificar se o produto existe
        $p = $db->prepare('SELECT id FROM produtos WHERE id = ? AND ativo = 1 LIMIT 1');
        $p->execute([$prodId]);
        if (!$p->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Produto não encontrado.']); return;
        }

        // verificar duplicado
        $dup = $db->prepare('SELECT id FROM avaliacoes WHERE produto_id = ? AND user_id = ? LIMIT 1');
        $dup->execute([$prodId, currentUserId()]);
        if ($dup->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Já avaliaste este produto.']); return;
        }

        // verificar compra
        $compra = $db->prepare(
            'SELECT 1 FROM encomendas_itens ei
             JOIN encomendas e ON e.id = ei.encomenda_id
             WHERE ei.produto_id = ? AND e.user_id = ? AND e.status IN ("pago","enviado","entregue") LIMIT 1'
        );
        $compra->execute([$prodId, currentUserId()]);
        if (!$compra->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Só podes avaliar produtos que compraste.']); return;
        }

        $db->prepare(
            'INSERT INTO avaliacoes (produto_id, user_id, rating, titulo, comentario, aprovado) VALUES (?, ?, ?, ?, ?, 0)'
        )->execute([$prodId, currentUserId(), $rating, $titulo ?: null, $coment ?: null]);

        echo json_encode(['success' => true, 'message' => 'Avaliação submetida. Aguarda aprovação.']);
    }
}
