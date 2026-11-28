/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: zen_v1test
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0ubuntu0.24.04.1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `armazenamento`
--

DROP TABLE IF EXISTS `armazenamento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `armazenamento` (
  `id_armazenamento` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) DEFAULT NULL,
  `local` varchar(300) DEFAULT NULL,
  `capacidade` int(11) DEFAULT NULL,
  `id_status` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_armazenamento`),
  KEY `id_status` (`id_status`),
  CONSTRAINT `armazenamento_ibfk_1` FOREIGN KEY (`id_status`) REFERENCES `status` (`id_status`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `armazenamento`
--

LOCK TABLES `armazenamento` WRITE;
/*!40000 ALTER TABLE `armazenamento` DISABLE KEYS */;
INSERT INTO `armazenamento` VALUES
(1,'Prateleira A1','Corredor A',100,1),
(2,'Prateleira A2','Corredor A',100,1),
(3,'Prateleira B1','Corredor B',120,1),
(4,'Prateleira B2','Corredor B',120,1),
(5,'Geladeira 1','Setor Frios',200,1),
(6,'Geladeira 2','Setor Frios',200,1),
(7,'Freezer 1','Congelados',150,1),
(8,'Freezer 2','Congelados',150,1),
(9,'Depósito Principal','Fundos',1000,1),
(10,'Depósito Secundário','Fundos',500,1),
(11,'Estoque Limpeza','Sala 1',300,1),
(12,'Estoque Higiene','Sala 2',300,1),
(13,'Vitrine 1','Loja',50,1),
(14,'Vitrine 2','Loja',50,1),
(15,'Reserva','Mezanino',400,1),
(16,'Bancada Hortifruti','Loja',400,1),
(17,'Câmara Fria','Fundos',600,1);
/*!40000 ALTER TABLE `armazenamento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categoria`
--

DROP TABLE IF EXISTS `categoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categoria` (
  `id_categoria` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(300) DEFAULT NULL,
  PRIMARY KEY (`id_categoria`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categoria`
--

LOCK TABLES `categoria` WRITE;
/*!40000 ALTER TABLE `categoria` DISABLE KEYS */;
INSERT INTO `categoria` VALUES
(1,'Bebidas'),
(2,'Doces'),
(3,'Salgados'),
(4,'Laticínios'),
(5,'Congelados'),
(6,'Padaria'),
(7,'Limpeza'),
(8,'Higiene'),
(9,'Mercearia'),
(10,'Frios'),
(11,'Carnes'),
(12,'Frutas'),
(13,'Verduras'),
(14,'Temperos'),
(15,'Pet Shop'),
(16,'Legumes'),
(17,'Peixes'),
(18,'Ovos');
/*!40000 ALTER TABLE `categoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `configuracao`
--

DROP TABLE IF EXISTS `configuracao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracao` (
  `id_configuracao` int(11) NOT NULL AUTO_INCREMENT,
  `promo_ativa` tinyint(1) NOT NULL DEFAULT 1,
  `promo_amarelo` int(11) NOT NULL DEFAULT 15,
  `promo_vermelho` int(11) NOT NULL DEFAULT 30,
  PRIMARY KEY (`id_configuracao`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracao`
--

LOCK TABLES `configuracao` WRITE;
/*!40000 ALTER TABLE `configuracao` DISABLE KEYS */;
INSERT INTO `configuracao` VALUES
(1,1,15,30);
/*!40000 ALTER TABLE `configuracao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `estoque`
--

DROP TABLE IF EXISTS `estoque`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `estoque` (
  `id_estoque` int(11) NOT NULL AUTO_INCREMENT,
  `id_produto` int(11) DEFAULT NULL,
  `id_armazenamento` int(11) DEFAULT NULL,
  `quantidade` int(11) DEFAULT NULL,
  `id_status` int(11) DEFAULT NULL,
  `lote` varchar(40) DEFAULT NULL,
  `data_validade` date DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_estoque`),
  KEY `id_status` (`id_status`),
  KEY `id_produto` (`id_produto`),
  KEY `id_armazenamento` (`id_armazenamento`),
  CONSTRAINT `estoque_ibfk_1` FOREIGN KEY (`id_status`) REFERENCES `status` (`id_status`),
  CONSTRAINT `estoque_ibfk_2` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`),
  CONSTRAINT `estoque_ibfk_3` FOREIGN KEY (`id_armazenamento`) REFERENCES `armazenamento` (`id_armazenamento`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `estoque`
--

LOCK TABLES `estoque` WRITE;
/*!40000 ALTER TABLE `estoque` DISABLE KEYS */;
INSERT INTO `estoque` VALUES
(2,16,1,50,1,NULL,NULL,NULL),
(3,2,1,40,1,NULL,NULL,NULL),
(4,3,2,60,1,NULL,NULL,NULL),
(5,4,3,20,1,NULL,NULL,NULL),
(7,16,1,50,1,NULL,NULL,NULL),
(8,2,1,40,1,NULL,NULL,NULL),
(9,3,2,60,1,NULL,NULL,NULL),
(10,4,3,20,1,NULL,NULL,NULL),
(11,17,7,35,1,NULL,NULL,NULL),
(12,6,5,80,1,NULL,NULL,NULL),
(13,7,11,100,1,NULL,NULL,NULL),
(15,16,1,50,1,NULL,NULL,NULL),
(16,2,1,40,1,NULL,NULL,NULL),
(17,3,2,60,1,NULL,NULL,NULL),
(18,4,3,20,1,NULL,NULL,NULL),
(19,17,7,35,1,NULL,NULL,NULL),
(20,6,5,80,1,NULL,NULL,NULL),
(21,7,11,100,1,NULL,NULL,NULL),
(22,18,11,75,1,NULL,NULL,NULL),
(23,9,5,90,1,NULL,NULL,NULL),
(24,10,6,60,1,NULL,NULL,NULL),
(25,11,7,40,1,NULL,NULL,NULL),
(26,12,2,55,1,NULL,NULL,NULL),
(27,13,3,70,1,NULL,NULL,NULL),
(28,14,9,120,1,NULL,NULL,NULL),
(29,15,12,200,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `estoque` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `forma_pagamento`
--

DROP TABLE IF EXISTS `forma_pagamento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `forma_pagamento` (
  `id_forma_pagamento` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(60) NOT NULL,
  PRIMARY KEY (`id_forma_pagamento`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `forma_pagamento`
--

LOCK TABLES `forma_pagamento` WRITE;
/*!40000 ALTER TABLE `forma_pagamento` DISABLE KEYS */;
INSERT INTO `forma_pagamento` VALUES
(1,'Dinheiro'),
(2,'Pix'),
(3,'Cartão de débito'),
(4,'Cartão de crédito'),
(5,'Vale-alimentação');
/*!40000 ALTER TABLE `forma_pagamento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fornecedor`
--

DROP TABLE IF EXISTS `fornecedor`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fornecedor` (
  `id_fornecedor` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(150) NOT NULL,
  `cnpj` varchar(18) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `contato` varchar(100) DEFAULT NULL,
  `id_status` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_fornecedor`),
  KEY `id_status` (`id_status`),
  CONSTRAINT `fornecedor_ibfk_1` FOREIGN KEY (`id_status`) REFERENCES `status` (`id_status`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fornecedor`
--

LOCK TABLES `fornecedor` WRITE;
/*!40000 ALTER TABLE `fornecedor` DISABLE KEYS */;
INSERT INTO `fornecedor` VALUES
(1,'Distribuidora de Bebidas Central','','','','',1),
(2,'Doces & Cia Atacado','','','','',1),
(3,'Frigorífico e Laticínios Bom Gosto','','','','',1),
(4,'Limpeza Total Distribuidora','','','','',1),
(5,'Atacado Mercearia Popular','','','','',1),
(6,'Ceasa Hortifruti','','','','Feira do produtor',1),
(7,'Padaria Pão Nosso','','','','Entrega diária',1),
(8,'Açougue e Peixaria Boi Bom','','','','Entrega 3x por semana',1);
/*!40000 ALTER TABLE `fornecedor` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marca`
--

DROP TABLE IF EXISTS `marca`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `marca` (
  `id_marca` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_marca`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marca`
--

LOCK TABLES `marca` WRITE;
/*!40000 ALTER TABLE `marca` DISABLE KEYS */;
INSERT INTO `marca` VALUES
(1,'Coca-Cola'),
(2,'Pepsi'),
(3,'Nestlé'),
(4,'Bauducco'),
(5,'Sadia'),
(6,'Perdigão'),
(7,'Ypê'),
(8,'OMO'),
(9,'Piracanjuba'),
(10,'Itambé'),
(11,'Aurora'),
(12,'Qualy'),
(13,'Adria'),
(14,'Tio João'),
(15,'Bombril');
/*!40000 ALTER TABLE `marca` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimentacao`
--

DROP TABLE IF EXISTS `movimentacao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimentacao` (
  `id_movimentacao` int(11) NOT NULL AUTO_INCREMENT,
  `id_estoque` int(11) DEFAULT NULL,
  `id_produto` int(11) DEFAULT NULL,
  `id_armazenamento` int(11) DEFAULT NULL,
  `tipo` varchar(20) NOT NULL,
  `quantidade` int(11) NOT NULL,
  `saldo_anterior` int(11) NOT NULL,
  `saldo_atual` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_venda` int(11) DEFAULT NULL,
  `id_pedido` int(11) DEFAULT NULL,
  `observacao` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id_movimentacao`),
  KEY `id_estoque` (`id_estoque`),
  KEY `id_produto` (`id_produto`),
  KEY `id_armazenamento` (`id_armazenamento`),
  KEY `id_user` (`id_user`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimentacao`
--

LOCK TABLES `movimentacao` WRITE;
/*!40000 ALTER TABLE `movimentacao` DISABLE KEYS */;
/*!40000 ALTER TABLE `movimentacao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pedido`
--

DROP TABLE IF EXISTS `pedido`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pedido` (
  `id_pedido` int(11) NOT NULL AUTO_INCREMENT,
  `data_pedido` date NOT NULL,
  `created_at` datetime NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_forma_pagamento` int(11) DEFAULT NULL,
  `id_periodo` int(11) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `desconto` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `valor_recebido` decimal(10,2) DEFAULT NULL,
  `troco` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantidade_itens` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'concluido',
  `observacao` varchar(255) DEFAULT NULL,
  `cancelado_em` datetime DEFAULT NULL,
  `cancelado_por` int(11) DEFAULT NULL,
  `motivo_cancelamento` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_pedido`),
  KEY `data_pedido` (`data_pedido`),
  KEY `id_user` (`id_user`),
  KEY `id_forma_pagamento` (`id_forma_pagamento`),
  KEY `id_periodo` (`id_periodo`),
  KEY `cancelado_por` (`cancelado_por`),
  CONSTRAINT `pedido_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  CONSTRAINT `pedido_ibfk_2` FOREIGN KEY (`id_forma_pagamento`) REFERENCES `forma_pagamento` (`id_forma_pagamento`),
  CONSTRAINT `pedido_ibfk_3` FOREIGN KEY (`id_periodo`) REFERENCES `periodo` (`id_periodo`),
  CONSTRAINT `pedido_ibfk_4` FOREIGN KEY (`cancelado_por`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pedido`
--

LOCK TABLES `pedido` WRITE;
/*!40000 ALTER TABLE `pedido` DISABLE KEYS */;
/*!40000 ALTER TABLE `pedido` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `periodo`
--

DROP TABLE IF EXISTS `periodo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `periodo` (
  `id_periodo` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_periodo`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `periodo`
--

LOCK TABLES `periodo` WRITE;
/*!40000 ALTER TABLE `periodo` DISABLE KEYS */;
INSERT INTO `periodo` VALUES
(1,'05h às 06h'),
(2,'06h às 08h'),
(3,'08h às 10h'),
(4,'10h às 12h'),
(5,'12h às 14h'),
(6,'14h às 16h'),
(7,'16h às 18h'),
(8,'18h às 20h'),
(9,'20h às 22h'),
(10,'22h às 00h'),
(11,'Madrugada'),
(12,'Manhã'),
(13,'Tarde'),
(14,'Noite'),
(15,'Integral');
/*!40000 ALTER TABLE `periodo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `produto`
--

DROP TABLE IF EXISTS `produto`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `produto` (
  `id_produto` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) DEFAULT NULL,
  `preco` double DEFAULT NULL,
  `custo` double DEFAULT NULL,
  `lucro` double GENERATED ALWAYS AS (`preco` - `custo`) STORED,
  `descricao` varchar(300) DEFAULT NULL,
  `id_categoria` int(11) DEFAULT NULL,
  `id_tipo` int(11) DEFAULT NULL,
  `id_marca` int(11) DEFAULT NULL,
  `id_status` int(11) DEFAULT NULL,
  `codigo_barras` varchar(50) DEFAULT NULL,
  `estoque_minimo` int(11) NOT NULL DEFAULT 30,
  `id_fornecedor` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `validade_dias` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_produto`),
  KEY `id_categoria` (`id_categoria`),
  KEY `id_tipo` (`id_tipo`),
  KEY `id_marca` (`id_marca`),
  KEY `id_status` (`id_status`),
  KEY `id_fornecedor` (`id_fornecedor`),
  CONSTRAINT `produto_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categoria` (`id_categoria`),
  CONSTRAINT `produto_ibfk_2` FOREIGN KEY (`id_tipo`) REFERENCES `tipo` (`id_tipo`),
  CONSTRAINT `produto_ibfk_3` FOREIGN KEY (`id_marca`) REFERENCES `marca` (`id_marca`),
  CONSTRAINT `produto_ibfk_4` FOREIGN KEY (`id_status`) REFERENCES `status` (`id_status`),
  CONSTRAINT `produto_ibfk_5` FOREIGN KEY (`id_fornecedor`) REFERENCES `fornecedor` (`id_fornecedor`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `produto`
--

LOCK TABLES `produto` WRITE;
/*!40000 ALTER TABLE `produto` DISABLE KEYS */;
INSERT INTO `produto` VALUES
(2,'Coca-Cola 2L',12.99,8.5,4.49,'Refrigerante Coca-Cola 2L',1,1,1,NULL,NULL,30,1,'2026-11-27 23:23:47',NULL,180),
(3,'Fanta Laranja 2L',9.99,6.5,3.49,'Refrigerante sabor laranja',1,5,1,NULL,NULL,30,1,'2026-11-27 23:23:47',NULL,180),
(4,'Sprite 2L',9.99,6.5,3.49,'Refrigerante sabor limão',1,5,1,NULL,NULL,30,1,'2026-11-27 23:23:47',NULL,180),
(6,'Fanta Laranja 2L',9.99,6.5,3.49,'Refrigerante sabor laranja',1,5,1,NULL,NULL,30,1,'2026-11-27 23:23:47',NULL,180),
(7,'Sprite 2L',9.99,6.5,3.49,'Refrigerante sabor limão',1,5,1,NULL,NULL,30,1,'2026-11-27 23:23:47',NULL,180),
(9,'Fanta Laranja 2L',9.99,6.5,3.49,'Refrigerante sabor laranja',1,5,1,NULL,NULL,30,1,'2026-11-27 23:23:47',NULL,180),
(10,'Sprite 2L',9.99,6.5,3.49,'Refrigerante sabor limão',1,5,1,NULL,NULL,30,1,'2026-11-27 23:23:47',NULL,180),
(11,'Chocolate KitKat',4.99,2.5,2.49,'Chocolate wafer',2,1,3,NULL,NULL,30,2,'2026-11-27 23:23:47',NULL,240),
(12,'Biscoito Bauducco',5.99,3.2,2.79,'Biscoito recheado',2,2,4,NULL,NULL,30,2,'2026-11-27 23:23:47',NULL,180),
(13,'Pizza Sadia',19.9,13.5,6.399999999999999,'Pizza congelada',5,1,5,NULL,NULL,30,3,'2026-11-27 23:23:47',NULL,120),
(14,'Mortadela Perdigão',8.99,5.5,3.49,'Mortadela fatiada',10,10,6,NULL,NULL,30,3,'2026-11-27 23:23:47',NULL,10),
(15,'Amaciante Ypê',12.99,8,4.99,'Amaciante concentrado',7,11,7,NULL,NULL,30,4,'2026-11-27 23:23:47',NULL,NULL),
(16,'Sabão Líquido OMO',21.9,15,6.899999999999999,'Sabão líquido para roupas',7,11,8,NULL,NULL,30,4,'2026-11-27 23:23:47',NULL,NULL),
(17,'Leite Condensado Piracanjuba',7.99,5.2,2.79,'Leite condensado tradicional',4,1,9,NULL,NULL,30,3,'2026-11-27 23:23:47',NULL,365),
(18,'Manteiga Itambé',11.99,7.5,4.49,'Manteiga com sal',4,8,10,NULL,NULL,30,3,'2026-11-27 23:23:47',NULL,90),
(19,'Salsicha Aurora',12.99,8.5,4.49,'Salsicha tradicional',11,2,11,NULL,NULL,30,3,'2026-11-27 23:23:47',NULL,30),
(20,'Requeijão Qualy',9.9,6.2,3.7,'Requeijão cremoso',4,8,12,NULL,NULL,30,3,'2026-11-27 23:23:47',NULL,45),
(21,'Macarrão Parafuso Adria',4.5,2.3,2.2,'Macarrão parafuso',9,1,13,NULL,NULL,30,5,'2026-11-27 23:23:47',NULL,540),
(22,'Feijão Carioca Tio João',8.99,5.9,3.09,'Feijão carioca 1kg',9,10,14,NULL,NULL,30,5,'2026-11-27 23:23:47',NULL,180),
(23,'Banana Prata',6.99,3.9,3.0900000000000003,'Banana prata a granel (kg)',12,10,NULL,1,NULL,20,6,'2026-11-27 23:23:47',NULL,7),
(24,'Maçã Gala',9.99,5.8,4.19,'Maçã gala nacional (kg)',12,10,NULL,1,NULL,15,6,'2026-11-27 23:23:47',NULL,21),
(25,'Laranja Pera',4.99,2.6,2.39,'Laranja pera para suco (kg)',12,10,NULL,1,NULL,20,6,'2026-11-27 23:23:47',NULL,14),
(26,'Mamão Formosa',7.49,4.2,3.29,'Mamão formosa (kg)',12,10,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,5),
(27,'Morango',8.99,5.5,3.49,'Bandeja 250 g',12,9,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,3),
(28,'Uva Thompson',12.99,8,4.99,'Uva sem semente, bandeja 500 g',12,9,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,5),
(29,'Abacaxi Pérola',7.99,4.5,3.49,'Abacaxi pérola unidade',12,1,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,5),
(30,'Manga Palmer',8.49,4.9,3.59,'Manga palmer (kg)',12,10,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,7),
(31,'Limão Tahiti',5.99,3.2,2.79,'Limão tahiti (kg)',12,10,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,14),
(32,'Abacate',9.49,5.6,3.8900000000000006,'Abacate manteiga (kg)',12,10,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,5),
(33,'Melancia',3.49,1.8,1.6900000000000002,'Melancia inteira (kg)',12,10,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,10),
(34,'Alface Crespa',3.49,1.6,1.8900000000000001,'Pé de alface crespa',13,1,NULL,1,NULL,15,6,'2026-11-27 23:23:47',NULL,4),
(35,'Couve Manteiga',3.99,1.8,2.1900000000000004,'Maço de couve',13,1,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,4),
(36,'Rúcula',3.99,1.9,2.0900000000000003,'Maço de rúcula',13,1,NULL,1,NULL,10,6,'2026-11-27 23:23:47',NULL,3),
(37,'Cheiro-Verde',2.99,1.2,1.7900000000000003,'Maço de salsinha e cebolinha',14,1,NULL,1,NULL,15,6,'2026-11-27 23:23:47',NULL,4),
(38,'Brócolis Ninja',7.99,4.3,3.6900000000000004,'Cabeça de brócolis',13,1,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,5),
(39,'Repolho Verde',4.49,2.2,2.29,'Repolho verde (kg)',13,10,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,14),
(40,'Tomate Italiano',8.99,5.1,3.8900000000000006,'Tomate italiano (kg)',16,10,NULL,1,NULL,20,6,'2026-11-27 23:23:47',NULL,7),
(41,'Cebola',5.49,2.9,2.5900000000000003,'Cebola amarela (kg)',16,10,NULL,1,NULL,20,6,'2026-11-27 23:23:47',NULL,30),
(42,'Batata Inglesa',5.99,3.1,2.89,'Batata lavada (kg)',16,10,NULL,1,NULL,25,6,'2026-11-27 23:23:47',NULL,30),
(43,'Cenoura',4.99,2.5,2.49,'Cenoura (kg)',16,10,NULL,1,NULL,15,6,'2026-11-27 23:23:47',NULL,21),
(44,'Alho',29.9,18,11.899999999999999,'Alho nacional (kg)',14,10,NULL,1,NULL,5,6,'2026-11-27 23:23:47',NULL,60),
(45,'Pimentão Verde',9.99,5.6,4.390000000000001,'Pimentão verde (kg)',16,10,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,7),
(46,'Abobrinha',6.49,3.4,3.0900000000000003,'Abobrinha italiana (kg)',16,10,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,7),
(47,'Pepino',5.99,3,2.99,'Pepino japonês (kg)',16,10,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,7),
(48,'Mandioca Descascada',7.99,4.4,3.59,'Pacote 1 kg, refrigerada',16,2,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,4),
(49,'Beterraba',5.49,2.8,2.6900000000000004,'Beterraba (kg)',16,10,NULL,1,NULL,8,6,'2026-11-27 23:23:47',NULL,21),
(50,'Pão Francês',16.9,8.5,8.399999999999999,'Pão de sal fresco (kg)',6,10,NULL,1,NULL,10,7,'2026-11-27 23:23:47',NULL,1),
(51,'Pão de Forma Caseiro',9.99,5.2,4.79,'Pão de forma 500 g',6,2,NULL,1,NULL,10,7,'2026-11-27 23:23:47',NULL,7),
(52,'Bolo de Fubá',14.9,7,7.9,'Bolo caseiro inteiro',6,1,NULL,1,NULL,4,7,'2026-11-27 23:23:47',NULL,4),
(53,'Pão Doce',2.49,1.1,1.3900000000000001,'Pão doce com coco',6,1,NULL,1,NULL,15,7,'2026-11-27 23:23:47',NULL,3),
(54,'Carne Moída (Patinho)',42.9,30,12.899999999999999,'Moída na hora, refrigerada',11,10,NULL,1,NULL,8,8,'2026-11-27 23:23:47',NULL,2),
(55,'Alcatra',54.9,39,15.899999999999999,'Peça resfriada (kg)',11,10,NULL,1,NULL,6,8,'2026-11-27 23:23:47',NULL,3),
(56,'Frango Inteiro Resfriado',13.9,9.2,4.700000000000001,'Frango resfriado (kg)',11,10,NULL,1,NULL,10,8,'2026-11-27 23:23:47',NULL,3),
(57,'Peito de Frango',21.9,15,6.899999999999999,'Peito com osso resfriado (kg)',11,10,NULL,1,NULL,10,8,'2026-11-27 23:23:47',NULL,3),
(58,'Linguiça Toscana',24.9,16,8.899999999999999,'Linguiça fresca (kg)',11,10,NULL,1,NULL,8,8,'2026-11-27 23:23:47',NULL,5),
(59,'Filé de Tilápia',49.9,34,15.899999999999999,'Filé fresco resfriado (kg)',17,10,NULL,1,NULL,5,8,'2026-11-27 23:23:47',NULL,2),
(60,'Leite Pasteurizado 1L',5.49,3.6,1.8900000000000001,'Leite de saquinho/garrafa, refrigerado',4,11,NULL,1,NULL,20,3,'2026-11-27 23:23:47',NULL,5),
(61,'Iogurte Natural',4.99,2.9,2.0900000000000003,'Pote 170 g',4,8,NULL,1,NULL,15,3,'2026-11-27 23:23:47',NULL,20),
(62,'Queijo Minas Frescal',39.9,26,13.899999999999999,'Queijo fresco (kg)',4,10,NULL,1,NULL,5,3,'2026-11-27 23:23:47',NULL,10),
(63,'Queijo Muçarela Fatiado',49.9,33,16.9,'Fatiado na hora (kg)',10,10,NULL,1,NULL,5,3,'2026-11-27 23:23:47',NULL,7),
(64,'Presunto Fatiado',34.9,22,12.899999999999999,'Fatiado na hora (kg)',10,10,NULL,1,NULL,5,3,'2026-11-27 23:23:47',NULL,5),
(65,'Ovos Brancos (dúzia)',11.99,7.5,4.49,'Bandeja com 12 ovos',18,9,NULL,1,NULL,15,6,'2026-11-27 23:23:47',NULL,21);
/*!40000 ALTER TABLE `produto` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `status`
--

DROP TABLE IF EXISTS `status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `status` (
  `id_status` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id_status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `status`
--

LOCK TABLES `status` WRITE;
/*!40000 ALTER TABLE `status` DISABLE KEYS */;
INSERT INTO `status` VALUES
(1,'ativo'),
(2,'Pendente'),
(5,'Bloqueado');
/*!40000 ALTER TABLE `status` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tipo`
--

DROP TABLE IF EXISTS `tipo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tipo` (
  `id_tipo` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(300) DEFAULT NULL,
  PRIMARY KEY (`id_tipo`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tipo`
--

LOCK TABLES `tipo` WRITE;
/*!40000 ALTER TABLE `tipo` DISABLE KEYS */;
INSERT INTO `tipo` VALUES
(1,'Unidade'),
(2,'Pacote'),
(3,'Caixa'),
(4,'Fardo'),
(5,'Garrafa'),
(6,'Lata'),
(7,'Sachê'),
(8,'Pote'),
(9,'Bandeja'),
(10,'Quilograma'),
(11,'Litro'),
(12,'Metro'),
(13,'Cartela'),
(14,'Galão'),
(15,'Rolo');
/*!40000 ALTER TABLE `tipo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) DEFAULT NULL,
  `cpf` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `senha` varchar(500) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `endereco` varchar(100) DEFAULT NULL,
  `cargo` varchar(50) DEFAULT NULL,
  `nivel_acesso` int(11) DEFAULT NULL,
  `foto` varchar(1000) DEFAULT NULL,
  `id_status` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  KEY `id_status` (`id_status`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`id_status`) REFERENCES `status` (`id_status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'eduardo','08899578721','teste@teste.com','12345678','4002-8922','Rua: Fatec de ferraz','Analista',1,'../imagens/1780264252_logo futurize.PNG',1,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `venda`
--

DROP TABLE IF EXISTS `venda`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `venda` (
  `id_venda` int(11) NOT NULL AUTO_INCREMENT,
  `id_estoque` int(11) NOT NULL,
  `id_produto` int(11) NOT NULL,
  `id_armazenamento` int(11) NOT NULL,
  `id_periodo` int(11) DEFAULT NULL,
  `quantidade` int(11) NOT NULL,
  `data_venda` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `valor_unitario` decimal(10,2) DEFAULT NULL,
  `custo_unitario` decimal(10,2) DEFAULT NULL,
  `valor_total` decimal(10,2) DEFAULT NULL,
  `id_forma_pagamento` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `observacao` varchar(255) DEFAULT NULL,
  `id_pedido` int(11) DEFAULT NULL,
  `cancelada` tinyint(1) NOT NULL DEFAULT 0,
  `promocao_pct` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_venda`),
  KEY `id_armazenamento` (`id_armazenamento`),
  KEY `id_estoque` (`id_estoque`),
  KEY `id_periodo` (`id_periodo`),
  KEY `id_produto` (`id_produto`),
  KEY `id_forma_pagamento` (`id_forma_pagamento`),
  KEY `id_user` (`id_user`),
  KEY `id_pedido` (`id_pedido`),
  CONSTRAINT `venda_ibfk_1` FOREIGN KEY (`id_armazenamento`) REFERENCES `armazenamento` (`id_armazenamento`),
  CONSTRAINT `venda_ibfk_2` FOREIGN KEY (`id_estoque`) REFERENCES `estoque` (`id_estoque`),
  CONSTRAINT `venda_ibfk_3` FOREIGN KEY (`id_periodo`) REFERENCES `periodo` (`id_periodo`),
  CONSTRAINT `venda_ibfk_5` FOREIGN KEY (`id_forma_pagamento`) REFERENCES `forma_pagamento` (`id_forma_pagamento`),
  CONSTRAINT `venda_ibfk_6` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  CONSTRAINT `venda_ibfk_7` FOREIGN KEY (`id_produto`) REFERENCES `produto` (`id_produto`),
  CONSTRAINT `venda_ibfk_8` FOREIGN KEY (`id_pedido`) REFERENCES `pedido` (`id_pedido`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `venda`
--

LOCK TABLES `venda` WRITE;
/*!40000 ALTER TABLE `venda` DISABLE KEYS */;
/*!40000 ALTER TABLE `venda` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `versao_banco`
--

DROP TABLE IF EXISTS `versao_banco`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `versao_banco` (
  `versao` int(11) NOT NULL,
  `atualizado_em` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `versao_banco`
--

LOCK TABLES `versao_banco` WRITE;
/*!40000 ALTER TABLE `versao_banco` DISABLE KEYS */;
INSERT INTO `versao_banco` VALUES
(4,'2026-11-27 23:23:47');
/*!40000 ALTER TABLE `versao_banco` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
