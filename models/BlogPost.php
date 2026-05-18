<?php
// ============================================================
// models/BlogPost.php — modelo de post do blog
// queries para listagem, detalhe e posts relacionados
// ============================================================

class BlogPost {

    // encontra um post publicado pelo slug — usado em BlogController::post()
    public static function findBySlug(string $slug): ?array {
        $st = getDB()->prepare(
            'SELECT bp.*, u.nome AS autor_nome, bc.nome AS cat_nome
             FROM blog_posts bp
             LEFT JOIN utilizadores u ON bp.autor_id = u.id
             LEFT JOIN blog_categorias bc ON bp.cat_id = bc.id
             WHERE bp.slug = ? AND bp.status = "publicado" LIMIT 1'
        );
        $st->execute([$slug]);
        return $st->fetch() ?: null;
    }

    // posts relacionados — mesma categoria, sem o post actual, máximo $limit
    public static function relacionados(int $postId, ?int $catId, int $limit = 5): array {
        if (!$catId) return [];
        $st = getDB()->prepare(
            'SELECT id, titulo, slug, imagem_destaque, published_at
             FROM blog_posts
             WHERE status="publicado" AND cat_id=? AND id!=?
             ORDER BY published_at DESC LIMIT ?'
        );
        $st->execute([$catId, $postId, $limit]);
        return $st->fetchAll();
    }

    // posts mais recentes para o widget da sidebar
    public static function recentes(int $limit = 5): array {
        $st = getDB()->prepare(
            'SELECT id, titulo, slug, imagem_destaque AS imagem, published_at
             FROM blog_posts WHERE status="publicado"
             ORDER BY published_at DESC LIMIT ?'
        );
        $st->execute([$limit]);
        return $st->fetchAll();
    }

    // gera um slug único — se já existir um igual, acrescenta -2, -3, etc.
    public static function slugUnico(string $titulo, ?int $excludeId = null): string {
        $base = strtolower(preg_replace('/[^a-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $titulo)));
        $slug = $base;
        $i    = 1;
        $db   = getDB();
        do {
            $st = $db->prepare('SELECT id FROM blog_posts WHERE slug=? AND id!=? LIMIT 1');
            $st->execute([$slug, $excludeId ?? 0]);
            if ($st->fetch()) {
                $i++;
                $slug = "$base-$i";
            } else {
                break;
            }
        } while (true);
        return $slug;
    }
}
