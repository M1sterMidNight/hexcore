<?php
// ============================================================
// models/RedeSocial.php — perfis nas redes sociais e canais do Buffer
// tabela redes_sociais: uma linha por plataforma ('x' é o antigo Twitter)
// ============================================================

class RedeSocial {

    // nome, ícone e cor de cada plataforma, pela ordem em que aparecem no site
    const PLATAFORMAS = [
        'instagram' => ['Instagram', 'bi-instagram', '#E1306C'],
        'tiktok'    => ['TikTok',    'bi-tiktok',    'var(--text)'],
        'facebook'  => ['Facebook',  'bi-facebook',  '#1877F2'],
        'x'         => ['X/Twitter', 'bi-twitter-x', 'var(--text)'],
        'youtube'   => ['YouTube',   'bi-youtube',   '#FF0000'],
    ];

    // plataformas em que o painel consegue agendar posts através do Buffer
    const COM_BUFFER = ['instagram', 'facebook', 'tiktok', 'x'];

    // plataforma => linha da tabela
    public static function todas(): array {
        return array_column(getDB()->query('SELECT * FROM redes_sociais')->fetchAll(), null, 'plataforma');
    }

    // plataforma => url das que estão ativas e têm endereço — usado no rodapé
    public static function visiveis(): array {
        try {
            $redes = self::todas();
        } catch (Throwable) {
            return []; // o rodapé não pode deitar a página abaixo
        }
        $urls = [];
        foreach (array_keys(self::PLATAFORMAS) as $p) {
            if (!empty($redes[$p]['ativo']) && $redes[$p]['url'] !== '') $urls[$p] = $redes[$p]['url'];
        }
        return $urls;
    }

    // ID do canal no Buffer, já desencriptado — vazio se não estiver configurado
    public static function canalBuffer(string $plataforma): string {
        $st = getDB()->prepare('SELECT buffer_channel_id FROM redes_sociais WHERE plataforma = ?');
        $st->execute([$plataforma]);
        return decryptVal((string)$st->fetchColumn());
    }

    // $url null = campo desligado no formulário: mantém o endereço que já estava guardado
    public static function guardar(string $plataforma, bool $ativo, ?string $url, string $canalBuffer): void {
        getDB()->prepare(
            'UPDATE redes_sociais SET ativo = ?, url = COALESCE(?, url), buffer_channel_id = ? WHERE plataforma = ?'
        )->execute([(int)$ativo, $url, $canalBuffer !== '' ? encryptVal($canalBuffer) : null, $plataforma]);
    }
}
