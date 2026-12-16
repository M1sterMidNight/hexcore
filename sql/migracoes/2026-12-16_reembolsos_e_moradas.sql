-- HEXCORE — migração: permissões, reembolsos, moradas e dados de faturação
--
-- PARA QUEM: quem já importou a base de dados normalizada com a tabela `roles`
--            (commit 31b287c / hexcore_normalizado(1).sql) antes destas alterações.
-- NÃO é preciso numa instalação nova: sql/hexcore.sql já inclui tudo isto.
--
-- COMO: fazer uma cópia de segurança, selecionar a base de dados no phpMyAdmin e importar uma única vez.
-- Se alguém tiver mudado à mão as permissões dos roles na base de dados, essas mudanças perdem-se (secção 1).

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. permissões — a lista mudou; apagar limpa também role_permissoes e departamento_permissoes
-- ---------------------------------------------------------------------

DELETE FROM `permissoes`;

INSERT INTO `permissoes` (`codigo`, `descricao`, `grupo`, `depende_departamento`) VALUES
('painel.aceder',           'Entrar no painel de gestão',                         'Geral',         0),
('chat.usar',               'Usar o chat interno',                                'Geral',         0),
('chat.todos_canais',       'Ver os canais de chat de todos os departamentos',    'Geral',         0),
('mensagens.gerir',         'Ler e responder às mensagens de contacto',           'Geral',         0),
('produtos.gerir',          'Criar e editar produtos',                            'Loja',          1),
('produtos.publicar',       'Ativar, desativar e eliminar produtos',              'Loja',          1),
('categorias.gerir',        'Gerir categorias e subcategorias',                   'Loja',          1),
('marcas.gerir',            'Gerir marcas',                                       'Loja',          1),
('avaliacoes.moderar',      'Aprovar e eliminar avaliações',                      'Loja',          1),
('codigos_desconto.gerir',  'Gerir códigos de desconto',                          'Loja',          1),
('encomendas.gerir',        'Ver e alterar o estado das encomendas',              'Vendas',        1),
('faturas.ver',             'Reenviar faturas aos clientes',                      'Vendas',        1),
('reembolsos.gerir',        'Ver e registar pedidos de reembolso',                'Vendas',        1),
('reembolsos.aprovar',      'Aprovar, rejeitar e executar reembolsos',            'Vendas',        1),
('tickets.vendas',          'Responder a tickets de reclamação e devolução',      'Vendas',        1),
('stock.ver',               'Consultar stock e alertas',                          'Armazém',       1),
('stock.gerir',             'Ajustar stock e dar entrada de restock',             'Armazém',       1),
('restock.pedir',           'Criar e cancelar pedidos de restock',                'Armazém',       1),
('restock.aprovar',         'Aprovar ou rejeitar pedidos de restock',             'Armazém',       1),
('fornecedores.gerir',      'Gerir fornecedores (ainda sem página no painel)',    'Armazém',       1),
('reparacoes.gerir',        'Diagnosticar e atualizar reparações',                'Técnico',       1),
('reparacoes.catalogo',     'Gerir o catálogo de tipos, marcas e modelos',        'Técnico',       1),
('reparacoes.atribuir',     'Atribuir reparações (ainda sem página no painel)',   'Técnico',       1),
('tickets.suporte',         'Responder a tickets de suporte técnico',             'Técnico',       1),
('blog.gerir',              'Escrever e publicar posts no blog',                  'Marketing',     1),
('social.gerir',            'Agendar posts nas redes sociais',                    'Marketing',     1),
('slides.gerir',            'Gerir os slides da homepage',                        'Marketing',     1),
('newsletter.gerir',        'Gerir e enviar a newsletter',                        'Marketing',     1),
('utilizadores.gerir',      'Ver e editar utilizadores de nível inferior',        'Administração', 0),
('utilizadores.eliminar',   'Eliminar utilizadores',                              'Administração', 0),
('roles.gerir',             'Criar, editar e eliminar roles',                     'Administração', 0),
('relatorios.ver',          'Ver relatórios e o dashboard completo',              'Administração', 0),
('configuracoes.gerir',     'Alterar as configurações do site',                   'Administração', 0),
('sistema.manutencao',      'Forçar a limpeza de registos abandonados',           'Administração', 0),
('audit_log.ver',           'Consultar o registo de auditoria',                   'Administração', 0);

