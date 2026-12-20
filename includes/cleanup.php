<?php
// ============================================================
// cleanup.php — limpeza de registos pendentes abandonados
// encomendas por pagar > 3 horas + reparações pendente_verificacao > 7 dias + contas vazias não verificadas
// as contas com datas são feitas na BD (NOW()): o PHP e a BD podem estar em fusos horários diferentes,
// e com as horas do PHP uma encomenda acabada de criar podia ser cancelada a meio do pagamento
// ============================================================

// corre se nunca correu ou se a última vez foi há mais de 12 horas
function shouldRunCleanup(): bool {
    $recente = getDB()->query(
        "SELECT COUNT(*) FROM configuracoes
         WHERE chave = 'ultimo_cleanup' AND CAST(valor AS DATETIME) > NOW() - INTERVAL 12 HOUR"
    )->fetchColumn();
    return (int)$recente === 0;
}

function runCleanup(): array {
    $db = getDB();

    // marco logo a hora: se algum passo falhar, a limpeza não volta a correr em todos os pedidos
    $db->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('ultimo_cleanup', NOW())
                  ON DUPLICATE KEY UPDATE valor = NOW()")
       ->execute();

    // cancela encomendas pendentes há mais de 3 horas (as ordens do PayPal expiram ao fim de 3h)
    $encomendas = $db->exec("UPDATE encomendas SET status='cancelado'
                             WHERE status='pendente' AND created_at < NOW() - INTERVAL 3 HOUR");

    // apaga pedidos de reparação pendentes de verificação com mais de 7 dias
    $reparacoes = $db->exec("DELETE FROM reparacoes
                             WHERE status = 'pendente_verificacao' AND data_entrada < NOW() - INTERVAL 7 DAY");

    // apaga contas não verificadas, vazias e com mais de 7 dias
    $s2 = $db->prepare("
        DELETE FROM utilizadores
        WHERE role_id = (SELECT id FROM roles WHERE slug = '" . ROLE_CLIENTE . "')
          AND email_verificado = 0
          AND created_at < NOW() - INTERVAL 7 DAY
          AND id NOT IN (SELECT user_id FROM encomendas WHERE user_id IS NOT NULL)
          AND id NOT IN (SELECT user_id FROM tickets WHERE user_id IS NOT NULL)
          AND id NOT IN (
              SELECT cliente_id FROM reparacoes
              WHERE cliente_id IS NOT NULL AND status != 'pendente_verificacao'
          )
    ");
    $s2->execute();
    $contas = $s2->rowCount();

    return ['reparacoes' => $reparacoes, 'contas' => $contas, 'encomendas' => $encomendas];
}
