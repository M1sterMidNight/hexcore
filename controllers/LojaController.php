<?php
require_once BASE_PATH . '/models/Produto.php';

class LojaController {

    // filtro "Disponibilidade" da loja: valor no URL => estados de Produto::estadoStock() que apanha
    // os nomes são os mesmos das etiquetas dos produtos
    const FILTRO_DISP = [
        'em_stock'      => ['disponivel', 'poucas_unidades'],
        '3_5_dias'      => ['3_5_dias'],
        'por_encomenda' => ['por_encomenda'],
        'em_transito'   => ['em_transito'],
        'esgotado'      => ['esgotado'],
    ];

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
        // o preço da sugestão é o de hoje: uma promoção fora das datas não conta
        $st   = $db->prepare(
            'SELECT p.titulo, p.slug, p.imagem_principal,
                    ' . Produto::sqlPrecoAtivo('p') . ' AS preco_final,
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
        $dispValidos   = array_keys(self::FILTRO_DISP);

        $where  = ['p.ativo = 1'];
        $params = [];

        if ($q) {
            $where[]  = '(p.titulo LIKE ? OR EXISTS (SELECT 1 FROM produto_keywords k WHERE k.produto_id = p.id AND k.keyword LIKE ?) OR p.descricao LIKE ?)';
            $like     = "%$q%";
            $params   = array_merge($params, [$like, $like, $like]);
        }
        if ($catId)    { $where[] = 'p.categoria_id = ?';    $params[] = $catId; }
        if ($subcatId) { $where[] = 'p.subcategoria_id = ?'; $params[] = $subcatId; }
        // preco_final, promo_ativa e estado_stock vêm de Produto::sqlCatalogo(), com as mesmas regras das etiquetas
        if ($promo)    { $where[] = 'p.promo_ativa = 1'; }
        if ($destaque) { $where[] = 'p.destaque = 1'; }
        if ($precoMin) { $where[] = 'p.preco_final >= ?'; $params[] = $precoMin; }
        if ($precoMax !== null) { $where[] = 'p.preco_final <= ?'; $params[] = $precoMax; }
        if ($marcasFiltro) {
            $marcasFiltro = array_map('intval', $marcasFiltro);
            $ph = implode(',', array_fill(0, count($marcasFiltro), '?'));
            $where[] = "p.marca_id IN ($ph)";
            $params  = array_merge($params, array_values($marcasFiltro));
        }
        $dispFiltro = array_values(array_intersect($dispFiltro, $dispValidos));
        if ($dispFiltro) {
            $estados = array_merge(...array_map(fn($d) => self::FILTRO_DISP[$d], $dispFiltro));
            $ph = implode(',', array_fill(0, count($estados), '?'));
            $where[] = "p.estado_stock IN ($ph)";
            $params  = array_merge($params, $estados);
        }

        // p.id no fim desempata: sem ele, produtos com o mesmo preço podiam repetir-se ou faltar entre páginas
        $orderMap = [
            'novidade'       => 'p.created_at DESC',
            'preco_asc'      => 'p.preco_final ASC',
            'preco_desc'     => 'p.preco_final DESC',
            'avaliacao'      => 'rating_avg DESC',
            'nome'           => 'p.titulo ASC',
            'mais_vendidos'  => 'total_vendido DESC',
        ];
        $orderBy  = ($orderMap[$sort] ?? 'p.created_at DESC') . ', p.id DESC';
        $whereStr = implode(' AND ', $where);
        $catalogo = Produto::sqlCatalogo();

        $stmtCount = $db->prepare("SELECT COUNT(*) FROM $catalogo p WHERE $whereStr");
        $stmtCount->execute($params);
        $total      = (int)$stmtCount->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));

        // avaliações e vendas em subqueries: com JOINs as duas listas multiplicavam-se uma pela outra
        // e o "mais vendidos" contava também encomendas por pagar e canceladas
        $stmtProd = $db->prepare(
            "SELECT p.*, c.titulo AS cat_titulo, m.nome AS marca_nome,
                    (SELECT COALESCE(AVG(a.rating), 0) FROM avaliacoes a WHERE a.produto_id = p.id AND a.aprovado = 1) AS rating_avg,
                    (SELECT COUNT(*) FROM avaliacoes a WHERE a.produto_id = p.id AND a.aprovado = 1) AS rating_count,
                    (SELECT COALESCE(SUM(ei.quantidade), 0)
                       FROM encomendas_itens ei JOIN encomendas en ON en.id = ei.encomenda_id
                      WHERE ei.produto_id = p.id AND en.status IN ('pago','processando','enviado','entregue')) AS total_vendido
             FROM $catalogo p
             JOIN categorias c ON p.categoria_id = c.id
             LEFT JOIN marcas m ON m.id = p.marca_id
             WHERE $whereStr ORDER BY $orderBy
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
