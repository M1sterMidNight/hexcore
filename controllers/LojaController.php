<?php
require_once BASE_PATH . '/models/Produto.php';

class LojaController {

    public function index(): void {
        $db   = getDB();
        $data = $this->buildListing($db, []);
        $data['pageTitle'] = $data['q'] ? "\"{$data['q']}\"" : 'Loja';
        $data['extraJs']   = ['loja.js'];
        extract($data);
        require BASE_PATH . '/views/loja/index.php';
    }

    public function categoria(string $slug): void {
        $db  = getDB();
        $cat = $db->prepare('SELECT * FROM categorias WHERE slug = ? AND ativo = 1 LIMIT 1');
        $cat->execute([$slug]);
        $categoria = $cat->fetch();
        if (!$categoria) { http_response_code(404); include BASE_PATH . '/views/errors/404.php'; return; }

        $data = $this->buildListing($db, ['catId' => (int)$categoria['id']]);
        $data['pageTitle']    = $categoria['titulo'];
        $data['catId']        = (int)$categoria['id'];
        $data['catSlug']      = $slug;
        $data['categoriaAtiva'] = $categoria;
        $data['extraJs']      = ['loja.js'];
        extract($data);
        require BASE_PATH . '/views/loja/index.php';
    }

    public function subcategoria(string $catSlug, string $subSlug): void {
        $db  = getDB();
        $cat = $db->prepare('SELECT * FROM categorias WHERE slug = ? AND ativo = 1 LIMIT 1');
        $cat->execute([$catSlug]);
        $categoria = $cat->fetch();
        if (!$categoria) { http_response_code(404); include BASE_PATH . '/views/errors/404.php'; return; }

        $sub = $db->prepare('SELECT * FROM subcategorias WHERE slug = ? AND categoria_id = ? AND ativo = 1 LIMIT 1');
        $sub->execute([$subSlug, $categoria['id']]);
        $subcategoria = $sub->fetch();
        if (!$subcategoria) { http_response_code(404); include BASE_PATH . '/views/errors/404.php'; return; }

        $data = $this->buildListing($db, ['catId' => (int)$categoria['id'], 'subcatId' => (int)$subcategoria['id']]);
        $data['pageTitle']      = $subcategoria['titulo'];
        $data['catId']          = (int)$categoria['id'];
        $data['catSlug']        = $catSlug;
        $data['subcatSlug']     = $subSlug;
        $data['categoriaAtiva'] = $categoria;
        $data['subcategoriaAtiva'] = $subcategoria;
        $data['extraJs']        = ['loja.js'];
        extract($data);
        require BASE_PATH . '/views/loja/index.php';
    }

    public function sugestoes(): void {
        header('Content-Type: application/json');
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) { echo json_encode([]); return; }

