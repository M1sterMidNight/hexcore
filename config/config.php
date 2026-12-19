<?php
// ============================================================
// config.php — todas as constantes globais do projecto num só sítio
// credenciais sensíveis vêm de config/secrets.php (local)
// ou de variáveis de ambiente do servidor (produção)
// ============================================================

// carrega secrets.php se existir (dev local) — em produção usar env vars no servidor
$_secretsFile = __DIR__ . '/secrets.php';
if (file_exists($_secretsFile)) require_once $_secretsFile;
unset($_secretsFile);

// lê de secrets.php (constante) ou de variável de ambiente, com fallback
function _env(string $secretConst, string $envKey, string $default = ''): string {
    if (defined($secretConst)) return (string) constant($secretConst);
    $v = getenv($envKey);
    return ($v !== false && $v !== '') ? $v : $default;
}

// URLs e paths
define('BASE_URL', _env('SECRET_BASE_URL', 'APP_BASE_URL', 'http://localhost/hexcore'));
define('BASE_PATH', dirname(__DIR__)); // aponta para E:/xampp/htdocs/hexcore
define('UPLOADS_PATH', BASE_PATH . '/uploads');
define('UPLOADS_URL',  BASE_URL  . '/uploads');

// sessão — nome personalizado para não colidir com outros projectos no XAMPP
define('SESSION_NAME',     'hexcore_session');
define('SESSION_LIFETIME', 86400); // 24h em segundos — depois disto o login expira

// segurança — CSRF token e rate limiting de login
define('CSRF_TOKEN_NAME',   'hexcore_csrf');
define('LOGIN_MAX_ATTEMPTS', 5);  // 5 tentativas erradas e bloqueia
define('LOGIN_BLOCK_MINUTES', 15); // fica bloqueado 15 minutos

// upload de imagens — 5MB máximo, só imagens (sem PDFs ou executáveis)
define('UPLOAD_MAX_SIZE',       5   * 1024 * 1024);
define('UPLOAD_MAX_SIZE_VIDEO', 4   * 1024 * 1024 * 1024); // 4GB para vídeos
define('UPLOAD_ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif']);

// PayPal Sandbox — para testar pagamentos sem dinheiro real
// quando for para produção trocar PAYPAL_URL e PAYPAL_EMAIL para os reais
define('PAYPAL_EMAIL',         _env('SECRET_PAYPAL_EMAIL',         'PAYPAL_EMAIL',         ''));
define('PAYPAL_CLIENT_ID',     _env('SECRET_PAYPAL_CLIENT_ID',     'PAYPAL_CLIENT_ID',     ''));
define('PAYPAL_CLIENT_SECRET', _env('SECRET_PAYPAL_CLIENT_SECRET', 'PAYPAL_CLIENT_SECRET', ''));
define('PAYPAL_API_BASE',      'https://api-m.sandbox.paypal.com'); // trocar para https://api-m.paypal.com em produção
define('PAYPAL_URL',           _env('SECRET_PAYPAL_URL', 'PAYPAL_URL', 'https://www.sandbox.paypal.com/cgi-bin/webscr'));
define('PAYPAL_RETURN_URL',    BASE_URL . '/checkout/sucesso');
define('PAYPAL_CANCEL_URL',    BASE_URL . '/checkout/cancelado');
define('PAYPAL_CURRENCY',      'EUR');
// '1' = os reembolsos são dados como feitos sem contactar o PayPal (só para demonstrações)
define('PAYPAL_REEMBOLSO_SIMULADO', _env('SECRET_PAYPAL_REEMBOLSO_SIMULADO', 'PAYPAL_REEMBOLSO_SIMULADO', '0') === '1');

// emails — Gmail SMTP via PHPMailer
// App Password: Google Account → Segurança → Verificação 2 passos → Passwords de aplicações
define('MAIL_FROM',      _env('SECRET_MAIL_FROM',      'MAIL_FROM',      ''));
define('MAIL_FROM_NAME', 'HEXCORE');
define('MAIL_SMTP_HOST', 'smtp.gmail.com');
define('MAIL_SMTP_PORT', 587);
define('MAIL_SMTP_USER', _env('SECRET_MAIL_SMTP_USER', 'MAIL_SMTP_USER', ''));
define('MAIL_SMTP_PASS', _env('SECRET_MAIL_SMTP_PASS', 'MAIL_SMTP_PASS', ''));

