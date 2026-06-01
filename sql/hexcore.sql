-- HEXCORE Database
-- Gaming/Tech Store + Blog + Reparações
-- Projeto Escolar CNW

-- para importar: criar a base de dados hexcore no phpMyAdmin e importar este ficheiro

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `hexcore` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hexcore`;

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

-- utilizadores — tabela central; role determina o que cada um pode fazer
-- rate limiting: login_tentativas + bloqueado_ate protegem contra brute force
-- token_recuperacao + token_expira servem para o fluxo de recuperar password
CREATE TABLE `utilizadores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('cliente','trabalhador','gerente','gerente_geral','admin') NOT NULL DEFAULT 'cliente',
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
  `token_verificacao` varchar(255) DEFAULT NULL,
  `token_recuperacao` varchar(255) DEFAULT NULL,
  `token_expira` datetime DEFAULT NULL,
  `session_version` int(11) NOT NULL DEFAULT 1,
  `login_tentativas` tinyint(3) NOT NULL DEFAULT 0,
  `bloqueado_ate` datetime DEFAULT NULL,
  `ultimo_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `departamento_id` (`departamento_id`),
  CONSTRAINT `fk_util_dept` FOREIGN KEY (`departamento_id`) REFERENCES `departamentos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ATENÇÃO: password é 'admin123' — trocar imediatamente após importar em produção
