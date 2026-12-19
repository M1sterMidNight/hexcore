<?php
require_once BASE_PATH . '/config/auth.php';
require_once BASE_PATH . '/config/db.php';
require_once BASE_PATH . '/models/Reparacao.php';

// ============================================================
// CatalogoReparacoesController — gestão admin de tipos, marcas
// e modelos para o formulário público de reparações
// Acesso: permissão reparacoes.catalogo
// ============================================================

class CatalogoReparacoesController {

    private function checkAccess(): void {
        requirePermissao('reparacoes.catalogo');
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

        // "Outro" fica sempre no fim da lista
        $tipos   = $db->query("SELECT id, nome FROM tipos_dispositivo ORDER BY nome = 'Outro', nome")->fetchAll();
        $marcas  = [];
        $modelos = [];

        $activeTipoId  = (int)($_GET['tipo_id']  ?? 0);
        $activeMarcaId = (int)($_GET['marca_id'] ?? 0);

        if ($activeTipoId) {
            $stmt = $db->prepare(
                'SELECT m.id, m.nome, m.ativo FROM tipo_dispositivo_marcas tm
                 JOIN marcas m ON m.id = tm.marca_id
                 WHERE tm.tipo_dispositivo_id = ? ORDER BY m.nome'
            );
            $stmt->execute([$activeTipoId]);
            $marcas = $stmt->fetchAll();
        }
        // a marca só faz sentido dentro do tipo selecionado
        if (!in_array($activeMarcaId, array_map('intval', array_column($marcas, 'id')), true)) $activeMarcaId = 0;
        if ($activeMarcaId) {
            $stmt = $db->prepare('SELECT id, nome FROM dispositivo_modelos WHERE tipo_dispositivo_id = ? AND marca_id = ? ORDER BY id');
            $stmt->execute([$activeTipoId, $activeMarcaId]);
            $modelos = $stmt->fetchAll();
        }

        $pageTitle = 'Catálogo de Reparações';
        $this->render('reparacoes/catalogo', compact('tipos', 'marcas', 'modelos', 'activeTipoId', 'activeMarcaId', 'pageTitle'));
    }

    // volta ao catálogo com o mesmo tipo e marca selecionados
    private function voltar(int $tipoId = 0, int $marcaId = 0): never {
        $query = array_filter(['tipo_id' => $tipoId, 'marca_id' => $marcaId]);
        redirect(BASE_URL . '/painel/reparacoes/catalogo' . ($query ? '?' . http_build_query($query) : ''));
    }

    // nome enviado pelo formulário, cortado ao tamanho da coluna
    private function nomeDoPost(): string {
        return mb_substr(trim($_POST['nome'] ?? ''), 0, 100);
    }

    // executa a query; se violar uma chave única ou estrangeira mostra $erro em vez de rebentar
    private function executar(string $sql, array $params, string $erro): void {
        try {
            getDB()->prepare($sql)->execute($params);
        } catch (PDOException $e) {
            if ((string)$e->getCode() !== '23000') throw $e;
            setFlash('error', $erro);
        }
    }

    // ── Tipos ──────────────────────────────────────────────────

    public function adicionarTipo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $nome = $this->nomeDoPost();
        if (!$nome) $this->voltar();

        $this->executar('INSERT INTO tipos_dispositivo (nome) VALUES (?)', [$nome], 'Já existe um tipo com esse nome.');
        $this->voltar();
    }

    public function editarTipo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id   = (int)($_POST['id'] ?? 0);
        $nome = $this->nomeDoPost();
        if (!$id || !$nome) $this->voltar();

        $this->executar('UPDATE tipos_dispositivo SET nome = ? WHERE id = ?', [$nome, $id], 'Já existe um tipo com esse nome.');
        $this->voltar($id);
    }

    public function eliminarTipo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) $this->voltar();

        $this->executar('DELETE FROM tipos_dispositivo WHERE id = ?', [$id], 'Este tipo já tem reparações registadas e não pode ser eliminado.');
        $this->voltar();
    }

    // ── Marcas ─────────────────────────────────────────────────
    // as marcas são as mesmas da loja (tabela marcas); aqui só se escolhe em que tipos aparecem

    public function adicionarMarca(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $tipoId = (int)($_POST['tipo_id'] ?? 0);
        $nome   = $this->nomeDoPost();
        if (!$tipoId || !$nome) $this->voltar($tipoId);

        $marcaId = Reparacao::idDaMarca($nome);
        $this->executar(
            'INSERT INTO tipo_dispositivo_marcas (tipo_dispositivo_id, marca_id) VALUES (?, ?)',
            [$tipoId, $marcaId], 'Essa marca já está neste tipo de dispositivo.'
        );
        $this->voltar($tipoId);
    }

    // só muda o nome de marcas que a loja não mostra; as outras editam-se em /painel/marcas
    public function editarMarca(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id     = (int)($_POST['id']      ?? 0);
        $tipoId = (int)($_POST['tipo_id'] ?? 0);
        $nome   = $this->nomeDoPost();
        if (!$id || !$nome) $this->voltar($tipoId);

        $this->executar('UPDATE marcas SET nome = ? WHERE id = ? AND ativo = 0', [$nome, $id], 'Já existe uma marca com esse nome.');
        $this->voltar($tipoId, $id);
    }

    // tira a marca deste tipo (e os modelos dela neste tipo); a marca continua a existir
    public function eliminarMarca(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id     = (int)($_POST['id']      ?? 0);
        $tipoId = (int)($_POST['tipo_id'] ?? 0);

        getDB()->prepare('DELETE FROM tipo_dispositivo_marcas WHERE tipo_dispositivo_id = ? AND marca_id = ?')->execute([$tipoId, $id]);
        $this->voltar($tipoId);
    }

    // ── Modelos ────────────────────────────────────────────────

    public function adicionarModelo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $marcaId = (int)($_POST['marca_id'] ?? 0);
        $tipoId  = (int)($_POST['tipo_id']  ?? 0);
        $nome    = $this->nomeDoPost();
        if (!$marcaId || !$tipoId || !$nome) $this->voltar($tipoId, $marcaId);

        $this->executar(
            'INSERT INTO dispositivo_modelos (tipo_dispositivo_id, marca_id, nome) VALUES (?, ?, ?)',
            [$tipoId, $marcaId, $nome], 'Não foi possível adicionar: o modelo já existe ou a marca não está neste tipo.'
        );
        $this->voltar($tipoId, $marcaId);
    }

    public function editarModelo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id      = (int)($_POST['id']       ?? 0);
        $marcaId = (int)($_POST['marca_id'] ?? 0);
        $tipoId  = (int)($_POST['tipo_id']  ?? 0);
        $nome    = $this->nomeDoPost();
        if (!$id || !$nome) $this->voltar($tipoId, $marcaId);

        $this->executar('UPDATE dispositivo_modelos SET nome = ? WHERE id = ?', [$nome, $id], 'Já existe um modelo com esse nome.');
        $this->voltar($tipoId, $marcaId);
    }

    public function eliminarModelo(): void {
        $this->checkAccess();
        verifyCsrfToken($_POST['csrf_token'] ?? '');
        $id      = (int)($_POST['id']       ?? 0);
        $marcaId = (int)($_POST['marca_id'] ?? 0);
        $tipoId  = (int)($_POST['tipo_id']  ?? 0);

        getDB()->prepare('DELETE FROM dispositivo_modelos WHERE id = ?')->execute([$id]);
        $this->voltar($tipoId, $marcaId);
    }
}
