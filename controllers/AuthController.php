<?php
// ============================================================
// AuthController.php — tudo o que é login, registo, logout
// e recuperação de password passa por aqui
// ============================================================

class AuthController {

    // mostra o formulário de login
    // se já estiver logado não tem razão de estar aqui
    public function loginForm(): void {
        if (isLoggedIn()) redirect('/');
        $pageTitle = 'Entrar';
        require BASE_PATH . '/views/auth/login.php';
    }

    // processa o POST do formulário de login
    public function login(): void {
        if (isLoggedIn()) redirect('/');

        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $csrf  = $_POST['csrf_token'] ?? '';

        // verifico o token CSRF antes de tudo — protecção contra ataques externos
        if (!verifyCsrfToken($csrf)) {
            $this->loginError('Token inválido. Tenta novamente.', $email);
            return;
        }

        if (empty($email) || empty($pass)) {
            $this->loginError('Preenche todos os campos.', $email);
            return;
        }

        // rate limiting — se tentou muitas vezes bloqueia temporariamente
        if (isRateLimited($email)) {
            $this->loginError('Conta bloqueada temporariamente. Tenta mais tarde.', $email);
            return;
        }

        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM utilizadores WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // password_verify compara com o hash bcrypt guardado na BD
        if (!$user || !password_verify($pass, $user['password_hash'])) {
            recordLoginFail($email); // conta a tentativa falhada para o rate limit
            $this->loginError('Email ou password incorrectos.', $email);
            return;
        }

        if (!$user['ativo']) {
            $this->loginError('Conta desactivada. Contacta o suporte.', $email);
            return;
        }

        clearLoginFail($user['id']); // login bem sucedido → reset contador de falhas
        $db->prepare('UPDATE utilizadores SET ultimo_login = NOW() WHERE id = ?')->execute([$user['id']]);
        loginUser($user);            // guarda na sessão
        auditLog('login', 'utilizadores', $user['id']);

        // associa pedido de reparação pendente se existir
        $this->associarReparacaoPendente((int)$user['id'], (bool)$user['email_verificado']);

        // se tentou aceder a uma página protegida antes de fazer login
        // redireciono para lá em vez de ir sempre para /
        $redirect = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);
        redirect($redirect ?: '/');
    }

    public function logout(): void {
        auditLog('logout');
        logoutUser();
        redirect('/login');
    }

    // reenvia o email de verificação — com rate limit de 1 reenvio por minuto
    public function reenviarVerificacao(): void {
        requireLogin();
        verifyCsrfToken($_POST['csrf_token'] ?? '');

        $user = currentUser();
        if ($user['email_verificado']) {
            setFlash('info', 'O teu email já está verificado.');
            redirect('/conta');
        }

        // rate limit simples: não reenviar se o token ainda for recente (< 1 min)
        $db  = getDB();
        $row = $db->prepare('SELECT token_verificacao, token_expira FROM utilizadores WHERE id = ? LIMIT 1');
        $row->execute([$user['id']]);
        $row = $row->fetch();

        if ($row['token_expira'] && strtotime($row['token_expira']) > time()) {
            setFlash('warning', 'Aguarda um momento antes de pedir novo envio.');
            redirect('/conta');
        }

        $token   = bin2hex(random_bytes(32));
        $expira  = date('Y-m-d H:i:s', time() + 60);
        $db->prepare('UPDATE utilizadores SET token_verificacao = ?, token_expira = ? WHERE id = ?')
           ->execute([$token, $expira, $user['id']]);

        require_once BASE_PATH . '/includes/email.php';
        sendEmailVerificacao($user['email'], $user['nome'], $token);

        setFlash('success', 'Email de verificação reenviado. Verifica a caixa de entrada (e o spam).');
        redirect('/conta');
    }

    // confirma o email do utilizador via link recebido no registo
    public function verificarEmail(string $token): void {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id FROM utilizadores WHERE token_verificacao = ? AND email_verificado = 0 LIMIT 1');
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if ($user) {
            $db->prepare('UPDATE utilizadores SET email_verificado = 1, token_verificacao = NULL WHERE id = ?')
               ->execute([$user['id']]);
            auditLog('email_verificado', 'utilizadores', $user['id']);

            // atualiza a sessão se for o próprio utilizador a verificar no mesmo browser
            if (isLoggedIn() && currentUserId() == (int)$user['id']) {
                $_SESSION['user']['email_verificado'] = true;
            }

            // activa reparações que ficaram pendentes_verificacao para esta conta
            $db->prepare("UPDATE reparacoes SET status = 'aguarda_equipamento', temp_token = NULL
                          WHERE cliente_id = ? AND status = 'pendente_verificacao'")
               ->execute([$user['id']]);

            setFlash('success', 'Email confirmado com sucesso! A tua conta está agora totalmente activa.');
        } else {
            setFlash('warning', 'Este link de confirmação é inválido ou já foi utilizado.');
        }

        redirect('/conta');
    }

    // formulário de criação de conta
    public function registoForm(): void {
        if (isLoggedIn()) redirect('/');
        $pageTitle = 'Criar conta';
        require BASE_PATH . '/views/auth/registo.php';
    }

    // processa o POST do registo
    public function registo(): void {
        if (isLoggedIn()) redirect('/');

        $csrf    = $_POST['csrf_token'] ?? '';
        $nome    = trim($_POST['nome']    ?? '');
        $email   = trim(strtolower($_POST['email'] ?? ''));
        $pass    = $_POST['password']    ?? '';
        $confirm = $_POST['confirm']     ?? '';
        $errors  = [];

        // validações todas em array para mostrar tudo de uma vez
        if (!verifyCsrfToken($csrf)) { $errors[] = 'Token inválido.'; }
        if (strlen($nome) < 2)       { $errors[] = 'Nome deve ter pelo menos 2 caracteres.'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Email inválido.'; }
        if (strlen($pass) < 8)        { $errors[] = 'Password deve ter pelo menos 8 caracteres.'; }
        if (strlen($pass) > 128)      { $errors[] = 'Password demasiado longa (máximo 128 caracteres).'; }
        if ($pass !== $confirm)       { $errors[] = 'Passwords não coincidem.'; }
        if (empty($_POST['aceita_termos'])) { $errors[] = 'Tens de aceitar os Termos e Condições e a Política de Privacidade.'; }

        // só verifico duplicado se o formato do email estiver OK
        if (empty($errors)) {
            $db  = getDB();
            $dup = $db->prepare('SELECT id FROM utilizadores WHERE email = ? LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetch()) { $errors[] = 'Já existe uma conta com este email.'; }
        }

        // se houver erros re-renderizo o formulário com os dados preenchidos
        if (!empty($errors)) {
            $pageTitle = 'Criar conta';
            $formData  = compact('nome', 'email');
            require BASE_PATH . '/views/auth/registo.php';
            return;
        }

        $db    = getDB();
        $hash  = password_hash($pass, PASSWORD_BCRYPT);
        $token = bin2hex(random_bytes(32)); // token de verificação de email

        $db->prepare(
            'INSERT INTO utilizadores (nome, email, password_hash, role, ativo, email_verificado, token_verificacao)
             VALUES (?, ?, ?, "cliente", 1, 0, ?)'
        )->execute([$nome, $email, $hash, $token]);

        $userId = (int)$db->lastInsertId();
        $stmt   = $db->prepare('SELECT * FROM utilizadores WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        // envia email de verificação — não bloqueia o login se falhar
        require_once BASE_PATH . '/includes/email.php';
        sendEmailVerificacao($email, $nome, $token);

        loginUser($user);
        auditLog('registo', 'utilizadores', $userId);

        // associa pedido de reparação pendente (fica pendente_verificacao até verificar o email)
        $this->associarReparacaoPendente($userId, false);

        setFlash('success', 'Bem-vindo(a), ' . $nome . '! Conta criada com sucesso. Verifica o teu email para confirmar a conta.');
        redirect('/conta');
    }

    // formulário de recuperação de password (pede o email)
    public function recuperarForm(): void {
        if (isLoggedIn()) redirect('/');
        $pageTitle = 'Recuperar password';
        require BASE_PATH . '/views/auth/recuperar.php';
    }

    // envia o email de reset (ou faz de conta que enviou — segurança)
    public function recuperar(): void {
        $csrf  = $_POST['csrf_token'] ?? '';
        $email = trim(strtolower($_POST['email'] ?? ''));

        if (!verifyCsrfToken($csrf) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pageTitle = 'Recuperar password';
            $errors    = ['Dados inválidos.'];
            require BASE_PATH . '/views/auth/recuperar.php';
            return;
        }

        $db   = getDB();
        $stmt = $db->prepare('SELECT id, nome FROM utilizadores WHERE email = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token  = bin2hex(random_bytes(32)); // token aleatório de 64 chars hex
            $expira = date('Y-m-d H:i:s', strtotime('+1 hour')); // válido 1 hora
            $db->prepare('UPDATE utilizadores SET token_recuperacao = ?, token_expira = ? WHERE id = ?')
               ->execute([$token, $expira, $user['id']]);
            require_once BASE_PATH . '/includes/email.php';
            sendPasswordRecovery($email, $user['nome'], $token);
            auditLog('recuperar_password', 'utilizadores', $user['id']);
        }

        // IMPORTANTE: mesmo que o email não exista mostro sempre sucesso
        // para não revelar quais emails estão registados no site
        $success   = true;
        $pageTitle = 'Recuperar password';
        require BASE_PATH . '/views/auth/recuperar.php';
    }

    // mostra o formulário de nova password (acedido via link no email)
    public function resetForm(string $token): void {
        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT id FROM utilizadores WHERE token_recuperacao = ? AND token_expira > NOW() LIMIT 1'
        );
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        // token inválido ou expirado
        if (!$user) {
            $pageTitle    = 'Link inválido';
            $tokenInvalido = true;
            require BASE_PATH . '/views/auth/recuperar.php';
            return;
        }

        $pageTitle = 'Nova password';
        require BASE_PATH . '/views/auth/reset.php';
    }

    // processa a nova password
    public function reset(): void {
        $csrf    = $_POST['csrf_token'] ?? '';
        $token   = $_POST['token']     ?? '';
        $pass    = $_POST['password']  ?? '';
        $confirm = $_POST['confirm']   ?? '';

        if (!verifyCsrfToken($csrf) || strlen($pass) < 8 || strlen($pass) > 128 || $pass !== $confirm) {
            $errors    = ['Dados inválidos ou passwords não coincidem.'];
            $pageTitle = 'Nova password';
            require BASE_PATH . '/views/auth/reset.php';
            return;
        }

        $db   = getDB();
        $stmt = $db->prepare(
            'SELECT id FROM utilizadores WHERE token_recuperacao = ? AND token_expira > NOW() LIMIT 1'
        );
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if (!$user) {
            redirect('/recuperar-password');
        }

        $hash = password_hash($pass, PASSWORD_BCRYPT);
        $db->prepare(
            // apago o token e zero as tentativas falhadas ao mesmo tempo
            'UPDATE utilizadores SET password_hash = ?, token_recuperacao = NULL, token_expira = NULL,
             login_tentativas = 0, bloqueado_ate = NULL WHERE id = ?'
        )->execute([$hash, $user['id']]);

        auditLog('reset_password', 'utilizadores', $user['id']);
        redirect('/login');
    }

    // associa um pedido de reparação guardado na sessão ao utilizador que acabou de entrar/registar
    private function associarReparacaoPendente(int $userId, bool $emailVerificado): void {
        $token = $_SESSION['pending_reparacao_token'] ?? null;
        if (!$token) return;

        $db     = getDB();
        $novoStatus = $emailVerificado ? 'aguarda_equipamento' : 'pendente_verificacao';
        $db->prepare("UPDATE reparacoes SET cliente_id = ?, status = ?, temp_token = NULL
                      WHERE temp_token = ? AND status = 'pendente_verificacao'")
           ->execute([$userId, $novoStatus, $token]);

        unset($_SESSION['pending_reparacao_token']);

        if ($emailVerificado) {
            setFlash('success', 'O teu pedido de reparação foi submetido com sucesso!');
        } else {
            setFlash('info', 'O teu pedido de reparação ficou guardado. Confirma o teu email para o activar.');
        }
    }

    // helper privado — re-renderiza o login com mensagem de erro
    private function loginError(string $msg, string $email = ''): void {
        $pageTitle = 'Entrar';
        $errors    = [$msg];
        $formData  = ['email' => $email]; // preserva o email para não ter de reescrever
        require BASE_PATH . '/views/auth/login.php';
    }
}
