<?php
// ============================================================
// index.php — o router central, TUDO passa por aqui
// cada pedido HTTP entra aqui, eu descubro que URL é,
// e despacho para o controller + método certo
// ============================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/helpers.php';

// headers de segurança — enviados em todos os pedidos
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: SAMEORIGIN");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
// CSP: permite scripts/estilos próprios + CDN jsdelivr (Bootstrap Icons); bloqueia tudo o resto
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://www.google.com https://www.gstatic.com https://www.paypal.com https://www.paypalobjects.com https://www.sandbox.paypal.com; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com https://www.paypalobjects.com; font-src 'self' https://cdn.jsdelivr.net https://fonts.gstatic.com; img-src 'self' data: blob: https://www.gstatic.com https://www.paypalobjects.com https://*.paypal.com; connect-src 'self' https://www.google.com https://cdn.jsdelivr.net https://api-m.sandbox.paypal.com https://api-m.paypal.com https://*.paypal.com; worker-src 'self' blob:; frame-src https://www.google.com https://www.youtube.com https://player.vimeo.com https://*.paypal.com https://www.sandbox.paypal.com; frame-ancestors 'self'");

startSession();

// verifica se o role/permissões do utilizador logado foram alterados desde o último request
// se sim, força logout imediato — garante que remoção de permissões tem efeito em tempo real
checkSessionValidity();

// limpeza automática de registos abandonados — corre no máximo 2x por dia
require_once __DIR__ . '/includes/cleanup.php';
if (shouldRunCleanup()) {
    try { runCleanup(); } catch (Throwable $e) { /* nunca quebra o pedido */ }
}

// migração do carrinho de guest → utilizador logado
// quando alguém adiciona coisas ao carrinho sem estar logado (guest)
// e depois faz login, precisamos de mover esses itens para a conta dele
// só fazemos isto uma vez por sessão (guest_cart_migrated) para não repetir
if (isLoggedIn() && !empty($_SESSION['guest_cart_migrated'])) {
    // já migrado nesta sessão, não faz nada
} elseif (isLoggedIn() && isset($_SESSION['cart_session_id'])) {
    migrateGuestCart($_SESSION['cart_session_id'], currentUserId());
    $_SESSION['guest_cart_migrated'] = true;
}

// limpeza da URL — tiro o prefixo /hexcore (só existe em localhost, em produção não há)
// e o trailing slash para normalizar — "/loja/" e "/loja" tratam igual
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = str_replace('/hexcore', '', $uri);
$uri = rtrim($uri, '/') ?: '/';

$method = $_SERVER['REQUEST_METHOD']; // GET, POST, etc.

// se alguém aceder /index.php diretamente, redirecionar para /
if ($uri === '/index.php') {
    header('Location: ' . BASE_URL . '/');
    exit;
}

// modo manutenção (Configurações do painel): o público só vê a página "Em manutenção"
// quem tem acesso ao painel continua a usar o site todo; o login fica aberto para a equipa poder entrar
// e o /checkout/ipn também, porque é o PayPal a avisar de um pagamento
if (modoManutencao() && !temPermissao('painel.aceder')) {
    $livre = in_array($uri, ['/login', '/logout', '/checkout/ipn'], true)
          || str_starts_with($uri, '/recuperar-password')
          || str_starts_with($uri, '/painel'); // o painel tem a sua própria verificação de acesso
    if (!$livre) {
        http_response_code(503);
        header('Retry-After: 3600');
        require __DIR__ . '/views/errors/manutencao.php';
        exit;
    }
}

