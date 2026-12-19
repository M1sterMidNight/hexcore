<?php
// ============================================================
// models/Reparacao.php — modelo de reparação
// workflow de 8 estados desde a entrada até à entrega
// ============================================================

class Reparacao {

    // estados pela ordem natural do processo
    const ESTADOS = [
        'recebido',
        'em_diagnostico',
        'aguarda_aprovacao',
        'em_reparacao',
        'aguarda_pecas',
        'concluido',
        'entregue',
        'cancelado',
    ];

    // encontra uma reparação pelo id
    // $clienteId opcional — garante que só o dono a vê
    public static function findById(int $id, ?int $clienteId = null): ?array {
        $sql    = 'SELECT r.*, td.nome AS tipo_dispositivo, m.nome AS marca, u.nome AS cliente, u.email
                   FROM reparacoes r
                   JOIN tipos_dispositivo td ON td.id=r.tipo_dispositivo_id
                   JOIN marcas m ON m.id=r.marca_id
                   LEFT JOIN utilizadores u ON r.cliente_id=u.id WHERE r.id=?';
        $params = [$id];
        if ($clienteId !== null) { $sql .= ' AND r.cliente_id=?'; $params[] = $clienteId; }
        $st = getDB()->prepare($sql . ' LIMIT 1');
        $st->execute($params);
        return $st->fetch() ?: null;
    }

    // id da marca com este nome — se ainda não existir cria-a com ativo=0, para não aparecer na loja
    public static function idDaMarca(string $nome): int {
        $db = getDB();
        $db->prepare('INSERT INTO marcas (nome, ativo) VALUES (?, 0) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)')
           ->execute([$nome]);
        return (int)$db->lastInsertId();
    }

    // actualiza diagnóstico, orçamento, tracking e status num só UPDATE
    public static function update(int $id, string $status, string $diagnostico, ?float $orcamento, string $tracking): void {
        getDB()->prepare(
            'UPDATE reparacoes SET status=?,diagnostico=?,orcamento=?,tracking_devolucao=? WHERE id=?'
        )->execute([$status, $diagnostico, $orcamento, $tracking ?: null, $id]);
    }

    // label legível para o estado — o underscore no enum da BD não é bonito na view
    public static function estadoLabel(string $status): string {
        return ucwords(str_replace('_', ' ', $status));
    }

    // cor do badge conforme o estado
    public static function estadoClass(string $status): string {
        return match($status) {
            'concluido' => 'hx-badge-success',
            'entregue'  => 'hx-badge-success',
            'cancelado' => 'hx-badge-danger',
            'aguarda_aprovacao', 'aguarda_pecas' => 'hx-badge-warning',
            default     => 'hx-badge-accent',
        };
    }
}
