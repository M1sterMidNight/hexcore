<?php
// ============================================================
// HomeController.php — página principal do site
// agrega tudo o que aparece na homepage num único método
// ============================================================

require_once BASE_PATH . '/models/Produto.php';

class HomeController {

    public function index(): void {
        $db = getDB();

        // banners/slides do topo da página (ordenados pela coluna 'ordem')
        $slides = $db->query(
            'SELECT * FROM slides WHERE ativo = 1 ORDER BY ordem ASC'
        )->fetchAll();

        // produtos marcados como destaque — os que quero destacar na homepage
        // junto o rating médio para mostrar as estrelas
        $destaque = $db->query(
            'SELECT p.*, c.titulo AS cat_titulo,
                    COALESCE(AVG(a.rating), 0) AS rating_avg,
                    COUNT(a.id) AS rating_count
             FROM v_produtos p
             JOIN categorias c ON p.categoria_id = c.id
             LEFT JOIN avaliacoes a ON a.produto_id = p.id AND a.aprovado = 1
             WHERE p.ativo = 1 AND p.destaque = 1
             GROUP BY p.id
             ORDER BY p.created_at DESC
             LIMIT 8'
        )->fetchAll();

        // os 8 produtos mais recentes (secção "últimas chegadas")
        $ultimos = $db->query(
            'SELECT p.*, c.titulo AS cat_titulo,
                    COALESCE(AVG(a.rating), 0) AS rating_avg
             FROM v_produtos p
             JOIN categorias c ON p.categoria_id = c.id
             LEFT JOIN avaliacoes a ON a.produto_id = p.id AND a.aprovado = 1
             WHERE p.ativo = 1
             GROUP BY p.id
             ORDER BY p.created_at DESC
             LIMIT 8'
        )->fetchAll();

        // promoções activas — ordeno pelo maior desconto absoluto
        // a condição de datas permite promoções sem data (eternas) ou com intervalo definido
        $promos = $db->query(
            'SELECT p.*, c.titulo AS cat_titulo,
                    COALESCE(AVG(a.rating), 0) AS rating_avg
             FROM v_produtos p
             JOIN categorias c ON p.categoria_id = c.id
             LEFT JOIN avaliacoes a ON a.produto_id = p.id AND a.aprovado = 1
             WHERE p.ativo = 1
               AND p.preco_promo IS NOT NULL
               AND (p.promo_inicio IS NULL OR p.promo_inicio <= CURDATE())
               AND (p.promo_fim   IS NULL OR p.promo_fim   >= CURDATE())
             GROUP BY p.id
             ORDER BY (p.preco - p.preco_promo) DESC
             LIMIT 8'
        )->fetchAll();

        $destaque = Produto::comImagens($destaque);
        $ultimos  = Produto::comImagens($ultimos);
        $promos   = Produto::comImagens($promos);

        // todas as categorias activas com contagem de produtos (para o menu/grid de categorias)
        $categorias = $db->query(
            'SELECT c.*, COUNT(p.id) AS total
             FROM categorias c
             LEFT JOIN v_produtos p ON p.categoria_id = c.id AND p.ativo = 1
             WHERE c.ativo = 1
             GROUP BY c.id
             ORDER BY total DESC'
        )->fetchAll();

        // últimos 3 posts do blog para a secção de notícias da homepage
        $blogPosts = $db->query(
            'SELECT bp.*, u.nome AS autor_nome, bc.nome AS cat_nome
             FROM blog_posts bp
             JOIN utilizadores u ON u.id = bp.autor_id
             JOIN blog_categorias bc ON bc.id = bp.cat_id
             WHERE bp.status = "publicado"
             ORDER BY bp.published_at DESC
             LIMIT 3'
        )->fetchAll();

        // ids dos produtos na wishlist do utilizador — para marcar o ícone de coração
        // só busco se estiver logado, senão fica array vazio e os corações ficam todos a cinzento
        $wishlistIds = [];
        if (isLoggedIn()) {
            $stmt = $db->prepare('SELECT produto_id FROM wishlist WHERE user_id = ?');
            $stmt->execute([currentUserId()]);
            $wishlistIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }

        $pageTitle = 'Início';
        require BASE_PATH . '/views/home/index.php';
    }
}