// tabela de rotas — formato: 'MÉTODO /caminho' => ['NomeController', 'nomeMetodo']
// {id}, {slug}, {token} são parâmetros dinâmicos — vão parar ao método como argumentos
$routes = [
    // páginas públicas
    'GET /'                          => ['HomeController',      'index'],
    'GET /loja'                      => ['LojaController',      'index'],
    'GET /loja/sugestoes'            => ['LojaController',      'sugestoes'],
    'GET /loja/categoria/{slug}'              => ['LojaController', 'categoria'],
    'GET /loja/categoria/{slug}/{subslug}'    => ['LojaController', 'subcategoria'],
    'GET /produto/{slug}'             => ['ProdutoController',   'index'],
    'GET /blog'                      => ['BlogController',      'index'],
    'GET /blog/categoria/{slug}'     => ['BlogController',      'categoria'],
    'GET /blog/{slug}'               => ['BlogController',      'post'],
    'GET /contactos'                 => ['ContactosController', 'index'],
    'POST /contactos'                => ['ContactosController', 'enviar'],
    'GET /termos'                    => ['ContactosController', 'termos'],
    'GET /privacidade'               => ['ContactosController', 'privacidade'],

    // autenticação
    'GET /login'                     => ['AuthController',      'loginForm'],
    'POST /login'                    => ['AuthController',      'login'],
    'GET /registo'                   => ['AuthController',      'registoForm'],
    'POST /registo'                  => ['AuthController',      'registo'],
    'GET /logout'                    => ['AuthController',      'logout'],
    'GET /recuperar-password'        => ['AuthController',      'recuperarForm'],
    'POST /recuperar-password'       => ['AuthController',      'recuperar'],
    'GET /recuperar-password/{token}'=> ['AuthController',      'resetForm'],
    'POST /recuperar-password/reset' => ['AuthController',      'reset'],
    'GET /verificar-email/{token}'   => ['AuthController',      'verificarEmail'],
    'POST /reenviar-verificacao'     => ['AuthController',      'reenviarVerificacao'],

    // carrinho (funciona para guests e utilizadores logados)
    'GET /carrinho'                      => ['CarrinhoController', 'index'],
    'POST /carrinho/adicionar'           => ['CarrinhoController', 'adicionar'],
    'POST /carrinho/atualizar'           => ['CarrinhoController', 'atualizar'],
    'POST /carrinho/remover'             => ['CarrinhoController', 'remover'],
    'POST /carrinho/remover-desconto'    => ['CarrinhoController', 'removerDesconto'],
    'GET /carrinho/count'                => ['CarrinhoController', 'count'],

    // checkout
    'GET /checkout'                     => ['CheckoutController', 'index'],
    'POST /checkout'                    => ['CheckoutController', 'processar'],
    'POST /checkout/aplicar-desconto'   => ['CheckoutController', 'aplicarDesconto'],
    'POST /checkout/processar-ajax'     => ['CheckoutController', 'processarAjax'],
    'GET /checkout/pagamento'           => ['CheckoutController', 'pagamento'],
    'POST /checkout/paypal/criar-ordem' => ['CheckoutController', 'criarOrdemPaypal'],
    'POST /checkout/paypal/capturar'    => ['CheckoutController', 'capturarOrdemPaypal'],
    'POST /checkout/cancelar-enc'       => ['CheckoutController', 'cancelarEnc'],
    'GET /checkout/sucesso'             => ['CheckoutController', 'sucesso'],
    'GET /checkout/cancelado'           => ['CheckoutController', 'cancelado'],
    'POST /checkout/ipn'                => ['CheckoutController', 'ipn'],

    // área do cliente (precisa de login)
    'GET /conta'                     => ['ContaController',     'index'],
    'GET /conta/encomendas'          => ['ContaController',     'encomendas'],
    'GET /conta/encomenda/{id}'      => ['ContaController',     'encomenda'],
    'POST /conta/encomenda/{id}/reembolso' => ['ContaController', 'pedirReembolso'],
    'POST /conta/reembolso/{id}/cancelar'  => ['ContaController', 'cancelarReembolso'],
    'GET /conta/devolucoes'          => ['ContaController',     'devolucoes'],
    'GET /conta/fatura/{id}'         => ['ContaController',     'fatura'],
    'GET /conta/reparacoes'          => ['ContaController',     'reparacoes'],
    'GET /conta/reparacao/{id}'      => ['ContaController',     'reparacao'],
    'GET /conta/tickets'             => ['ContaController',     'tickets'],
    'GET /conta/ticket/{id}'         => ['ContaController',     'ticket'],
    'POST /conta/ticket'             => ['ContaController',     'criarTicket'],
    'GET /conta/wishlist'            => ['ContaController',     'wishlist'],
    'POST /conta/wishlist/toggle'    => ['ContaController',     'toggleWishlist'], // AJAX
    'GET /conta/avaliacoes'          => ['ContaController',     'avaliacoes'],
    'GET /conta/editar'              => ['ContaController',     'editarForm'],
    'POST /conta/editar'             => ['ContaController',     'editar'],
    'POST /conta/editar/password'    => ['ContaController',     'alterarPassword'],
    'POST /conta/editar/email'       => ['ContaController',     'alterarEmail'],
    'POST /conta/moradas/adicionar'  => ['ContaController',     'adicionarMorada'],
    'POST /conta/moradas/{id}/eliminar' => ['ContaController',  'eliminarMorada'],

    // reparações (página pública — cliente submete o pedido)
    'GET /reparacoes'                => ['ReparacaoController', 'index'],
    'POST /reparacoes'               => ['ReparacaoController', 'submeter'],
    'POST /reparacoes/submeter'      => ['ReparacaoController', 'submeter'],
    // AJAX para cascading dropdowns do formulário de reparações
    'GET /reparacoes/marcas'         => ['ReparacaoController', 'marcasJson'],
    'GET /reparacoes/modelos'        => ['ReparacaoController', 'modelosJson'],

    // painel interno (só admins)
    'GET /painel'                              => ['PainelController', 'dashboard'],

    // encomendas
    'GET /painel/encomendas'                   => ['PainelController', 'encomendas'],
    'GET /painel/encomenda/{id}'               => ['PainelController', 'encomenda'],
    'POST /painel/encomenda/{id}/atualizar'       => ['PainelController', 'atualizarEncomenda'],
    'POST /painel/encomenda/{id}/reenviar-fatura' => ['PainelController', 'reenviarFatura'],

    // reembolsos
    'POST /painel/encomenda/{id}/reembolso'    => ['ReembolsoController', 'criar'],
    'GET /painel/reembolsos'                   => ['ReembolsoController', 'index'],
    'GET /painel/reembolso/{id}'               => ['ReembolsoController', 'detalhe'],
    'POST /painel/reembolso/{id}/aprovar'      => ['ReembolsoController', 'aprovar'],
    'POST /painel/reembolso/{id}/rejeitar'     => ['ReembolsoController', 'rejeitar'],
    'POST /painel/reembolso/{id}/verificar'    => ['ReembolsoController', 'verificar'],

    // roles e permissões
    'GET /painel/roles'                        => ['RolesController', 'index'],
    'GET /painel/roles/criar'                  => ['RolesController', 'criarForm'],
    'POST /painel/roles/guardar'               => ['RolesController', 'guardar'],
    'GET /painel/roles/departamentos'          => ['RolesController', 'departamentos'],
    'POST /painel/roles/departamentos'         => ['RolesController', 'guardarDepartamentos'],
    'GET /painel/role/{id}/editar'             => ['RolesController', 'editarForm'],
    'POST /painel/role/{id}/guardar'           => ['RolesController', 'guardar'],
    'POST /painel/role/{id}/eliminar'          => ['RolesController', 'eliminar'],

    // stock
    'GET /painel/stock'                        => ['PainelController', 'stock'],
    'POST /painel/stock/atualizar'             => ['PainelController', 'atualizarStock'],

    // códigos de desconto
    'GET /painel/descontos'                    => ['PainelController', 'descontos'],
    'GET /painel/descontos/criar'              => ['PainelController', 'criarDescontoForm'],
    'POST /painel/desconto/guardar'            => ['PainelController', 'guardarDesconto'],
    'GET /painel/desconto/{id}/editar'         => ['PainelController', 'editarDescontoForm'],
    'POST /painel/desconto/{id}/guardar'       => ['PainelController', 'guardarDesconto'],
    'POST /painel/desconto/{id}/eliminar'      => ['PainelController', 'eliminarDesconto'],

    // marcas (CRUD)
    'GET /painel/marcas'                       => ['PainelController', 'marcas'],
    'GET /painel/marca/criar'                  => ['PainelController', 'criarMarcaForm'],
    'POST /painel/marca/guardar'               => ['PainelController', 'guardarMarca'],
    'GET /painel/marca/{id}/editar'            => ['PainelController', 'editarMarcaForm'],
    'POST /painel/marca/{id}/guardar'          => ['PainelController', 'guardarMarca'],
    'POST /painel/marca/{id}/eliminar'         => ['PainelController', 'eliminarMarca'],

    // produtos (CRUD)
    'GET /painel/produtos'                     => ['PainelController', 'produtos'],
    'GET /painel/produto/criar'                => ['PainelController', 'criarProdutoForm'],
    'POST /painel/produto/guardar'             => ['PainelController', 'guardarProduto'],
    'GET /painel/produto/{id}/editar'          => ['PainelController', 'editarProdutoForm'],
    'POST /painel/produto/{id}/guardar'        => ['PainelController', 'guardarProduto'],
    'GET /painel/produto/{id}/preview'         => ['PainelController', 'previewProduto'],
    'POST /painel/produto/{id}/toggle'         => ['PainelController', 'toggleAtivoProduto'],
    'POST /painel/produto/{id}/eliminar'       => ['PainelController', 'eliminarProduto'],
    'POST /painel/produto/{id}/remover-imagem' => ['PainelController', 'removerImagemProduto'],

    // reparações
    'GET /painel/reparacoes'                              => ['PainelController',              'reparacoes'],
    'GET /painel/reparacao/{id}'                          => ['PainelController',              'reparacao'],
    'POST /painel/reparacao/{id}/atualizar'               => ['PainelController',              'atualizarReparacao'],
    // catálogo de tipos / marcas / modelos (admin)
    'GET /painel/reparacoes/catalogo'                     => ['CatalogoReparacoesController',  'index'],
    'POST /painel/reparacoes/catalogo/tipo/adicionar'     => ['CatalogoReparacoesController',  'adicionarTipo'],
    'POST /painel/reparacoes/catalogo/tipo/editar'        => ['CatalogoReparacoesController',  'editarTipo'],
    'POST /painel/reparacoes/catalogo/tipo/eliminar'      => ['CatalogoReparacoesController',  'eliminarTipo'],
    'POST /painel/reparacoes/catalogo/marca/adicionar'    => ['CatalogoReparacoesController',  'adicionarMarca'],
    'POST /painel/reparacoes/catalogo/marca/editar'       => ['CatalogoReparacoesController',  'editarMarca'],
    'POST /painel/reparacoes/catalogo/marca/eliminar'     => ['CatalogoReparacoesController',  'eliminarMarca'],
    'POST /painel/reparacoes/catalogo/modelo/adicionar'   => ['CatalogoReparacoesController',  'adicionarModelo'],
    'POST /painel/reparacoes/catalogo/modelo/editar'      => ['CatalogoReparacoesController',  'editarModelo'],
    'POST /painel/reparacoes/catalogo/modelo/eliminar'    => ['CatalogoReparacoesController',  'eliminarModelo'],

    // tickets de suporte
    'GET /painel/tickets'                      => ['PainelController', 'tickets'],
    'GET /painel/ticket/{id}'                  => ['PainelController', 'ticket'],
    'POST /painel/ticket/{id}/responder'       => ['PainelController', 'responderTicket'],

    // blog
    'GET /painel/blog'                         => ['PainelController', 'blogPosts'],
    'GET /painel/blog/criar'                   => ['PainelController', 'criarPostForm'],
    'POST /painel/blog/guardar'                => ['PainelController', 'guardarPost'],
    'GET /painel/blog/{id}/editar'             => ['PainelController', 'editarPostForm'],
    'GET /painel/blog/{id}/preview'            => ['PainelController', 'previewPost'],
    'POST /painel/blog/{id}/guardar'           => ['PainelController', 'guardarPost'],
    'POST /painel/blog/{id}/eliminar'          => ['PainelController', 'eliminarPost'],

    // avaliações de clientes
    'GET /painel/avaliacoes'                   => ['PainelController', 'avaliacoes'],
    'POST /painel/avaliacao/{id}/aprovar'      => ['PainelController', 'aprovarAvaliacao'],
    'POST /painel/avaliacao/{id}/eliminar'     => ['PainelController', 'eliminarAvaliacao'],

    // categorias de produto
    'GET /painel/categorias'                      => ['PainelController', 'categorias'],
    'POST /painel/categoria/guardar'              => ['PainelController', 'guardarCategoria'],
    'POST /painel/categoria/{id}/guardar'         => ['PainelController', 'guardarCategoria'],
    'POST /painel/categoria/{id}/eliminar'        => ['PainelController', 'eliminarCategoria'],

    // subcategorias
    'GET /painel/subcategorias'                   => ['PainelController', 'subcategorias'],
    'POST /painel/subcategoria/guardar'           => ['PainelController', 'guardarSubcategoria'],
    'POST /painel/subcategoria/{id}/guardar'      => ['PainelController', 'guardarSubcategoria'],
    'POST /painel/subcategoria/{id}/eliminar'     => ['PainelController', 'eliminarSubcategoria'],

    // utilizadores
    'GET /painel/utilizadores'                 => ['PainelController', 'utilizadores'],
    'GET /painel/utilizador/{id}'              => ['PainelController', 'perfilUtilizador'],
    'GET /painel/utilizador/{id}/editar'       => ['PainelController', 'editarUtilizador'],
    'POST /painel/utilizador/{id}/guardar'     => ['PainelController', 'guardarUtilizador'],
    'POST /painel/utilizador/{id}/eliminar'    => ['PainelController', 'eliminarUtilizador'],

    // restock — pedidos de reabastecimento
    'GET /painel/restock'                      => ['PainelController', 'restock'],
    'GET /painel/restock/criar'                => ['PainelController', 'criarRestockForm'],
    'POST /painel/restock/guardar'             => ['PainelController', 'guardarRestock'],
    'GET /painel/restock/{id}/rever'           => ['PainelController', 'reverRestockForm'],
    'POST /painel/restock/{id}/rever'          => ['PainelController', 'reverRestockForm'],
    'POST /painel/restock/{id}/aprovar'        => ['PainelController', 'aprovarRestockDireto'],
    'POST /painel/restock/{id}/rejeitar'       => ['PainelController', 'rejeitarRestock'],
    'POST /painel/restock/{id}/receber'        => ['PainelController', 'receberRestock'],
    'POST /painel/restock/{id}/fatura'         => ['PainelController', 'uploadFaturaRestock'],
    'POST /painel/restock/{id}/cancelar'       => ['PainelController', 'cancelarRestock'],

    // social media — gestão de posts
    'GET /painel/social'                       => ['PainelController', 'socialPosts'],
    'GET /painel/social/criar'                 => ['PainelController', 'criarSocialForm'],
    'POST /painel/social/guardar'              => ['PainelController', 'guardarSocial'],
    'GET /painel/social/{id}/editar'           => ['PainelController', 'editarSocialForm'],
    'POST /painel/social/{id}/guardar'         => ['PainelController', 'guardarSocial'],
    'POST /painel/social/{id}/eliminar'        => ['PainelController', 'eliminarSocial'],
    'POST /painel/social/{id}/sincronizar'     => ['PainelController', 'sincronizarSocial'],
    'POST /painel/social/sincronizar-todos'    => ['PainelController', 'sincronizarTodosSocial'],

    // chat interno
    'GET /painel/chat'                         => ['ChatController',   'index'],
    'GET /painel/chat/novas'                   => ['ChatController',   'novas'],
    'POST /painel/chat/enviar'                 => ['ChatController',   'enviar'],
    'GET /painel/chat/historico'               => ['ChatController',   'historico'],
    'GET /painel/chat/nao-lidas'               => ['ChatController',   'naoLidas'],
    'POST /painel/chat/marcar-lida'            => ['ChatController',   'marcarLida'],
    'POST /painel/chat/a-escrever'             => ['ChatController',   'escrever'],

    // outras secções do painel
    'GET /painel/alertas'                      => ['PainelController', 'alertasJson'],
    'GET /painel/relatorios'                   => ['PainelController', 'relatorios'],
    'GET /painel/configuracoes'                => ['PainelController', 'configuracoes'],
    'POST /painel/configuracoes/guardar'       => ['PainelController', 'guardarConfiguracoes'],
    'POST /painel/cleanup'                     => ['PainelController', 'cleanup'],
    'GET /painel/mensagens'                    => ['PainelController', 'mensagens'],
    'GET /painel/mensagens/{id}'               => ['PainelController', 'mensagemDetalhe'],
    'POST /painel/mensagens/{id}/responder'    => ['PainelController', 'responderMensagem'],
    'GET /painel/audit'                        => ['PainelController', 'auditLog'],
    'GET /painel/newsletter'                   => ['PainelController', 'newsletter'],
    'POST /painel/newsletter/enviar'           => ['PainelController', 'enviarNewsletter'],

    // slides da homepage
    'GET /painel/slides'                       => ['PainelController', 'slides'],
    'GET /painel/slides/criar'                 => ['PainelController', 'criarSlideForm'],
    'POST /painel/slides/guardar'              => ['PainelController', 'guardarSlide'],
    'GET /painel/slides/{id}/editar'           => ['PainelController', 'editarSlideForm'],
    'POST /painel/slides/{id}/guardar'         => ['PainelController', 'guardarSlide'],
    'POST /painel/slides/{id}/toggle'          => ['PainelController', 'toggleSlide'],
    'POST /painel/slides/{id}/eliminar'        => ['PainelController', 'eliminarSlide'],

    // AJAX avulso
    'POST /avaliacao'                          => ['ProdutoController',    'submitAvaliacao'],
    'POST /newsletter'                         => ['NewsletterController', 'subscrever'],
    'GET /newsletter/cancelar/{token}'         => ['NewsletterController', 'cancelar'],
    'GET /sitemap.xml'                         => ['SitemapController',    'index'],
];