-- admin: todas as permissões; cliente: nenhuma
INSERT INTO `role_permissoes` (`role_id`, `permissao_id`)
SELECT 5, `id` FROM `permissoes`;

-- os restantes roles seguem as regras que estavam fixas no código PHP
-- gerente geral: tudo menos gerir roles, eliminar utilizadores e forçar limpezas
INSERT INTO `role_permissoes` (`role_id`, `permissao_id`)
SELECT 4, `id` FROM `permissoes`
WHERE `codigo` NOT IN ('roles.gerir', 'utilizadores.eliminar', 'sistema.manutencao');

-- gerente: operação do dia a dia + aprovações no seu departamento + mensagens e utilizadores
-- categorias, marcas e códigos de desconto são só do gerente geral para cima
INSERT INTO `role_permissoes` (`role_id`, `permissao_id`)
SELECT 3, `id` FROM `permissoes`
WHERE (`grupo` IN ('Loja', 'Vendas', 'Armazém', 'Técnico', 'Marketing')
       AND `codigo` NOT IN ('categorias.gerir', 'marcas.gerir', 'codigos_desconto.gerir'))
   OR `codigo` IN ('painel.aceder', 'chat.usar', 'mensagens.gerir', 'utilizadores.gerir');

-- trabalhador: operação do dia a dia, sem aprovações nem atribuições
INSERT INTO `role_permissoes` (`role_id`, `permissao_id`)
SELECT 2, `id` FROM `permissoes`
WHERE `codigo` IN ('painel.aceder', 'chat.usar', 'produtos.gerir', 'encomendas.gerir', 'reembolsos.gerir',
                   'tickets.vendas', 'tickets.suporte', 'stock.ver', 'stock.gerir', 'restock.pedir',
                   'reparacoes.gerir', 'reparacoes.catalogo', 'blog.gerir', 'social.gerir',
                   'slides.gerir', 'newsletter.gerir', 'avaliacoes.moderar');

INSERT INTO `departamento_permissoes` (`departamento_id`, `permissao_id`)
SELECT 1, `id` FROM `permissoes`   -- Marketing/PR
WHERE `codigo` IN ('blog.gerir', 'social.gerir', 'slides.gerir', 'newsletter.gerir', 'avaliacoes.moderar',
                   'produtos.gerir', 'produtos.publicar')
UNION ALL
SELECT 2, `id` FROM `permissoes`   -- Vendas/Atendimento
WHERE `codigo` IN ('encomendas.gerir', 'faturas.ver', 'reembolsos.gerir', 'reembolsos.aprovar',
                   'codigos_desconto.gerir', 'tickets.vendas', 'reparacoes.gerir',
                   'produtos.gerir', 'produtos.publicar')
UNION ALL
SELECT 3, `id` FROM `permissoes`   -- Armazém/Stock
WHERE `codigo` IN ('stock.ver', 'stock.gerir', 'restock.pedir', 'restock.aprovar', 'fornecedores.gerir',
                   'produtos.gerir', 'produtos.publicar', 'categorias.gerir', 'marcas.gerir')
UNION ALL
SELECT 4, `id` FROM `permissoes`   -- Técnico Reparação
WHERE `codigo` IN ('reparacoes.gerir', 'reparacoes.catalogo', 'reparacoes.atribuir', 'tickets.suporte',
                   'produtos.gerir', 'produtos.publicar');