INSERT INTO `utilizadores` (`nome`, `email`, `password_hash`, `role`, `ativo`, `email_verificado`) VALUES
('Admin HEXCORE', 'admin@hexcore.pt', '$2y$10$EKRQJmE0jOF8x8WLMux.1.eYJBFgC2yw/I2RB1KfriZeiW1mVWuga', 'admin', 1, 1);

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
CREATE TABLE `subcategorias` (
  `id`          int(11)      NOT NULL AUTO_INCREMENT,
  `categoria_id` int(11)     NOT NULL,
  `titulo`      varchar(100) NOT NULL,
  `slug`        varchar(100) NOT NULL,
  `descricao`   text         DEFAULT NULL,
  `ordem`       int(11)      NOT NULL DEFAULT 0,
  `ativo`       tinyint(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `categoria_id` (`categoria_id`),
  CONSTRAINT `fk_subcat_cat` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- produtos — núcleo da loja
-- preco_promo só activo quando hoje está entre promo_inicio e promo_fim
-- marcas de produtos — geridas no painel em /painel/marcas
CREATE TABLE IF NOT EXISTS `marcas` (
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

-- stock_minimo dispara os alertas no dashboard e painel/stock
-- destaque=1 aparece na secção de destaques da homepage
CREATE TABLE `produtos` (
  `id`                  int(11)       NOT NULL AUTO_INCREMENT,
  `categoria_id`        int(11)       NOT NULL,
  `subcategoria_id`     int(11)       DEFAULT NULL,
  `marca_id`            int(11)       DEFAULT NULL,
  `titulo`              varchar(255)  NOT NULL,
  `slug`                varchar(255)  NOT NULL DEFAULT '',
  `descricao`           text          DEFAULT NULL,
  `preco`               decimal(10,2) NOT NULL,
  `preco_promo`         decimal(10,2) DEFAULT NULL,
  `promo_inicio`        date          DEFAULT NULL,
  `promo_fim`           date          DEFAULT NULL,
  `stock`               int(11)       NOT NULL DEFAULT 0,
  `stock_minimo`        int(11)       NOT NULL DEFAULT 5,
  `disponibilidade`     enum('em_stock','3_5_dias','por_encomenda','esgotado','em_transito') NOT NULL DEFAULT 'em_stock',
  `sku`                 varchar(100)  DEFAULT NULL,
  `imagem_principal`    varchar(255)  DEFAULT NULL,
  `imagem2`             varchar(255)  DEFAULT NULL,
  `imagem3`             varchar(255)  DEFAULT NULL,
  `imagem4`             varchar(255)  DEFAULT NULL,
  `imagem5`             varchar(255)  DEFAULT NULL,
  `keywords`            text          DEFAULT NULL,
  `especificacoes_mini` text          DEFAULT NULL,
  `energia_classe`      enum('A','B','C','D','E','F','G') DEFAULT NULL,
  `energia_kwh`         decimal(5,1)  DEFAULT NULL,
  `conformidades`       text          DEFAULT NULL,
  `destaque`            tinyint(1)    NOT NULL DEFAULT 0,
  `ativo`               tinyint(1)    NOT NULL DEFAULT 1,
  `created_at`          timestamp     NOT NULL DEFAULT current_timestamp(),
  `updated_at`          timestamp     NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `categoria_id` (`categoria_id`),
  KEY `subcategoria_id` (`subcategoria_id`),
  KEY `ativo` (`ativo`),
  KEY `destaque` (`destaque`),
  CONSTRAINT `fk_prod_cat`    FOREIGN KEY (`categoria_id`)    REFERENCES `categorias`   (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_prod_subcat` FOREIGN KEY (`subcategoria_id`) REFERENCES `subcategorias` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_prod_marca`  FOREIGN KEY (`marca_id`)        REFERENCES `marcas`        (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- especificações detalhadas — tab "Especificações" na página do produto
CREATE TABLE `produto_especificacoes` (
  `id`         int(11)      NOT NULL AUTO_INCREMENT,
  `produto_id` int(11)      NOT NULL,
  `grupo`      varchar(100) DEFAULT NULL,
  `chave`      varchar(100) NOT NULL,
  `valor`      varchar(255) NOT NULL,
  `ordem`      int(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `fk_specs_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- variantes de produto — ex: Cor: Preto / Cor: Branco, Tamanho: S / M / L
CREATE TABLE `produto_variantes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `produto_id` int(11) NOT NULL,
  `nome` varchar(50) NOT NULL,
  `valor` varchar(100) NOT NULL,
  `preco` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `fk_var_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- avaliações — só utilizadores que compraram o produto podem avaliar (validado no controller)
-- UNIQUE (produto_id, user_id) garante uma avaliação por utilizador por produto
-- aprovado=0 por defeito; o painel/avaliacoes aprova ou elimina
CREATE TABLE `avaliacoes` (
  `id`          int(11)      NOT NULL AUTO_INCREMENT,
  `produto_id`  int(11)      NOT NULL,
  `user_id`     int(11)      NOT NULL,
  `encomenda_id` int(11)     DEFAULT NULL,
  `titulo`      varchar(255) DEFAULT NULL,
  `rating`      tinyint(1)   NOT NULL CHECK (`rating` BETWEEN 1 AND 5),
  `comentario`  text         DEFAULT NULL,
  `aprovado`    tinyint(1)   NOT NULL DEFAULT 0,
  `created_at`  timestamp    NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_avaliacao` (`produto_id`, `user_id`),
  KEY `user_id` (`user_id`),
  KEY `encomenda_id` (`encomenda_id`),
  CONSTRAINT `fk_aval_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aval_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE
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
CREATE TABLE `carrinho` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(255) DEFAULT NULL,
  `produto_id` int(11) NOT NULL,
  `variante_id` int(11) DEFAULT NULL,
  `qt` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `produto_id` (`produto_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cart_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- códigos de desconto — tipo percentagem ou valor fixo; usos_max NULL = ilimitado
CREATE TABLE `codigos_desconto` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `tipo` enum('percentagem','valor') NOT NULL,
  `desconto` decimal(10,2) NOT NULL,
  `usos_max` int(11) DEFAULT NULL,
  `usos_atuais` int(11) NOT NULL DEFAULT 0,
  `usos_max_por_conta` int(11) DEFAULT NULL,
  `validade` date DEFAULT NULL,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- encomendas — fatura_nr liga à tabela faturas quando gerada
-- morada_entrega guardada aqui para não mudar se o utilizador alterar o perfil depois
CREATE TABLE `encomendas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) NOT NULL DEFAULT 0.00,
  `portes` decimal(8,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `codigo_desconto` varchar(50) DEFAULT NULL,
  `tipo_entrega` enum('envio','levantamento') NOT NULL DEFAULT 'envio',
  `status` enum('pendente','pago','processando','enviado','entregue','cancelado','reembolsado') NOT NULL DEFAULT 'pendente',
  `fatura_nr` int(11) DEFAULT NULL,
  `morada_entrega` varchar(255) NOT NULL,
  `cidade` varchar(100) NOT NULL,
  `pais` varchar(100) NOT NULL DEFAULT 'Portugal',
  `contacto` varchar(20) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_enc_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- itens da encomenda — preco_unit, titulo e imagem guardados no momento da compra (snapshot)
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
  CONSTRAINT `fk_items_enc` FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_items_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- reparações — workflow com 8 estados; tecnico_id é o funcionário atribuído
-- tracking_envio = código de entrada; tracking_devolucao = código de saída
CREATE TABLE `reparacoes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) DEFAULT NULL,
  `tecnico_id` int(11) DEFAULT NULL,
  `tipo_dispositivo` varchar(100) NOT NULL,
  `marca` varchar(100) NOT NULL,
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
  KEY `idx_temp_token` (`temp_token`),
  CONSTRAINT `fk_rep_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rep_tecnico` FOREIGN KEY (`tecnico_id`) REFERENCES `utilizadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- pagamentos — só PayPal por agora (sandbox); paypal_tx_id para rastreabilidade
-- pode ligar a uma encomenda OU a uma reparação (reparacao_id)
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
  CONSTRAINT `fk_pag_enc` FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pag_rep` FOREIGN KEY (`reparacao_id`) REFERENCES `reparacoes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- faturas — dados_cliente e items guardados como JSON para snapshot histórico
-- assim a fatura não muda se o produto for editado ou o cliente alterar o perfil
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
  KEY `encomenda_id` (`encomenda_id`),
  KEY `reparacao_id` (`reparacao_id`),
  CONSTRAINT `fk_fat_enc` FOREIGN KEY (`encomenda_id`) REFERENCES `encomendas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fat_rep` FOREIGN KEY (`reparacao_id`) REFERENCES `reparacoes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

-- posts de redes sociais — agendamento e controlo de publicação
CREATE TABLE `social_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plataforma` enum('instagram','tiktok','x','facebook') NOT NULL,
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
  CONSTRAINT `fk_social_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- tickets de suporte — podem estar ligados a uma encomenda (devoluções/reclamações)
-- atribuido_a = funcionário responsável; resposta = texto visível ao cliente na conta
CREATE TABLE `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `encomenda_id` int(11) DEFAULT NULL,
  `tipo` enum('reclamacao','devolucao','suporte') NOT NULL,
  `assunto` varchar(255) NOT NULL,
  `descricao` text NOT NULL,
  `status` enum('aberto','em_analise','resolvido','fechado') NOT NULL DEFAULT 'aberto',
  `resposta` text DEFAULT NULL,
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

-- chat interno — mensagens entre departamentos; canal 'geral' ou 'dept_N'
CREATE TABLE `chat_mensagens` (
  `id`          INT         NOT NULL AUTO_INCREMENT,
  `user_id`     INT         NOT NULL,
  `canal`       VARCHAR(20) NOT NULL,
  `dept_origem` INT         DEFAULT NULL,
  `conteudo`    TEXT        NOT NULL,
  `created_at`  TIMESTAMP   NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_canal_id` (`canal`, `id`),
  CONSTRAINT `fk_chat_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- rastreia o último id lido por utilizador por canal — base para badges de não lidas
CREATE TABLE `chat_lidas` (
  `user_id`        INT         NOT NULL,
  `canal`          VARCHAR(20) NOT NULL,
  `ultima_lida_id` INT         NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`, `canal`),
  CONSTRAINT `fk_lidas_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- typing indicator — regista quem está a escrever em cada canal (linha limpa se > 4s)
CREATE TABLE `chat_typing` (
  `user_id`    INT          NOT NULL,
  `user_nome`  VARCHAR(120) NOT NULL,
  `canal`      VARCHAR(20)  NOT NULL,
  `updated_at` TIMESTAMP    NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`, `canal`),
  CONSTRAINT `fk_typing_user` FOREIGN KEY (`user_id`) REFERENCES `utilizadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- pedidos de restock — armazém cria, gerente aprova; aprovado_por regista quem aprovou
CREATE TABLE `restock_pedidos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `produto_id` int(11) NOT NULL,
  `qt_pedida` int(11) NOT NULL,
  `qt_aprovada` int(11) DEFAULT NULL,
  `fornecedor` varchar(255) DEFAULT NULL,
  `preco_unitario` decimal(10,2) DEFAULT NULL,
  `preco_aprovado` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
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
  KEY `criado_por` (`criado_por`),
  KEY `aprovado_por` (`aprovado_por`),
  CONSTRAINT `fk_rest_prod` FOREIGN KEY (`produto_id`) REFERENCES `produtos` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rest_autor` FOREIGN KEY (`criado_por`) REFERENCES `utilizadores` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_rest_aprovado` FOREIGN KEY (`aprovado_por`) REFERENCES `utilizadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- alertas de stock — criados quando o cron/after-venda detecta stock <= stock_minimo
-- notificado=1 depois de enviado o email/alerta para não duplicar notificações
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
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
-- buffer (agendamento de posts)
('buffer_api_key',            ''),
('buffer_channel_instagram',  ''),
('buffer_channel_facebook',   ''),
('buffer_channel_tiktok',     ''),
('buffer_channel_x',          ''),
-- sistema
('modo_manutencao',  '0'),
('registos_abertos', '1');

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

-- ============================================================
-- DADOS DE TESTE
-- Todas as passwords são 'admin123'
-- ============================================================

-- utilizadores de teste
-- Passwords de teste: todas são 'admin123'
INSERT INTO `utilizadores` (`nome`, `email`, `password_hash`, `role`, `departamento_id`, `morada`, `cidade`, `contacto`, `ativo`, `email_verificado`) VALUES
('João Silva',    'cliente@hexcore.pt',    '$2y$10$EKRQJmE0jOF8x8WLMux.1.eYJBFgC2yw/I2RB1KfriZeiW1mVWuga', 'cliente',     NULL, 'Rua das Flores 12', 'Porto',  '+351 912 345 678', 1, 1),
('Ana Ferreira',  'gerente@hexcore.pt',    '$2y$10$EKRQJmE0jOF8x8WLMux.1.eYJBFgC2yw/I2RB1KfriZeiW1mVWuga', 'gerente',     2,    'Av. Central 45',    'Lisboa', '+351 961 234 567', 1, 1),
('Rui Costa',     'tecnico@hexcore.pt',    '$2y$10$EKRQJmE0jOF8x8WLMux.1.eYJBFgC2yw/I2RB1KfriZeiW1mVWuga', 'trabalhador', 4,    'Rua do Comércio 8', 'Aveiro', '+351 934 567 890', 1, 1);

-- produtos (categoria_id: 1=Periféricos, 2=Hardware, 3=Acessórios, 4=Iluminação, 5=Networking, 6=Mobile)
INSERT INTO `produtos` (`categoria_id`, `titulo`, `slug`, `descricao`, `preco`, `preco_promo`, `promo_inicio`, `promo_fim`, `stock`, `stock_minimo`, `sku`, `keywords`, `destaque`, `ativo`) VALUES
(1, 'Teclado Mecânico RGB HX-K100',    'teclado-mecanico-rgb-hx-k100',    'Teclado mecânico com switches Cherry MX Red, retroiluminação RGB por tecla, layout PT e cabo USB-C destacável. Ideal para gaming e trabalho intensivo.', 89.99,  NULL,  NULL, NULL, 42, 5, 'HX-K100', 'teclado mecanico rgb gaming cherry mx', 1, 1),
(1, 'Rato Gaming HX-M500',             'rato-gaming-hx-m500',             'Sensor óptico 16000 DPI, 7 botões programáveis, peso ajustável até 120g e cabo trançado de 1.8m. Ergonómico para sessões longas.', 49.99,  NULL,  NULL, NULL, 28, 5, 'HX-M500', 'rato gaming dpi sensor optico ergonomico', 0, 1),
(1, 'Headset Surround 7.1 HX-H300',   'headset-surround-71-hx-h300',     'Som surround virtual 7.1, drivers de 50mm, microfone com cancelamento de ruído e almofadas de espuma memory foam. Compatível com PC e consolas.', 79.99,  59.99, '2026-05-01', '2026-06-30', 15, 5, 'HX-H300', 'headset gaming surround 7.1 microfone', 1, 1),
(1, 'Tapete de Rato XL Pro',           'tapete-rato-xl-pro',              'Tapete 900x400mm com base antiderrapante, superfície de tecido de alta velocidade e bordas cosidas. Cobre todo o espaço de trabalho.', 24.99,  NULL,  NULL, NULL, 60, 10, 'TX-XL01', 'tapete rato xl gaming desk mat', 0, 1),
(2, 'SSD NVMe 1TB Samsung 980 Pro',    'ssd-nvme-1tb-samsung-980-pro',    'Velocidades de leitura até 7000 MB/s e escrita até 5000 MB/s. Interface PCIe 4.0, ideal para gaming e edição de vídeo. Com dissipador incluído.', 129.99, NULL,  NULL, NULL, 19, 5, 'SAM-980P-1T', 'ssd nvme m2 pcie 4 samsung 1tb velocidade', 1, 1),
(2, 'RAM DDR5 32GB Kingston Fury Beast','ram-ddr5-32gb-kingston-fury-beast','Kit 2x16GB DDR5 5200MHz CL40, XMP 3.0, low-profile sem dissipador para compatibilidade máxima. Plug & Play na maioria das motherboards Intel e AMD.', 149.99, 129.99,'2026-05-10', '2026-05-31', 12, 5, 'KF-DDR5-32', 'ram ddr5 32gb kingston fury 5200mhz', 0, 1),
(2, 'GPU RX 7600 XT 16GB',             'gpu-rx-7600-xt-16gb',             'Placa gráfica AMD Radeon RX 7600 XT 16GB GDDR6, perfeita para gaming 1080p e 1440p. Suporte a Ray Tracing e FSR 3.', 379.99, NULL,  NULL, NULL, 8,  3, 'AMD-7600XT', 'gpu placa grafica amd radeon rx 7600 xt gaming', 1, 1),
(3, 'Hub USB-C 7 em 1',                'hub-usb-c-7-em-1',                'HDMI 4K@60Hz, 2x USB-A 3.0, USB-C PD 100W, leitor SD/microSD e RJ45 Gigabit. Compatível com MacBook, iPad Pro e portáteis USB-C.', 34.99,  NULL,  NULL, NULL, 35, 8, 'HUB-C7',    'hub usb-c hdmi 4k gigabit pd 100w', 0, 1),
(3, 'Suporte Duplo Monitor Articulado', 'suporte-duplo-monitor-articulado','Suporte para dois monitores até 32" e 9kg cada. Braços articulados com rotação 360°, inclinação e altura ajustável. Fixação em mesa ou garra.', 89.99,  69.99, '2026-05-01', '2026-05-31', 10, 3, 'SUP-DM2',   'suporte monitor duplo articulado ergonomico', 0, 1),
(4, 'LED Strip RGB 5m Govee',          'led-strip-rgb-5m-govee',          'Fita LED RGBIC 5 metros, controlada por app, compatível com Alexa e Google Home. Efeitos de música sync e segmentação de cores individuais.', 29.99,  19.99, '2026-05-01', '2026-06-15', 50, 10, 'GOV-LED5M', 'led strip rgb govee 5m smart home', 1, 1),
(5, 'Router WiFi 6 TP-Link AX3000',   'router-wifi-6-tp-link-ax3000',    'WiFi 6 AX3000, dual band 2.4GHz + 5GHz, 4 antenas omnidirecionais, MU-MIMO 4x4, cobertura até 200m². Ideal para casas e pequenos escritórios.', 89.99,  NULL,  NULL, NULL, 22, 5, 'TPL-AX3K',  'router wifi 6 tp-link ax3000 dual band', 0, 1),
(6, 'Carregador Sem Fios 15W MagSafe', 'carregador-sem-fios-15w-magsafe', 'Carregador Qi2 / MagSafe compatível 15W, suporte de mesa com ângulo ajustável. Carrega iPhone 12 e superior, AirPods e Apple Watch.', 24.99,  NULL,  NULL, NULL, 45, 10, 'CHG-MAG15', 'carregador sem fios magsafe qi2 15w iphone', 0, 1);

INSERT INTO `produtos` (`categoria_id`, `titulo`, `slug`, `descricao`, `preco`, `preco_promo`, `promo_inicio`, `promo_fim`, `stock`, `stock_minimo`, `sku`, `keywords`, `destaque`, `ativo`) VALUES
(1, 'Teclado Sem Fios Logitech MX Keys',     'teclado-sem-fios-logitech-mx-keys',     'Teclado premium sem fios com retroiluminação adaptativa, conexão multi-device (3 dispositivos), bateria até 10 dias e teclas silenciosas de perfil baixo.', 119.99, 99.99,  '2026-05-01', '2026-06-30', 20, 5, 'LOG-MXKEYS', 'teclado sem fios logitech mx keys bluetooth', 0, 1),
(1, 'Teclado Gaming Redragon K552',           'teclado-gaming-redragon-k552',           'Teclado mecânico TKL (teclado compact sem numpad), switches Outemu Blue, retroiluminação vermelha e chassis em alumínio. Excelente custo-benefício.', 44.99,  NULL,   NULL, NULL,          30, 8, 'RED-K552',  'teclado gaming mecanico tkl redragon compact', 0, 1),
(1, 'Teclado 65% Anne Pro 2',                 'teclado-65-anne-pro-2',                  'Teclado 65% sem fios com Bluetooth 5.0 e USB-C, switches Gateron (escolha), bateria 1900mAh e software de programação completo.', 74.99,  NULL,   NULL, NULL,          18, 5, 'ANP-2-BT',  'teclado 65 percent anne pro bluetooth gateron', 1, 1),
(1, 'Rato Logitech G502 X Plus',              'rato-logitech-g502-x-plus',              'Sensor HERO 25K DPI, 13 botões programáveis, switches ópticos LIGHTFORCE, sem fios LIGHTSPEED com bateria até 130 horas e RGB em 5 zonas.', 139.99, 119.99, '2026-05-10', '2026-05-31', 14, 5, 'LOG-G502X', 'rato gaming logitech g502 x plus sem fios hero', 1, 1),
(1, 'Rato Razer DeathAdder V3',               'rato-razer-deathadder-v3',               'Sensor Focus Pro 30K, design ergonómico ultraleve 59g, switches ópticos Gen-3, cabo SpeedFlex e compatível com Razer Synapse.', 89.99,  NULL,   NULL, NULL,          22, 5, 'RZR-DAV3',  'rato gaming razer deathadder v3 ergonomico leve', 0, 1),
(2, 'CPU AMD Ryzen 7 9700X',                  'cpu-amd-ryzen-7-9700x',                  '8 cores / 16 threads, até 5.5GHz boost, TDP 65W, socket AM5. Excelente para gaming 1080p/1440p e multitasking sem necessitar de cooling agressivo.', 329.99, NULL,   NULL, NULL,          11, 3, 'AMD-R7-97X', 'cpu processador amd ryzen 7 9700x am5 gaming', 1, 1),
(2, 'Cooler CPU Arctic Freezer 36',           'cooler-cpu-arctic-freezer-36',           'Cooler de torre dupla com dois ventiladores de 120mm, compatível com AM4/AM5 e Intel LGA 1700/1851, TDP até 250W e pasta térmica incluída.', 34.99,  NULL,   NULL, NULL,          25, 5, 'ARC-F36',   'cooler cpu arctic freezer 36 am5 am4 intel 1700', 0, 1),
(3, 'Tapete de Rato Steelseries QcK Heavy',   'tapete-rato-steelseries-qck-heavy',      'Tapete 450x400mm com base de borracha espessa 6mm, superfície de tecido micro-texturado optimizado para sensores laser e ópticos.', 39.99,  29.99,  '2026-05-01', '2026-05-31', 40, 10, 'SS-QCKHVY', 'tapete rato steelseries qck heavy borracha', 0, 1),
(4, 'Monitor Light Bar BenQ ScreenBar',       'monitor-light-bar-benq-screenbar',       'Lâmpada LED para monitor com sensor automático de iluminação, temperatura de cor ajustável 2700K-6500K, sem reflexos no ecrã e USB-powered.', 54.99,  NULL,   NULL, NULL,          16, 5, 'BNQ-SCRB',  'monitor light bar benq screenbar led usb iluminacao', 0, 1),
(5, 'Switch Gigabit TP-Link 8 Portas',        'switch-gigabit-tp-link-8-portas',        'Switch não gerido com 8 portas Gigabit, plug & play, carcaça metálica, consumo máximo 4.1W e suporte a VLAN implícita.', 22.99,  NULL,   NULL, NULL,          35, 10, 'TPL-SW8G',  'switch gigabit 8 portas tp-link rede ethernet', 0, 1),
(6, 'Cabo USB-C para USB-C 240W 2m',          'cabo-usb-c-para-usb-c-240w-2m',          'Cabo USB 2.0 certificado 240W (48V/5A), compatível com USB4, Thunderbolt 3/4, transfer 40Gbps, ecrã 8K e gaming sem latência.', 14.99,  NULL,   NULL, NULL,          80, 15, 'CBL-CC240', 'cabo usb-c 240w thunderbolt 4 fast charge', 0, 1);

-- variantes dos produtos
INSERT INTO `produto_variantes` (`produto_id`, `nome`, `valor`, `preco`) VALUES
(1, 'Layout', 'PT', NULL),
(1, 'Layout', 'ES', NULL),
(1, 'Switch', 'Cherry MX Red', NULL),
(1, 'Switch', 'Cherry MX Brown', NULL),
(2, 'Cor', 'Preto', NULL),
(2, 'Cor', 'Branco', NULL),
(6, 'Capacidade', '16GB (2x8GB)', NULL),
(6, 'Capacidade', '32GB (2x16GB)', NULL),
(10, 'Comprimento', '5 metros', NULL),
(10, 'Comprimento', '10 metros', NULL);

-- códigos de desconto
INSERT INTO `codigos_desconto` (`codigo`, `tipo`, `desconto`, `usos_max`, `validade`, `ativo`) VALUES
('HEXCORE10', 'percentagem', 10.00, 100, '2026-12-31', 1),
('BEMVINDO5', 'valor',        5.00, 50,  '2026-12-31', 1),
('FLASH20',   'percentagem', 20.00, 20,  '2026-05-31', 1);

-- blog posts de exemplo
INSERT INTO `blog_posts` (`autor_id`, `cat_id`, `titulo`, `slug`, `conteudo`, `resumo`, `status`, `published_at`) VALUES
(1, 1, 'Review: Teclado Mecânico HX-K100 — Vale a pena?',
   'review-teclado-mecanico-hx-k100',
   '<p>O HX-K100 chegou para competir com os grandes nomes do mercado. Após 3 semanas de uso intensivo, aqui está a nossa análise completa.</p><h2>Design e Build Quality</h2><p>Chassis em alumínio anodizado, peso de 1.1kg que transmite solidez. As keycaps PBT são resistentes a shine e o cabo USB-C é destacável — ponto positivo para portabilidade.</p><h2>Performance no Gaming</h2><p>Com switches Cherry MX Red, o actuation de 45g e 2mm torna-o excelente para shooters rápidos. Zero ghosting com NKRO completo.</p><h2>Conclusão</h2><p>A 89.99€ é uma proposta sólida para quem quer entrar no mundo dos mecânicos sem gastar 150€+.</p>',
   'Após 3 semanas de testes, analisamos o teclado mecânico HX-K100. Build quality premium, switches Cherry MX e retroiluminação RGB por tecla a um preço acessível.',
   'publicado', '2026-05-01 10:00:00'),
(1, 5, 'WiFi 6 vs WiFi 5 — Faz diferença no gaming?',
   'wifi-6-vs-wifi-5-diferenca-gaming',
   '<p>Com routers WiFi 6 a ficarem cada vez mais acessíveis, a questão é: vale a pena fazer o upgrade se jogas online?</p><h2>Latência</h2><p>Em testes controlados, o WiFi 6 reduziu a latência média em 25% comparado com WiFi 5, especialmente em ambientes com muitos dispositivos ligados.</p><h2>Throughput</h2><p>Para gaming, a diferença de throughput não é o factor crítico — o que importa é a consistência. E o WiFi 6 ganha claramente aqui com OFDMA.</p><h2>Vale a pena?</h2><p>Se tens mais de 10 dispositivos em casa ou sofres de lag em horas de ponta, sim. Caso contrário, o WiFi 5 ainda serve bem.</p>',
   'Comparamos WiFi 6 e WiFi 5 em cenários reais de gaming. A latência e consistência fazem a diferença quando há muitos dispositivos na rede.',
   'publicado', '2026-05-05 14:30:00'),
(1, 4, 'Como montar o teu PC Gaming em 2026 — Guia Completo',
   'como-montar-pc-gaming-2026-guia',
   '<p>Montar um PC em 2026 é mais acessível do que nunca. Este guia cobre tudo desde a escolha de componentes até ao primeiro boot.</p><h2>Orçamento</h2><p>Define o teu orçamento antes de qualquer coisa. Para 1080p gaming, 600-800€ é suficiente. Para 1440p, pensa em 1000-1400€.</p><h2>Componentes Essenciais</h2><p>CPU + Motherboard + RAM + GPU + SSD + PSU + Case. Nesta ordem de prioridade para gaming.</p><h2>Erros Comuns</h2><p>Não subestimes a PSU. Não compres cooler stock para CPUs de gama alta. Não ignores o airflow da caixa.</p>',
   'Guia passo a passo para montar um PC gaming em 2026. Escolha de componentes, dicas de montagem e erros a evitar para cada orçamento.',
   'publicado', '2026-05-08 09:00:00');

-- encomenda de exemplo para o cliente de teste
INSERT INTO `encomendas` (`user_id`, `subtotal`, `desconto`, `total`, `status`, `morada_entrega`, `cidade`, `pais`, `contacto`) VALUES
(2, 169.98, 0.00, 169.98, 'entregue', 'Rua das Flores 12', 'Porto', 'Portugal', '+351 912 345 678'),
(2,  89.99, 9.00,  80.99, 'enviado',  'Rua das Flores 12', 'Porto', 'Portugal', '+351 912 345 678');

INSERT INTO `encomendas_itens` (`encomenda_id`, `produto_id`, `quantidade`, `preco_unit`) VALUES
(1, 1, 1, 89.99),
(1, 3, 1, 79.99),
(2, 5, 1, 89.99);

-- reparação de exemplo
INSERT INTO `reparacoes` (`cliente_id`, `tecnico_id`, `tipo_dispositivo`, `marca`, `modelo`, `problema_descrito`, `diagnostico`, `orcamento`, `status`, `data_estimada`) VALUES
(2, 4, 'Portátil', 'ASUS', 'ROG Strix G15', 'O portátil não liga após queda. O LED de carga acende mas não há imagem nem sons de boot.', 'Falha na placa gráfica dedicada após impacto. Possível dano no conector eDP do LCD.', 120.00, 'aguarda_aprovacao', '2026-05-20');

-- slide de homepage de exemplo
INSERT INTO `slides` (`nome`, `imagem`, `link`, `ordem`, `ativo`) VALUES
('Gaming Setup — Equipa-te como um Pro',  'slides/slide-gaming-setup.jpg',  '/loja',        1, 1),
('Black Friday — Descontos até 50%',      'slides/slide-black-friday.jpg',  '/loja?promo=1', 2, 1),
('Reparações — Entrega em 48h',           'slides/slide-reparacoes.jpg',    '/reparacoes',  3, 1);

-- ── Novas categorias ─────────────────────────────────────────
INSERT IGNORE INTO `categorias` (`titulo`, `slug`, `descricao`) VALUES
('Monitores',       'monitores',       'Monitores gaming 4K, 1440p, 240Hz e curvos'),
('Cadeiras Gaming', 'cadeiras-gaming', 'Cadeiras ergonómicas premium para gaming'),
('Streaming',       'streaming',       'Microfones, webcams, painéis de controlo e iluminação para streaming');

-- ── Subcategorias ─────────────────────────────────────────────
SET @sc_per = (SELECT id FROM categorias WHERE slug = 'perifericos');
SET @sc_hw  = (SELECT id FROM categorias WHERE slug = 'hardware');
SET @sc_acs = (SELECT id FROM categorias WHERE slug = 'acessorios');
SET @sc_il  = (SELECT id FROM categorias WHERE slug = 'iluminacao');
SET @sc_net = (SELECT id FROM categorias WHERE slug = 'networking');
SET @sc_mob = (SELECT id FROM categorias WHERE slug = 'mobile');
SET @sc_mon = (SELECT id FROM categorias WHERE slug = 'monitores');
SET @sc_cad = (SELECT id FROM categorias WHERE slug = 'cadeiras-gaming');
SET @sc_str = (SELECT id FROM categorias WHERE slug = 'streaming');

INSERT INTO `subcategorias` (`categoria_id`, `titulo`, `slug`, `ordem`) VALUES
(@sc_per, 'Ratos',           'ratos',                   1),
(@sc_per, 'Teclados',        'teclados',                2),
(@sc_per, 'Headsets',        'headsets',                3),
(@sc_per, 'Tapetes',         'tapetes',                 4),
(@sc_per, 'Comandos',        'comandos',                5),
(@sc_hw,  'Processadores',   'processadores',           1),
(@sc_hw,  'Placas Gráficas', 'placas-graficas',         2),
(@sc_hw,  'Memória RAM',     'memoria-ram',             3),
(@sc_hw,  'Armazenamento',   'armazenamento',           4),
(@sc_hw,  'Placas-mãe',      'placas-mae',              5),
(@sc_acs, 'HUBs e Docking',  'hubs-docking',            1),
(@sc_acs, 'Suportes',        'suportes',                2),
(@sc_il,  'Fitas LED',       'fitas-led',               1),
(@sc_net, 'Routers',         'routers',                 1),
(@sc_net, 'Switches',        'switches',                2),
(@sc_mob, 'Carregadores',    'carregadores',            1),
(@sc_mon, 'Gaming',          'monitores-gaming',        1),
(@sc_mon, 'Office',          'monitores-office',        2),
(@sc_cad, 'Cadeiras',        'cadeiras',                1),
(@sc_str, 'Microfones',      'microfones',              1),
(@sc_str, 'Webcams',         'webcams',                 2),
(@sc_str, 'Controladores',   'controladores-streaming', 3),
(@sc_str, 'Iluminação',      'iluminacao-streaming',    4);

-- ── Imagens para produtos já existentes ──────────────────────
UPDATE produtos SET imagem_principal = 'produtos/teclado-gaming-rgb.jpg'       WHERE sku = 'HX-K100';
UPDATE produtos SET imagem_principal = 'produtos/rato-steelseries-rival.jpg'   WHERE sku = 'HX-M500';
UPDATE produtos SET imagem_principal = 'produtos/headset-gaming-71.jpg'        WHERE sku = 'HX-H300';
UPDATE produtos SET imagem_principal = 'produtos/tapete-corsair-mm350.jpg'     WHERE sku = 'TX-XL01';
UPDATE produtos SET imagem_principal = 'produtos/ssd-nvme-1tb.jpg'             WHERE sku = 'SAM-980P-1T';
UPDATE produtos SET imagem_principal = 'produtos/ram-kingston-fury.jpg'        WHERE sku = 'KF-DDR5-32';
UPDATE produtos SET imagem_principal = 'produtos/amd_radeon_rx7600xt.jpg'      WHERE sku = 'AMD-7600XT';
UPDATE produtos SET imagem_principal = 'produtos/hub-usbc-7em1.jpg'            WHERE sku = 'HUB-C7';
UPDATE produtos SET imagem_principal = 'produtos/suporte-duplo-monitor.jpg'    WHERE sku = 'SUP-DM2';
UPDATE produtos SET imagem_principal = 'produtos/led-strip-rgb-5m.jpg'         WHERE sku = 'GOV-LED5M';
UPDATE produtos SET imagem_principal = 'produtos/router-wifi6.jpg'             WHERE sku = 'TPL-AX3K';
UPDATE produtos SET imagem_principal = 'produtos/carregador-65w-gan.jpg'       WHERE sku = 'CHG-MAG15';
UPDATE produtos SET imagem_principal = 'produtos/teclado-logitech-gpro.jpg'    WHERE sku = 'LOG-MXKEYS';
UPDATE produtos SET imagem_principal = 'produtos/teclado-steelseries-apex.jpg' WHERE sku = 'RED-K552';
UPDATE produtos SET imagem_principal = 'produtos/teclado-keychron-k2.jpg'      WHERE sku = 'ANP-2-BT';
UPDATE produtos SET imagem_principal = 'produtos/rato-logitech-g502.jpg'       WHERE sku = 'LOG-G502X';
UPDATE produtos SET imagem_principal = 'produtos/rato-razer-deathadder.jpg'    WHERE sku = 'RZR-DAV3';
UPDATE produtos SET imagem_principal = 'produtos/cpu-amd-ryzen7.jpg'           WHERE sku = 'AMD-R7-97X';
UPDATE produtos SET imagem_principal = 'produtos/cooler-noctua-d15.jpg'        WHERE sku = 'ARC-F36';
UPDATE produtos SET imagem_principal = 'produtos/tapete-steelseries-qck.jpg'   WHERE sku = 'SS-QCKHVY';
UPDATE produtos SET imagem_principal = 'produtos/switch-gigabit-8p.jpg'        WHERE sku = 'TPL-SW8G';

-- ── Variáveis de categoria ────────────────────────────────────
SET @cat_per = (SELECT id FROM categorias WHERE slug = 'perifericos');
SET @cat_hw  = (SELECT id FROM categorias WHERE slug = 'hardware');
SET @cat_acs = (SELECT id FROM categorias WHERE slug = 'acessorios');
SET @cat_il  = (SELECT id FROM categorias WHERE slug = 'iluminacao');
SET @cat_net = (SELECT id FROM categorias WHERE slug = 'networking');
SET @cat_mon = (SELECT id FROM categorias WHERE slug = 'monitores');
SET @cat_cad = (SELECT id FROM categorias WHERE slug = 'cadeiras-gaming');
SET @cat_str = (SELECT id FROM categorias WHERE slug = 'streaming');

-- ── 28 novos produtos ─────────────────────────────────────────
INSERT INTO `produtos`
  (`categoria_id`, `titulo`, `slug`, `descricao`,
   `preco`, `preco_promo`, `promo_inicio`, `promo_fim`,
   `stock`, `stock_minimo`, `sku`, `imagem_principal`, `destaque`, `keywords`)
VALUES

-- Periféricos: Ratos
(@cat_per, 'Razer DeathAdder V3 HyperSpeed', 'razer-deathadder-v3-hyperspeed',
 'Rato gaming ergonómico ultraligeiro de 55g com tecnologia HyperSpeed Wireless a 2.4GHz. Sensor Focus Pro 30K DPI e switches optomecânicos Gen-3 com 90 milhões de cliques de durabilidade.',
 69.99, NULL, NULL, NULL, 30, 5, 'RZR-DA-V3-HS', 'produtos/razer_deathadder_v3_hyperspeed.webp', 0,
 'razer deathadder v3, rato gaming wireless, ultraligeiro, focus pro 30k, hyperspeed'),

(@cat_per, 'Razer Basilisk V3', 'razer-basilisk-v3',
 'Rato gaming ergonómico com scroll de inclinação HyperScroll Tilt, 11 botões programáveis e iluminação Chroma RGB de 11 zonas. Sensor Focus+ 26K DPI e switches ópticos de 3ª geração.',
 64.99, 54.99, '2026-05-01', '2026-06-30', 35, 5, 'RZR-BSL-V3', 'produtos/razer_basilisk_v3.png', 0,
 'razer basilisk v3, rato gaming, hyperscroll tilt, chroma rgb, 11 buttons, focus+'),

-- Periféricos: Teclados
(@cat_per, 'Corsair K95 RGB Platinum XT', 'corsair-k95-rgb-platinum-xt',
 'Teclado gaming mecânico premium com switches Cherry MX Speed, 6 teclas macro dedicadas e estrutura em alumínio anodizado. Iluminação RGB por tecla, passthrough USB 2.0 e media controls com disco de alumínio.',
 149.99, NULL, NULL, NULL, 15, 3, 'CRS-K95-RGB-XT', 'produtos/corsair_k95_rgb_platinum_xt.webp', 1,
 'corsair k95, teclado gaming mecanico, cherry mx speed, rgb, macro keys, aluminio'),

(@cat_per, 'SteelSeries Apex Pro TKL', 'steelseries-apex-pro-tkl',
 'Único teclado gaming com actuation ajustável por tecla de 0.1 a 4.0mm via switches OmniPoint magnéticos. Formato TKL compacto, display OLED integrado e polling rate de 8000Hz.',
 179.99, NULL, NULL, NULL, 12, 3, 'SS-APEX-PRO-TKL', 'produtos/steelseries_apex_pro_tkl.webp', 0,
 'steelseries apex pro tkl, teclado gaming, omnipoint, actuation adjustable, 8000hz, oled'),

(@cat_per, 'Logitech G915 TKL Wireless', 'logitech-g915-tkl-wireless',
 'Teclado gaming TKL wireless de perfil ultra-baixo com switches GL Linear. Tecnologia LIGHTSPEED e Bluetooth simultâneos, bateria até 40 horas e retroiluminação RGB por tecla.',
 159.99, NULL, NULL, NULL, 18, 3, 'LGT-G915-TKL-C', 'produtos/logitech_g915_tkl_carbon.png', 1,
 'logitech g915 tkl, teclado gaming wireless, lightspeed, gl switch, teclado slim, bluetooth'),

-- Periféricos: Headsets
(@cat_per, 'SteelSeries Arctis Nova Pro Wireless', 'steelseries-arctis-nova-pro-wireless',
 'Headset gaming premium com dual wireless simultâneo (2.4GHz + Bluetooth), Active Noise Cancellation e sistema de bateria hot-swap. Compatível com PC, PS4/PS5 e mobile ao mesmo tempo.',
 249.99, NULL, NULL, NULL, 10, 3, 'SS-ARCTIS-NOVA-PRO-W', 'produtos/steelseries_arctis_nova_pro_wireless_black.webp', 1,
 'steelseries arctis nova pro wireless, headset gaming, anc, noise cancelling, dual wireless, ps5'),

(@cat_per, 'HyperX Cloud III', 'hyperx-cloud-iii',
 'Headset gaming com drivers de 53mm DTS Headphone:X e almofadas memory foam ultra-confortáveis. Microfone cardióide destacável com cancelamento de ruído. Compatível com PC, PS, Xbox e Mobile via 3.5mm.',
 99.99, 89.99, '2026-05-01', '2026-06-30', 20, 5, 'HPX-CLOUD-III-BLK', 'produtos/hyperx_cloud_iii_black.jpg', 0,
 'hyperx cloud iii, headset gaming, 53mm drivers, memory foam, multiplatform, dts'),

(@cat_per, 'Logitech G733 Wireless', 'logitech-g733-wireless',
 'Headset gaming wireless LIGHTSPEED com drivers PRO-G e microfone Blue VO!CE com 6 filtros de voz ajustáveis. Bateria até 29 horas e design colorido leve.',
 119.99, NULL, NULL, NULL, 20, 5, 'LGT-G733-BLK', 'produtos/logitech_g733.jpg', 0,
 'logitech g733, headset gaming wireless, lightspeed, blue voice, colorido, preto'),

-- Periféricos: Comandos
(@cat_per, 'Xbox Wireless Controller Carbon Black', 'xbox-wireless-controller-carbon-black',
 'Comando oficial Xbox com textured grip nas zonas de agarre, botão Share dedicado e conector 3.5mm para headset. Compatível com Xbox Series X|S, Xbox One, Windows 10/11 e Android via Bluetooth.',
 59.99, NULL, NULL, NULL, 40, 10, 'XBX-CTRL-CB-2021', 'produtos/xbox_controller_carbon_black.jpg', 0,
 'xbox wireless controller, comando xbox, carbon black, series x, windows 11, bluetooth'),

(@cat_per, 'Sony DualSense Wireless', 'sony-dualsense-wireless',
 'Comando PS5 com gatilhos adaptativos de força variável e feedback háptico de alta definição. Microfone integrado, botão Create e touchpad capacitivo. A experiência definitiva de PS5.',
 69.99, NULL, NULL, NULL, 35, 10, 'SNY-DUALSENSE-WHT', 'produtos/sony_dualsense_white.jpg', 0,
 'sony dualsense, comando ps5, haptic feedback, adaptive triggers, ps5 controller, white'),

-- Hardware: GPUs
(@cat_hw, 'ASUS ROG Strix RTX 4060 Ti OC 8GB', 'asus-rog-strix-rtx-4060-ti-oc-8gb',
 'Placa gráfica NVIDIA RTX 4060 Ti 8GB GDDR6 com design ROG STRIX Triple-Fan e Aura Sync RGB. DLSS 3, ray tracing e clock boost de 2595 MHz. Ideal para 1080p e 1440p gaming.',
 399.99, 369.99, '2026-05-01', '2026-06-30', 8, 2, 'ASU-ROG-RTX4060TI-O8G', 'produtos/asus_rog_rtx4060ti.png', 1,
 'rtx 4060 ti, gpu gaming, asus rog strix, dlss 3, ray tracing, nvidia geforce, 8gb gddr6'),

-- Hardware: CPUs
(@cat_hw, 'AMD Ryzen 7 7700X', 'amd-ryzen-7-7700x',
 'Processador AMD Ryzen 7 7700X com 8-core/16-thread e arquitectura Zen 4 no socket AM5. Frequências Base 4.5GHz / Boost 5.4GHz. TDP 105W com suporte nativo a DDR5 e PCIe 5.0.',
 289.99, NULL, NULL, NULL, 15, 3, 'AMD-R7-7700X', 'produtos/amd_ryzen7_7700x.jpg', 0,
 'ryzen 7 7700x, processador amd, am5, zen 4, ddr5, 8-core, pcie 5'),

(@cat_hw, 'Intel Core i5-14600K', 'intel-core-i5-14600k',
 'Processador Intel Core i5-14600K com 14-core (6P+8E) e Turbo Boost até 5.3GHz. Desbloqueado para overclock. Suporta DDR5 e DDR4 na plataforma LGA1700 (Raptor Lake Refresh).',
 269.99, NULL, NULL, NULL, 15, 3, 'INT-I5-14600K', 'produtos/intel_i5_14600k.jpg', 1,
 'intel i5 14600k, processador intel, lga1700, overclock, raptor lake refresh, ddr5'),

-- Hardware: SSDs
(@cat_hw, 'Samsung 980 Pro 2TB NVMe PCIe 4.0', 'samsung-980-pro-2tb-nvme',
 'SSD NVMe PCIe 4.0 M.2 2280 com velocidade de leitura até 7000 MB/s e escrita até 6900 MB/s. 2TB para jogos e criação de conteúdo com protecção AES 256-bit.',
 149.99, 129.99, '2026-05-01', '2026-06-30', 20, 5, 'SAM-980PRO-2TB', 'produtos/samsung_980_pro_2tb.jpg', 1,
 'samsung 980 pro, ssd nvme, pcie 4.0, m.2, 2tb, 7000mbs, velocidade'),

(@cat_hw, 'WD Black SN850X 1TB NVMe PCIe 4.0', 'wd-black-sn850x-1tb-nvme',
 'SSD gaming NVMe PCIe 4.0 M.2 com leitura até 7300 MB/s e Game Mode 2.0. Optimizado para PS5 e PC gaming. Disponível com heatsink opcional.',
 99.99, NULL, NULL, NULL, 25, 5, 'WD-SN850X-1TB', 'produtos/wd_black_sn850x_1tb.jpg', 0,
 'wd black sn850x, ssd nvme, pcie 4, 1tb, gaming, ps5 compatible, 7300mbs'),

-- Hardware: RAM
(@cat_hw, 'Corsair Vengeance RGB DDR5 32GB 5600MHz', 'corsair-vengeance-rgb-ddr5-32gb-5600mhz',
 'Kit de memória DDR5 32GB (2×16GB) a 5600MHz CL36 com iluminação RGB individual por módulo e perfis XMP 3.0 para overclock plug-and-play. Compatível com Intel e AMD AM5.',
 94.99, NULL, NULL, NULL, 22, 5, 'CRS-CMH32GX5M2B5600C36', 'produtos/corsair_vengeance_rgb_ddr5_32gb_black.webp', 0,
 'corsair vengeance ddr5, ram 32gb, ddr5 5600mhz, rgb, xmp 3, am5, intel'),

-- Hardware: Placas-mãe
(@cat_hw, 'ASUS ROG Strix B650E-F Gaming WiFi', 'asus-rog-strix-b650e-f-gaming-wifi',
 'Placa-mãe AMD AM5 com chipset B650E, WiFi 6E e PCIe 5.0 M.2. Suporta Ryzen 7000 com 4 DIMM DDR5 até 6400MHz+. 2.5G LAN, VRM robusto para OC e Aura Sync RGB.',
 279.99, NULL, NULL, NULL, 8, 2, 'ASU-ROG-B650E-F-WIFI', 'produtos/asus_rog_b650e_f_gaming_wifi.png', 0,
 'asus rog b650e-f, placa mae am5, b650e, wifi 6e, pcie 5.0, ryzen 7000, ddr5'),

-- Acessórios
(@cat_acs, 'Corsair MM700 RGB Extended 930×400mm', 'corsair-mm700-rgb-extended',
 'Tapete gaming XL (930×400×4mm) com iluminação Corsair iCUE RGB perimetral de 12 zonas, superfície de controlo optimizada para baixo e médio DPI e base de borracha antiderrapante.',
 54.99, NULL, NULL, NULL, 30, 5, 'CRS-MM700-RGB-3XL', 'produtos/corsair_mm700_rgb_extended.webp', 0,
 'corsair mm700, tapete gaming, mousepad xl, rgb, 930mm, gaming desk mat'),

-- Iluminação
(@cat_il, 'Govee Smart LED Strip RGBIC 5m', 'govee-smart-led-strip-rgbic-5m',
 'Fita LED RGBIC 5m com cores independentes em cada segmento para efeitos gradiente e arco-íris. Controlo por app Govee Home, compatível com Alexa, Google Home e Matter.',
 24.99, NULL, NULL, NULL, 50, 10, 'GOV-H61B6-5M', 'produtos/govee_rgbic_led_strip.png', 0,
 'govee led, fita led rgb, rgbic, smart home, alexa, google home, gaming room setup'),

-- Networking
(@cat_net, 'ASUS RT-AX88U Pro AX6000', 'asus-rt-ax88u-pro-ax6000',
 'Router WiFi 6 AX6000 dual-band com processador quad-core 1.8GHz, 8 portas Gigabit LAN e AiProtection Pro (TrendMicro). OFDMA e MU-MIMO para redes de alta densidade e gaming.',
 219.99, NULL, NULL, NULL, 12, 3, 'ASU-RT-AX88U-PRO', 'produtos/asus_rt_ax88u_pro.jpg', 1,
 'asus rt-ax88u pro, router wifi 6, ax6000, gaming router, aiprotection, 8-port gigabit'),

(@cat_net, 'TP-Link Archer AX6000', 'tplink-archer-ax6000',
 'Router WiFi 6 AX6000 com processador Intel 1.8GHz quad-core e 8 portas Gigabit. OFDMA bidirecional, 4 antenas de alta potência e OneMesh para expandir a rede em malha.',
 184.99, NULL, NULL, NULL, 15, 3, 'TPL-ARCHER-AX6000', 'produtos/router-wifi6.jpg', 0,
 'tp-link archer ax6000, router wifi 6, ax6000, gigabit, onemesh, intel cpu'),

-- Monitores
(@cat_mon, 'LG 27GP950-B UltraGear 4K Nano IPS 144Hz', 'lg-27gp950b-ultragear-4k-nano-ips-144hz',
 'Monitor gaming 27" 4K UHD Nano IPS a 144Hz (160Hz overclocked) com 1ms GTG. HDMI 2.1, DisplayPort 1.4, HDR 600, 98% DCI-P3. Certificado G-Sync e FreeSync Premium Pro.',
 549.99, NULL, NULL, NULL, 8, 2, 'LG-27GP950B', 'produtos/lg_27gp950b_ultragear_4k.jpg', 1,
 'lg 27gp950, monitor 4k gaming, 144hz, hdmi 2.1, freesync, g-sync, nano ips, hdr 600'),

(@cat_mon, 'Samsung Odyssey G7 32" QLED 1440p 240Hz', 'samsung-odyssey-g7-32-qled-1440p-240hz',
 'Monitor gaming curvo 32" QLED a 2560×1440p / 240Hz com curvatura 1000R e 1ms GTG. DisplayHDR 600, G-Sync Compatible, FreeSync Premium Pro. Design sem encadear com ajuste completo.',
 499.99, 449.99, '2026-05-01', '2026-06-30', 10, 2, 'SAM-ODY-G7-32', 'produtos/samsung_odyssey_g7_32.jpg', 0,
 'samsung odyssey g7, monitor gaming curvo, 1440p 240hz, qled, freesync, hdr600, 1000r'),

-- Cadeiras Gaming
(@cat_cad, 'Secretlab TITAN Evo 2022', 'secretlab-titan-evo-2022',
 'Cadeira gaming topo de gama com estofamento NEO Hybrid Leatherette, lombares magnéticas 4-way L-ADAPT e apoios de braços 4D. Estrutura em aço com pistão de gás Classe 4. Aprovada por fisioterapeutas.',
 449.99, NULL, NULL, NULL, 5, 2, 'SL-TITAN-EVO-2022-BLK', 'produtos/secretlab_titan_evo_2022_black.jpg', 0,
 'secretlab titan evo, cadeira gaming, gaming chair, lombar 4-way, 4d armrest, neo leatherette'),

-- Streaming
(@cat_str, 'Elgato Stream Deck MK.2', 'elgato-stream-deck-mk2',
 'Painel de controlo para streaming com 15 teclas LCD personalizáveis. Automatiza OBS Studio, Twitch, YouTube, Spotify e centenas de apps via plugins. Inclui suporte ajustável.',
 149.99, NULL, NULL, NULL, 15, 3, 'ELG-STREAM-DECK-MK2', 'produtos/elgato_stream_deck_mk2.jpg', 1,
 'elgato stream deck mk2, painel streaming, obs control, twitch, youtube, lcd keys, plugins'),

(@cat_str, 'Razer Seiren V3 Mini', 'razer-seiren-v3-mini',
 'Microfone USB compacto com cápsula de 25mm em padrão cardióide. Plug-and-play sem drivers, controlo de ganho e botão mute táctil com LED de estado. Ideal para streaming e calls.',
 49.99, NULL, NULL, NULL, 25, 5, 'RZR-SEIREN-V3-MINI', 'produtos/razer_seiren_v3_mini.webp', 0,
 'razer seiren v3 mini, microfone streaming, usb mic, cardioide, plug and play, gaming mic'),

(@cat_str, 'Logitech Brio 4K Ultra HD Webcam', 'logitech-brio-4k-ultra-hd-webcam',
 'Webcam 4K Ultra HD com HDR e autofoco RightLight 3. Campo de visão ajustável 65°/78°/90°, microfone stereo com supressão de ruído e compatibilidade com Windows Hello.',
 169.99, NULL, NULL, NULL, 18, 3, 'LGT-BRIO-4K-960', 'produtos/logitech_brio_4k.png', 1,
 'logitech brio 4k, webcam, 4k streaming, hdr, rightlight, autofocus, windows hello'),

(@cat_str, 'Elgato Key Light Air', 'elgato-key-light-air',
 'Painel LED de estúdio com 1400 lúmenes e temperatura de cor ajustável de 2900K a 7000K para streaming e videochamadas. Controlo via app Elgato Control Center e compatível com Stream Deck.',
 84.99, NULL, NULL, NULL, 20, 5, 'ELG-KEY-LIGHT-AIR', 'produtos/elgato_key_light_air.jpg', 0,
 'elgato key light air, luz streaming, studio light, led panel, temperatura cor, stream deck');

-- ── Marca + Subcategoria + Specs rápidas + Etiqueta energética ─
SET @sub_ratos    = (SELECT id FROM subcategorias WHERE slug = 'ratos');
SET @sub_teclados = (SELECT id FROM subcategorias WHERE slug = 'teclados');
SET @sub_headsets = (SELECT id FROM subcategorias WHERE slug = 'headsets');
SET @sub_tapetes  = (SELECT id FROM subcategorias WHERE slug = 'tapetes');
SET @sub_comandos = (SELECT id FROM subcategorias WHERE slug = 'comandos');
SET @sub_cpu      = (SELECT id FROM subcategorias WHERE slug = 'processadores');
SET @sub_gpu      = (SELECT id FROM subcategorias WHERE slug = 'placas-graficas');
SET @sub_ram      = (SELECT id FROM subcategorias WHERE slug = 'memoria-ram');
SET @sub_ssd      = (SELECT id FROM subcategorias WHERE slug = 'armazenamento');
SET @sub_mobmae   = (SELECT id FROM subcategorias WHERE slug = 'placas-mae');
SET @sub_hubs     = (SELECT id FROM subcategorias WHERE slug = 'hubs-docking');
SET @sub_suportes = (SELECT id FROM subcategorias WHERE slug = 'suportes');
SET @sub_fitas    = (SELECT id FROM subcategorias WHERE slug = 'fitas-led');
SET @sub_routers  = (SELECT id FROM subcategorias WHERE slug = 'routers');
SET @sub_carregs  = (SELECT id FROM subcategorias WHERE slug = 'carregadores');
SET @sub_mon_gam  = (SELECT id FROM subcategorias WHERE slug = 'monitores-gaming');
SET @sub_cadeiras = (SELECT id FROM subcategorias WHERE slug = 'cadeiras');
SET @sub_mics     = (SELECT id FROM subcategorias WHERE slug = 'microfones');
SET @sub_webcams  = (SELECT id FROM subcategorias WHERE slug = 'webcams');
SET @sub_ctrl_str = (SELECT id FROM subcategorias WHERE slug = 'controladores-streaming');
SET @sub_il_str   = (SELECT id FROM subcategorias WHERE slug = 'iluminacao-streaming');

-- Produtos — subcategoria + especificacoes_mini + marca_id via JOIN com marcas
-- Produtos base
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HEXCORE'),     subcategoria_id=@sub_teclados, especificacoes_mini='Layout PT · Mecânico · Cherry MX Red · RGB por Tecla · USB-C · Full Size'                                                    WHERE sku='HX-K100';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HEXCORE'),     subcategoria_id=@sub_ratos,    especificacoes_mini='Sensor Óptico 16000 DPI · 7 Botões · Peso Ajustável 120g · Cabo Trançado 1,8m'                                               WHERE sku='HX-M500';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HEXCORE'),     subcategoria_id=@sub_headsets, especificacoes_mini='Surround 7.1 · Drivers 50mm · Microfone c/ Cancelamento Ruído · Memory Foam · PC + Consolas'                                 WHERE sku='HX-H300';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HEXCORE'),     subcategoria_id=@sub_tapetes,  especificacoes_mini='900×400mm · Superfície Tecido Alta Velocidade · Base Antiderrapante · Bordas Cosidas'                                        WHERE sku='TX-XL01';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Samsung'),     subcategoria_id=@sub_ssd,      especificacoes_mini='NVMe PCIe 4.0 · M.2 2280 · 1 TB · Leitura 7.000 MB/s · Escrita 5.000 MB/s · Dissipador Incluído'                           WHERE sku='SAM-980P-1T';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Kingston'),    subcategoria_id=@sub_ram,      especificacoes_mini='DDR5 · 32 GB (2×16 GB) · 5200 MHz · CL40 · XMP 3.0 · Low Profile'                                                          WHERE sku='KF-DDR5-32';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='AMD'),         subcategoria_id=@sub_gpu,      especificacoes_mini='AMD Radeon RX 7600 XT · 16 GB GDDR6 · RDNA 3 · PCIe 4.0 · Ray Tracing · FSR 3 · 1080p/1440p'                               WHERE sku='AMD-7600XT';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HEXCORE'),     subcategoria_id=@sub_hubs,     especificacoes_mini='HDMI 4K@60Hz · 2× USB-A 3.0 · USB-C PD 100W · SD/microSD · RJ45 Gigabit'                                                   WHERE sku='HUB-C7';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HEXCORE'),     subcategoria_id=@sub_suportes, especificacoes_mini='2 Monitores até 32" · Braços Articulados 360° · Peso Máx. 9kg · Fixação Mesa/Garra'                                        WHERE sku='SUP-DM2';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Govee'),       subcategoria_id=@sub_fitas,    especificacoes_mini='RGBIC · 5m · App + Alexa + Google Home · Sincronização Musical · Segmentação Individual'                                     WHERE sku='GOV-LED5M';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='TP-Link'),     subcategoria_id=@sub_routers,  especificacoes_mini='WiFi 6 AX3000 · Dual Band · 4 Antenas · MU-MIMO 4×4 · Cobertura 200m²'                                                     WHERE sku='TPL-AX3K';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HEXCORE'),     subcategoria_id=@sub_carregs,  especificacoes_mini='Qi2/MagSafe · 15W · Suporte Mesa Ângulo Ajustável · iPhone 12+ · AirPods · Apple Watch'                                    WHERE sku='CHG-MAG15';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Logitech'),    subcategoria_id=@sub_teclados, especificacoes_mini='Sem Fios · Multi-Device 3 Dispositivos · Retroiluminação Adaptativa · Bateria 10 dias · Silencioso'                         WHERE sku='LOG-MXKEYS';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Redragon'),    subcategoria_id=@sub_teclados, especificacoes_mini='TKL 80% · Switches Outemu Blue · Retroiluminação Vermelha · Chassis Alumínio · USB'                                         WHERE sku='RED-K552';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Anne Pro'),    subcategoria_id=@sub_teclados, especificacoes_mini='65% · Bluetooth 5.0 + USB-C · Switches Gateron · Bateria 1900mAh · Programável'                                            WHERE sku='ANP-2-BT';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Logitech'),    subcategoria_id=@sub_ratos,    especificacoes_mini='Sensor HERO 25K · Sem Fios LIGHTSPEED · 13 Botões · LIGHTFORCE Switches · Bateria 130h · RGB'                               WHERE sku='LOG-G502X';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Razer'),       subcategoria_id=@sub_ratos,    especificacoes_mini='Sensor Focus Pro 30K · Com Fio · 59g · Switches Ópticos Gen-3 · SpeedFlex Cable · Ergonómico'                               WHERE sku='RZR-DAV3';
-- Produtos novos (seed)
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Razer'),       subcategoria_id=@sub_ratos,    especificacoes_mini='Sensor Focus Pro 30K · Sem Fios 2.4GHz · 55g · Switches Optomecânicos · Bateria 300h'                                       WHERE sku='RZR-DA-V3-HS';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Razer'),       subcategoria_id=@sub_ratos,    especificacoes_mini='Sensor Focus+ 26K · Com Fio · HyperScroll Tilt · 11 Botões · RGB 11 Zonas · Switches Ópticos Gen-3'                        WHERE sku='RZR-BSL-V3';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Corsair'),     subcategoria_id=@sub_teclados, especificacoes_mini='Cherry MX Speed · Full Size · 6 Teclas Macro · Alumínio · USB Passthrough · RGB por Tecla'                                  WHERE sku='CRS-K95-RGB-XT';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='SteelSeries'), subcategoria_id=@sub_teclados, especificacoes_mini='OmniPoint Magnéticos · TKL 80% · Actuation 0,1–4,0mm · 8000 Hz · Display OLED · Alumínio'                                  WHERE sku='SS-APEX-PRO-TKL';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Logitech'),    subcategoria_id=@sub_teclados, especificacoes_mini='GL Linear · TKL 80% · LIGHTSPEED + Bluetooth · Bateria 40h · Perfil Ultra-Baixo · RGB'                                     WHERE sku='LGT-G915-TKL-C';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='SteelSeries'), subcategoria_id=@sub_headsets, especificacoes_mini='Dual Wireless 2.4GHz + BT · ANC · Hot-Swap Battery · Hi-Res · PC + PS5 + Mobile'                                          WHERE sku='SS-ARCTIS-NOVA-PRO-W';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='HyperX'),      subcategoria_id=@sub_headsets, especificacoes_mini='Drivers 53mm · DTS Headphone:X · Memory Foam · 3.5mm · Microfone Cardióide Destacável'                                     WHERE sku='HPX-CLOUD-III-BLK';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Logitech'),    subcategoria_id=@sub_headsets, especificacoes_mini='LIGHTSPEED Wireless · PRO-G Drivers · Blue VO!CE · Bateria 29h · Multi-Color'                                              WHERE sku='LGT-G733-BLK';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Microsoft'),   subcategoria_id=@sub_comandos, especificacoes_mini='Bluetooth · Textured Grip · Botão Share · Jack 3.5mm · Xbox Series X|S + Xbox One + PC'                                    WHERE sku='XBX-CTRL-CB-2021';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Sony'),        subcategoria_id=@sub_comandos, especificacoes_mini='Gatilhos Adaptativos · Haptic Feedback · Microfone Integrado · Touchpad · Botão Create · PS5'                              WHERE sku='SNY-DUALSENSE-WHT';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='ASUS'),        subcategoria_id=@sub_gpu,      especificacoes_mini='NVIDIA RTX 4060 Ti · 8 GB GDDR6 · 4352 CUDA Cores · DLSS 3 · PCIe 4.0 · Boost 2595 MHz · RGB'                             WHERE sku='ASU-ROG-RTX4060TI-O8G';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='AMD'),         subcategoria_id=@sub_cpu,      especificacoes_mini='8-Core / 16-Thread · Zen 4 · AM5 · Base 4,5 GHz / Boost 5,4 GHz · TDP 105W · DDR5 · PCIe 5.0'                             WHERE sku='AMD-R7-7700X';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Intel'),       subcategoria_id=@sub_cpu,      especificacoes_mini='14-Core (6P+8E) · LGA1700 · Base 3,5 GHz / Boost 5,3 GHz · TDP 125W · DDR5/DDR4 · OC Desbloqueado'                       WHERE sku='INT-I5-14600K';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Samsung'),     subcategoria_id=@sub_ssd,      especificacoes_mini='NVMe PCIe 4.0 · M.2 2280 · 2 TB · Leitura 7.000 MB/s · Escrita 6.900 MB/s · AES 256-bit'                                  WHERE sku='SAM-980PRO-2TB';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='WD'),          subcategoria_id=@sub_ssd,      especificacoes_mini='NVMe PCIe 4.0 · M.2 2280 · 1 TB · Leitura 7.300 MB/s · Escrita 6.300 MB/s · Game Mode 2.0 · PS5'                         WHERE sku='WD-SN850X-1TB';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Corsair'),     subcategoria_id=@sub_ram,      especificacoes_mini='DDR5 · 32 GB (2×16 GB) · 5600 MHz · CL36 · XMP 3.0 · RGB por Módulo · AM5 + Intel'                                        WHERE sku='CRS-CMH32GX5M2B5600C36';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='ASUS'),        subcategoria_id=@sub_mobmae,   especificacoes_mini='AM5 · B650E · WiFi 6E · PCIe 5.0 M.2 · DDR5 · 2.5G LAN · 4 DIMM · Aura Sync RGB'                                         WHERE sku='ASU-ROG-B650E-F-WIFI';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Corsair'),     subcategoria_id=@sub_tapetes,  especificacoes_mini='930×400×4mm · RGB Perimetral 12 Zonas · Superfície Controlo · Borracha Antiderrapante'                                     WHERE sku='CRS-MM700-RGB-3XL';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Govee'),       subcategoria_id=@sub_fitas,    especificacoes_mini='RGBIC · 5m · Cores Independentes por Segmento · App + Alexa + Google Home + Matter'                                        WHERE sku='GOV-H61B6-5M';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='ASUS'),        subcategoria_id=@sub_routers,  especificacoes_mini='WiFi 6 AX6000 · Dual Band · Quad-Core 1,8GHz · 8 Portas Gigabit · AiProtection Pro · MU-MIMO'                             WHERE sku='ASU-RT-AX88U-PRO';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='TP-Link'),     subcategoria_id=@sub_routers,  especificacoes_mini='WiFi 6 AX6000 · Dual Band · Intel 1,8GHz · 8 Portas Gigabit · OFDMA · OneMesh'                                            WHERE sku='TPL-ARCHER-AX6000';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='LG'),          subcategoria_id=@sub_mon_gam,  especificacoes_mini='27" · Nano IPS · 4K 3840×2160 · 144Hz (160Hz OC) · 1ms GTG · HDMI 2.1 · G-Sync · HDR 600',  energia_classe='E', energia_kwh=51.0 WHERE sku='LG-27GP950B';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Samsung'),     subcategoria_id=@sub_mon_gam,  especificacoes_mini='32" · QLED · 2560×1440 · 240Hz · 1ms GTG · DisplayHDR 600 · 1000R · FreeSync Premium Pro', energia_classe='F', energia_kwh=68.0 WHERE sku='SAM-ODY-G7-32';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Secretlab'),   subcategoria_id=@sub_cadeiras, especificacoes_mini='NEO Hybrid Leatherette · Lombares Magnéticas 4-Way · Braços 4D · Aço · Pistão Classe 4'                                    WHERE sku='SL-TITAN-EVO-2022-BLK';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Elgato'),      subcategoria_id=@sub_ctrl_str, especificacoes_mini='15 Teclas LCD · USB-A · Suporte Ajustável · PC/Mac · Plugins Ilimitados · OBS + Twitch'                                    WHERE sku='ELG-STREAM-DECK-MK2';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Razer'),       subcategoria_id=@sub_mics,     especificacoes_mini='USB · Cardióide 25mm · Plug & Play · Controlo Ganho · Mute Táctil · LED Estado'                                            WHERE sku='RZR-SEIREN-V3-MINI';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Logitech'),    subcategoria_id=@sub_webcams,  especificacoes_mini='4K Ultra HD · HDR · RightLight 3 · FOV 65°/78°/90° · Stereo Mic · Windows Hello · USB-A'                                  WHERE sku='LGT-BRIO-4K-960';
UPDATE produtos SET marca_id=(SELECT id FROM marcas WHERE nome='Elgato'),      subcategoria_id=@sub_il_str,   especificacoes_mini='1400 lm · 2900K–7000K · App Control Center · Stream Deck Compatível · WiFi · Suporte Ajustável'                           WHERE sku='ELG-KEY-LIGHT-AIR';

