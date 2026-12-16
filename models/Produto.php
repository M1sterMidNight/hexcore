<?php
// ============================================================
// models/Produto.php — modelo de produto
// centraliza as queries mais usadas: listagem, detalhe, stock
// e tudo o que está em tabelas próprias: imagens, variantes,
// keywords, conformidades e especificações
// para ler categoria ou imagem principal usar sempre a vista v_produtos
// ============================================================

class Produto
{

    // campos do formulário e das views, pela ordem de produto_imagens.ordem (0 = principal)
    const CAMPOS_IMAGEM = ['imagem_principal', 'imagem2', 'imagem3', 'imagem4', 'imagem5'];

    // disponibilidades que se escolhem à mão — NULL na BD significa "calculada pelo stock"
    const DISPONIBILIDADES = ['3_5_dias', 'por_encomenda', 'em_transito'];

    // encontra um produto activo pelo id — inclui nome da categoria
    public static function findById(int $id): ?array
    {
        $st = getDB()->prepare(
            'SELECT p.*, c.titulo AS cat_titulo
             FROM v_produtos p
             JOIN categorias c ON p.categoria_id = c.id
             WHERE p.id = ? AND p.ativo = 1 LIMIT 1'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    // calcula o preço final tendo em conta promoção activa
    // devolve o preco_promo se existir e o período for válido, senão o preço normal
    public static function precoFinal(array $produto): float
    {
        if (!empty($produto['preco_promo'])) {
            $inicio = $produto['promo_inicio'] ?? null;
            $fim    = $produto['promo_fim']    ?? null;
            $hoje   = date('Y-m-d');
            if ((!$inicio || $inicio <= $hoje) && (!$fim || $fim >= $hoje)) {
                return (float)$produto['preco_promo'];
            }
        }
        return (float)$produto['preco'];
    }

    // devolve true se o produto tiver promoção activa neste momento
    public static function hasPromo(array $produto): bool
    {
        return self::precoFinal($produto) < (float)$produto['preco'];
    }

    // decrementa o stock — usa GREATEST para não ir negativo
    // chamado em CheckoutController::processarPagamento() para cada item
    public static function decrementStock(int $id, int $qty): void
    {
        getDB()->prepare('UPDATE produtos SET stock = GREATEST(0, stock - ?) WHERE id = ?')
            ->execute([$qty, $id]);
    }

    // devolve os produtos relacionados (mesma categoria, sem o próprio)
    public static function relacionados(int $produtoId, int $categoriaId, int $limit = 4): array
    {
        $st = getDB()->prepare(
            'SELECT p.*, c.titulo AS cat_titulo
             FROM v_produtos p JOIN categorias c ON p.categoria_id = c.id
             WHERE p.ativo = 1 AND p.categoria_id = ? AND p.id != ?
             ORDER BY RAND() LIMIT ?'
        );
        $st->execute([$categoriaId, $produtoId, $limit]);
        return $st->fetchAll();
    }

    // ---------- imagens ----------

    // imagens de um produto: [ordem => caminho]
    public static function imagens(int $produtoId): array
    {
        $st = getDB()->prepare('SELECT ordem, caminho FROM produto_imagens WHERE produto_id = ? ORDER BY ordem');
        $st->execute([$produtoId]);
        return $st->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // imagens pela posição exacta no formulário (aqui um espaço vazio tem de continuar vazio)
    public static function camposImagem(int $produtoId): array
    {
        $imagens = self::imagens($produtoId);
        $campos  = [];
        foreach (self::CAMPOS_IMAGEM as $ordem => $campo) $campos[$campo] = $imagens[$ordem] ?? null;
        return $campos;
    }

    // $caminho null apaga a imagem dessa posição; o ficheiro antigo é removido do disco
    public static function guardarImagem(int $produtoId, int $ordem, ?string $caminho): void
    {
        $db     = getDB();
        $antiga = self::imagens($produtoId)[$ordem] ?? null;
        if ($caminho === null) {
            $db->prepare('DELETE FROM produto_imagens WHERE produto_id = ? AND ordem = ?')->execute([$produtoId, $ordem]);
        } else {
            $db->prepare(
                'INSERT INTO produto_imagens (produto_id, ordem, caminho) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE caminho = VALUES(caminho)'
            )->execute([$produtoId, $ordem, $caminho]);
        }
        if ($antiga && is_file(BASE_PATH . '/uploads/' . $antiga)) unlink(BASE_PATH . '/uploads/' . $antiga);
    }

    // junta imagem_principal, imagem2... a uma lista de produtos, com uma só query
    // os espaços vazios são ignorados: se faltar a principal, a seguinte ocupa o lugar dela
    public static function comImagens(array $produtos): array
    {
        if (!$produtos) return [];
        $ids = array_values(array_unique(array_column($produtos, 'id')));
        $st  = getDB()->prepare(
            'SELECT produto_id, caminho FROM produto_imagens
             WHERE produto_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
             ORDER BY produto_id, ordem'
        );
        $st->execute($ids);
        $porProduto = $st->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        foreach ($produtos as &$p) {
            foreach (self::CAMPOS_IMAGEM as $i => $campo) $p[$campo] = $porProduto[$p['id']][$i] ?? null;
        }
        unset($p);
        return $produtos;
    }

    // ---------- keywords, conformidades e especificações ----------

    // junta a um produto tudo o que a página e o formulário mostram como texto
    public static function completar(array $produto): array
    {
        $produto = self::comImagens([$produto])[0];
        $listas  = [
            'keywords'            => [', ',  'SELECT keyword FROM produto_keywords WHERE produto_id = ? ORDER BY keyword'],
            'conformidades'       => [', ',  'SELECT c.nome FROM produto_conformidades pc JOIN conformidades c ON c.id = pc.conformidade_id WHERE pc.produto_id = ? ORDER BY c.nome'],
            'especificacoes_mini' => [' · ', 'SELECT valor FROM produto_especificacoes WHERE produto_id = ? AND resumo = 1 ORDER BY ordem, id'],
        ];
        foreach ($listas as $campo => [$separador, $sql]) {
            $st = getDB()->prepare($sql);
            $st->execute([$produto['id']]);
            $produto[$campo] = implode($separador, $st->fetchAll(PDO::FETCH_COLUMN));
        }
        return $produto;
    }

    // substitui keywords, conformidades e resumo pelos valores do formulário
    public static function guardarListas(int $id, string $keywords, string $conformidades, string $resumo): void
    {
        $db      = getDB();
        $separar = fn(string $sep, string $texto, int $max) => array_unique(array_filter(
            array_map(fn($s) => mb_substr(trim($s), 0, $max), explode($sep, $texto)),
            fn($s) => $s !== ''
        ));

        // INSERT IGNORE: a BD não distingue maiúsculas, por isso "RGB" e "rgb" são a mesma keyword
        $db->prepare('DELETE FROM produto_keywords WHERE produto_id = ?')->execute([$id]);
        $ins = $db->prepare('INSERT IGNORE INTO produto_keywords (produto_id, keyword) VALUES (?, ?)');
        foreach ($separar(',', $keywords, 100) as $k) $ins->execute([$id, $k]);

        $db->prepare('DELETE FROM produto_conformidades WHERE produto_id = ?')->execute([$id]);
        $nova = $db->prepare('INSERT IGNORE INTO conformidades (nome) VALUES (?)');
        $liga = $db->prepare('INSERT IGNORE INTO produto_conformidades (produto_id, conformidade_id) SELECT ?, id FROM conformidades WHERE nome = ?');
        foreach ($separar(',', $conformidades, 100) as $c) {
            $nova->execute([$c]);
            $liga->execute([$id, $c]);
        }

        $db->prepare('DELETE FROM produto_especificacoes WHERE produto_id = ? AND resumo = 1')->execute([$id]);
        $ins = $db->prepare("INSERT INTO produto_especificacoes (produto_id, chave, valor, ordem, resumo) VALUES (?, 'Resumo', ?, ?, 1)");
        foreach (array_values($separar('·', str_replace('|', '·', $resumo), 255)) as $i => $r) $ins->execute([$id, $r, $i]);
    }

    // especificações detalhadas (as do resumo são mostradas à parte)
    public static function especificacoes(int $produtoId): array
    {
        $st = getDB()->prepare('SELECT * FROM produto_especificacoes WHERE produto_id = ? AND resumo = 0 ORDER BY grupo, ordem, id');
        $st->execute([$produtoId]);
        return $st->fetchAll();
    }

    public static function especificacoesAgrupadas(int $produtoId): array
    {
        $grupos = [];
        foreach (self::especificacoes($produtoId) as $e) $grupos[$e['grupo'] ?? 'Geral'][] = $e;
        return $grupos;
    }

    // ---------- variantes ----------

    // variantes à venda, com nome ("Cor") e valor ("Preto")
    public static function variantes(int $produtoId): array
    {
        $st = getDB()->prepare('SELECT * FROM v_produto_variantes WHERE produto_id = ? AND ativo = 1 ORDER BY nome, valor');
        $st->execute([$produtoId]);
        return $st->fetchAll();
    }

    // variantes agrupadas por tipo (ex: Cor → [Preto, Branco])
    public static function variantesAgrupadas(int $produtoId): array
    {
        $grupos = [];
        foreach (self::variantes($produtoId) as $v) $grupos[$v['nome']][] = $v;
        return $grupos;
    }

    // sincroniza as variantes com o formulário: $linhas = [[nome, valor, preco|null], ...]
    // não apaga e volta a criar: os ids estão nos carrinhos e nas encomendas
    // "Cor / Tamanho" com "Preto / M" cria uma variante com dois atributos
    public static function guardarVariantes(int $id, array $linhas): void
    {
        $db = getDB();

        // separa nome e valor em atributos, sempre pela mesma ordem para se poderem comparar
        $separar = function (string $nome, string $valor): array {
            $nomes   = array_map('trim', explode(' / ', $nome));
            $valores = array_map('trim', explode(' / ', $valor));
            $unicos  = array_unique(array_map('mb_strtolower', $nomes));
            $lista   = count($nomes) === count($valores) && count($unicos) === count($nomes)
                ? array_combine($nomes, $valores)
                : [$nome => $valor];
            ksort($lista, SORT_STRING);
            return $lista;
        };
        $chave = fn(array $lista) => mb_strtolower(json_encode($lista, JSON_UNESCAPED_UNICODE));

        $st = $db->prepare('SELECT id, nome, valor FROM v_produto_variantes WHERE produto_id = ?');
        $st->execute([$id]);
        $existentes = [];
        foreach ($st->fetchAll() as $v) $existentes[$chave($separar($v['nome'], $v['valor']))] = (int)$v['id'];

        $vistas = [];
        foreach ($linhas as [$nome, $valor, $preco]) {
            $lista = $separar($nome, $valor);
            $k     = $chave($lista);
            if (isset($vistas[$k])) continue;
            $vistas[$k] = true;

            if (isset($existentes[$k])) {
                $db->prepare('UPDATE produto_variantes SET preco = ?, ativo = 1 WHERE id = ?')->execute([$preco, $existentes[$k]]);
                continue;
            }
            $db->prepare('INSERT INTO produto_variantes (produto_id, preco) VALUES (?, ?)')->execute([$id, $preco]);
            $varId = (int)$db->lastInsertId();
            $ins   = $db->prepare('INSERT INTO produto_variante_atributos (variante_id, atributo, valor) VALUES (?, ?, ?)');
            foreach ($lista as $atributo => $v) $ins->execute([$varId, $atributo, $v]);
        }

        // as que saíram do formulário: se já foram vendidas ficam desativadas, senão são apagadas
        foreach (array_diff_key($existentes, $vistas) as $varId) {
            $vendida = $db->prepare('SELECT 1 FROM encomendas_itens WHERE variante_id = ? LIMIT 1');
            $vendida->execute([$varId]);
            if ($vendida->fetch()) {
                $db->prepare('UPDATE produto_variantes SET ativo = 0 WHERE id = ?')->execute([$varId]);
                $db->prepare('DELETE FROM carrinho WHERE variante_id = ?')->execute([$varId]);
            } else {
                $db->prepare('DELETE FROM produto_variantes WHERE id = ?')->execute([$varId]);
            }
        }
    }
    // -------- disponibilidade e stock ----------
    // calcula o estado do artigo e o máximo por encomenda, a partir do stock
    // em armazém e do restock aprovado (com e sem data de entrega)
    public const LIMITE_POR_ENCOMENDA = 5;

    public static function estadoStock(int $stock, int $minimo, int $comData, int $semData, ?string $disponibilidade): array
    {
        // artigos que só se mandam vir a pedido
        if ($disponibilidade === 'por_encomenda' && $stock <= 0) {
            return ['estado' => 'por_encomenda', 'max' => self::LIMITE_POR_ENCOMENDA];
        }

        $total = $stock + $comData + $semData;

        if ($total <= 0)                $estado = 'esgotado';
        elseif ($stock > $minimo)       $estado = 'disponivel';
        elseif ($stock > 0)             $estado = 'poucas_unidades';
        elseif ($stock + $comData > 0)  $estado = '3_5_dias';
        else                            $estado = 'em_transito';

        return ['estado' => $estado, 'max' => max(0, min(self::LIMITE_POR_ENCOMENDA, $total))];
    }
}