-- ---------------------------------------------------------------------
-- 2. moradas guardadas e dados de faturação da encomenda
-- ---------------------------------------------------------------------
-- moradas guardadas pelo cliente para reutilizar no checkout (o perfil guarda só a principal)
CREATE TABLE `moradas` (
  `id`            int(11)      NOT NULL AUTO_INCREMENT,
  `user_id`       int(11)      NOT NULL,
  `morada`        varchar(255) NOT NULL,
  `codigo_postal` varchar(10)  DEFAULT NULL,
  `cidade`        varchar(100) NOT NULL,
  `pais`          varchar(100) NOT NULL DEFAULT 'Portugal',
  `created_at`    timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_morada_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `encomendas`
  ADD COLUMN `codigo_postal`  varchar(10) DEFAULT NULL AFTER `cidade`,
  ADD COLUMN `nif`            varchar(20) DEFAULT NULL AFTER `contacto`,
  ADD COLUMN `faturacao_json` text        DEFAULT NULL AFTER `nif`;

-- [26] variantes com os atributos numa só linha, ex: nome = 'Cor / Tamanho', valor = 'Preto / M'
CREATE OR REPLACE VIEW `v_produto_variantes` AS
SELECT
  v.id, v.produto_id, v.sku, v.preco, v.ativo,
  GROUP_CONCAT(a.atributo ORDER BY a.atributo SEPARATOR ' / ') AS nome,
  GROUP_CONCAT(a.valor    ORDER BY a.atributo SEPARATOR ' / ') AS valor
FROM produto_variantes v
JOIN produto_variante_atributos a ON a.variante_id = v.id
GROUP BY v.id, v.produto_id, v.sku, v.preco, v.ativo;

-- ---------------------------------------------------------------------
-- 3. reembolsos
-- ---------------------------------------------------------------------
-- reembolsos — pedido pelo cliente ou registado no painel, aprovado por quem tem reembolsos.aprovar
-- pendente → processando → concluido; processando → falhou quando o PayPal recusa (pode repetir-se)
-- pendente → rejeitado (equipa) ou cancelado (cliente)
-- paypal_request_id — chave de idempotência: repetir o pedido nunca devolve o dinheiro duas vezes
-- RESTRICT: um reembolso é um registo financeiro, não desaparece com a encomenda
CREATE TABLE `reembolsos` (
  `id`                int(11)       NOT NULL AUTO_INCREMENT,
  `encomenda_id`      int(11)       NOT NULL,
  `pagamento_id`      int(11)       NOT NULL,
  `origem`            enum('cliente','painel') NOT NULL,
  `pedido_por`        int(11)       DEFAULT NULL,
  `motivo`            enum('arrependimento','defeito','produto_errado','nao_recebido','cancelamento','outro') NOT NULL,
  `descricao`         text          DEFAULT NULL,
  `valor_pedido`      decimal(10,2) NOT NULL,
  `valor_aprovado`    decimal(10,2) DEFAULT NULL,
  `repor_stock`       tinyint(1)    NOT NULL DEFAULT 0,
  `status`            enum('pendente','processando','concluido','falhou','rejeitado','cancelado') NOT NULL DEFAULT 'pendente',
  `decidido_por`      int(11)       DEFAULT NULL,
  `decidido_em`       datetime      DEFAULT NULL,
  `notas_decisao`     text          DEFAULT NULL,
  `paypal_request_id` varchar(64)   DEFAULT NULL,
  `paypal_refund_id`  varchar(64)   DEFAULT NULL,
  `erro`              varchar(500)  DEFAULT NULL,
  `created_at`        timestamp     NOT NULL DEFAULT current_timestamp(),
  `concluido_em`      datetime      DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `paypal_refund_id` (`paypal_refund_id`),
  KEY `encomenda_id` (`encomenda_id`),
  KEY `pagamento_id` (`pagamento_id`),
  KEY `status` (`status`),
  KEY `pedido_por` (`pedido_por`),
  KEY `decidido_por` (`decidido_por`),
  CONSTRAINT `fk_reemb_enc`      FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas`   (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_reemb_pag`      FOREIGN KEY (`pagamento_id`) REFERENCES `pagamentos`   (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_reemb_pedido`   FOREIGN KEY (`pedido_por`)   REFERENCES `utilizadores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reemb_decidido` FOREIGN KEY (`decidido_por`) REFERENCES `utilizadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- itens incluídos em cada reembolso — sem linhas = reembolso só de valor (ex: portes, compensação)
CREATE TABLE `reembolsos_itens` (
  `reembolso_id`      int(11) NOT NULL,
  `encomenda_item_id` int(11) NOT NULL,
  `quantidade`        int(11) NOT NULL,
  PRIMARY KEY (`reembolso_id`, `encomenda_item_id`),
  KEY `encomenda_item_id` (`encomenda_item_id`),
  CONSTRAINT `fk_reemb_item_reemb` FOREIGN KEY (`reembolso_id`)      REFERENCES `reembolsos`       (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reemb_item_item`  FOREIGN KEY (`encomenda_item_id`) REFERENCES `encomendas_itens` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
