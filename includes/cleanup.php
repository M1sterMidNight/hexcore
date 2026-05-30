<?php
// ============================================================
// cleanup.php — limpeza de registos pendentes abandonados
// reparações pendente_verificacao > 7 dias + contas vazias não verificadas
// ============================================================

function shouldRunCleanup(): bool {
    $db   = getDB();
    $stmt = $db->prepare("SELECT valor FROM configuracoes WHERE chave = 'ultimo_cleanup' LIMIT 1");
    $stmt->execute();
    $row  = $stmt->fetch();
    if (!$row) return true;
    return strtotime($row['valor']) < time() - (12 * 3600);
}

function runCleanup(): array {
    $db     = getDB();
    $cutoff = date('Y-m-d H:i:s', strtotime('-7 days'));

    // apaga pedidos pendentes de verificação com mais de 7 dias
    $s1 = $db->prepare("DELETE FROM reparacoes WHERE status = 'pendente_verificacao' AND data_entrada < ?");
    $s1->execute([$cutoff]);
    $reparacoes = $s1->rowCount();

    // apaga contas não verificadas, vazias e com mais de 7 dias
    // "vazia" = sem encomendas, sem tickets, sem reparações activas (não pendente_verificacao)
    $s2 = $db->prepare("
        DELETE FROM utilizadores
        WHERE role = 'cliente'
          AND email_verificado = 0
          AND created_at < ?
          AND id NOT IN (SELECT user_id FROM encomendas WHERE user_id IS NOT NULL)
          AND id NOT IN (SELECT user_id FROM tickets WHERE user_id IS NOT NULL)
          AND id NOT IN (
              SELECT cliente_id FROM reparacoes
              WHERE cliente_id IS NOT NULL AND status != 'pendente_verificacao'
          )
    ");
    $s2->execute([$cutoff]);
    $contas = $s2->rowCount();

    $db->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('ultimo_cleanup', NOW())
                  ON DUPLICATE KEY UPDATE valor = NOW()")
       ->execute();

    return ['reparacoes' => $reparacoes, 'contas' => $contas];
}
