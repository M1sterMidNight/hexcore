-- HEXCORE Database — versão normalizada
-- Gaming/Tech Store + Blog + Reparações
-- Projeto Escolar CNW
--
-- Esta versão aplica as normalizações identificadas na análise do esquema original.
-- Cada alteração está marcada com [N], o número do ponto correspondente nessa análise.
-- Este ficheiro cria o esquema de raiz: NÃO migra dados de uma base de dados já existente.
--
-- [R] Roles: o ENUM utilizadores.role passou para as tabelas roles, permissoes, role_permissoes
--     e departamento_permissoes, para os roles poderem ser criados, editados e eliminados no painel.
--     O role define o nível e o departamento define a área; a vista v_utilizador_permissoes
--     junta as duas regras e devolve as permissões efetivas de cada utilizador.
--
-- Pontos NÃO aplicados (e porquê):
--   [6]  JSON em faturas      — snapshot fiscal intencional; a fatura não pode mudar depois de emitida
--   [9]  cidade/código postal — exigiria a base de dados de códigos postais dos CTT e não serve moradas estrangeiras
--   [12/13] totais em encomendas e faturas — mantidos como snapshot do valor efetivamente cobrado
--   [16] stock_alertas.stock_minimo — registo histórico do valor no momento do alerta
--   [18] status em encomendas e pagamentos — questão de modelação do workflow, não de normalização
--   [19] newsletter.email     — a newsletter aceita visitantes sem conta
--   [20] video / video_url    — provavelmente são conceitos distintos (ficheiro vs. link externo)
--   [30] ENUMs de estado      — mantidos; só se corrigiu a inconsistência twitter/x (ver redes_sociais)
--
-- para importar: criar a base de dados hexcore no phpMyAdmin e importar este ficheiro
-- testado em MariaDB 10.11

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `hexcore` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hexcore`;

-- =====================================================================
-- UTILIZADORES E DEPARTAMENTOS
-- =====================================================================

-- departamentos — IDs fixos que correspondem às constantes DEPT_* em config/config.php
-- DEPT_MARKETING=1, DEPT_VENDAS=2, DEPT_ARMAZEM=3, DEPT_TECNICO=4
CREATE TABLE `departamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `departamentos` (`nome`) VALUES
('Marketing/PR'),
('Vendas/Atendimento'),
('Armazém/Stock'),
('Técnico Reparação');

-- [R] roles — deixam de estar fixos num ENUM e passam a ser geridos no painel
-- o PHP só conhece o slug 'cliente' (registo na loja) e o nível 100 (administrador); tudo o resto são permissões
-- nivel            — hierarquia: um utilizador só pode gerir utilizadores/roles de nível inferior ao seu
-- protegido        — 1 = role de sistema; o painel não deixa eliminá-lo nem mudar o slug
--                    (o registo de clientes precisa de 'cliente' e a instalação precisa de 'admin')
-- usa_departamento — 1 = o utilizador pertence a um departamento e só tem as permissões
--                    que existem no role E no departamento (ver v_utilizador_permissoes)
-- cor              — classe CSS do badge do role no painel
CREATE TABLE `roles` (
  `id`               int(11)      NOT NULL AUTO_INCREMENT,
  `nome`             varchar(50)  NOT NULL,
  `slug`             varchar(50)  NOT NULL,
  `descricao`        varchar(255) DEFAULT NULL,
  `nivel`            int(11)      NOT NULL DEFAULT 0,
  `protegido`        tinyint(1)   NOT NULL DEFAULT 0,
  `usa_departamento` tinyint(1)   NOT NULL DEFAULT 0,
  `cor`              varchar(30)  NOT NULL DEFAULT 'hx-badge-muted',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `nome`, `slug`, `descricao`, `nivel`, `protegido`, `usa_departamento`, `cor`) VALUES
(1, 'Cliente',       'cliente',       'Conta de cliente da loja, sem acesso ao painel', 0,   1, 0, 'hx-badge-muted'),
(2, 'Trabalhador',   'trabalhador',   'Funcionário de um departamento',                 40,  0, 1, 'hx-badge-info'),
(3, 'Gerente',       'gerente',       'Responsável de departamento',                    60,  0, 1, 'hx-badge-accent'),
(4, 'Gerente Geral', 'gerente_geral', 'Gestão de todos os departamentos',               80,  0, 0, 'hx-badge-warning'),
(5, 'Administrador', 'admin',         'Acesso total ao sistema',                        100, 1, 0, 'hx-badge-danger');