        $db   = getDB();
        $like = '%' . $q . '%';
        $st   = $db->prepare(
            'SELECT p.titulo, p.slug, p.imagem_principal,
                    COALESCE(p.preco_promo, p.preco) AS preco_final,
                    c.titulo AS cat_titulo
             FROM v_produtos p JOIN categorias c ON p.categoria_id = c.id
             WHERE p.ativo = 1 AND (p.titulo LIKE ? OR EXISTS (SELECT 1 FROM produto_keywords k WHERE k.produto_id = p.id AND k.keyword LIKE ?))
             ORDER BY p.destaque DESC, p.created_at DESC LIMIT 6'
        );
        $st->execute([$like, $like]);
        echo json_encode(array_map(fn($r) => [
            'titulo'    => $r['titulo'],
            'slug'      => $r['slug'],
            'preco'     => number_format((float)$r['preco_final'], 2, ',', '.'),
            'categoria' => $r['cat_titulo'],
            'imagem'    => $r['imagem_principal'] ? BASE_URL . '/uploads/' . $r['imagem_principal'] : null,
        ], $st->fetchAll()));
    }

    // ── query partilhada por index / categoria / subcategoria ─────
    private function buildListing(PDO $db, array $force): array {
        $q             = trim($_GET['q']    ?? '');
        $catId         = $force['catId']    ?? (int)($_GET['cat']    ?? 0);
        $subcatId      = $force['subcatId'] ?? (int)($_GET['subcat'] ?? 0);
        $precoMin      = isset($_GET['pmin']) && $_GET['pmin'] !== '' ? (float)$_GET['pmin'] : 0;
        $precoMax      = isset($_GET['pmax']) && $_GET['pmax'] !== '' ? (float)$_GET['pmax'] : null;
        $sort          = $_GET['sort']  ?? 'novidade';
        $promo         = !empty($_GET['promo']);
        $destaque      = !empty($_GET['destaque']);
        $page          = max(1, (int)($_GET['p'] ?? 1));
        $perPage       = ITEMS_PER_PAGE;
        $offset        = ($page - 1) * $perPage;
        $marcasFiltro  = array_filter((array)($_GET['marca'] ?? []));
        $dispFiltro    = array_filter((array)($_GET['disp']  ?? []));
        $dispValidos   = ['em_stock','3_5_dias','por_encomenda','esgotado','em_transito'];

        $where  = ['p.ativo = 1'];
        $params = [];

        if ($q) {
            $where[]  = '(p.titulo LIKE ? OR EXISTS (SELECT 1 FROM produto_keywords k WHERE k.produto_id = p.id AND k.keyword LIKE ?) OR p.descricao LIKE ?)';
            $like     = "%$q%";
            $params   = array_merge($params, [$like, $like, $like]);
        }
        if ($catId)    { $where[] = 'p.categoria_id = ?';    $params[] = $catId; }
        if ($subcatId) { $where[] = 'p.subcategoria_id = ?'; $params[] = $subcatId; }
        if ($promo)    { $where[] = 'p.preco_promo IS NOT NULL AND (p.promo_fim IS NULL OR p.promo_fim >= CURDATE())'; }
        if ($destaque) { $where[] = 'p.destaque = 1'; }
        if ($precoMin) { $where[] = 'COALESCE(p.preco_promo, p.preco) >= ?'; $params[] = $precoMin; }
        if ($precoMax !== null) { $where[] = 'COALESCE(p.preco_promo, p.preco) <= ?'; $params[] = $precoMax; }
        if ($marcasFiltro) {
            $marcasFiltro = array_map('intval', $marcasFiltro);
            $ph = implode(',', array_fill(0, count($marcasFiltro), '?'));
            $where[] = "p.marca_id IN ($ph)";
            $params  = array_merge($params, array_values($marcasFiltro));
        }
        $dispFiltro = array_values(array_intersect($dispFiltro, $dispValidos));
        if ($dispFiltro) {
            $ph = implode(',', array_fill(0, count($dispFiltro), '?'));
            $where[] = "p.disponibilidade_efetiva IN ($ph)";
            $params  = array_merge($params, $dispFiltro);
        }

        $orderMap = [
            'novidade'       => 'p.created_at DESC',
            'preco_asc'      => 'preco_final ASC',
            'preco_desc'     => 'preco_final DESC',
            'avaliacao'      => 'rating_avg DESC',
            'nome'           => 'p.titulo ASC',
            'mais_vendidos'  => 'total_vendido DESC',
        ];
        $orderBy  = $orderMap[$sort] ?? 'p.created_at DESC';
        $whereStr = implode(' AND ', $where);

        $stmtCount = $db->prepare("SELECT COUNT(*) FROM v_produtos p WHERE $whereStr");
        $stmtCount->execute($params);
        $total      = (int)$stmtCount->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));

        $stmtProd = $db->prepare(
            "SELECT p.*, c.titulo AS cat_titulo, m.nome AS marca_nome,
                    COALESCE(p.preco_promo, p.preco) AS preco_final,
                    COALESCE(AVG(a.rating), 0) AS rating_avg,
                    COUNT(DISTINCT a.id) AS rating_count,
                    COALESCE(SUM(ei.quantidade), 0) AS total_vendido
             FROM v_produtos p
             JOIN categorias c ON p.categoria_id = c.id
             LEFT JOIN marcas m ON m.id = p.marca_id
             LEFT JOIN avaliacoes a ON a.produto_id = p.id AND a.aprovado = 1
             LEFT JOIN encomendas_itens ei ON ei.produto_id = p.id
             LEFT JOIN encomendas en ON en.id = ei.encomenda_id AND en.status IN ('pago','enviado','entregue')
             WHERE $whereStr GROUP BY p.id ORDER BY $orderBy
             LIMIT $perPage OFFSET $offset"
        );
        $stmtProd->execute($params);
        $produtos = Produto::comImagens($stmtProd->fetchAll());

        // marcas disponíveis para o filtro (só das que têm produtos ativos)
        $marcasDB = $db->query(
            'SELECT m.id, m.nome FROM marcas m
             INNER JOIN produtos p ON p.marca_id = m.id AND p.ativo = 1
             GROUP BY m.id, m.nome ORDER BY m.nome ASC'
        )->fetchAll();

        // categorias com contagem
        $categorias = $db->query(
            'SELECT c.*, COUNT(p.id) AS total
             FROM categorias c LEFT JOIN v_produtos p ON p.categoria_id = c.id AND p.ativo = 1
             WHERE c.ativo = 1 GROUP BY c.id ORDER BY c.titulo ASC'
        )->fetchAll();

        // subcategorias de todas as categorias agrupadas por categoria_id (accordion da sidebar)
        $allSubs = $db->query(
            'SELECT s.*, COUNT(p.id) AS total
             FROM subcategorias s
             LEFT JOIN produtos p ON p.subcategoria_id = s.id AND p.ativo = 1
             WHERE s.ativo = 1
             GROUP BY s.id ORDER BY s.categoria_id ASC, s.ordem ASC, s.titulo ASC'
        )->fetchAll();
        $subcategorias = [];
        foreach ($allSubs as $_s) {
            $subcategorias[(int)$_s['categoria_id']][] = $_s;
        }

        $precoMaxDB  = (float)$db->query('SELECT MAX(preco) FROM produtos WHERE ativo = 1')->fetchColumn();
        $wishlistIds = [];
        if (isLoggedIn()) {
            $st = $db->prepare('SELECT produto_id FROM wishlist WHERE user_id = ?');
            $st->execute([currentUserId()]);
            $wishlistIds = $st->fetchAll(PDO::FETCH_COLUMN);
        }

        return compact(
            'q', 'catId', 'subcatId', 'precoMin', 'precoMax', 'sort', 'promo', 'destaque',
            'page', 'totalPages', 'total', 'produtos', 'categorias', 'subcategorias',
            'precoMaxDB', 'wishlistIds', 'marcasDB', 'marcasFiltro', 'dispFiltro'
        );
    }
}
