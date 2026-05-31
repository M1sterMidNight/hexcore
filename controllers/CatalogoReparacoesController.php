<?php
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';

// ============================================================
// CatalogoReparacoesController — gestão admin de tipos, marcas
// e modelos para o formulário público de reparações
// Acesso: ROLE_GERENTE e ROLE_ADMIN
// ============================================================

class CatalogoReparacoesController {

    private function checkAccess(): void {
        requirePainel();
        if (!hasDept(DEPT_TECNICO) && !hasRole(ROLE_GERENTE_GERAL, ROLE_ADMIN)) {
            http_response_code(403); exit('Sem permissao.');
        }
    }

    private function render(string $view, array $data = []): void {
        extract($data);
        require BASE_PATH . '/views/painel/layout/header.php';
        require BASE_PATH . "/views/painel/{$view}.php";
        require BASE_PATH . '/views/painel/layout/footer.php';
    }

    public function index(): void {
        $this->checkAccess();
        $db = getDB();

        $tipos  = $db->query('SELECT * FROM reparacao_tipos  ORDER BY ordem, nome')->fetchAll(PDO::FETCH_ASSOC);
        $marcas  = [];
        $modelos = [];

        $activeTipoId  = (int)($_GET['tipo_id']  ?? 0);
        $activeMarcaId = (int)($_GET['marca_id'] ?? 0);

        if ($activeTipoId) {
            $stmt = $db->prepare('SELECT * FROM reparacao_marcas WHERE tipo_id = ? ORDER BY ordem, nome');
            $stmt->execute([$activeTipoId]);
            $marcas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        if ($activeMarcaId) {
            $stmt = $db->prepare('SELECT * FROM reparacao_modelos WHERE marca_id = ? ORDER BY ordem, nome');
            $stmt->execute([$activeMarcaId]);
            $modelos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $pageTitle = 'Catálogo de Reparações';
        $this->render('reparacoes/catalogo', compact('tipos', 'marcas', 'modelos', 'activeTipoId', 'activeMarcaId', 'pageTitle'));
    }

    // ── Tipos ──────────────────────────────────────────────────

    public function adicionarTipo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $nome = mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
        if (!$nome) { redirect(BASE_URL . '/painel/reparacoes/catalogo'); return; }

        $db    = getDB();
        $ordem = (int)$db->query('SELECT COALESCE(MAX(ordem),0)+1 FROM reparacao_tipos')->fetchColumn();
        $db->prepare('INSERT INTO reparacao_tipos (nome, ordem) VALUES (?, ?)')->execute([$nome, $ordem]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo');
    }

    public function editarTipo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id   = (int)($_POST['id']   ?? 0);
        $nome = mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
        if (!$id || !$nome) { redirect(BASE_URL . '/painel/reparacoes/catalogo'); return; }

        $db = getDB();
        $db->prepare('UPDATE reparacao_tipos SET nome = ? WHERE id = ?')->execute([$nome, $id]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $id);
    }

    public function eliminarTipo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { redirect(BASE_URL . '/painel/reparacoes/catalogo'); return; }

        $db = getDB();
        $db->prepare('DELETE FROM reparacao_tipos WHERE id = ?')->execute([$id]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo');
    }

    // ── Marcas ─────────────────────────────────────────────────

    public function adicionarMarca(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $tipoId = (int)($_POST['tipo_id'] ?? 0);
        $nome   = mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
        if (!$tipoId || !$nome) { redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId); return; }

        $db    = getDB();
        $stmt  = $db->prepare('SELECT COALESCE(MAX(ordem),0)+1 FROM reparacao_marcas WHERE tipo_id = ?');
        $stmt->execute([$tipoId]);
        $ordem = (int)$stmt->fetchColumn();
        $db->prepare('INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES (?, ?, ?)')->execute([$tipoId, $nome, $ordem]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId);
    }

    public function editarMarca(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id     = (int)($_POST['id']      ?? 0);
        $nome   = mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
        $tipoId = (int)($_POST['tipo_id'] ?? 0);
        if (!$id || !$nome) { redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId); return; }

        $db = getDB();
        $db->prepare('UPDATE reparacao_marcas SET nome = ? WHERE id = ?')->execute([$nome, $id]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId . '&marca_id=' . $id);
    }

    public function eliminarMarca(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id     = (int)($_POST['id']      ?? 0);
        $tipoId = (int)($_POST['tipo_id'] ?? 0);
        if (!$id) { redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId); return; }

        $db = getDB();
        $db->prepare('DELETE FROM reparacao_marcas WHERE id = ?')->execute([$id]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId);
    }

    // ── Modelos ────────────────────────────────────────────────

    public function adicionarModelo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $marcaId = (int)($_POST['marca_id'] ?? 0);
        $tipoId  = (int)($_POST['tipo_id']  ?? 0);
        $nome    = mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
        if (!$marcaId || !$nome) { redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId . '&marca_id=' . $marcaId); return; }

        $db    = getDB();
        $stmt  = $db->prepare('SELECT COALESCE(MAX(ordem),0)+1 FROM reparacao_modelos WHERE marca_id = ?');
        $stmt->execute([$marcaId]);
        $ordem = (int)$stmt->fetchColumn();
        $db->prepare('INSERT INTO reparacao_modelos (marca_id, nome, ordem) VALUES (?, ?, ?)')->execute([$marcaId, $nome, $ordem]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId . '&marca_id=' . $marcaId);
    }

    public function editarModelo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id      = (int)($_POST['id']       ?? 0);
        $nome    = mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
        $marcaId = (int)($_POST['marca_id'] ?? 0);
        $tipoId  = (int)($_POST['tipo_id']  ?? 0);
        if (!$id || !$nome) { redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId . '&marca_id=' . $marcaId); return; }

        $db = getDB();
        $db->prepare('UPDATE reparacao_modelos SET nome = ? WHERE id = ?')->execute([$nome, $id]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId . '&marca_id=' . $marcaId);
    }

    public function eliminarModelo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id      = (int)($_POST['id']       ?? 0);
        $marcaId = (int)($_POST['marca_id'] ?? 0);
        $tipoId  = (int)($_POST['tipo_id']  ?? 0);
        if (!$id) { redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId . '&marca_id=' . $marcaId); return; }

        $db = getDB();
        $db->prepare('DELETE FROM reparacao_modelos WHERE id = ?')->execute([$id]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo?tipo_id=' . $tipoId . '&marca_id=' . $marcaId);
    }
}