// dispatch — percorro todas as rotas e tento fazer match com a URL atual
// os {param} são convertidos em regex para capturar o valor dinâmico
$params  = [];
$matched = null;

foreach ($routes as $pattern => $handler) {
    [$routeMethod, $routePath] = explode(' ', $pattern, 2);
    if ($routeMethod !== $method) continue;

    // transforma {slug} / {id} / {token} em grupos de captura regex
    $regex = preg_replace('/\{[^}]+\}/', '([^/]+)', $routePath);
    $regex = '#^' . $regex . '$#';

    if (preg_match($regex, $uri, $matches)) {
        array_shift($matches); // tiro o match completo, só quero os grupos
        $params  = $matches;
        $matched = $handler;
        break;
    }
}

// nenhuma rota bateu → 404
if ($matched === null) {
    http_response_code(404);
    include __DIR__ . '/views/errors/404.php';
    exit;
}

// carrego o controller e chamo o método com os parâmetros capturados
[$controllerName, $action] = $matched;
$controllerFile = __DIR__ . '/controllers/' . $controllerName . '.php';

if (!file_exists($controllerFile)) {
    http_response_code(500);
    die('Controller não encontrado: ' . htmlspecialchars($controllerName));
}

require_once $controllerFile;
$controller = new $controllerName();
$controller->$action(...$params); // os {params} da URL chegam aqui como argumentos


