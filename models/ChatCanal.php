<?php
// ============================================================
// models/ChatCanal.php — canais do chat interno
// geral        → todos os que usam o chat
// departamento → chat_canais.departamento_id
// partilhado   → vários departamentos, em chat_canal_departamentos
// ============================================================

class ChatCanal {

    // canais que o utilizador com sessão iniciada pode ver: codigo => dados do canal
    public static function visiveis(): array {
        $meuDept = (int)(currentUser()['departamento_id'] ?? 0);
        $todos   = temPermissao('chat.todos_canais');
        $canais  = [];
        foreach (self::todos() as $c) {
            $participa = $c['tipo'] === 'geral' || in_array($meuDept, array_keys($c['departamentos']), true);
            if (!$todos && !$participa) continue;

            // num canal partilhado, quem pertence a um dos lados só precisa de ver o nome do outro
            $nomes = $c['departamentos'];
            if (!$todos && $c['tipo'] === 'partilhado') unset($nomes[$meuDept]);
            $c['nome'] = $c['tipo'] === 'geral' ? 'Canal Geral' : implode(' ↔ ', $nomes);

            $canais[$c['codigo']] = $c;
        }
        return $canais;
    }

    // mensagens por ler em cada canal: codigo => número
    public static function naoLidas(array $canais, int $userId): array {
        if (!$canais) return [];
        $in   = implode(',', array_fill(0, count($canais), '?'));
        $stmt = getDB()->prepare("
            SELECT m.canal_id, COUNT(*) AS cnt
            FROM chat_mensagens m
            LEFT JOIN chat_lidas l ON l.user_id = ? AND l.canal_id = m.canal_id
            WHERE m.canal_id IN ($in)
              AND m.id > COALESCE(l.ultima_lida_id, 0)
              AND m.user_id != ?
            GROUP BY m.canal_id
        ");
        $stmt->execute(array_merge([$userId], array_column($canais, 'id'), [$userId]));
        $contagens = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        return array_map(fn($c) => (int)($contagens[$c['id']] ?? 0), $canais);
    }

    // todos os canais com os respetivos departamentos (id => nome)
    private static function todos(): array {
        $linhas = getDB()->query("
            SELECT c.id, c.codigo, c.departamento_id AS dept_proprio, d.id AS dept_id, d.nome AS dept_nome
            FROM chat_canais c
            LEFT JOIN chat_canal_departamentos cd ON cd.canal_id = c.id
            LEFT JOIN departamentos d ON d.id = COALESCE(c.departamento_id, cd.departamento_id)
            ORDER BY c.id, d.id
        ")->fetchAll();

        $canais = [];
        foreach ($linhas as $l) {
            $id = (int)$l['id'];
            $canais[$id] ??= [
                'id'            => $id,
                'codigo'        => $l['codigo'],
                'tipo'          => $l['codigo'] === 'geral' ? 'geral' : ($l['dept_proprio'] ? 'departamento' : 'partilhado'),
                'departamentos' => [],
            ];
            if ($l['dept_id']) $canais[$id]['departamentos'][(int)$l['dept_id']] = $l['dept_nome'];
        }
        return $canais;
    }
}
