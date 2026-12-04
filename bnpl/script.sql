CREATE DATABASE  IF NOT EXISTS `bnpl` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;
USE `bnpl`;
-- MySQL dump 10.13  Distrib 8.0.36, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: bnpl
-- ------------------------------------------------------
-- Server version	5.5.5-10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `abonos`
--

DROP TABLE IF EXISTS `abonos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `abonos` (
  `Id_Abono` bigint(20) NOT NULL AUTO_INCREMENT,
  `Id_Compra` bigint(20) NOT NULL,
  `Monto` decimal(18,2) NOT NULL,
  `Fecha` datetime DEFAULT NULL,
  PRIMARY KEY (`Id_Abono`),
  KEY `FK_Abonos_Principal` (`Id_Compra`),
  CONSTRAINT `FK_Abonos_Principal` FOREIGN KEY (`Id_Compra`) REFERENCES `principal` (`Id_Compra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `abonos`
--

LOCK TABLES `abonos` WRITE;
/*!40000 ALTER TABLE `abonos` DISABLE KEYS */;
/*!40000 ALTER TABLE `abonos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `principal`
--

DROP TABLE IF EXISTS `principal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `principal` (
  `Id_Compra` bigint(20) NOT NULL AUTO_INCREMENT,
  `Precio` decimal(18,2) DEFAULT NULL,
  `Saldo` decimal(18,2) DEFAULT NULL,
  `Descripcion` varchar(500) DEFAULT NULL,
  `Estado` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`Id_Compra`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `principal`
--

LOCK TABLES `principal` WRITE;
/*!40000 ALTER TABLE `principal` DISABLE KEYS */;
INSERT INTO `principal` VALUES (1,50000.00,50000.00,'Producto 1','Pendiente'),(2,13500.00,13500.00,'Producto 2','Pendiente'),(3,83600.00,83600.00,'Producto 3','Pendiente'),(4,1220.00,1220.00,'Producto 4','Pendiente'),(5,480.00,480.00,'Producto 5','Pendiente');
/*!40000 ALTER TABLE `principal` ENABLE KEYS */;
UNLOCK TABLES;

/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

--
-- Procedimientos almacenados
--

DROP PROCEDURE IF EXISTS `spConsultarCompras`;
DROP PROCEDURE IF EXISTS `spConsultarComprasPendientes`;
DROP PROCEDURE IF EXISTS `spConsultarCompra`;
DROP PROCEDURE IF EXISTS `spRegistrarAbono`;

DELIMITER ;;

CREATE PROCEDURE `spConsultarCompras`()
BEGIN

	SELECT 	Id_Compra,
			Descripcion,
			Precio,
			Saldo,
			Estado
	FROM 	principal
	ORDER BY CASE WHEN Estado = 'Pendiente' THEN 0 ELSE 1 END,
			Id_Compra;

END ;;

CREATE PROCEDURE `spConsultarComprasPendientes`()
BEGIN

	SELECT 	Id_Compra,
			Descripcion
	FROM 	principal
	WHERE	Estado = 'Pendiente'
	ORDER BY Id_Compra;

END ;;

CREATE PROCEDURE `spConsultarCompra`(
	pIdCompra	bigint
)
BEGIN

	SELECT 	Id_Compra,
			Saldo
	FROM 	principal
	WHERE	Id_Compra = pIdCompra
		AND Estado = 'Pendiente';

END ;;

CREATE PROCEDURE `spRegistrarAbono`(
	pIdCompra	bigint,
	pMonto		decimal(18,2)
)
BEGIN

	DECLARE vSaldo decimal(18,2) DEFAULT NULL;

	DECLARE EXIT HANDLER FOR SQLEXCEPTION
	BEGIN
		ROLLBACK;
		RESIGNAL;
	END;

	START TRANSACTION;

	-- Bloqueo de la compra para evitar abonos simultáneos
	SELECT 	Saldo INTO vSaldo
	FROM 	principal
	WHERE	Id_Compra = pIdCompra
		AND Estado = 'Pendiente'
	FOR UPDATE;

	IF (vSaldo IS NOT NULL AND pMonto > 0 AND pMonto <= vSaldo) THEN

		INSERT INTO abonos(Id_Compra,Monto,Fecha)
		VALUES (pIdCompra,pMonto,NOW());

		UPDATE 	principal
		SET 	Saldo = vSaldo - pMonto,
				Estado = IF(vSaldo - pMonto = 0, 'Cancelado', Estado)
		WHERE	Id_Compra = pIdCompra;

		COMMIT;
		SELECT 1 AS 'Registrado';

	ELSE

		ROLLBACK;
		SELECT 0 AS 'Registrado';

	END IF;

END ;;

DELIMITER ;