// função auxiliar: migrar carrinho de guest
// quando o utilizador faz login, os itens que adicionou como guest
// têm de passar para a sua conta
// se o mesmo produto já existir na conta, soma as quantidades
// se não existir, simplesmente associa à conta
function migrateGuestCart(string $sessionId, int $userId): void {
    $db = getDB();

    // busco todos os itens do guest (sem user_id)
    $st = $db->prepare('SELECT * FROM carrinho WHERE session_id = ? AND user_id IS NULL');
    $st->execute([$sessionId]);
    $guestItems = $st->fetchAll();

    foreach ($guestItems as $item) {
        // o produto já está no carrinho da conta? (variante_id pode ser NULL — uso <=> para comparar com NULL)
        $exists = $db->prepare('SELECT id FROM carrinho WHERE user_id = ? AND produto_id = ? AND variante_id <=> ?');
        $exists->execute([$userId, $item['produto_id'], $item['variante_id']]);

        if ($exists->fetch()) {
            // já existe → somo a quantidade
            $db->prepare('UPDATE carrinho SET qt = qt + ? WHERE user_id = ? AND produto_id = ? AND variante_id <=> ?')
               ->execute([$item['qt'], $userId, $item['produto_id'], $item['variante_id']]);
        } else {
            // não existe → associo este registo à conta
            $db->prepare('UPDATE carrinho SET user_id = ?, session_id = NULL WHERE id = ?')
               ->execute([$userId, $item['id']]);
        }
    }

    // limpo o que sobrou do guest
    $db->prepare('DELETE FROM carrinho WHERE session_id = ? AND user_id IS NULL')->execute([$sessionId]);
}