-- [R] permissões — ações concretas que o código PHP verifica (ex: temPermissao('restock.aprovar'))
-- a lista é fixa porque cada permissão corresponde a código que a verifica;
-- o que se gere no painel é que permissões cada role e cada departamento têm
-- depende_departamento — 0 = vale para qualquer utilizador cujo role a tenha, seja qual for
--                        o departamento (ex: chat, gestão de utilizadores pelo gerente)
CREATE TABLE `permissoes` (
  `id`                   int(11)      NOT NULL AUTO_INCREMENT,
  `codigo`               varchar(100) NOT NULL,
  `descricao`            varchar(255) NOT NULL,
  `grupo`                varchar(50)  NOT NULL,
  `depende_departamento` tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- [R] permissões de cada role (N:M) — editável no painel
CREATE TABLE `role_permissoes` (
  `role_id`      int(11) NOT NULL,
  `permissao_id` int(11) NOT NULL,
  PRIMARY KEY (`role_id`, `permissao_id`),
  KEY `permissao_id` (`permissao_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`)      REFERENCES `roles`      (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permissao_id`) REFERENCES `permissoes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- [R] permissões de cada departamento (N:M) — define a ÁREA de trabalho; o role define o NÍVEL
-- um trabalhador/gerente só tem uma permissão se ela existir no role E no departamento
-- editável em /painel/roles/departamentos
CREATE TABLE `departamento_permissoes` (
  `departamento_id` int(11) NOT NULL,
  `permissao_id`    int(11) NOT NULL,
  PRIMARY KEY (`departamento_id`, `permissao_id`),
  KEY `permissao_id` (`permissao_id`),
  CONSTRAINT `fk_dp_dept` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_dp_perm` FOREIGN KEY (`permissao_id`)    REFERENCES `permissoes`    (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- utilizadores — tabela central; o role determina o que cada um pode fazer
-- rate limiting: login_tentativas + bloqueado_ate protegem contra brute force
-- [28] token_verificacao, token_recuperacao e token_expira passaram para utilizador_tokens
-- [R]  role (ENUM) passou a role_id; RESTRICT impede eliminar um role que ainda tem utilizadores
CREATE TABLE `utilizadores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL DEFAULT 1,
  `departamento_id` int(11) DEFAULT NULL,
  `morada` varchar(255) DEFAULT NULL,
  `cidade` varchar(100) DEFAULT NULL,
  `pais` varchar(100) DEFAULT 'Portugal',
  `contacto` varchar(20) DEFAULT NULL,
  `nif` varchar(20) DEFAULT NULL,
  `codigo_postal` varchar(10) DEFAULT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `nome_publico` varchar(50) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `email_verificado` tinyint(1) NOT NULL DEFAULT 0,
  `session_version` int(11) NOT NULL DEFAULT 1,
  `login_tentativas` tinyint(3) NOT NULL DEFAULT 0,
  `bloqueado_ate` datetime DEFAULT NULL,
  `ultimo_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`),
  KEY `departamento_id` (`departamento_id`),
  CONSTRAINT `fk_util_role` FOREIGN KEY (`role_id`)         REFERENCES `roles`         (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_util_dept` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ATENÇÃO: password é 'admin123' — trocar imediatamente após importar em produção
INSERT INTO `utilizadores` (`nome`, `email`, `password_hash`, `role_id`, `ativo`, `email_verificado`) VALUES
('Admin HEXCORE', 'admin@hexcore.pt', '$2y$10$EKRQJmE0jOF8x8WLMux.1.eYJBFgC2yw/I2RB1KfriZeiW1mVWuga', 5, 1, 1);

-- [28] tokens de verificação de email e de recuperação de password
-- cada token tem o seu tipo e a sua própria data de expiração (antes partilhavam token_expira)
CREATE TABLE `utilizador_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `tipo` enum('verificacao','recuperacao') NOT NULL,
  `token` varchar(255) NOT NULL,
  `expira` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `user_tipo` (`user_id`, `tipo`),
  CONSTRAINT `fk_token_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- =====================================================================
-- CATÁLOGO
-- =====================================================================

-- categorias de produtos — usadas na loja e no filtro do painel/produtos
CREATE TABLE `categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `descricao` text DEFAULT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`titulo`, `slug`, `descricao`) VALUES
('Periféricos',  'perifericos', 'Teclados, ratos, headsets, comandos'),
('Hardware',     'hardware',    'GPUs, CPUs, RAM, SSDs, placas-mãe'),
('Acessórios',   'acessorios',  'Cabos, hubs, suportes, adaptadores'),
('Iluminação',   'iluminacao',  'LED strips, RGB, smart lights'),
('Networking',   'networking',  'Routers, switches, adaptadores WiFi'),
('Mobile',       'mobile',      'Capas, carregadores, acessórios de telemóvel');

-- subcategorias — segundo nível de navegação dentro de cada categoria
-- [8] passa a ser o único caminho entre produto e categoria
CREATE TABLE `subcategorias` (
  `id`           int(11)      NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11)      NOT NULL,
  `titulo`       varchar(100) NOT NULL,
  `slug`         varchar(100) NOT NULL,
  `descricao`    text         DEFAULT NULL,
  `ordem`        int(11)      NOT NULL DEFAULT 0,
  -- máximo de unidades de cada produto desta subcategoria numa encomenda; NULL = sem limite
  -- o limite do próprio produto (produtos.limite_por_encomenda), se existir, passa à frente deste
  `limite_por_encomenda` int(11) DEFAULT NULL,
  `ativo`        tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `fk_subcat_cat` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- marcas de produtos — geridas no painel em /painel/marcas
-- [22] também usadas pelas reparações (reparacoes.marca_id)
CREATE TABLE `marcas` (
  `id`           int(11)      NOT NULL AUTO_INCREMENT,
  `nome`         varchar(100) NOT NULL,
  `logo`         varchar(255) DEFAULT NULL,
  `website`      varchar(255) DEFAULT NULL,
  `ativo`        tinyint(1)   NOT NULL DEFAULT 1,
  `ordem`        int(11)      NOT NULL DEFAULT 0,
  `mostrar_nome` tinyint(1)   NOT NULL DEFAULT 1,
  `clicavel`     tinyint(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- produtos — núcleo da loja
-- preco_promo só activo quando hoje está entre promo_inicio e promo_fim
-- stock_minimo dispara os alertas no dashboard e painel/stock
-- stock_reservado — unidades já pagas que o armazém não tinha; o restock que chega serve-as primeiro
-- destaque=1 aparece na secção de destaques da homepage
-- limite_por_encomenda — máximo de unidades deste artigo numa encomenda; NULL = sem limite
-- [8]  categoria_id removido: a categoria obtém-se através da subcategoria
--      (subcategoria_id passa a NOT NULL; cada categoria precisa de pelo menos uma subcategoria)
-- [1]  imagem_principal e imagem2..imagem5 passaram para produto_imagens
-- [2]  keywords passou para produto_keywords
-- [3]  especificacoes_mini passou para produto_especificacoes (coluna resumo)
--      conformidades passou para produto_conformidades
-- [11] disponibilidade só guarda os estados que NÃO dependem do stock;
--      NULL significa "calculada a partir do stock" (em stock / esgotado), ver v_produtos
CREATE TABLE `produtos` (
  `id`                  int(11)       NOT NULL AUTO_INCREMENT,
  `subcategoria_id`     int(11)       NOT NULL,
  `marca_id`            int(11)       DEFAULT NULL,
  `titulo`              varchar(255)  NOT NULL,
  `slug`                varchar(255)  NOT NULL DEFAULT '',
  `descricao`           text          DEFAULT NULL,
  `preco`               decimal(10,2) NOT NULL,
  `preco_promo`         decimal(10,2) DEFAULT NULL,
  `promo_inicio`        date          DEFAULT NULL,
  `promo_fim`           date          DEFAULT NULL,
  `stock`               int(11)       NOT NULL DEFAULT 0,
  `stock_reservado`     int(11)       NOT NULL DEFAULT 0,
  `stock_minimo`        int(11)       NOT NULL DEFAULT 5,
  `limite_por_encomenda` int(11)      DEFAULT NULL,
  `disponibilidade`     enum('3_5_dias','por_encomenda','em_transito') DEFAULT NULL,
  `sku`                 varchar(100)  DEFAULT NULL,
  `energia_classe`      enum('A','B','C','D','E','F','G') DEFAULT NULL,
  `energia_kwh`         decimal(5,1)  DEFAULT NULL,
  `destaque`            tinyint(1)    NOT NULL DEFAULT 0,
  `ativo`               tinyint(1)    NOT NULL DEFAULT 1,
  `created_at`          timestamp     NOT NULL DEFAULT current_timestamp(),
  `updated_at`          timestamp     NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `subcategoria_id` (`subcategoria_id`),
  KEY `marca_id` (`marca_id`),
  KEY `ativo` (`ativo`),
  KEY `destaque` (`destaque`),
  CONSTRAINT `fk_prod_subcat` FOREIGN KEY (`subcategoria_id`) REFERENCES `subcategorias` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_prod_marca`  FOREIGN KEY (`marca_id`)        REFERENCES `marcas`        (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [1] imagens do produto — número ilimitado; a principal é a de menor ordem
CREATE TABLE `produto_imagens` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `produto_id` int(11)      NOT NULL,
  `caminho`    varchar(255) NOT NULL,
  `ordem`      int(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `produto_ordem` (`produto_id`, `ordem`),
  CONSTRAINT `fk_img_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [2] palavras-chave para pesquisa — uma por linha, indexáveis
CREATE TABLE `produto_keywords` (
  `produto_id` int(11)      NOT NULL,
  `keyword`    varchar(100) NOT NULL,
  PRIMARY KEY (`produto_id`, `keyword`),
  KEY `keyword` (`keyword`),
  CONSTRAINT `fk_kw_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [3] conformidades (CE, RoHS, WEEE, ...) — lista própria, ligada aos produtos em N:M
CREATE TABLE `conformidades` (
  `id`   int(11)      NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `produto_conformidades` (
  `produto_id`      int(11) NOT NULL,
  `conformidade_id` int(11) NOT NULL,
  PRIMARY KEY (`produto_id`, `conformidade_id`),
  KEY `conformidade_id` (`conformidade_id`),
  CONSTRAINT `fk_pconf_prod` FOREIGN KEY (`produto_id`)      REFERENCES `produtos`      (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pconf_conf` FOREIGN KEY (`conformidade_id`) REFERENCES `conformidades` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- especificações detalhadas — tab "Especificações" na página do produto
-- [3] resumo=1 substitui o antigo campo produtos.especificacoes_mini
CREATE TABLE `produto_especificacoes` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `produto_id` int(11)      NOT NULL,
  `grupo`      varchar(100) DEFAULT NULL,
  `chave`      varchar(100) NOT NULL,
  `valor`      varchar(255) NOT NULL,
  `ordem`      int(11)      NOT NULL DEFAULT 0,
  `resumo`     tinyint(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `fk_specs_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [26] variantes de produto — cada linha é uma combinação vendável (ex: Preto + M)
-- os atributos da combinação ficam em produto_variante_atributos
-- UNIQUE (id, produto_id) existe para as chaves estrangeiras compostas de carrinho e encomendas_itens
CREATE TABLE `produto_variantes` (
  `id`         int(11)       NOT NULL AUTO_INCREMENT,
  `produto_id` int(11)       NOT NULL,
  `sku`        varchar(100)  DEFAULT NULL,
  `preco`      decimal(10,2) DEFAULT NULL,
  `ativo`      tinyint(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_produto` (`id`, `produto_id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `fk_var_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [26] atributos de cada variante — ex: (variante 7, 'Cor', 'Preto'), (variante 7, 'Tamanho', 'M')
CREATE TABLE `produto_variante_atributos` (
  `variante_id` int(11)      NOT NULL,
  `atributo`    varchar(50)  NOT NULL,
  `valor`       varchar(100) NOT NULL,
  PRIMARY KEY (`variante_id`, `atributo`),
  CONSTRAINT `fk_varatr_var` FOREIGN KEY (`variante_id`) REFERENCES `produto_variantes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- wishlist — relação simples user_id + produto_id; UNIQUE impede duplicados
CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_wish` (`user_id`, `produto_id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `fk_wish_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wish_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- carrinho — user_id preenchido quando autenticado, session_id quando guest
-- ao fazer login o carrinho de sessão é migrado para o user_id no AuthController
-- [29] UNIQUE impede o mesmo produto/variante em várias linhas do mesmo carrinho
--      nota: em MySQL/MariaDB o UNIQUE ignora linhas com NULL, por isso produtos SEM variante
--      continuam a precisar da verificação no código (somar à quantidade em vez de inserir)
-- [23] variante_id passa a ter chave estrangeira; é composta com produto_id para garantir
--      que a variante pertence mesmo a esse produto
CREATE TABLE `carrinho` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(255) DEFAULT NULL,
  `produto_id` int(11) NOT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `qt` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_cart_user`   (`user_id`, `produto_id`, `variante_id`),
  UNIQUE KEY `unique_cart_sessao` (`session_id`, `produto_id`, `variante_id`),
  KEY `produto_id` (`produto_id`),
  KEY `variante_produto` (`variante_id`, `produto_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_var`  FOREIGN KEY (`variante_id`, `produto_id`) REFERENCES `produto_variantes` (`id`, `produto_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- ENCOMENDAS, PAGAMENTOS E FATURAS
-- =====================================================================

-- códigos de desconto — tipo percentagem ou valor fixo; usos_max NULL = ilimitado
-- [15] usos_atuais removido: é contado a partir das encomendas (ver v_codigos_desconto)
CREATE TABLE `codigos_desconto` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `tipo` enum('percentagem','valor') NOT NULL,
  `desconto` decimal(10,2) NOT NULL,
  `usos_max` int(11) DEFAULT NULL,
  `usos_max_por_conta` int(11) DEFAULT NULL,
  `validade` date DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- encomendas
-- morada_entrega guardada aqui para não mudar se o utilizador alterar o perfil depois
-- subtotal/desconto/portes/total mantidos como snapshot do valor cobrado
-- [17] fatura_nr removido: a ligação faz-se só por faturas.encomenda_id
-- nif, codigo_postal e faturacao_json são snapshot dos dados usados na fatura
--      (faturacao_json só é preenchido quando a morada de faturação é diferente da de entrega)
-- [21] codigo_desconto (texto) passou a codigo_desconto_id com chave estrangeira;
--      RESTRICT porque um código já usado deve ser desativado, não apagado
CREATE TABLE `encomendas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) NOT NULL DEFAULT 0.00,
  `portes` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `codigo_desconto_id` int(11) DEFAULT NULL,
  `tipo_entrega` enum('envio','levantamento') NOT NULL DEFAULT 'envio',
  `status` enum('pendente','pago','processando','enviado','entregue','cancelado','reembolsado') NOT NULL DEFAULT 'pendente',
  `morada_entrega` varchar(255) NOT NULL,
  `cidade` varchar(100) NOT NULL,
  `codigo_postal` varchar(10) DEFAULT NULL,
  `pais` varchar(100) NOT NULL DEFAULT 'Portugal',
  `contacto` varchar(20) DEFAULT NULL,
  `nif` varchar(20) DEFAULT NULL,
  `faturacao_json` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `codigo_desconto_id` (`codigo_desconto_id`),
  CONSTRAINT `fk_enc_user`   FOREIGN KEY (`user_id`)            REFERENCES `utilizadores`     (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_enc_codigo` FOREIGN KEY (`codigo_desconto_id`) REFERENCES `codigos_desconto` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- itens da encomenda — preco_unit, titulo e imagem guardados no momento da compra (snapshot)
-- [23] variante_id passa a ter chave estrangeira composta (variante tem de pertencer ao produto);
--      RESTRICT: uma variante já vendida desativa-se (produto_variantes.ativo=0) em vez de se apagar
CREATE TABLE `encomendas_itens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `encomenda_id` int(11) NOT NULL,
  `produto_id` int(11) NOT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `quantidade` int(11) NOT NULL,
  `preco_unit` decimal(10,2) NOT NULL,
  `titulo_snapshot` varchar(255) DEFAULT NULL,
  `imagem_snapshot` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `encomenda_id` (`encomenda_id`),
  KEY `produto_id` (`produto_id`),
  KEY `variante_produto` (`variante_id`, `produto_id`),
  CONSTRAINT `fk_items_enc`  FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_prod` FOREIGN KEY (`produto_id`)   REFERENCES `produtos`   (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_items_var`  FOREIGN KEY (`variante_id`, `produto_id`) REFERENCES `produto_variantes` (`id`, `produto_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- avaliações — só utilizadores que compraram o produto podem avaliar (validado no controller)
-- UNIQUE (produto_id, user_id) garante uma avaliação por utilizador por produto
-- aprovado=0 por defeito; o painel/avaliacoes aprova ou elimina
-- [23] encomenda_id passa a ter chave estrangeira
CREATE TABLE `avaliacoes` (
  `id`           int(11)      NOT NULL AUTO_INCREMENT,
  `produto_id`   int(11)      NOT NULL,
  `user_id`      int(11)      NOT NULL,
  `encomenda_id` int(11)      DEFAULT NULL,
  `titulo`       varchar(255) DEFAULT NULL,
  `rating`       tinyint(1)   NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `comentario`   text         DEFAULT NULL,
  `aprovado`     tinyint(1)   NOT NULL DEFAULT 0,
  `created_at`   timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_avaliacao` (`produto_id`, `user_id`),
  KEY `user_id` (`user_id`),
  KEY `encomenda_id` (`encomenda_id`),
  CONSTRAINT `fk_aval_prod` FOREIGN KEY (`produto_id`)   REFERENCES `produtos`     (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aval_user` FOREIGN KEY (`user_id`)      REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aval_enc`  FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas`   (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- REPARAÇÕES
-- =====================================================================

-- [22] tipos de dispositivo — lista fixa em vez de texto livre
CREATE TABLE `tipos_dispositivo` (
  `id`   int(11)      NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tipos_dispositivo` (`nome`) VALUES
('Computador portátil'),
('Computador desktop'),
('Smartphone'),
('Tablet'),
('Consola'),
('Periférico'),
('Outro');

-- catálogo do formulário público de reparações — gerido em /painel/reparacoes/catalogo
-- que marcas aparecem em cada tipo de dispositivo
CREATE TABLE `tipo_dispositivo_marcas` (
  `tipo_dispositivo_id` int(11) NOT NULL,
  `marca_id`            int(11) NOT NULL,
  PRIMARY KEY (`tipo_dispositivo_id`, `marca_id`),
  KEY `marca_id` (`marca_id`),
  CONSTRAINT `fk_tdm_tipo`  FOREIGN KEY (`tipo_dispositivo_id`) REFERENCES `tipos_dispositivo` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tdm_marca` FOREIGN KEY (`marca_id`)            REFERENCES `marcas`            (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- modelos de cada marca dentro de um tipo (a Apple tem uns modelos em Smartphone e outros em Tablet)
-- são só sugestões: reparacoes.modelo continua a ser texto, porque o cliente pode ter um modelo fora da lista
CREATE TABLE `dispositivo_modelos` (
  `id`                  int(11)      NOT NULL AUTO_INCREMENT,
  `tipo_dispositivo_id` int(11)      NOT NULL,
  `marca_id`            int(11)      NOT NULL,
  `nome`                varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipo_marca_nome` (`tipo_dispositivo_id`, `marca_id`, `nome`),
  CONSTRAINT `fk_modelo_tipo_marca` FOREIGN KEY (`tipo_dispositivo_id`, `marca_id`)
    REFERENCES `tipo_dispositivo_marcas` (`tipo_dispositivo_id`, `marca_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- reparações — workflow de estados; tecnico_id é o funcionário atribuído
-- tracking_envio = código de entrada; tracking_devolucao = código de saída
-- [22] tipo_dispositivo e marca (texto) passaram a tipo_dispositivo_id e marca_id;
--      marcas que a loja não vende ficam em `marcas` com ativo=0 para não aparecerem na loja
CREATE TABLE `reparacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) DEFAULT NULL,
  `tecnico_id` int(11) DEFAULT NULL,
  `tipo_dispositivo_id` int(11) NOT NULL,
  `marca_id` int(11) NOT NULL,
  `modelo` varchar(100) NOT NULL,
  `problema_descrito` text NOT NULL,
  `diagnostico` text DEFAULT NULL,
  `orcamento` decimal(10,2) DEFAULT NULL,
  `preco_final` decimal(10,2) DEFAULT NULL,
  `metodo_entrega` enum('presencial','correio') NOT NULL DEFAULT 'presencial',
  `morada_devolucao` varchar(255) DEFAULT NULL,
  `tracking_envio` varchar(100) DEFAULT NULL,
  `tracking_devolucao` varchar(100) DEFAULT NULL,
  `temp_token` varchar(64) DEFAULT NULL,
  `status` enum('pendente_verificacao','aguarda_equipamento','recebido','em_diagnostico','aguarda_aprovacao','em_reparacao','aguarda_pecas','concluido','entregue','cancelado') NOT NULL DEFAULT 'aguarda_equipamento',
  `data_entrada` timestamp NOT NULL DEFAULT current_timestamp(),
  `data_estimada` date DEFAULT NULL,
  `data_conclusao` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `tecnico_id` (`tecnico_id`),
  KEY `tipo_dispositivo_id` (`tipo_dispositivo_id`),
  KEY `marca_id` (`marca_id`),
  KEY `idx_temp_token` (`temp_token`),
  CONSTRAINT `fk_rep_cliente` FOREIGN KEY (`cliente_id`)          REFERENCES `utilizadores`      (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rep_tecnico` FOREIGN KEY (`tecnico_id`)          REFERENCES `utilizadores`      (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_rep_tipo`    FOREIGN KEY (`tipo_dispositivo_id`) REFERENCES `tipos_dispositivo` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rep_marca`   FOREIGN KEY (`marca_id`)            REFERENCES `marcas`            (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- pagamentos — só PayPal por agora (sandbox); paypal_tx_id para rastreabilidade
-- [25] liga a exatamente uma encomenda OU uma reparação (garantido pelo CHECK);
--      as chaves estrangeiras passaram de SET NULL a RESTRICT, porque SET NULL deixaria
--      o pagamento sem origem e violaria o CHECK
CREATE TABLE `pagamentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `encomenda_id` int(11) DEFAULT NULL,
  `reparacao_id` int(11) DEFAULT NULL,
  `valor` decimal(10,2) NOT NULL,
  `metodo` enum('paypal') NOT NULL DEFAULT 'paypal',
  `paypal_tx_id` varchar(255) DEFAULT NULL,
  `status` enum('pendente','pago','reembolsado','falhou') NOT NULL DEFAULT 'pendente',
  `data` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `encomenda_id` (`encomenda_id`),
  KEY `reparacao_id` (`reparacao_id`),
  CONSTRAINT `fk_pag_enc` FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_pag_rep` FOREIGN KEY (`reparacao_id`) REFERENCES `reparacoes` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_pag_origem` CHECK ((`encomenda_id` IS NULL) <> (`reparacao_id` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- faturas — dados_cliente e items guardados como JSON para snapshot histórico
-- assim a fatura não muda se o produto for editado ou o cliente alterar o perfil
-- [17] é a única ligação entre encomenda e fatura; UNIQUE garante uma fatura por encomenda/reparação
-- [25] exatamente uma origem, como em pagamentos
CREATE TABLE `faturas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `encomenda_id` int(11) DEFAULT NULL,
  `reparacao_id` int(11) DEFAULT NULL,
  `nr_fatura` int(11) NOT NULL,
  `dados_cliente` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`dados_cliente`)),
  `items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`items`)),
  `total` decimal(10,2) NOT NULL,
  `data` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nr_fatura` (`nr_fatura`),
  UNIQUE KEY `encomenda_id` (`encomenda_id`),
  UNIQUE KEY `reparacao_id` (`reparacao_id`),
  CONSTRAINT `fk_fat_enc` FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_fat_rep` FOREIGN KEY (`reparacao_id`) REFERENCES `reparacoes` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_fat_origem` CHECK ((`encomenda_id` IS NULL) <> (`reparacao_id` IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- =====================================================================
-- BLOG E REDES SOCIAIS
-- =====================================================================

-- categorias do blog — slug único para URLs amigáveis
CREATE TABLE `blog_categorias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `blog_categorias` (`nome`, `slug`) VALUES
('Reviews', 'reviews'),
('Notícias', 'noticias'),
('Tutoriais', 'tutoriais'),
('Gaming', 'gaming'),
('Hardware', 'hardware');

-- posts do blog — slug único para URL; status rascunho/publicado
-- published_at é quando foi publicado (pode ser diferente de created_at se demorou a editar)
CREATE TABLE `blog_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `autor_id` int(11) NOT NULL,
  `cat_id` int(11) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `conteudo` longtext NOT NULL,
  `resumo` text DEFAULT NULL,
  `imagem_destaque` varchar(255) DEFAULT NULL,
  `video` varchar(255) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `status` enum('rascunho','publicado') NOT NULL DEFAULT 'rascunho',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `published_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `autor_id` (`autor_id`),
  KEY `cat_id` (`cat_id`),
  CONSTRAINT `fk_post_autor` FOREIGN KEY (`autor_id`) REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_post_cat` FOREIGN KEY (`cat_id`) REFERENCES `blog_categorias` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [5] redes sociais — substitui as chaves social_* e buffer_channel_* de `configuracoes`
-- [30] um único identificador por plataforma ('x'), usado também por social_posts
CREATE TABLE `redes_sociais` (
  `plataforma`        varchar(20)  NOT NULL,
  `url`               varchar(255) NOT NULL DEFAULT '',
  `ativo`             tinyint(1)   NOT NULL DEFAULT 0,
  `buffer_channel_id` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`plataforma`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `redes_sociais` (`plataforma`) VALUES
('instagram'),
('tiktok'),
('facebook'),
('x'),
('youtube');

-- posts de redes sociais — agendamento e controlo de publicação
-- [30] plataforma referencia redes_sociais em vez de um ENUM próprio
CREATE TABLE `social_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plataforma` varchar(20) NOT NULL,
  `tipo_conteudo` varchar(50) DEFAULT 'post',
  `titulo` varchar(255) NOT NULL,
  `legenda` text NOT NULL,
  `primeiro_comentario` text DEFAULT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `url_post` varchar(500) DEFAULT NULL,
  `data_publicacao` datetime DEFAULT NULL,
  `buffer_post_id` varchar(100) DEFAULT NULL,
  `status` enum('rascunho','programado','publicado','erro') NOT NULL DEFAULT 'rascunho',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `plataforma` (`plataforma`),
  CONSTRAINT `fk_social_user` FOREIGN KEY (`user_id`)    REFERENCES `utilizadores`  (`id`)         ON DELETE CASCADE,
  CONSTRAINT `fk_social_plat` FOREIGN KEY (`plataforma`) REFERENCES `redes_sociais` (`plataforma`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SUPORTE E CHAT INTERNO
-- =====================================================================

-- tickets de suporte — podem estar ligados a uma encomenda (devoluções/reclamações)
-- atribuido_a = funcionário responsável
-- [27] resposta removida: as respostas passam para ticket_mensagens
CREATE TABLE `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `encomenda_id` int(11) DEFAULT NULL,
  `tipo` enum('reclamacao','devolucao','suporte') NOT NULL,
  `assunto` varchar(255) NOT NULL,
  `descricao` text NOT NULL,
  `status` enum('aberto','em_analise','resolvido','fechado') NOT NULL DEFAULT 'aberto',
  `atribuido_a` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `encomenda_id` (`encomenda_id`),
  KEY `atribuido_a` (`atribuido_a`),
  CONSTRAINT `fk_tick_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_tick_enc` FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tick_atrib` FOREIGN KEY (`atribuido_a`) REFERENCES `utilizadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [27] mensagens de cada ticket — histórico completo de respostas do cliente e da equipa
-- interna=1 é uma nota só visível à equipa
CREATE TABLE `ticket_mensagens` (
  `id`        int(11)    NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11)    NOT NULL,
  `user_id`   int(11)    NOT NULL,
  `mensagem`  text       NOT NULL,
  `interna`   tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_tmsg_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets`      (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tmsg_user`   FOREIGN KEY (`user_id`)   REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- mensagens do formulário de contacto — lidas e respondidas em /painel/mensagens
-- user_id NULL = visitante sem conta; nome e email são os que foram escritos no formulário
CREATE TABLE `contactos` (
  `id`             int(11)      NOT NULL AUTO_INCREMENT,
  `user_id`        int(11)      DEFAULT NULL,
  `nome`           varchar(100) NOT NULL,
  `email`          varchar(255) NOT NULL,
  `assunto`        varchar(255) NOT NULL,
  `mensagem`       text         NOT NULL,
  `status`         enum('nova','respondida') NOT NULL DEFAULT 'nova',
  `resposta`       text         DEFAULT NULL,
  `respondido_por` int(11)      DEFAULT NULL,
  `respondido_em`  datetime     DEFAULT NULL,
  `created_at`     timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `respondido_por` (`respondido_por`),
  KEY `status` (`status`, `created_at`),
  CONSTRAINT `fk_cont_user` FOREIGN KEY (`user_id`)        REFERENCES `utilizadores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cont_resp` FOREIGN KEY (`respondido_por`) REFERENCES `utilizadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- [4] canais do chat — substitui as strings 'geral' / 'dept_N'
-- departamento_id NULL = canal geral; o departamento passa a ser uma chave estrangeira real
CREATE TABLE `chat_canais` (
  `id`              int(11)     NOT NULL AUTO_INCREMENT,
  `codigo`          varchar(20) NOT NULL,
  `departamento_id` int(11)     DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  UNIQUE KEY `departamento_id` (`departamento_id`),
  CONSTRAINT `fk_canal_dept` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `chat_canais` (`codigo`, `departamento_id`) VALUES
('geral',     NULL),
('marketing', 1),
('vendas',    2),
('armazem',   3),
('tecnico',   4);

-- canais partilhados entre departamentos — cada canal tem uma linha por departamento que participa
-- (nestes canais chat_canais.departamento_id fica NULL)
CREATE TABLE `chat_canal_departamentos` (
  `canal_id`        int(11) NOT NULL,
  `departamento_id` int(11) NOT NULL,
  PRIMARY KEY (`canal_id`, `departamento_id`),
  KEY `departamento_id` (`departamento_id`),
  CONSTRAINT `fk_ccd_canal` FOREIGN KEY (`canal_id`)        REFERENCES `chat_canais`   (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ccd_dept`  FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `chat_canais` (`codigo`) VALUES
('marketing-vendas'),
('marketing-armazem'),
('marketing-tecnico'),
('vendas-armazem'),
('vendas-tecnico'),
('armazem-tecnico');

-- o código de cada canal partilhado é formado pelos códigos dos dois departamentos
INSERT INTO `chat_canal_departamentos` (`canal_id`, `departamento_id`)
SELECT c.id, d.departamento_id
FROM chat_canais c
JOIN chat_canais d ON d.departamento_id IS NOT NULL
                  AND (c.codigo LIKE CONCAT(d.codigo, '-%') OR c.codigo LIKE CONCAT('%-', d.codigo))
WHERE c.departamento_id IS NULL;

-- chat interno — mensagens entre departamentos
-- [4]  canal (texto) passou a canal_id com chave estrangeira
-- [10] dept_origem removido: obtém-se por utilizadores.departamento_id
--      (se for preciso guardar o departamento no momento do envio, voltar a acrescentá-lo)
CREATE TABLE `chat_mensagens` (
  `id`         INT       NOT NULL AUTO_INCREMENT,
  `user_id`    INT       NOT NULL,
  `canal_id`   INT       NOT NULL,
  `conteudo`   TEXT      NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_canal_id` (`canal_id`, `id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_chat_user`  FOREIGN KEY (`user_id`)  REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_chat_canal` FOREIGN KEY (`canal_id`) REFERENCES `chat_canais`  (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- rastreia o último id lido por utilizador por canal — base para badges de não lidas
-- [4] canal passou a canal_id
CREATE TABLE `chat_lidas` (
  `user_id`        INT NOT NULL,
  `canal_id`       INT NOT NULL,
  `ultima_lida_id` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`, `canal_id`),
  KEY `canal_id` (`canal_id`),
  CONSTRAINT `fk_lidas_user`  FOREIGN KEY (`user_id`)  REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lidas_canal` FOREIGN KEY (`canal_id`) REFERENCES `chat_canais`  (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- typing indicator — regista quem está a escrever em cada canal (linha limpa se > 4s)
-- [7] user_nome removido: dependia só de user_id (violação da 2FN); obtém-se por JOIN
-- [4] canal passou a canal_id
CREATE TABLE `chat_typing` (
  `user_id`    INT       NOT NULL,
  `canal_id`   INT       NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`, `canal_id`),
  KEY `canal_id` (`canal_id`),
  CONSTRAINT `fk_typing_user`  FOREIGN KEY (`user_id`)  REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_typing_canal` FOREIGN KEY (`canal_id`) REFERENCES `chat_canais`  (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- STOCK E FORNECEDORES
-- =====================================================================

-- [24] fornecedores — evita repetir (e escrever de formas diferentes) o mesmo nome
CREATE TABLE `fornecedores` (
  `id`       int(11)      NOT NULL AUTO_INCREMENT,
  `nome`     varchar(255) NOT NULL,
  `email`    varchar(255) DEFAULT NULL,
  `contacto` varchar(20)  DEFAULT NULL,
  `nif`      varchar(20)  DEFAULT NULL,
  `ativo`    tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- pedidos de restock — armazém cria, gerente aprova; aprovado_por regista quem aprovou
-- [24] fornecedor (texto) passou a fornecedor_id
-- [14] total removido: calcula-se como qt_aprovada * preco_aprovado
CREATE TABLE `restock_pedidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `produto_id` int(11) NOT NULL,
  `qt_pedida` int(11) NOT NULL,
  `qt_aprovada` int(11) DEFAULT NULL,
  `fornecedor_id` int(11) DEFAULT NULL,
  `preco_unitario` decimal(10,2) DEFAULT NULL,
  `preco_aprovado` decimal(10,2) DEFAULT NULL,
  `status` enum('pendente','aprovado','recebido','cancelado','rejeitado') NOT NULL DEFAULT 'pendente',
  `criado_por` int(11) NOT NULL,
  `aprovado_por` int(11) DEFAULT NULL,
  `aprovado_em` datetime DEFAULT NULL,
  `notas_gerente` text DEFAULT NULL,
  `sugestao_preco_venda` decimal(10,2) DEFAULT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `data_entrega_estimada` date DEFAULT NULL,
  `recebido_em` timestamp NULL DEFAULT NULL,
  `fatura_path` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  KEY `fornecedor_id` (`fornecedor_id`),
  KEY `criado_por` (`criado_por`),
  KEY `aprovado_por` (`aprovado_por`),
  CONSTRAINT `fk_rest_prod`       FOREIGN KEY (`produto_id`)    REFERENCES `produtos`     (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rest_fornecedor` FOREIGN KEY (`fornecedor_id`) REFERENCES `fornecedores` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rest_autor`      FOREIGN KEY (`criado_por`)    REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rest_aprovado`   FOREIGN KEY (`aprovado_por`)  REFERENCES `utilizadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- alertas de stock — criados quando o cron/after-venda detecta stock <= stock_minimo
-- notificado=1 depois de enviado o email/alerta para não duplicar notificações
-- stock_atual e stock_minimo mantidos como registo histórico do momento do alerta
CREATE TABLE `stock_alertas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `produto_id` int(11) NOT NULL,
  `stock_atual` int(11) NOT NULL,
  `stock_minimo` int(11) NOT NULL,
  `notificado` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `fk_alerta_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SITE, CONFIGURAÇÕES E REGISTOS
-- =====================================================================

-- slides da homepage — ordem determina a sequência no slider
CREATE TABLE `slides` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `subtitulo` varchar(255) DEFAULT NULL,
  `imagem` varchar(255) NOT NULL,
  `link` varchar(500) DEFAULT NULL,
  `texto_botao` varchar(100) DEFAULT NULL,
  `ordem` int(11) NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- subscritores da newsletter — email único; o painel/newsletter exporta para CSV
CREATE TABLE `newsletter` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `token_cancelamento` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `token_cancelamento` (`token_cancelamento`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- configurações do site — chave/valor geridas pelo painel em /painel/configuracoes
-- [5] as chaves social_* e buffer_channel_* passaram para a tabela redes_sociais
CREATE TABLE `configuracoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) NOT NULL,
  `valor` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `configuracoes` (`chave`, `valor`) VALUES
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
-- buffer (agendamento de posts) — os canais por plataforma estão em redes_sociais
('buffer_api_key',   ''),
-- sistema
('modo_manutencao',  '0'),
('registos_abertos', '1'),
('pagamentos_ativos', '1'); -- 0 = checkout mostra um aviso em vez do PayPal (ex.: alojamento sem acesso ao PayPal)

-- audit_log — gravado pela função auditLog() em config/auth.php
-- dados_anteriores e dados_novos em JSON para diff completo de cada acção sensível
CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `acao` varchar(100) NOT NULL,
  `tabela` varchar(100) DEFAULT NULL,
  `registo_id` int(11) DEFAULT NULL,
  `dados_anteriores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `dados_novos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- emails_log — regista todos os emails enviados para rastreabilidade
CREATE TABLE `emails_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `destinatario` varchar(255) NOT NULL,
  `assunto` varchar(255) NOT NULL,
  `template` varchar(100) DEFAULT NULL,
  `status` enum('enviado','falhou') NOT NULL DEFAULT 'enviado',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- VISTAS — repõem os valores que deixaram de estar guardados
-- facilitam a adaptação do código PHP: as queries antigas podem ler destas vistas
-- =====================================================================

-- [8] categoria_id, [1] imagem_principal e [11] disponibilidade efetiva de cada produto
CREATE OR REPLACE VIEW `v_produtos` AS
SELECT
  p.*,
  s.categoria_id,
  (SELECT i.caminho
     FROM produto_imagens i
    WHERE i.produto_id = p.id
    ORDER BY i.ordem
    LIMIT 1) AS imagem_principal,
  COALESCE(p.disponibilidade, IF(p.stock > 0, 'em_stock', 'esgotado')) AS disponibilidade_efetiva
FROM produtos p
JOIN subcategorias s ON s.id = p.subcategoria_id;

-- [26] variantes com os atributos numa só linha, ex: nome = 'Cor / Tamanho', valor = 'Preto / M'
CREATE OR REPLACE VIEW `v_produto_variantes` AS
SELECT
  v.id, v.produto_id, v.sku, v.preco, v.ativo,
  GROUP_CONCAT(a.atributo ORDER BY a.atributo SEPARATOR ' / ') AS nome,
  GROUP_CONCAT(a.valor    ORDER BY a.atributo SEPARATOR ' / ') AS valor
FROM produto_variantes v
JOIN produto_variante_atributos a ON a.variante_id = v.id
GROUP BY v.id, v.produto_id, v.sku, v.preco, v.ativo;

-- [15] usos de cada código de desconto, contados a partir das encomendas
-- (encomendas canceladas não contam; ajustar se a regra da loja for outra)
CREATE OR REPLACE VIEW `v_codigos_desconto` AS
SELECT
  c.*,
  (SELECT COUNT(*)
     FROM encomendas e
    WHERE e.codigo_desconto_id = c.id
      AND e.status <> 'cancelado') AS usos_atuais
FROM codigos_desconto c;

-- [R] permissões efetivas de cada utilizador — é o que o PHP carrega para a sessão no login
-- regra: roles sem departamento (admin, gerente geral) têm as permissões do role;
--        roles com departamento só têm as que existem no role E no departamento,
--        exceto as permissões com depende_departamento = 0 (chat, painel, gestão de utilizadores)
CREATE OR REPLACE VIEW `v_utilizador_permissoes` AS
SELECT u.id AS user_id, p.codigo
FROM utilizadores u
JOIN roles r            ON r.id = u.role_id
JOIN role_permissoes rp ON rp.role_id = r.id
JOIN permissoes p       ON p.id = rp.permissao_id
WHERE u.ativo = 1
  AND (r.usa_departamento = 0
       OR p.depende_departamento = 0
       OR EXISTS (SELECT 1
                    FROM departamento_permissoes dp
                   WHERE dp.departamento_id = u.departamento_id
                     AND dp.permissao_id = p.id));

-- [14] total de cada pedido de restock
CREATE OR REPLACE VIEW `v_restock_pedidos` AS
SELECT
  r.*,
  r.qt_aprovada * r.preco_aprovado AS total
FROM restock_pedidos r;

COMMIT;
