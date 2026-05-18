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
        $sql    = 'SELECT r.*, u.nome AS cliente, u.email FROM reparacoes r LEFT JOIN utilizadores u ON r.cliente_id=u.id WHERE r.id=?';
        $params = [$id];
        if ($clienteId !== null) { $sql .= ' AND r.cliente_id=?'; $params[] = $clienteId; }
        $st = getDB()->prepare($sql . ' LIMIT 1');
        $st->execute($params);
        return $st->fetch() ?: null;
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
