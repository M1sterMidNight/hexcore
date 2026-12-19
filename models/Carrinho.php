<?php
// ============================================================
// models/Carrinho.php — modelo do carrinho de compras
// suporta dois modos: utilizador logado (user_id) e guest (session_id)
// a migração guest→utilizador está em index.php (migrateGuestCart)
// ============================================================

class Carrinho {

    // devolve os itens do carrinho com dados do produto incluídos
    // funciona para utilizador logado OU guest (um dos dois parâmetros é nulo)
    public static function getItems(?int $userId, ?string $sessionId): array {
        if ($userId) {
            $st = getDB()->prepare(
                'SELECT c.*, p.titulo, p.imagem_principal, p.stock,
                        COALESCE(pv.preco, p.preco_promo, p.preco) AS preco_final,
                        pv.nome AS var_nome, pv.valor AS var_valor
                 FROM carrinho c
                 JOIN v_produtos p ON p.id = c.produto_id
                 LEFT JOIN v_produto_variantes pv ON pv.id = c.variante_id
                 WHERE c.user_id = ? AND p.ativo = 1'
            );
            $st->execute([$userId]);
        } else {
            $st = getDB()->prepare(
                'SELECT c.*, p.titulo, p.imagem_principal, p.stock,
                        COALESCE(pv.preco, p.preco_promo, p.preco) AS preco_final,
                        pv.nome AS var_nome, pv.valor AS var_valor
                 FROM carrinho c
                 JOIN v_produtos p ON p.id = c.produto_id
                 LEFT JOIN v_produto_variantes pv ON pv.id = c.variante_id
                 WHERE c.session_id = ? AND c.user_id IS NULL AND p.ativo = 1'
            );
            $st->execute([$sessionId]);
        }
        return $st->fetchAll();
    }

    // adiciona um produto — se já existir (mesmo produto + variante) soma a quantidade
    public static function addItem(?int $userId, ?string $sessionId, int $produtoId, ?int $varianteId, int $qt): void {
        $db = getDB();

        // verifica se já existe este item (produto + variante) no carrinho
        if ($userId) {
            $ex = $db->prepare('SELECT id, qt FROM carrinho WHERE user_id=? AND produto_id=? AND variante_id<=>? LIMIT 1');
            $ex->execute([$userId, $produtoId, $varianteId]);
        } else {
            $ex = $db->prepare('SELECT id, qt FROM carrinho WHERE session_id=? AND produto_id=? AND variante_id<=>? AND user_id IS NULL LIMIT 1');
            $ex->execute([$sessionId, $produtoId, $varianteId]);
        }

        if ($row = $ex->fetch()) {
            // já existe — soma a quantidade
            $db->prepare('UPDATE carrinho SET qt=qt+? WHERE id=?')->execute([$qt, $row['id']]);
        } else {
            // novo item
            $db->prepare(
                'INSERT INTO carrinho (user_id, session_id, produto_id, variante_id, qt) VALUES (?,?,?,?,?)'
            )->execute([$userId, $userId ? null : $sessionId, $produtoId, $varianteId, $qt]);
        }
    }

    // conta quantos itens (soma de quantidades) estão no carrinho
    // usado pelo badge do navbar
    public static function count(?int $userId, ?string $sessionId): int {
        if ($userId) {
            $st = getDB()->prepare('SELECT COALESCE(SUM(qt),0) FROM carrinho WHERE user_id=?');
            $st->execute([$userId]);
        } else {
            $st = getDB()->prepare('SELECT COALESCE(SUM(qt),0) FROM carrinho WHERE session_id=? AND user_id IS NULL');
            $st->execute([$sessionId]);
        }
        return (int)$st->fetchColumn();
    }

    // limpa o carrinho inteiro — chamado após pagamento confirmado
    public static function clear(int $userId): void {
        getDB()->prepare('DELETE FROM carrinho WHERE user_id=?')->execute([$userId]);
    }
}
