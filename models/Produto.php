<?php
// ============================================================
// models/Produto.php — modelo de produto
// centraliza as queries mais usadas: listagem, detalhe, stock
// os controllers usam estes métodos quando precisam de um produto
// ============================================================

class Produto {

    // encontra um produto activo pelo id — inclui nome da categoria
    public static function findById(int $id): ?array {
        $st = getDB()->prepare(
            'SELECT p.*, c.titulo AS cat_titulo
             FROM produtos p
             JOIN categorias c ON p.categoria_id = c.id
             WHERE p.id = ? AND p.ativo = 1 LIMIT 1'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    // calcula o preço final tendo em conta promoção activa
    // devolve o preco_promo se existir e o período for válido, senão o preço normal
    public static function precoFinal(array $produto): float {
        if (!empty($produto['preco_promo'])) {
            $inicio = $produto['promocao_inicio'] ?? null;
            $fim    = $produto['promocao_fim']    ?? null;
            $hoje   = date('Y-m-d');
            if ((!$inicio || $inicio <= $hoje) && (!$fim || $fim >= $hoje)) {
                return (float)$produto['preco_promo'];
            }
        }
        return (float)$produto['preco'];
    }

    // devolve true se o produto tiver promoção activa neste momento
    public static function hasPromo(array $produto): bool {
        return self::precoFinal($produto) < (float)$produto['preco'];
    }

    // decrementa o stock — usa GREATEST para não ir negativo
    // chamado em CheckoutController::processarPagamento() para cada item
    public static function decrementStock(int $id, int $qty): void {
        getDB()->prepare('UPDATE produtos SET stock = GREATEST(0, stock - ?) WHERE id = ?')
               ->execute([$qty, $id]);
    }

    // devolve os produtos relacionados (mesma categoria, sem o próprio)
    public static function relacionados(int $produtoId, int $categoriaId, int $limit = 4): array {
        $st = getDB()->prepare(
            'SELECT p.*, c.titulo AS cat_titulo
             FROM produtos p JOIN categorias c ON p.categoria_id = c.id
             WHERE p.ativo = 1 AND p.categoria_id = ? AND p.id != ?
             ORDER BY RAND() LIMIT ?'
        );
        $st->execute([$categoriaId, $produtoId, $limit]);
        return $st->fetchAll();
    }

    // variantes do produto agrupadas por tipo (ex: Cor → [Preto, Branco])
    public static function variantesAgrupadas(int $produtoId): array {
        $st = getDB()->prepare(
            'SELECT * FROM produto_variantes WHERE produto_id = ? ORDER BY nome, valor'
        );
        $st->execute([$produtoId]);
        $grupos = [];
        foreach ($st->fetchAll() as $v) {
            $grupos[$v['nome']][] = $v;
        }
        return $grupos;
    }
}
