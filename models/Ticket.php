<?php
// ============================================================
// models/Ticket.php — modelo de ticket de suporte
// estados: aberto → em_analise → resolvido → fechado
// ============================================================

class Ticket {

    const ESTADOS = ['aberto', 'em_analise', 'resolvido', 'fechado'];

    // tipo => texto para mostrar
    const TIPOS = ['suporte' => 'Suporte', 'reclamacao' => 'Reclamação', 'devolucao' => 'Devolução'];

    // encontra um ticket pelo id
    // $userId opcional — garante que o cliente só vê os seus tickets
    public static function findById(int $id, ?int $userId = null): ?array {
        $sql    = 'SELECT t.*, u.nome AS cliente, u.email FROM tickets t LEFT JOIN utilizadores u ON t.user_id=u.id WHERE t.id=?';
        $params = [$id];
        if ($userId !== null) { $sql .= ' AND t.user_id=?'; $params[] = $userId; }
        $st = getDB()->prepare($sql . ' LIMIT 1');
        $st->execute($params);
        return $st->fetch() ?: null;
    }

    // cria um novo ticket — devolve o id inserido
    // $tipo: 'reclamacao' | 'devolucao' | 'suporte'
    public static function create(int $userId, string $assunto, string $descricao, string $tipo = 'suporte'): int {
        $db = getDB();
        $db->prepare(
            'INSERT INTO tickets (user_id, assunto, descricao, tipo, status) VALUES (?, ?, ?, ?, "aberto")'
        )->execute([$userId, $assunto, $descricao, $tipo]);
        return (int)$db->lastInsertId();
    }

    // histórico de respostas, da mais antiga para a mais recente
    // $comInternas=true inclui as notas que só a equipa pode ver — nunca usar nas páginas do cliente
    public static function mensagens(int $id, bool $comInternas = false): array {
        $st = getDB()->prepare(
            'SELECT tm.mensagem, tm.interna, tm.created_at, u.nome AS autor
             FROM ticket_mensagens tm JOIN utilizadores u ON u.id=tm.user_id
             WHERE tm.ticket_id=?' . ($comInternas ? '' : ' AND tm.interna=0') . '
             ORDER BY tm.id'
        );
        $st->execute([$id]);
        return $st->fetchAll();
    }

    // junta uma resposta ao histórico (se houver) e muda o estado
    // atribuido_a = id do trabalhador que respondeu
    public static function responder(int $id, string $resposta, string $status, int $atribuidoA): void {
        $db = getDB();
        $db->beginTransaction();
        try {
            if ($resposta !== '') {
                $db->prepare('INSERT INTO ticket_mensagens (ticket_id, user_id, mensagem) VALUES (?, ?, ?)')
                   ->execute([$id, $atribuidoA, $resposta]);
            }
            $db->prepare('UPDATE tickets SET status=?,atribuido_a=? WHERE id=?')
               ->execute([$status, $atribuidoA, $id]);
            $db->commit();
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    // label legível para o estado — troca underscore por espaço
    public static function estadoLabel(string $status): string {
        return ucfirst(str_replace('_', ' ', $status));
    }

    // classe CSS para o badge de estado na view
    public static function estadoClass(string $status): string {
        return match($status) {
            'aberto'    => 'hx-badge-danger',
            'em_analise'=> 'hx-badge-warning',
            'resolvido' => 'hx-badge-success',
            'fechado'   => 'hx-badge-muted',
            default     => 'hx-badge-muted',
        };
    }
}
