<?php
// ============================================================
// auth.php — tudo o que tem a ver com sessões, login, roles e segurança
// este ficheiro é o coração da autenticação — qualquer controller que
// precise de saber "quem está logado" ou "tem acesso?" usa funções daqui
// ============================================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// arranca a sessão com as configurações de segurança definidas em config.php
// httponly=true impede JS de aceder ao cookie (protecção XSS)
// samesite=Strict impede que o cookie seja enviado em requests cross-site (protecção CSRF)
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax', // Strict bloqueia o cookie no redirect do PayPal → localhost
        ]);
        session_start();
    }
}

// gera o CSRF token uma vez por sessão e reutiliza — se não existir cria um novo
function generateCsrfToken(): string {
    startSession();
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32)); // 64 chars hex aleatórios
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

// verifica o CSRF token e aborta com 403 se inválido — nunca devolve false
// chamada sem verificar o retorno é segura: em caso de falha a execução para aqui
function verifyCsrfToken(string $token): bool {
    startSession();
    $valid = isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    if (!$valid) {
        http_response_code(403);
        exit('403 Forbidden – CSRF token inválido.');
    }
    return true;
}

// token CSRF de um pedido AJAX: no corpo (JSON ou formulário) ou no cabeçalho X-CSRF-Token
function csrfDoPedido(array $dados = []): string {
    return (string)($dados['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
}

// helper para meter directamente no HTML dos formulários
// <input type="hidden" name="csrf_token" value="...">
function csrfInput(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCsrfToken()) . '">';
}

// verifica apenas se há user_id na sessão — não valida o utilizador na BD
function isLoggedIn(): bool {
    startSession();
    return !empty($_SESSION['user_id']);
}

// devolve o array completo do utilizador guardado na sessão (sem ir à BD)
function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    startSession();
    return $_SESSION['user'] ?? null;
}

// atalho para obter só o ID — usado em quase todos os controllers
function currentUserId(): ?int {
    startSession();
    return $_SESSION['user_id'] ?? null;
}

// permissões efectivas do utilizador logado, em array codigo => true
// vêm da vista v_utilizador_permissoes, que cruza o role com o departamento
// lidas da BD uma vez por request — retirar uma permissão no painel tem efeito imediato
function permissoesAtuais(): array {
    static $cache = [];
    $uid = currentUserId();
    if (!$uid) return [];
    if (!isset($cache[$uid])) {
        $st = getDB()->prepare('SELECT codigo FROM v_utilizador_permissoes WHERE user_id = ?');
        $st->execute([$uid]);
        $cache[$uid] = array_fill_keys($st->fetchAll(PDO::FETCH_COLUMN), true);
    }
    return $cache[$uid];
}

// verifica se o utilizador tem pelo menos uma das permissões passadas
// uso: temPermissao('restock.aprovar') ou temPermissao('tickets.suporte', 'tickets.vendas')
function temPermissao(string ...$codigos): bool {
    $permissoes = permissoesAtuais();
    foreach ($codigos as $codigo) {
        if (isset($permissoes[$codigo])) return true;
    }
    return false;
}

// nível hierárquico do role do utilizador logado (0 = cliente, NIVEL_MAXIMO = administrador)
function currentNivel(): int {
    return (int)(currentUser()['role_nivel'] ?? 0);
}

// um utilizador só gere contas e roles de nível inferior ao seu — impede que alguém se promova
// o administrador é a excepção: pode gerir outros administradores
function podeGerirNivel(int $nivel): bool {
    return $nivel < currentNivel() || currentNivel() >= NIVEL_MAXIMO;
}

// para ser chamado no início de páginas privadas — se não estiver logado redireciona
// guarda o URL actual para depois do login redirecionar de volta para onde estava
function requireLogin(): void {
    if (!isLoggedIn()) {
        $uri    = $_SERVER['REQUEST_URI'] ?? '';
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        // só guarda o redirect para pedidos de navegação do browser (Accept inclui text/html)
        // fetch()/AJAX com Accept: */* não é guardado — evita redirecionar para endpoints JSON após login
        $isBrowserNav = str_contains($accept, 'text/html');
        if ($isBrowserNav && str_starts_with($uri, '/') && !str_starts_with($uri, '//') && !str_contains($uri, '://')) {
            $_SESSION['redirect_after_login'] = $uri;
        }
        setFlash('info', 'Tens de entrar na tua conta ou criar uma para continuar.');
        redirect('/login');
    }
}

// mostra a página 403 e termina o pedido
function acessoNegado(): never {
    http_response_code(403);
    include BASE_PATH . '/views/errors/403.php';
    exit;
}

// entrar no painel — clientes não entram mesmo que tentem ir directamente ao URL
function requirePainel(): void {
    requireLogin();
    if (!temPermissao('painel.aceder')) acessoNegado();
}

// páginas do painel que exigem uma permissão — basta ter uma das que forem passadas
function requirePermissao(string ...$codigos): void {
    requirePainel();
    if (!temPermissao(...$codigos)) acessoNegado();
}

// chamado depois de validar as credenciais — regenera o ID da sessão para prevenir
// session fixation (alguém que tivesse capturado o ID antigo fica com token inválido)
function loginUser(array $user): void {
    startSession();
    session_regenerate_id(true); // IMPORTANTE: sempre regenerar após autenticação
    $st = getDB()->prepare('SELECT nome, nivel FROM roles WHERE id = ? LIMIT 1');
    $st->execute([$user['role_id']]);
    $role = $st->fetch();
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = [
        'id'               => $user['id'],
        'nome'             => $user['nome'],
        'email'            => $user['email'],
        'role_id'          => (int)$user['role_id'],
        'role_nome'        => $role['nome'],
        'role_nivel'       => (int)$role['nivel'],
        'departamento_id'  => $user['departamento_id'],
        'imagem'           => $user['imagem'],
        'email_verificado' => (bool)($user['email_verificado'] ?? false),
        'session_version'  => (int)($user['session_version'] ?? 1),
    ];
}

