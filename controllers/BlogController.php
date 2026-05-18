<?php
// ============================================================
// BlogController.php — listagem de posts e página de detalhe
// ============================================================

class BlogController {

    // listagem de posts com paginação e filtro por categoria
    public function index(): void {
        $db    = getDB();
        $page  = max(1, (int)($_GET['p'] ?? 1));
        $per   = 9; // 9 posts por página (3 colunas × 3 linhas)
        $catId = (int)($_GET['cat'] ?? 0);

        $where  = ['bp.status = "publicado"']; // nunca mostrar rascunhos
        $params = [];
        if ($catId) { $where[] = 'bp.cat_id = ?'; $params[] = $catId; }

        $whereStr = implode(' AND ', $where);

        // contagem para a paginação
        $stmt = $db->prepare("SELECT COUNT(*) FROM blog_posts bp WHERE $whereStr");
        $stmt->execute($params);
        $total      = (int)$stmt->fetchColumn();
        $totalPages = max(1, ceil($total / $per));

        $stmt = $db->prepare(
            "SELECT bp.*, u.nome AS autor_nome, bc.nome AS cat_nome, bc.slug AS cat_slug
             FROM blog_posts bp
             JOIN utilizadores u ON u.id = bp.autor_id
             JOIN blog_categorias bc ON bc.id = bp.cat_id
             WHERE $whereStr
             ORDER BY bp.published_at DESC
             LIMIT $per OFFSET " . (($page - 1) * $per)
        );
        $stmt->execute($params);
        $posts = $stmt->fetchAll();

        // categorias para o sidebar com contagem de posts publicados
        $categorias = $db->query(
            'SELECT bc.*, COUNT(bp.id) AS total
             FROM blog_categorias bc
             LEFT JOIN blog_posts bp ON bp.cat_id = bc.id AND bp.status = "publicado"
             GROUP BY bc.id ORDER BY total DESC'
        )->fetchAll();

        // posts recentes para o widget da sidebar
        $recStmt  = $db->query("SELECT id,titulo,slug,imagem_destaque AS imagem,published_at FROM blog_posts WHERE status='publicado' ORDER BY published_at DESC LIMIT 5");
        $recentes = $recStmt->fetchAll();

        $paginaAtual  = $page;
        $totalPaginas = $totalPages;
        $pageTitle    = 'Blog';
        require BASE_PATH . '/views/blog/index.php';
    }

    // /blog/categoria/{slug} → redireciona para /blog?cat=id
    public function categoria(string $slug): void {
        $db  = getDB();
        $cat = $db->prepare('SELECT id FROM blog_categorias WHERE slug = ? LIMIT 1');
        $cat->execute([$slug]);
        $row = $cat->fetch();
        redirect(BASE_URL . '/blog' . ($row ? '?cat=' . $row['id'] : ''));
    }

    // página de detalhe de um post — /blog/{slug}
    public function post(string $slug): void {
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT bp.*, u.nome AS autor_nome, u.imagem AS autor_img,
                    bc.nome AS cat_nome, bc.slug AS cat_slug
             FROM blog_posts bp
             JOIN utilizadores u ON u.id = bp.autor_id
             JOIN blog_categorias bc ON bc.id = bp.cat_id
             WHERE bp.slug = ? AND bp.status = "publicado" LIMIT 1'
        );
        $stmt->execute([$slug]);
        $post = $stmt->fetch();

        if (!$post) {
            http_response_code(404);
            include BASE_PATH . '/views/errors/404.php';
            return;
        }

        // outros posts da mesma categoria para o "lê também"
        $rel = $db->prepare(
            'SELECT bp.*, u.nome AS autor_nome, bc.nome AS cat_nome
             FROM blog_posts bp
             JOIN utilizadores u ON u.id = bp.autor_id
             JOIN blog_categorias bc ON bc.id = bp.cat_id
             WHERE bp.cat_id = ? AND bp.id != ? AND bp.status = "publicado"
             ORDER BY bp.published_at DESC LIMIT 3'
        );
        $rel->execute([$post['cat_id'], $post['id']]);
        $relacionados = $rel->fetchAll();

        $pageTitle = $post['titulo'];
        $pageDesc  = $post['resumo'] ?? substr(strip_tags($post['conteudo']), 0, 160);
        require BASE_PATH . '/views/blog/post.php';
    }
}