-- ── Especificações detalhadas (tab Especificações na página do produto) ──
INSERT INTO `produto_especificacoes` (`produto_id`, `grupo`, `chave`, `valor`, `ordem`) VALUES
-- LG 27GP950-B UltraGear 4K
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Tamanho',              '27" (68,6 cm)',          1),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Painel',               'Nano IPS',              2),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Resolução',            '3840×2160 (4K UHD)',    3),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Taxa de Atualização',  '144 Hz (160 Hz OC)',    4),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Tempo de Resposta',    '1 ms GTG',              5),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Brilho',               '400 cd/m² (HDR 600)',   6),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Contraste',            '1000:1',                7),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'Espaço de Cor',        '98% DCI-P3',            8),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ecrã',          'HDR',                  'VESA DisplayHDR 600',   9),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Conectividade', 'HDMI',                 '2× HDMI 2.1',          10),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Conectividade', 'DisplayPort',          '1× DP 1.4',            11),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Conectividade', 'USB Hub',              '2× USB-A 3.0',         12),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Sincronização', 'FreeSync',             'FreeSync Premium Pro', 13),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Sincronização', 'G-Sync',               'G-Sync Compatible',    14),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ergonomia',     'Ajuste Altura',        'Sim (130mm)',          15),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Ergonomia',     'Suporte VESA',         '100×100mm',            16),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Energia',       'Consumo Típico',       '51W',                  17),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Energia',       'Classe Energética',    'E',                    18),
((SELECT id FROM produtos WHERE sku='LG-27GP950B'), 'Energia',       'Consumo Anual',        '51 kWh',               19),
-- Samsung Odyssey G7 32"
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'Tamanho',             '32" (80 cm)',          1),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'Painel',              'QLED VA Curvo',        2),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'Resolução',           '2560×1440 (QHD)',      3),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'Taxa de Atualização', '240 Hz',               4),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'Tempo de Resposta',   '1 ms GTG',             5),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'Brilho',              '600 cd/m²',            6),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'Curvatura',           '1000R',                7),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ecrã',          'HDR',                 'DisplayHDR 600',       8),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Conectividade', 'HDMI',                '1× HDMI 2.1',          9),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Conectividade', 'DisplayPort',         '1× DP 1.4',           10),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Sincronização', 'FreeSync',            'FreeSync Premium Pro', 11),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Sincronização', 'G-Sync',              'G-Sync Compatible',   12),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Ergonomia',     'Suporte VESA',        '100×100mm',           13),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Energia',       'Consumo Típico',      '68W',                 14),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Energia',       'Classe Energética',   'F',                   15),
((SELECT id FROM produtos WHERE sku='SAM-ODY-G7-32'), 'Energia',       'Consumo Anual',       '68 kWh',              16),
-- AMD Ryzen 7 7700X
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'Cores / Threads',      '8-Core / 16-Thread',    1),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'Arquitectura',         'Zen 4 (TSMC 5nm)',     2),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'Socket',               'AM5',                   3),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'Frequência Base',      '4,5 GHz',               4),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'Frequência Boost',     '5,4 GHz',               5),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'Cache L2',             '8 MB',                  6),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'Cache L3',             '32 MB',                 7),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Processador', 'TDP',                  '105W',                  8),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Memória',     'Tipo de RAM',          'DDR5',                  9),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Expansão',    'Interface PCIe',       'PCIe 5.0',             10),
((SELECT id FROM produtos WHERE sku='AMD-R7-7700X'), 'Gráficos',    'GPU Integrada',        'Radeon 760M',          11),
-- Intel Core i5-14600K
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Processador', 'Cores / Threads',     '14-Core / 20-Thread',   1),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Processador', 'Arquitectura',        'Raptor Lake Refresh',   2),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Processador', 'Socket',              'LGA1700',               3),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Processador', 'Frequência Base',     '3,5 GHz',               4),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Processador', 'Frequência Boost',    '5,3 GHz',               5),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Processador', 'Cache L3',            '24 MB',                 6),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Processador', 'TDP',                 '125W (PBP)',            7),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Memória',     'Tipo de RAM',         'DDR5 / DDR4',           8),
((SELECT id FROM produtos WHERE sku='INT-I5-14600K'), 'Expansão',    'Overclock',           'Desbloqueado',          9),
-- ASUS ROG Strix RTX 4060 Ti
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'GPU',          'Chip',           'NVIDIA RTX 4060 Ti',      1),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'GPU',          'CUDA Cores',     '4352',                    2),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'GPU',          'Clock Boost',    '2595 MHz',                3),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Memória',      'VRAM',           '8 GB GDDR6',              4),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Memória',      'Interface',      '128-bit',                 5),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Expansão',     'Interface',      'PCIe 4.0 ×16',            6),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Tecnologia',   'DLSS',           'DLSS 3',                  7),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Tecnologia',   'Ray Tracing',    '3ª Geração',              8),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Conectividade','Saídas Vídeo',   '3× DP 1.4a + HDMI 2.1',  9),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Arrefecimento','Ventoinhas',     'Triple Fan ROG STRIX',   10),
((SELECT id FROM produtos WHERE sku='ASU-ROG-RTX4060TI-O8G'), 'Arrefecimento','Comprimento',    '336mm',                  11);