// verifica se a versão da sessão ainda bate com a BD — chamado em cada request
// se o admin alterou o role/permissões de um utilizador logado, esta função força logout imediato
function checkSessionValidity(): void {
    if (!isLoggedIn()) return;
    $cached = $_SESSION['user']['session_version'] ?? null;
    $row = getDB()->prepare(
        'SELECT u.session_version, u.ativo, u.departamento_id, u.role_id, r.nome AS role_nome, r.nivel AS role_nivel
         FROM utilizadores u JOIN roles r ON r.id = u.role_id WHERE u.id = ? LIMIT 1'
    );
    $row->execute([currentUserId()]);
    $db = $row->fetch();

    if (!$db || !$db['ativo']) {
        logoutUser();
        setFlash('info', 'A tua sessão foi actualizada. Por favor entra novamente.');
        redirect('/login');
    }

    // departamento e dados do role actualizam silenciosamente a cada request — não requer logout
    $_SESSION['user']['departamento_id'] = $db['departamento_id'];
    $_SESSION['user']['role_id']         = (int)$db['role_id'];
    $_SESSION['user']['role_nome']       = $db['role_nome'];
    $_SESSION['user']['role_nivel']      = (int)$db['role_nivel'];

    // sessão antiga sem session_version (antes da migração) — sincroniza sem fazer logout
    if ($cached === null) {
        $_SESSION['user']['session_version'] = (int)$db['session_version'];
        return;
    }

    // role foi alterado — logout imediato (mudança de segurança)
    if ((int)$db['session_version'] !== $cached) {
        logoutUser();
        setFlash('info', 'As tuas permissões foram alteradas. Por favor entra novamente.');
        redirect('/login');
    }
}

// limpa sessão, destrói-a e expira o cookie do browser
function logoutUser(): void {
    startSession();
    $_SESSION = [];
    session_destroy();
    setcookie(SESSION_NAME, '', time() - 3600, '/'); // data no passado = o browser apaga o cookie
}

// redirect helper — aceita path ('/loja') ou URL completa ('http://...')
function redirect(string $path): never {
    $url = preg_match('#^https?://#', $path) ? $path : BASE_URL . $path;
    header('Location: ' . $url);
    exit;
}

// verifica se o email está bloqueado por demasiadas tentativas de login
// se bloqueado_ate ainda for no futuro, devolve true
function isRateLimited(string $email): bool {
    $db = getDB();
    $stmt = $db->prepare(
        'SELECT login_tentativas, bloqueado_ate FROM utilizadores WHERE email = ? LIMIT 1'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch();
    if (!$row) return false;
    if ($row['bloqueado_ate'] && new DateTime($row['bloqueado_ate']) > new DateTime()) {
        return true; // prazo ainda não expirou
    }
    // prazo expirou — limpa o contador para não bloquear imediatamente no próximo erro
    if ($row['bloqueado_ate']) {
        $db->prepare('UPDATE utilizadores SET login_tentativas = 0, bloqueado_ate = NULL WHERE email = ?')
           ->execute([$email]);
    }
    return false;
}

// regista uma tentativa falhada e bloqueia se atingiu o limite
// o IF no SQL decide se actualiza bloqueado_ate — só bloqueia quando chega ao máximo
function recordLoginFail(string $email): void {
    $db = getDB();
    $stmt = $db->prepare(
        'UPDATE utilizadores SET login_tentativas = login_tentativas + 1,
         bloqueado_ate = IF(login_tentativas + 1 >= ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), bloqueado_ate)
         WHERE email = ?'
    );
    $stmt->execute([LOGIN_MAX_ATTEMPTS, LOGIN_BLOCK_MINUTES, $email]);
}

// depois de um login bem-sucedido limpa o contador de tentativas
function clearLoginFail(int $userId): void {
    $db = getDB();
    $db->prepare('UPDATE utilizadores SET login_tentativas = 0, bloqueado_ate = NULL WHERE id = ?')
       ->execute([$userId]);
}

// devolve todas as configurações do site em array chave→valor (cached por request)
// usado no footer e em qualquer view pública que precise das configs
function getSiteConfigs(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        $cache = getDB()->query("SELECT chave, valor FROM configuracoes ORDER BY chave")
                        ->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    } catch (Throwable) {
        $cache = [];
    }
    return $cache;
}

// regista uma acção no audit_log — qualquer operação sensível deve chamar isto
// o try/catch garante que um erro no audit nunca quebra a operação principal
// anterior/novo guardam o estado antes/depois para poder fazer auditoria completa
function auditLog(string $acao, ?string $tabela = null, ?int $registoId = null, ?array $anterior = null, ?array $novo = null): void {
    try {
        $db = getDB();
        $db->prepare(
            'INSERT INTO audit_log (user_id, acao, tabela, registo_id, dados_anteriores, dados_novos, ip)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            currentUserId(),
            $acao,
            $tabela,
            $registoId,
            $anterior ? json_encode($anterior, JSON_UNESCAPED_UNICODE) : null,
            $novo      ? json_encode($novo,      JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable) {
        // audit nunca deve rebentar o fluxo normal — se falhar falha silenciosamente
    }
}
