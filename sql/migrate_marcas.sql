CREATE TABLE IF NOT EXISTS `marcas` (
  `id`      int(11)      NOT NULL AUTO_INCREMENT,
  `nome`    varchar(100) NOT NULL,
  `logo`    varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `ativo`   tinyint(1)   NOT NULL DEFAULT 1,
  `ordem`   int(11)      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nome` (`nome`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `produtos` ADD COLUMN IF NOT EXISTS `marca_id` int(11) DEFAULT NULL AFTER `subcategoria_id`;
ALTER TABLE `produtos` ADD KEY IF NOT EXISTS `marca_id_idx` (`marca_id`);
