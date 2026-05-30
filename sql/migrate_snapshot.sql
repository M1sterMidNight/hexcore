ALTER TABLE `encomendas_itens`
  ADD COLUMN `titulo_snapshot`  varchar(255) DEFAULT NULL AFTER `preco_unit`,
  ADD COLUMN `imagem_snapshot`  varchar(255) DEFAULT NULL AFTER `titulo_snapshot`;
