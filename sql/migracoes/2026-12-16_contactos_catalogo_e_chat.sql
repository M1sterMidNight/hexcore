-- HEXCORE — migração: contactos, catálogo de reparações e canais partilhados do chat
--
-- PARA QUEM: quem já tem a base de dados normalizada (incluindo 2026-12-16_reembolsos_e_moradas.sql).
-- NÃO é preciso numa instalação nova: sql/hexcore.sql já inclui tudo isto.
--
-- COMO: fazer uma cópia de segurança, selecionar a base de dados no phpMyAdmin e importar uma única vez.
-- Só acrescenta tabelas e canais; não altera nem apaga nada do que já existe.

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. catálogo de reparações
-- ---------------------------------------------------------------------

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

-- ---------------------------------------------------------------------
-- 2. mensagens de contacto
-- ---------------------------------------------------------------------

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

-- ---------------------------------------------------------------------
-- 3. canais partilhados do chat
-- ---------------------------------------------------------------------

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
