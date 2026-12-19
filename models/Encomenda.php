<?php
// ============================================================
// models/Encomenda.php — modelo de encomenda
// queries relativas a encomendas: criar, listar, detalhe
// também centraliza os estados válidos da encomenda
// ============================================================

class Encomenda {

    // estados possíveis — por esta ordem de progressão
    const ESTADOS = ['pendente', 'pago', 'processando', 'enviado', 'entregue', 'cancelado', 'reembolsado'];

    // encontra uma encomenda pelo id
    // $userId opcional — se fornecido garante que só o dono a consegue ver
    public static function findById(int $id, ?int $userId = null): ?array {
        $sql    = 'SELECT e.*, u.nome, u.email, u.contacto FROM encomendas e JOIN utilizadores u ON e.user_id=u.id WHERE e.id=?';
        $params = [$id];
        if ($userId !== null) { $sql .= ' AND e.user_id=?'; $params[] = $userId; }
        $st = getDB()->prepare($sql . ' LIMIT 1');
        $st->execute($params);
        return $st->fetch() ?: null;
    }

    // lista os itens de uma encomenda com dados do produto
    public static function getItens(int $encId): array {
        $st = getDB()->prepare(
            'SELECT ei.*,
                    COALESCE(ei.titulo_snapshot, p.titulo) AS titulo,
                    COALESCE(ei.imagem_snapshot, p.imagem_principal) AS imagem_principal
             FROM encomendas_itens ei LEFT JOIN v_produtos p ON p.id=ei.produto_id
             WHERE ei.encomenda_id=?'
        );
        $st->execute([$encId]);
        return $st->fetchAll();
    }

    // muda o status de uma encomenda — valida o estado antes de aplicar
    // auditLog() deve ser chamado pelo controller depois disto
    public static function updateStatus(int $id, string $status): bool {
        if (!in_array($status, self::ESTADOS, true)) return false;
        getDB()->prepare('UPDATE encomendas SET status=? WHERE id=?')->execute([$status, $id]);
        return true;
    }

    // badge CSS correspondente ao estado — usado nas views para colorir o pill
    public static function statusClass(string $status): string {
        return match($status) {
            'pago'        => 'hx-badge-success',
            'enviado'     => 'hx-badge-accent',
            'entregue'    => 'hx-badge-success',
            'cancelado'   => 'hx-badge-danger',
            'reembolsado' => 'hx-badge-warning',
            default       => 'hx-badge-muted',   // pendente, processando
        };
    }

    // KPIs rápidos usados no dashboard do painel
    public static function kpiHoje(PDO $db): array {
        return [
            'vendas'     => (float)$db->query("SELECT COALESCE(SUM(total),0) FROM encomendas WHERE DATE(created_at)=CURDATE() AND status='pago'")->fetchColumn(),
            'encomendas' => (int)$db->query("SELECT COUNT(*) FROM encomendas WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
        ];
    }
}
