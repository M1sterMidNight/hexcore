<?php
// ============================================================
// RolesController.php — gestão de roles e permissões no painel
// tudo exige roles.gerir; ninguém mexe em roles do seu nível para cima
// nem atribui permissões que não tem (o administrador é a excepção)
// ============================================================

class RolesController {

    const CORES = [
        'hx-badge-muted'   => 'Cinzento',
        'hx-badge-info'    => 'Azul',
        'hx-badge-accent'  => 'Ciano',
        'hx-badge-success' => 'Verde',
        'hx-badge-warning' => 'Laranja',
        'hx-badge-danger'  => 'Vermelho',
    ];

    private function render(string $view, array $data = []): void {
        extract($data);
        require BASE_PATH . '/views/painel/layout/header.php';
        require BASE_PATH . "/views/painel/{$view}.php";
        require BASE_PATH . '/views/painel/layout/footer.php';
    }

    private function ehAdmin(): bool {
        return currentNivel() >= NIVEL_MAXIMO;
    }

    public function index(): void {
        requirePermissao('roles.gerir');
        $roles = getDB()->query(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM utilizadores u WHERE u.role_id = r.id)     AS total_utilizadores,
                    (SELECT COUNT(*) FROM role_permissoes rp WHERE rp.role_id = r.id) AS total_permissoes
             FROM roles r ORDER BY r.nivel DESC, r.nome'
        )->fetchAll();
        $ehAdmin = $this->ehAdmin();
        $this->render('roles/index', compact('roles', 'ehAdmin'));
    }

    public function criarForm(): void {
        requirePermissao('roles.gerir');
        $this->renderForm($this->roleVazio(), [], []);
    }

    public function editarForm(string $id): void {
        requirePermissao('roles.gerir');
        $role = $this->carregar((int)$id);
        $this->renderForm($role, $this->permissoesDoRole((int)$id), []);
    }

    // POST — cria (sem id) ou edita
    public function guardar(string $id = ''): void {
        requirePermissao('roles.gerir');
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db        = getDB();
        $id        = (int)$id;
        $role      = $id ? $this->carregar($id) : $this->roleVazio();
        $atuais    = $id ? $this->permissoesDoRole($id) : [];
        $protegido = (bool)$role['protegido'];
        $errors    = [];

        $novo = $role;
        $novo['nome']      = trim($_POST['nome'] ?? '');
        $novo['descricao'] = trim($_POST['descricao'] ?? '');
        $novo['cor']       = $_POST['cor'] ?? '';
        if (mb_strlen($novo['nome']) < 2 || mb_strlen($novo['nome']) > 50) $errors[] = 'O nome deve ter entre 2 e 50 caracteres.';
        if (mb_strlen($novo['descricao']) > 255)                           $errors[] = 'A descrição não pode ter mais de 255 caracteres.';
        if (!isset(self::CORES[$novo['cor']])) $novo['cor'] = 'hx-badge-muted';

        // nos roles protegidos (cliente e administrador) só mudam o nome, a descrição e a cor
        $permissoes = $atuais;
        if (!$protegido) {
            $novo['nivel'] = (int)($_POST['nivel'] ?? 0);
            if ($novo['nivel'] < 1 || $novo['nivel'] >= NIVEL_MAXIMO) {
                $errors[] = 'O nível deve estar entre 1 e ' . (NIVEL_MAXIMO - 1) . '.';
            } elseif (!podeGerirNivel($novo['nivel'])) {
                $errors[] = 'O nível tem de ser inferior ao teu (' . currentNivel() . ').';
            }
            // tirar o limite de departamento alarga todas as permissões do role — num role existente só o admin o faz
            if (!$id || $this->ehAdmin()) $novo['usa_departamento'] = isset($_POST['usa_departamento']) ? 1 : 0;

            // só mexo nas permissões que quem edita pode atribuir; as restantes ficam como estavam
            $atribuiveis = $this->permissoesAtribuiveis();
            $pedidas     = array_map('intval', (array)($_POST['permissoes'] ?? []));
            $permissoes  = array_values(array_merge(
                array_diff($atuais, $atribuiveis),
                array_intersect($atribuiveis, $pedidas)
            ));
        }

        if (!$errors) {
            $dup = $db->prepare('SELECT id FROM roles WHERE nome = ? AND id <> ? LIMIT 1');
            $dup->execute([$novo['nome'], $id]);
            if ($dup->fetch()) $errors[] = 'Já existe um role com este nome.';
        }
        if ($errors) {
            $this->renderForm($novo, $permissoes, $errors);
            return;
        }

        $db->beginTransaction();
        try {
            $dados = [$novo['nome'], $novo['descricao'] ?: null, $novo['nivel'], $novo['usa_departamento'], $novo['cor']];
            if ($id) {
                $db->prepare('UPDATE roles SET nome=?, descricao=?, nivel=?, usa_departamento=?, cor=? WHERE id=?')
                   ->execute([...$dados, $id]);
            } else {
                $db->prepare('INSERT INTO roles (nome, descricao, nivel, usa_departamento, cor, slug) VALUES (?,?,?,?,?,?)')
                   ->execute([...$dados, $this->slugUnico($novo['nome'])]);
                $id = (int)$db->lastInsertId();
            }
            if (!$protegido) {
                $db->prepare('DELETE FROM role_permissoes WHERE role_id = ?')->execute([$id]);
                $ins = $db->prepare('INSERT INTO role_permissoes (role_id, permissao_id) VALUES (?, ?)');
                foreach ($permissoes as $pid) $ins->execute([$id, $pid]);
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }

        auditLog('role_guardado', 'roles', $id, ['permissoes' => $atuais], ['nome' => $novo['nome'], 'nivel' => $novo['nivel'], 'permissoes' => $permissoes]);
        setFlash('success', 'Role guardado. As permissões já estão em vigor.');
        redirect('/painel/roles');
    }

    public function eliminar(string $id): void {
        requirePermissao('roles.gerir');
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db   = getDB();
        $role = $this->carregar((int)$id);

        $st = $db->prepare('SELECT COUNT(*) FROM utilizadores WHERE role_id = ?');
        $st->execute([$role['id']]);
        if ($role['protegido']) {
            setFlash('error', 'Este role é usado pelo sistema e não pode ser eliminado.');
        } elseif ((int)$st->fetchColumn() > 0) {
            setFlash('error', 'Ainda há utilizadores com este role. Atribui-lhes outro antes de o eliminar.');
        } else {
            $db->prepare('DELETE FROM roles WHERE id = ?')->execute([$role['id']]);
            auditLog('role_eliminado', 'roles', (int)$role['id'], ['nome' => $role['nome']]);
            setFlash('success', 'Role eliminado.');
        }
        redirect('/painel/roles');
    }

    // matriz departamento × permissão — afecta vários roles de uma vez, por isso é só para o administrador
    public function departamentos(): void {
        $this->exigirAdmin();
        $db            = getDB();
        $departamentos = $db->query('SELECT id, nome FROM departamentos ORDER BY id')->fetchAll();
        $grupos        = $this->agrupar($db->query('SELECT * FROM permissoes WHERE depende_departamento = 1 ORDER BY id')->fetchAll());
        $ativas        = [];
        foreach ($db->query('SELECT departamento_id, permissao_id FROM departamento_permissoes') as $l) {
            $ativas[$l['departamento_id']][$l['permissao_id']] = true;
        }
        $this->render('roles/departamentos', compact('departamentos', 'grupos', 'ativas'));
    }

    public function guardarDepartamentos(): void {
        $this->exigirAdmin();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $db     = getDB();
        $depts  = $db->query('SELECT id FROM departamentos')->fetchAll(PDO::FETCH_COLUMN);
        $perms  = $db->query('SELECT id FROM permissoes WHERE depende_departamento = 1')->fetchAll(PDO::FETCH_COLUMN);
        $pedido = (array)($_POST['dp'] ?? []);

        $db->beginTransaction();
        try {
            $db->exec('DELETE FROM departamento_permissoes');
            $ins = $db->prepare('INSERT INTO departamento_permissoes (departamento_id, permissao_id) VALUES (?, ?)');
            foreach ($depts as $d) {
                foreach ($perms as $p) {
                    if (isset($pedido[$d][$p])) $ins->execute([$d, $p]);
                }
            }
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        auditLog('departamentos_permissoes', 'departamento_permissoes');
        setFlash('success', 'Permissões dos departamentos guardadas.');
        redirect('/painel/roles/departamentos');
    }

    // ---------- internos ----------

    private function exigirAdmin(): void {
        requirePermissao('roles.gerir');
        if (!$this->ehAdmin()) acessoNegado();
    }

    private function roleVazio(): array {
        return ['id' => 0, 'nome' => '', 'descricao' => '', 'nivel' => 10, 'protegido' => 0, 'usa_departamento' => 1, 'cor' => 'hx-badge-muted'];
    }

    // carrega um role e garante que quem está logado o pode gerir
    private function carregar(int $id): array {
        $st = getDB()->prepare('SELECT * FROM roles WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $role = $st->fetch();
        if (!$role) {
            http_response_code(404);
            require BASE_PATH . '/views/errors/404.php';
            exit;
        }
        if (!podeGerirNivel((int)$role['nivel'])) acessoNegado();
        return $role;
    }

    private function permissoesDoRole(int $id): array {
        $st = getDB()->prepare('SELECT permissao_id FROM role_permissoes WHERE role_id = ?');
        $st->execute([$id]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    // ids das permissões que o utilizador logado pode dar a outros
    private function permissoesAtribuiveis(): array {
        $ids = [];
        foreach (getDB()->query('SELECT id, codigo FROM permissoes') as $p) {
            if ($this->ehAdmin() || temPermissao($p['codigo'])) $ids[] = (int)$p['id'];
        }
        return $ids;
    }

    private function agrupar(array $permissoes): array {
        $grupos = [];
        foreach ($permissoes as $p) $grupos[$p['grupo']][] = $p;
        return $grupos;
    }

    private function renderForm(array $role, array $ativas, array $errors): void {
        $grupos      = $this->agrupar(getDB()->query('SELECT * FROM permissoes ORDER BY id')->fetchAll());
        $atribuiveis = $this->permissoesAtribuiveis();
        $ehAdmin     = $this->ehAdmin();
        $cores       = self::CORES;
        $this->render('roles/form', compact('role', 'ativas', 'grupos', 'atribuiveis', 'ehAdmin', 'cores', 'errors'));
    }

    private function slugUnico(string $nome): string {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', (string)iconv('UTF-8', 'ASCII//TRANSLIT', $nome)), '_')) ?: 'role';
        $base = substr($base, 0, 45);
        $slug = $base;
        $st   = getDB()->prepare('SELECT 1 FROM roles WHERE slug = ?');
        for ($i = 2; ; $i++) {
            $st->execute([$slug]);
            if (!$st->fetch()) return $slug;
            $slug = $base . '_' . $i;
        }
    }
}