// reCAPTCHA v2 — chaves em secrets.php (dev) ou env vars (produção)
define('RECAPTCHA_SITE_KEY',   _env('SECRET_RECAPTCHA_SITE',   'RECAPTCHA_SITE_KEY',   ''));
define('RECAPTCHA_SECRET_KEY', _env('SECRET_RECAPTCHA_SECRET', 'RECAPTCHA_SECRET_KEY', ''));

// quantos produtos mostrar por página na loja
define('ITEMS_PER_PAGE', 12);

// portes de envio
define('PORTES_VALOR',        3.99);   // valor cobrado abaixo do mínimo
define('PORTES_GRATIS_ACIMA', 150.00); // envio grátis acima deste valor
define('LOJA_MORADA',         'Rua da Tecnologia, 42, 3810-000 Aveiro');
define('EMPRESA_NOME',        'HEXCORE, Lda.');
define('EMPRESA_NIF',         '999 999 990');
define('EMPRESA_CAPITAL',     '50.000,00 EUR');
define('EMPRESA_MATRICULA',   '0000/0000');          // nº matrícula Conservatória do Registo Comercial
define('EMPRESA_CAE',         '47410');               // CAE: comércio a retalho de computadores
define('EMPRESA_TELEFONE',    '+351 234 000 042');
define('EMPRESA_WEBSITE',     'hexcore.pt');
define('EMPRESA_IBAN',        'PT50 0000 0000 0000 0000 0000 0'); // IBAN para transferências
define('IVA_TAXA',            0.23);   // 23% — já incluído no preço

// chave de encriptação para valores sensíveis na tabela configuracoes (chaves API, etc.)
// em produção definir APP_ENCRYPT_KEY como variável de ambiente no servidor
define('APP_ENCRYPT_KEY', _env('SECRET_ENCRYPT_KEY', 'APP_ENCRYPT_KEY', ''));

// chaves da tabela configuracoes que são guardadas encriptadas
// (os canais do Buffer também são encriptados, mas estão em redes_sociais — ver models/RedeSocial.php)
define('ENCRYPTED_CONFIG_KEYS', ['buffer_api_key']);

function encryptVal(string $val): string {
    if (!APP_ENCRYPT_KEY || $val === '') return $val;
    $key = substr(hash('sha256', APP_ENCRYPT_KEY, true), 0, 32);
    $iv  = random_bytes(16);
    $enc = openssl_encrypt($val, 'AES-256-CBC', $key, 0, $iv);
    return 'enc:' . base64_encode($iv . base64_decode($enc));
}

function decryptVal(string $val): string {
    if (!str_starts_with($val, 'enc:')) return $val;
    if (!APP_ENCRYPT_KEY) return '';
    $key  = substr(hash('sha256', APP_ENCRYPT_KEY, true), 0, 32);
    $data = base64_decode(substr($val, 4));
    $iv   = substr($data, 0, 16);
    $enc  = base64_encode(substr($data, 16));
    return openssl_decrypt($enc, 'AES-256-CBC', $key, 0, $iv) ?: '';
}

// roles — geridos no painel em /painel/roles (tabelas roles, permissoes e role_permissoes)
// o código nunca pergunta "que role tem?", pergunta "pode fazer isto?": temPermissao('encomendas.gerir')
// a única excepção é o role atribuído a quem se regista na loja, que é protegido na BD
define('ROLE_CLIENTE', 'cliente');
// nível do administrador — reservado; os outros roles ficam sempre abaixo deste valor
define('NIVEL_MAXIMO', 100);
// IDs dos departamentos conforme a tabela departamentos na BD
// se mudares a seed SQL tens de actualizar estes números
define('DEPT_MARKETING', 1);
define('DEPT_VENDAS',    2);
define('DEPT_ARMAZEM',   3);
define('DEPT_TECNICO',   4);

// flash messages — guardar na sessão entre redirects
function setFlash(string $type, string $msg): void {
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}
function getFlash(): array {
    $msgs = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $msgs;
}
