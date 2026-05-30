-- migrate_configuracoes.sql
-- Atualiza a tabela configuracoes para a estrutura atual do painel
-- Usa INSERT IGNORE para não sobrescrever valores que o admin já tenha guardado

INSERT IGNORE INTO `configuracoes` (`chave`, `valor`) VALUES
-- informações gerais da loja
('site_nome',        'HEXCORE'),
('site_descricao',   'Gaming, hardware e reparações de confiança'),
('email_contacto',   'contacto@hexcore.pt'),
('telefone',         '+351 234 000 042'),
('morada',           'Rua da Tecnologia, 42, 3810-000 Aveiro'),
-- dados fiscais (aparecem nas faturas)
('empresa_nome',     'HEXCORE, Lda.'),
('empresa_nif',      '999 999 990'),
('empresa_capital',  '50.000,00 €'),
('empresa_cae',      '47410'),
('empresa_matricula','0000/0000'),
('empresa_iban',     'PT50 0000 0000 0000 0000 0000 0'),
('empresa_website',  'hexcore.pt'),
-- envios
('envio_custo',         '3.99'),
('envio_gratis_acima',  '150.00'),
-- redes sociais
('social_instagram',       ''),
('social_instagram_ativo', '0'),
('social_tiktok',          ''),
('social_tiktok_ativo',    '0'),
('social_facebook',        ''),
('social_facebook_ativo',  '0'),
('social_twitter',         ''),
('social_twitter_ativo',   '0'),
('social_youtube',         ''),
('social_youtube_ativo',   '0'),
-- buffer
('buffer_api_key',            ''),
('buffer_channel_instagram',  ''),
('buffer_channel_facebook',   ''),
('buffer_channel_tiktok',     ''),
('buffer_channel_x',          ''),
-- sistema
('modo_manutencao',  '0'),
('registos_abertos', '1');
