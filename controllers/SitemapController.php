<?php
class SitemapController {

    public function index(): void {
        $db  = getDB();
        $base = 'https://hexcore.pt';

        // páginas estáticas
        $static = [
            ['loc' => '/',            'priority' => '1.0', 'freq' => 'daily'],
            ['loc' => '/loja',        'priority' => '0.9', 'freq' => 'daily'],
            ['loc' => '/blog',        'priority' => '0.8', 'freq' => 'weekly'],
            ['loc' => '/reparacoes',  'priority' => '0.7', 'freq' => 'monthly'],
            ['loc' => '/contactos',   'priority' => '0.6', 'freq' => 'monthly'],
            ['loc' => '/termos',      'priority' => '0.3', 'freq' => 'yearly'],
            ['loc' => '/privacidade', 'priority' => '0.3', 'freq' => 'yearly'],
        ];

        // categorias
        $cats = $db->query("SELECT slug, updated_at FROM categorias WHERE ativo=1")->fetchAll();

        // produtos ativos
        $prods = $db->query(
            "SELECT slug, updated_at FROM produtos WHERE ativo=1 ORDER BY updated_at DESC LIMIT 1000"
        )->fetchAll();

        // posts publicados
        $posts = $db->query(
            "SELECT slug, updated_at FROM blog_posts WHERE publicado=1 ORDER BY updated_at DESC LIMIT 500"
        )->fetchAll();

        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Robots-Tag: noindex'); // o sitemap em si não precisa de ser indexado
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($static as $p) {
            echo "  <url><loc>{$base}{$p['loc']}</loc><changefreq>{$p['freq']}</changefreq><priority>{$p['priority']}</priority></url>\n";
        }
        foreach ($cats as $c) {
            $loc = $base . '/loja/categoria/' . htmlspecialchars($c['slug']);
            $mod = substr($c['updated_at'] ?? date('Y-m-d'), 0, 10);
            echo "  <url><loc>$loc</loc><lastmod>$mod</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>\n";
        }
        foreach ($prods as $p) {
            $loc = $base . '/produto/' . htmlspecialchars($p['slug']);
            $mod = substr($p['updated_at'] ?? date('Y-m-d'), 0, 10);
            echo "  <url><loc>$loc</loc><lastmod>$mod</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>\n";
        }
        foreach ($posts as $p) {
            $loc = $base . '/blog/' . htmlspecialchars($p['slug']);
            $mod = substr($p['updated_at'] ?? date('Y-m-d'), 0, 10);
            echo "  <url><loc>$loc</loc><lastmod>$mod</lastmod><changefreq>monthly</changefreq><priority>0.6</priority></url>\n";
        }

        echo '</urlset>';
        exit;
    }
}