-- ============================================================
-- Fase 2: Sistema de catálogo de reparações
-- ============================================================

CREATE TABLE IF NOT EXISTS reparacao_tipos (
  id    INT AUTO_INCREMENT PRIMARY KEY,
  nome  VARCHAR(100) NOT NULL,
  ordem INT NOT NULL DEFAULT 0,
  ativo TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS reparacao_marcas (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  tipo_id INT NOT NULL,
  nome    VARCHAR(100) NOT NULL,
  ordem   INT NOT NULL DEFAULT 0,
  ativo   TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (tipo_id) REFERENCES reparacao_tipos(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS reparacao_modelos (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  marca_id INT NOT NULL,
  nome     VARCHAR(100) NOT NULL,
  ordem    INT NOT NULL DEFAULT 0,
  ativo    TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (marca_id) REFERENCES reparacao_marcas(id) ON DELETE CASCADE
);

INSERT INTO reparacao_tipos (nome, ordem) VALUES
  ('Smartphone',              1),
  ('Tablet',                  2),
  ('Consola',                 3),
  ('Computador portátil',     4),
  ('Computador de secretária',5),
  ('Impressora',              6),
  ('Monitor',                 7);

-- Smartphone
INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES
  (1,'Apple',1),(1,'Samsung',2),(1,'Xiaomi',3),(1,'Huawei',4),(1,'OnePlus',5),(1,'Google',6),(1,'Outro',99);
-- Tablet
INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES
  (2,'Apple',1),(2,'Samsung',2),(2,'Lenovo',3),(2,'Huawei',4),(2,'Outro',99);
-- Consola
INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES
  (3,'Sony',1),(3,'Microsoft',2),(3,'Nintendo',3),(3,'Outro',99);
-- Computador portátil
INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES
  (4,'Asus',1),(4,'Lenovo',2),(4,'HP',3),(4,'Dell',4),(4,'Acer',5),(4,'Apple',6),(4,'MSI',7),(4,'Outro',99);
-- Computador de secretária
INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES
  (5,'Asus',1),(5,'HP',2),(5,'Dell',3),(5,'Lenovo',4),(5,'Outro',99);
-- Impressora
INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES
  (6,'HP',1),(6,'Canon',2),(6,'Epson',3),(6,'Brother',4),(6,'Outro',99);
-- Monitor
INSERT INTO reparacao_marcas (tipo_id, nome, ordem) VALUES
  (7,'Samsung',1),(7,'LG',2),(7,'Asus',3),(7,'AOC',4),(7,'Dell',5),(7,'BenQ',6),(7,'Outro',99);

-- Sony (Consola)
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'PlayStation 3',1 FROM reparacao_marcas WHERE nome='Sony' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'PlayStation 4',2 FROM reparacao_marcas WHERE nome='Sony' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'PlayStation 4 Pro',3 FROM reparacao_marcas WHERE nome='Sony' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'PlayStation 5',4 FROM reparacao_marcas WHERE nome='Sony' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'PlayStation 5 Slim',5 FROM reparacao_marcas WHERE nome='Sony' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');

-- Microsoft (Consola)
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Xbox 360',1 FROM reparacao_marcas WHERE nome='Microsoft' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Xbox One',2 FROM reparacao_marcas WHERE nome='Microsoft' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Xbox One X',3 FROM reparacao_marcas WHERE nome='Microsoft' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Xbox Series S',4 FROM reparacao_marcas WHERE nome='Microsoft' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Xbox Series X',5 FROM reparacao_marcas WHERE nome='Microsoft' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');

-- Nintendo (Consola)
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'DS / DSi',1 FROM reparacao_marcas WHERE nome='Nintendo' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'3DS / 3DS XL',2 FROM reparacao_marcas WHERE nome='Nintendo' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Wii',3 FROM reparacao_marcas WHERE nome='Nintendo' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Wii U',4 FROM reparacao_marcas WHERE nome='Nintendo' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Switch',5 FROM reparacao_marcas WHERE nome='Nintendo' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Switch Lite',6 FROM reparacao_marcas WHERE nome='Nintendo' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Switch OLED',7 FROM reparacao_marcas WHERE nome='Nintendo' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Consola');

-- Apple (Smartphone)
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'iPhone 11',1 FROM reparacao_marcas WHERE nome='Apple' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'iPhone 12',2 FROM reparacao_marcas WHERE nome='Apple' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'iPhone 13',3 FROM reparacao_marcas WHERE nome='Apple' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'iPhone 14',4 FROM reparacao_marcas WHERE nome='Apple' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'iPhone 15',5 FROM reparacao_marcas WHERE nome='Apple' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'iPhone 16',6 FROM reparacao_marcas WHERE nome='Apple' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');

-- Samsung (Smartphone)
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Galaxy S21',1 FROM reparacao_marcas WHERE nome='Samsung' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Galaxy S22',2 FROM reparacao_marcas WHERE nome='Samsung' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Galaxy S23',3 FROM reparacao_marcas WHERE nome='Samsung' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Galaxy S24',4 FROM reparacao_marcas WHERE nome='Samsung' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');
INSERT INTO reparacao_modelos (marca_id, nome, ordem)
SELECT id,'Galaxy A54',5 FROM reparacao_marcas WHERE nome='Samsung' AND tipo_id=(SELECT id FROM reparacao_tipos WHERE nome='Smartphone');

-- seed dos slides da homepage
INSERT INTO `slides` (`nome`, `subtitulo`, `imagem`, `link`, `texto_botao`, `ordem`, `ativo`) VALUES
('Black Friday', 'Descontos até 50%', 'slides/slide-black-friday.jpg', '/loja', 'Aproveitar oferta', 1, 1),
('Gaming Setup', 'Os melhores setups ao melhor preço', 'slides/slide-gaming-setup.jpg', '/loja', 'Ver produtos', 2, 1),
('Reparações', 'Entrega rápida, garantia total', 'slides/slide-reparacoes.jpg', '/reparacoes', 'Saber mais', 3, 1);

COMMIT;


