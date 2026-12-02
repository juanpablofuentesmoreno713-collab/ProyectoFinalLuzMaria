-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: sigimo
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `almacenes`
--

DROP TABLE IF EXISTS `almacenes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `almacenes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `ubicacion` varchar(255) DEFAULT NULL,
  `responsable_usuario_id` bigint(20) unsigned DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_almacenes_codigo` (`codigo`),
  KEY `idx_almacenes_activo_nombre` (`activo`,`nombre`),
  KEY `idx_almacenes_responsable` (`responsable_usuario_id`),
  KEY `idx_almacenes_activo_codigo` (`activo`,`codigo`),
  CONSTRAINT `fk_almacenes_responsable` FOREIGN KEY (`responsable_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_almacenes_activo` CHECK (`activo` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `almacenes`
--

LOCK TABLES `almacenes` WRITE;
/*!40000 ALTER TABLE `almacenes` DISABLE KEYS */;
INSERT INTO `almacenes` VALUES (1,'ALM-PRINCIPAL','Almacén principal','Ubicaci├│n pendiente de configurar',1,1,'2026-11-28 09:04:54','2026-11-30 12:13:21'),(4,'ALM-SEC','Almacén Secundario','Planta baja',1,1,'2026-11-29 10:00:47','2026-11-29 10:00:47'),(7,'ALM-BODEGA','Bodega','Tlaxcala',NULL,1,'2026-11-30 12:08:13','2026-11-30 12:08:13');
/*!40000 ALTER TABLE `almacenes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bitacora`
--

DROP TABLE IF EXISTS `bitacora`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bitacora` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint(20) unsigned DEFAULT NULL,
  `modulo` varchar(80) NOT NULL,
  `accion` varchar(120) NOT NULL,
  `entidad` varchar(120) DEFAULT NULL,
  `entidad_id` varchar(120) DEFAULT NULL,
  `descripcion` varchar(500) NOT NULL,
  `metadata_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata_json`)),
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bitacora_usuario_fecha` (`usuario_id`,`created_at`),
  KEY `idx_bitacora_modulo_accion_fecha` (`modulo`,`accion`,`created_at`),
  KEY `idx_bitacora_entidad` (`entidad`,`entidad_id`),
  KEY `idx_bitacora_fecha` (`created_at`),
  CONSTRAINT `fk_bitacora_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bitacora`
--

LOCK TABLES `bitacora` WRITE;
/*!40000 ALTER TABLE `bitacora` DISABLE KEYS */;
INSERT INTO `bitacora` VALUES (1,1,'autenticacion','login_fallido','usuarios','1','Intento de inicio de sesión no válido.','{\"email_hash\":\"0971b2dbe1a765a18da00a3509f3a60c03579a6501cf728c22e6e9918a56a1ce\",\"reason\":\"password_incorrecto\",\"request_id\":\"1a0d9fce19d62d3b2d65b936554e5127\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 11:12:00'),(2,1,'autenticacion','login_exitoso','usuarios','1','Inicio de sesión correcto.','{\"roles\":[\"Administrador\"],\"request_id\":\"240d0dc5e332cc516f0424864cedd02d\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 11:12:13'),(3,1,'autenticacion','login_exitoso','usuarios','1','Inicio de sesión correcto.','{\"roles\":[\"Administrador\"],\"request_id\":\"eef3c78ac2ce7871d8aa7f2237d40b74\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:44:16'),(4,1,'autenticacion','login_fallido','usuarios','1','Intento de inicio de sesión no válido.','{\"email_hash\":\"0971b2dbe1a765a18da00a3509f3a60c03579a6501cf728c22e6e9918a56a1ce\",\"reason\":\"password_incorrecto\",\"request_id\":\"b0067d3c2e2ae19c82701cc2edafa610\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:56:15'),(5,1,'autenticacion','login_exitoso','usuarios','1','Inicio de sesión correcto.','{\"roles\":[\"Administrador\"],\"request_id\":\"d2415774198b972b15203fbf38a371c2\"}','127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:56:25'),(6,1,'categorias','categoria_creada','categorias','4','Se registró una categoría.','{\"after\":{\"nombre\":\"Electrónica\",\"descripcion\":\"Productos electrónicos y accesorios\"},\"request_id\":\"4120041b6a2246fa401cdd7d5ead8add\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:57:35'),(7,1,'categorias','categoria_creada','categorias','5','Se registró una categoría.','{\"after\":{\"nombre\":\"Limpieza\",\"descripcion\":\"Productos y materiales de limpieza\"},\"request_id\":\"1d203eaf4419b5ade0618993974dc676\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:57:45'),(8,1,'productos','producto_creado','productos','4','Se registró un producto.','{\"after\":{\"sku\":\"CAB-USB-C-001\",\"nombre\":\"Cable USB-C\",\"descripcion\":\"Cable USB-C de datos y carga\",\"categoria_id\":4,\"unidad_medida\":\"pieza\",\"precio_unitario\":\"150.00\",\"stock_minimo\":\"5.000\"},\"request_id\":\"16fd6060bfc3f5114bc957e71f07e2a3\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:59:15'),(9,1,'productos','producto_creado','productos','5','Se registró un producto.','{\"after\":{\"sku\":\"CAB-USB-C-002\",\"nombre\":\"Escoba\",\"descripcion\":null,\"categoria_id\":5,\"unidad_medida\":\"pieza\",\"precio_unitario\":\"30.00\",\"stock_minimo\":\"10.000\"},\"request_id\":\"93eaa14ee0bba61bd0f0e9e12c6b5d90\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:00:15'),(10,1,'almacenes','almacen_creado','almacenes','4','Se registró un almacén.','{\"after\":{\"codigo\":\"ALM-SEC\",\"nombre\":\"Almacén Secundario\",\"ubicacion\":\"Planta baja\",\"responsable_usuario_id\":1},\"request_id\":\"9434a1389611a5214e5899dba6f0c530\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:00:47'),(11,1,'almacenes','almacen_actualizado','almacenes','1','Se actualizaron los datos de un almacén.','{\"before\":{\"id\":1,\"codigo\":\"ALM-PRINCIPAL\",\"nombre\":\"Almac├®n principal\",\"ubicacion\":\"Ubicaci├│n pendiente de configurar\",\"responsable_usuario_id\":null,\"activo\":true,\"created_at\":\"2026-11-28 09:04:54\",\"updated_at\":\"2026-11-28 09:04:54\"},\"after\":{\"codigo\":\"ALM-PRINCIPAL\",\"nombre\":\"Almac├®n principal\",\"ubicacion\":\"Ubicaci├│n pendiente de configurar\",\"responsable_usuario_id\":1},\"request_id\":\"caeacd21922afd4177ff3a4e2dd33050\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:00:54'),(12,1,'usuarios','usuario_creado','usuarios','2','Se registró un usuario.','{\"email\":\"pedrovazquez@gmail.com\",\"active\":true,\"role_ids\":[4],\"request_id\":\"a09f749feabfe1f28ee1f0069fe7cf98\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:04:44'),(13,1,'autenticacion','logout','usuarios','1','El usuario cerró su sesión.','{\"request_id\":\"65f33743d55d428eddb13866e825f902\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:04:47'),(14,2,'autenticacion','login_exitoso','usuarios','2','Inicio de sesión correcto.','{\"roles\":[\"Usuario de consulta\"],\"request_id\":\"f350eef899f888730b04c555ad799801\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:05:01'),(15,2,'autenticacion','logout','usuarios','2','El usuario cerró su sesión.','{\"request_id\":\"83d19dd48721de0cee6cadb149ab446b\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:05:24'),(16,1,'autenticacion','login_exitoso','usuarios','1','Inicio de sesión correcto.','{\"roles\":[\"Administrador\"],\"request_id\":\"b4c423d2b36f45491aeb863602bc353f\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:05:35'),(17,1,'categorias','categoria_creada','categorias','6','Se registró una categoría.','{\"after\":{\"nombre\":\"Musica\",\"descripcion\":\"Rolas\"},\"request_id\":\"c4bc6cd955a7fa542bfccb2c394458be\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:09:42'),(18,1,'categorias','categoria_desactivada','categorias','6','Se realizó la baja lógica de una categoría.','{\"before\":{\"id\":6,\"nombre\":\"Musica\",\"descripcion\":\"Rolas\",\"activo\":true,\"created_at\":\"2026-11-29 10:09:42\",\"updated_at\":\"2026-11-29 10:09:42\"},\"request_id\":\"f9e22d284700b4c703ae48ead0d6990e\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:09:45'),(19,NULL,'seguridad','csrf_invalido','ruta','/api/auth/login','Se rechazó una solicitud con token CSRF ausente o inválido.','{\"method\":\"POST\",\"request_id\":\"0f9ddd02c62e8f89a7351f7681b72df0\"}','127.0.0.1','SIGIMO-Test-Client','2026-11-29 10:18:19'),(20,NULL,'seguridad','csrf_invalido','ruta','/api/auth/login','Se rechazó una solicitud con token CSRF ausente o inválido.','{\"method\":\"POST\",\"request_id\":\"e43e06047bd2d4727c0d1085a2e8bc43\"}','127.0.0.1','SIGIMO-Test-Client','2026-11-29 10:29:40'),(21,1,'autenticacion','login_exitoso','usuarios','1','Inicio de sesión correcto.','{\"roles\":[\"Administrador\"],\"request_id\":\"066d99c8b33b4d52f056af67d628432c\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 11:09:53'),(22,1,'autenticacion','login_exitoso','usuarios','1','Inicio de sesión correcto.','{\"roles\":[\"Administrador\"],\"request_id\":\"717d583fb1a15d050a251e1803f96316\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 11:16:51'),(23,1,'movimientos','movimiento_confirmado','movimientos','1','Se registró y confirmó un movimiento de inventario.','{\"folio\":\"ENT-20261130-000001\",\"type\":\"ENTRADA\",\"origin_id\":null,\"destination_id\":1,\"reason\":\"Compra inicial de inventario\",\"stock_changes\":[{\"product_id\":4,\"sku\":\"CAB-USB-C-001\",\"quantity\":\"10.000\",\"origin\":null,\"destination\":{\"before\":\"0.000\",\"after\":\"10.000\"}}],\"request_id\":\"c3dc21a778f4a4f6532c311f6cd57380\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 12:01:31'),(24,1,'movimientos','movimiento_confirmado','movimientos','2','Se registró y confirmó un movimiento de inventario.','{\"folio\":\"ENT-20261130-000002\",\"type\":\"ENTRADA\",\"origin_id\":null,\"destination_id\":4,\"reason\":\"Compra secundaria\",\"stock_changes\":[{\"product_id\":4,\"sku\":\"CAB-USB-C-001\",\"quantity\":\"15.000\",\"origin\":null,\"destination\":{\"before\":\"0.000\",\"after\":\"15.000\"}}],\"request_id\":\"e2d586bafd350f31fd37b92d2f53d062\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 12:02:59'),(25,1,'movimientos','movimiento_confirmado','movimientos','3','Se registró y confirmó un movimiento de inventario.','{\"folio\":\"SAL-20261130-000001\",\"type\":\"SALIDA\",\"origin_id\":1,\"destination_id\":null,\"reason\":\"Salida de Inventario\",\"stock_changes\":[{\"product_id\":4,\"sku\":\"CAB-USB-C-001\",\"quantity\":\"3.000\",\"origin\":{\"before\":\"10.000\",\"after\":\"7.000\"},\"destination\":null}],\"request_id\":\"3d96f1205c66d0298cfd85dbef2d2546\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 12:03:34'),(26,1,'movimientos','movimiento_confirmado','movimientos','4','Se registró y confirmó un movimiento de inventario.','{\"folio\":\"TRA-20261130-000001\",\"type\":\"TRANSFERENCIA\",\"origin_id\":1,\"destination_id\":4,\"reason\":\"Transferencia Inventario\",\"stock_changes\":[{\"product_id\":4,\"sku\":\"CAB-USB-C-001\",\"quantity\":\"2.000\",\"origin\":{\"before\":\"7.000\",\"after\":\"5.000\"},\"destination\":{\"before\":\"15.000\",\"after\":\"17.000\"}}],\"request_id\":\"759dc585e47c07be32aabb4662a0bf6d\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 12:04:53'),(27,1,'movimientos','movimiento_confirmado','movimientos','5','Se registró y confirmó un movimiento de inventario.','{\"folio\":\"TRA-20261130-000002\",\"type\":\"TRANSFERENCIA\",\"origin_id\":4,\"destination_id\":1,\"reason\":\"Transferencia Inventario\",\"stock_changes\":[{\"product_id\":4,\"sku\":\"CAB-USB-C-001\",\"quantity\":\"5.000\",\"origin\":{\"before\":\"17.000\",\"after\":\"12.000\"},\"destination\":{\"before\":\"5.000\",\"after\":\"10.000\"}}],\"request_id\":\"2a17f65138be3ae77b166c3c0c2918c5\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 12:05:31'),(28,1,'productos','producto_creado','productos','8','Se registró un producto.','{\"after\":{\"sku\":\"CAB-USB-C-003\",\"nombre\":\"Disco Calibre 50\",\"descripcion\":\"Disco Calibre 50 ajuiii\",\"categoria_id\":4,\"unidad_medida\":\"pieza\",\"precio_unitario\":\"150.00\",\"stock_minimo\":\"30.000\"},\"request_id\":\"75d727518223b275233c87688c0a7d7e\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 12:07:38'),(29,1,'almacenes','almacen_creado','almacenes','7','Se registró un almacén.','{\"after\":{\"codigo\":\"ALM-BODEGA\",\"nombre\":\"Bodega\",\"ubicacion\":\"Tlaxcala\",\"responsable_usuario_id\":null},\"request_id\":\"134ad1778fa3955268210b22c5c42efe\"}','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 12:08:13'),(30,NULL,'seguridad','csrf_invalido','ruta','/api/auth/login','Se rechazó una solicitud con token CSRF ausente o inválido.','{\"method\":\"POST\",\"request_id\":\"75435abc0227639b47a0b00edc0d58bf\"}','127.0.0.1','SIGIMO-Test-Client','2026-11-30 12:09:05'),(31,NULL,'seguridad','csrf_invalido','ruta','/api/auth/login','Se rechazó una solicitud con token CSRF ausente o inválido.','{\"method\":\"POST\",\"request_id\":\"02cd4f3790aaaf52f2977ff50ea5b252\"}','127.0.0.1','SIGIMO-Test-Client','2026-11-30 12:21:44');
/*!40000 ALTER TABLE `bitacora` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `descripcion` varchar(500) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categorias_nombre` (`nombre`),
  KEY `idx_categorias_activo_nombre` (`activo`,`nombre`),
  CONSTRAINT `chk_categorias_activo` CHECK (`activo` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (1,'General','Categoría inicial para productos no clasificados.',1,'2026-11-28 09:04:54','2026-11-30 12:13:53'),(4,'Electrónica','Productos electrónicos y accesorios',1,'2026-11-29 09:57:35','2026-11-29 09:57:35'),(5,'Limpieza','Productos y materiales de limpieza',1,'2026-11-29 09:57:45','2026-11-29 09:57:45'),(6,'Musica','Rolas',0,'2026-11-29 10:09:42','2026-11-29 10:09:45');
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detalle_movimientos`
--

DROP TABLE IF EXISTS `detalle_movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalle_movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `movimiento_id` bigint(20) unsigned NOT NULL,
  `producto_id` bigint(20) unsigned NOT NULL,
  `cantidad` decimal(15,3) NOT NULL,
  `precio_unitario_referencia` decimal(15,2) DEFAULT NULL,
  `stock_origen_anterior` decimal(15,3) DEFAULT NULL,
  `stock_origen_resultante` decimal(15,3) DEFAULT NULL,
  `stock_destino_anterior` decimal(15,3) DEFAULT NULL,
  `stock_destino_resultante` decimal(15,3) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_detalle_movimiento_producto` (`movimiento_id`,`producto_id`),
  KEY `idx_detalle_producto_movimiento` (`producto_id`,`movimiento_id`),
  CONSTRAINT `fk_detalle_movimientos_movimiento` FOREIGN KEY (`movimiento_id`) REFERENCES `movimientos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_detalle_movimientos_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_detalle_movimientos_cantidad` CHECK (`cantidad` > 0),
  CONSTRAINT `chk_detalle_movimientos_precio` CHECK (`precio_unitario_referencia` is null or `precio_unitario_referencia` >= 0),
  CONSTRAINT `chk_detalle_stock_origen_anterior` CHECK (`stock_origen_anterior` is null or `stock_origen_anterior` >= 0),
  CONSTRAINT `chk_detalle_stock_origen_resultante` CHECK (`stock_origen_resultante` is null or `stock_origen_resultante` >= 0),
  CONSTRAINT `chk_detalle_stock_destino_anterior` CHECK (`stock_destino_anterior` is null or `stock_destino_anterior` >= 0),
  CONSTRAINT `chk_detalle_stock_destino_resultante` CHECK (`stock_destino_resultante` is null or `stock_destino_resultante` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_movimientos`
--

LOCK TABLES `detalle_movimientos` WRITE;
/*!40000 ALTER TABLE `detalle_movimientos` DISABLE KEYS */;
INSERT INTO `detalle_movimientos` VALUES (1,1,4,10.000,150.00,NULL,NULL,0.000,10.000,'2026-11-30 12:01:31'),(2,2,4,15.000,150.00,NULL,NULL,0.000,15.000,'2026-11-30 12:02:59'),(3,3,4,3.000,150.00,10.000,7.000,NULL,NULL,'2026-11-30 12:03:34'),(4,4,4,2.000,150.00,7.000,5.000,15.000,17.000,'2026-11-30 12:04:53'),(5,5,4,5.000,150.00,17.000,12.000,5.000,10.000,'2026-11-30 12:05:31');
/*!40000 ALTER TABLE `detalle_movimientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evidencias`
--

DROP TABLE IF EXISTS `evidencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evidencias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `movimiento_id` bigint(20) unsigned NOT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `nombre_remoto` varchar(255) NOT NULL,
  `ruta_remota` varchar(700) NOT NULL,
  `mime_type` varchar(120) NOT NULL,
  `tamano_bytes` bigint(20) unsigned NOT NULL,
  `checksum_sha256` char(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_evidencias_ruta_remota` (`ruta_remota`),
  KEY `idx_evidencias_movimiento_fecha` (`movimiento_id`,`created_at`),
  KEY `idx_evidencias_usuario_fecha` (`usuario_id`,`created_at`),
  CONSTRAINT `fk_evidencias_movimiento` FOREIGN KEY (`movimiento_id`) REFERENCES `movimientos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_evidencias_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_evidencias_tamano` CHECK (`tamano_bytes` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evidencias`
--

LOCK TABLES `evidencias` WRITE;
/*!40000 ALTER TABLE `evidencias` DISABLE KEYS */;
/*!40000 ALTER TABLE `evidencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `existencias`
--

DROP TABLE IF EXISTS `existencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `existencias` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` bigint(20) unsigned NOT NULL,
  `almacen_id` bigint(20) unsigned NOT NULL,
  `cantidad` decimal(15,3) NOT NULL DEFAULT 0.000,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_existencias_producto_almacen` (`producto_id`,`almacen_id`),
  KEY `idx_existencias_almacen_producto` (`almacen_id`,`producto_id`),
  KEY `idx_existencias_cantidad` (`cantidad`),
  KEY `idx_existencias_producto_cantidad` (`producto_id`,`cantidad`),
  KEY `idx_existencias_almacen_cantidad` (`almacen_id`,`cantidad`),
  CONSTRAINT `fk_existencias_almacen` FOREIGN KEY (`almacen_id`) REFERENCES `almacenes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_existencias_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_existencias_cantidad` CHECK (`cantidad` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `existencias`
--

LOCK TABLES `existencias` WRITE;
/*!40000 ALTER TABLE `existencias` DISABLE KEYS */;
INSERT INTO `existencias` VALUES (1,1,1,0.000,'2026-11-28 09:04:54'),(6,4,1,10.000,'2026-11-30 12:05:31'),(7,4,4,12.000,'2026-11-30 12:05:31');
/*!40000 ALTER TABLE `existencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `folio_secuencias`
--

DROP TABLE IF EXISTS `folio_secuencias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `folio_secuencias` (
  `fecha` date NOT NULL,
  `tipo` enum('ENTRADA','SALIDA','TRANSFERENCIA','ANULACION') NOT NULL,
  `ultimo_numero` int(10) unsigned NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`fecha`,`tipo`),
  CONSTRAINT `chk_folio_secuencias_numero` CHECK (`ultimo_numero` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `folio_secuencias`
--

LOCK TABLES `folio_secuencias` WRITE;
/*!40000 ALTER TABLE `folio_secuencias` DISABLE KEYS */;
INSERT INTO `folio_secuencias` VALUES ('2026-11-30','ENTRADA',2,'2026-11-30 12:02:59'),('2026-11-30','SALIDA',1,'2026-11-30 12:03:34'),('2026-11-30','TRANSFERENCIA',2,'2026-11-30 12:05:31');
/*!40000 ALTER TABLE `folio_secuencias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `intentos_login`
--

DROP TABLE IF EXISTS `intentos_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `intentos_login` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `exitoso` tinyint(1) NOT NULL DEFAULT 0,
  `user_agent` varchar(500) DEFAULT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_intentos_fecha` (`attempted_at`),
  KEY `idx_intentos_email_exitoso_fecha` (`email`,`exitoso`,`attempted_at`),
  KEY `idx_intentos_ip_exitoso_fecha` (`ip`,`exitoso`,`attempted_at`),
  CONSTRAINT `chk_intentos_login_exitoso` CHECK (`exitoso` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `intentos_login`
--

LOCK TABLES `intentos_login` WRITE;
/*!40000 ALTER TABLE `intentos_login` DISABLE KEYS */;
INSERT INTO `intentos_login` VALUES (2,'juanpisbird@gmail.com','::1',1,'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-28 11:12:13'),(3,'juanpisbird@gmail.com','::1',1,'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:44:16'),(5,'juanpisbird@gmail.com','127.0.0.1',1,'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 09:56:25'),(6,'pedrovazquez@gmail.com','::1',1,'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:05:01'),(7,'juanpisbird@gmail.com','::1',1,'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 10:05:35'),(8,'juanpisbird@gmail.com','::1',1,'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-29 11:09:53'),(9,'juanpisbird@gmail.com','::1',1,'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','2026-11-30 11:16:51');
/*!40000 ALTER TABLE `intentos_login` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimientos`
--

DROP TABLE IF EXISTS `movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `movimientos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `folio` varchar(50) NOT NULL,
  `tipo` enum('ENTRADA','SALIDA','TRANSFERENCIA') NOT NULL,
  `estado` enum('BORRADOR','CONFIRMADO','ANULADO') NOT NULL DEFAULT 'CONFIRMADO',
  `almacen_origen_id` bigint(20) unsigned DEFAULT NULL,
  `almacen_destino_id` bigint(20) unsigned DEFAULT NULL,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `movimiento_compensado_id` bigint(20) unsigned DEFAULT NULL,
  `es_compensatorio` tinyint(1) NOT NULL DEFAULT 0,
  `motivo` varchar(255) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `fecha_movimiento` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `idempotency_key` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_movimientos_folio` (`folio`),
  UNIQUE KEY `uq_movimientos_compensado` (`movimiento_compensado_id`),
  UNIQUE KEY `uq_movimientos_usuario_idempotencia` (`usuario_id`,`idempotency_key`),
  KEY `idx_movimientos_fecha_tipo` (`fecha_movimiento`,`tipo`),
  KEY `idx_movimientos_usuario_fecha` (`usuario_id`,`fecha_movimiento`),
  KEY `idx_movimientos_origen_fecha` (`almacen_origen_id`,`fecha_movimiento`),
  KEY `idx_movimientos_destino_fecha` (`almacen_destino_id`,`fecha_movimiento`),
  KEY `idx_movimientos_estado` (`estado`),
  KEY `idx_movimientos_tipo_estado_fecha` (`tipo`,`estado`,`fecha_movimiento`),
  CONSTRAINT `fk_movimientos_compensado` FOREIGN KEY (`movimiento_compensado_id`) REFERENCES `movimientos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_movimientos_destino` FOREIGN KEY (`almacen_destino_id`) REFERENCES `almacenes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_movimientos_origen` FOREIGN KEY (`almacen_origen_id`) REFERENCES `almacenes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_movimientos_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_movimientos_compensatorio` CHECK (`es_compensatorio` in (0,1)),
  CONSTRAINT `chk_movimientos_almacenes` CHECK (`tipo` = 'ENTRADA' and `almacen_origen_id` is null and `almacen_destino_id` is not null or `tipo` = 'SALIDA' and `almacen_origen_id` is not null and `almacen_destino_id` is null or `tipo` = 'TRANSFERENCIA' and `almacen_origen_id` is not null and `almacen_destino_id` is not null and `almacen_origen_id` <> `almacen_destino_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimientos`
--

LOCK TABLES `movimientos` WRITE;
/*!40000 ALTER TABLE `movimientos` DISABLE KEYS */;
INSERT INTO `movimientos` VALUES (1,'ENT-20261130-000001','ENTRADA','CONFIRMADO',NULL,1,1,NULL,0,'Compra inicial de inventario',NULL,'2026-11-30 12:01:31','2026-11-30 12:01:31','2026-11-30 12:01:31','e7ca7652-4af6-422b-b8e5-357e9c8cc849'),(2,'ENT-20261130-000002','ENTRADA','CONFIRMADO',NULL,4,1,NULL,0,'Compra secundaria',NULL,'2026-11-30 12:02:59','2026-11-30 12:02:59','2026-11-30 12:02:59','afc0d45c-d301-49c9-a6a5-d5846d8c97d5'),(3,'SAL-20261130-000001','SALIDA','CONFIRMADO',1,NULL,1,NULL,0,'Salida de Inventario',NULL,'2026-11-30 12:03:34','2026-11-30 12:03:34','2026-11-30 12:03:34','1e98e7c3-8c65-4720-9757-5f87e8784737'),(4,'TRA-20261130-000001','TRANSFERENCIA','CONFIRMADO',1,4,1,NULL,0,'Transferencia Inventario',NULL,'2026-11-30 12:04:53','2026-11-30 12:04:53','2026-11-30 12:04:53','a3f83448-626d-4222-a4c6-d0b9c6c684af'),(5,'TRA-20261130-000002','TRANSFERENCIA','CONFIRMADO',4,1,1,NULL,0,'Transferencia Inventario',NULL,'2026-11-30 12:05:31','2026-11-30 12:05:31','2026-11-30 12:05:31','5c2f79c4-b134-42e8-b6e3-715c17b282dc');
/*!40000 ALTER TABLE `movimientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permisos`
--

DROP TABLE IF EXISTS `permisos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permisos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(120) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `modulo` varchar(80) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permisos_clave` (`clave`),
  KEY `idx_permisos_modulo_activo` (`modulo`,`activo`),
  CONSTRAINT `chk_permisos_activo` CHECK (`activo` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permisos`
--

LOCK TABLES `permisos` WRITE;
/*!40000 ALTER TABLE `permisos` DISABLE KEYS */;
INSERT INTO `permisos` VALUES (1,'dashboard.ver','Consultar dashboard','dashboard','Permite visualizar indicadores del sistema.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(2,'categorias.ver','Consultar categorías','categorias','Permite listar y consultar categor├¡as.',1,'2026-11-28 09:04:54','2026-11-30 12:14:21'),(3,'categorias.crear','Crear categorías','categorias','Permite registrar categor├¡as.',1,'2026-11-28 09:04:54','2026-11-30 12:14:30'),(4,'categorias.editar','Editar categorías','categorias','Permite actualizar categor├¡as.',1,'2026-11-28 09:04:54','2026-11-30 12:14:39'),(5,'categorias.eliminar','Gestionar estado de categorías','categorias','Permite desactivar y reactivar categor├¡as mediante bajas l├│gicas.',1,'2026-11-28 09:04:54','2026-11-30 12:14:45'),(6,'productos.ver','Consultar productos','productos','Permite listar y consultar productos.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(7,'productos.crear','Crear productos','productos','Permite registrar productos.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(8,'productos.editar','Editar productos','productos','Permite actualizar productos.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(9,'productos.eliminar','Gestionar estado de productos','productos','Permite desactivar y reactivar productos mediante bajas l├│gicas.',1,'2026-11-28 09:04:54','2026-11-29 09:55:08'),(10,'almacenes.ver','Consultar almacenes','almacenes','Permite listar y consultar almacenes.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(11,'almacenes.crear','Crear almacenes','almacenes','Permite registrar almacenes.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(12,'almacenes.editar','Editar almacenes','almacenes','Permite actualizar almacenes.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(13,'almacenes.eliminar','Gestionar estado de almacenes','almacenes','Permite desactivar y reactivar almacenes mediante bajas l├│gicas.',1,'2026-11-28 09:04:54','2026-11-29 09:55:08'),(14,'existencias.ver','Consultar existencias','existencias','Permite consultar inventario por almac├®n y producto.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(15,'kardex.ver','Consultar Kardex','inventario','Permite consultar el historial de movimientos.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(16,'movimientos.ver','Consultar movimientos','movimientos','Permite consultar entradas, salidas y transferencias.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(17,'movimientos.crear','Crear movimientos','movimientos','Permite registrar movimientos de inventario.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(18,'movimientos.anular','Anular movimientos','movimientos','Permite generar movimientos compensatorios.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(19,'evidencias.ver','Consultar evidencias','evidencias','Permite consultar archivos asociados a movimientos.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(20,'evidencias.crear','Cargar evidencias','evidencias','Permite adjuntar archivos autorizados.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(21,'evidencias.eliminar','Eliminar evidencias','evidencias','Permite retirar evidencias conforme a pol├¡tica.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(22,'reportes.ver','Consultar reportes','reportes','Permite visualizar informes.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(23,'reportes.exportar','Exportar reportes','reportes','Permite exportar Excel, PDF y CSV.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(24,'usuarios.administrar','Administrar usuarios','administracion','Permite gestionar usuarios.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(25,'roles.administrar','Administrar roles','administracion','Permite gestionar roles.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(26,'permisos.administrar','Administrar permisos','administracion','Permite gestionar permisos.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(27,'bitacora.ver','Consultar bit├ícora','administracion','Permite consultar eventos auditables.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(28,'archivos.administrar','Administrar archivos remotos','archivos','Permite gestionar directorios y archivos FTP/FTPS.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54');
/*!40000 ALTER TABLE `permisos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `productos` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sku` varchar(80) NOT NULL,
  `nombre` varchar(160) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `categoria_id` bigint(20) unsigned NOT NULL,
  `unidad_medida` varchar(40) NOT NULL,
  `precio_unitario` decimal(15,2) NOT NULL DEFAULT 0.00,
  `stock_minimo` decimal(15,3) NOT NULL DEFAULT 0.000,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_productos_sku` (`sku`),
  KEY `idx_productos_categoria_activo` (`categoria_id`,`activo`),
  KEY `idx_productos_nombre` (`nombre`),
  KEY `idx_productos_activo_nombre` (`activo`,`nombre`),
  KEY `idx_productos_categoria_activo_nombre` (`categoria_id`,`activo`,`nombre`),
  CONSTRAINT `fk_productos_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_productos_precio` CHECK (`precio_unitario` >= 0),
  CONSTRAINT `chk_productos_stock_minimo` CHECK (`stock_minimo` >= 0),
  CONSTRAINT `chk_productos_activo` CHECK (`activo` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,'SKU-DEMO-001','Producto de demostración','Registro inicial para verificar el cat├ílogo. Puede desactivarse despu├®s.',1,'pieza',0.00,0.000,1,'2026-11-28 09:04:54','2026-11-30 12:14:59'),(4,'CAB-USB-C-001','Cable USB-C','Cable USB-C de datos y carga',4,'pieza',150.00,5.000,1,'2026-11-29 09:59:15','2026-11-29 09:59:15'),(5,'CAB-USB-C-002','Escoba',NULL,5,'pieza',30.00,10.000,1,'2026-11-29 10:00:15','2026-11-29 10:00:15'),(8,'CAB-USB-C-003','Disco Calibre 50','Disco Calibre 50 ajuiii',4,'pieza',150.00,30.000,1,'2026-11-30 12:07:38','2026-11-30 12:07:38');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recuperaciones_password`
--

DROP TABLE IF EXISTS `recuperaciones_password`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recuperaciones_password` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` bigint(20) unsigned NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expira_at` datetime NOT NULL,
  `usado_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_recuperaciones_token_hash` (`token_hash`),
  KEY `idx_recuperaciones_usuario_estado` (`usuario_id`,`expira_at`,`usado_at`),
  CONSTRAINT `fk_recuperaciones_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recuperaciones_password`
--

LOCK TABLES `recuperaciones_password` WRITE;
/*!40000 ALTER TABLE `recuperaciones_password` DISABLE KEYS */;
/*!40000 ALTER TABLE `recuperaciones_password` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rol_permiso`
--

DROP TABLE IF EXISTS `rol_permiso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rol_permiso` (
  `rol_id` bigint(20) unsigned NOT NULL,
  `permiso_id` bigint(20) unsigned NOT NULL,
  `asignado_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`rol_id`,`permiso_id`),
  KEY `idx_rol_permiso_permiso` (`permiso_id`),
  CONSTRAINT `fk_rol_permiso_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_rol_permiso_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rol_permiso`
--

LOCK TABLES `rol_permiso` WRITE;
/*!40000 ALTER TABLE `rol_permiso` DISABLE KEYS */;
INSERT INTO `rol_permiso` VALUES (1,1,'2026-11-28 09:04:54'),(1,2,'2026-11-28 09:04:54'),(1,3,'2026-11-28 09:04:54'),(1,4,'2026-11-28 09:04:54'),(1,5,'2026-11-28 09:04:54'),(1,6,'2026-11-28 09:04:54'),(1,7,'2026-11-28 09:04:54'),(1,8,'2026-11-28 09:04:54'),(1,9,'2026-11-28 09:04:54'),(1,10,'2026-11-28 09:04:54'),(1,11,'2026-11-28 09:04:54'),(1,12,'2026-11-28 09:04:54'),(1,13,'2026-11-28 09:04:54'),(1,14,'2026-11-28 09:04:54'),(1,15,'2026-11-28 09:04:54'),(1,16,'2026-11-28 09:04:54'),(1,17,'2026-11-28 09:04:54'),(1,18,'2026-11-28 09:04:54'),(1,19,'2026-11-28 09:04:54'),(1,20,'2026-11-28 09:04:54'),(1,21,'2026-11-28 09:04:54'),(1,22,'2026-11-28 09:04:54'),(1,23,'2026-11-28 09:04:54'),(1,24,'2026-11-28 09:04:54'),(1,25,'2026-11-28 09:04:54'),(1,26,'2026-11-28 09:04:54'),(1,27,'2026-11-28 09:04:54'),(1,28,'2026-11-28 09:04:54'),(2,1,'2026-11-28 09:04:54'),(2,2,'2026-11-28 09:04:54'),(2,3,'2026-11-28 09:04:54'),(2,4,'2026-11-28 09:04:54'),(2,5,'2026-11-28 09:04:54'),(2,6,'2026-11-28 09:04:54'),(2,7,'2026-11-28 09:04:54'),(2,8,'2026-11-28 09:04:54'),(2,9,'2026-11-28 09:04:54'),(2,10,'2026-11-28 09:04:54'),(2,11,'2026-11-28 09:04:54'),(2,12,'2026-11-28 09:04:54'),(2,13,'2026-11-28 09:04:54'),(2,14,'2026-11-28 09:04:54'),(2,15,'2026-11-28 09:04:54'),(2,16,'2026-11-28 09:04:54'),(2,17,'2026-11-28 09:04:54'),(2,18,'2026-11-28 09:04:54'),(2,19,'2026-11-28 09:04:54'),(2,20,'2026-11-28 09:04:54'),(2,21,'2026-11-28 09:04:54'),(2,22,'2026-11-28 09:04:54'),(2,23,'2026-11-28 09:04:54'),(3,1,'2026-11-28 09:04:54'),(3,2,'2026-11-28 09:04:54'),(3,6,'2026-11-28 09:04:54'),(3,10,'2026-11-28 09:04:54'),(3,14,'2026-11-28 09:04:54'),(3,15,'2026-11-28 09:04:54'),(3,16,'2026-11-28 09:04:54'),(3,17,'2026-11-28 09:04:54'),(3,19,'2026-11-28 09:04:54'),(3,20,'2026-11-28 09:04:54'),(3,22,'2026-11-28 09:04:54'),(4,1,'2026-11-28 09:04:54'),(4,2,'2026-11-28 09:04:54'),(4,6,'2026-11-28 09:04:54'),(4,10,'2026-11-28 09:04:54'),(4,14,'2026-11-28 09:04:54'),(4,15,'2026-11-28 09:04:54'),(4,16,'2026-11-28 09:04:54'),(4,19,'2026-11-28 09:04:54'),(4,22,'2026-11-28 09:04:54');
/*!40000 ALTER TABLE `rol_permiso` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(80) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_nombre` (`nombre`),
  KEY `idx_roles_activo_nombre` (`activo`,`nombre`),
  CONSTRAINT `chk_roles_activo` CHECK (`activo` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Administrador','Acceso total al sistema y a su configuraci├│n.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(2,'Encargado de almacén','Administra cat├ílogos, inventario, movimientos y reportes.',1,'2026-11-28 09:04:54','2026-11-30 12:15:10'),(3,'Operador','Consulta inventario y registra movimientos autorizados.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54'),(4,'Usuario de consulta','Acceso de solo lectura a m├│dulos autorizados.',1,'2026-11-28 09:04:54','2026-11-28 09:04:54');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuario_rol`
--

DROP TABLE IF EXISTS `usuario_rol`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuario_rol` (
  `usuario_id` bigint(20) unsigned NOT NULL,
  `rol_id` bigint(20) unsigned NOT NULL,
  `asignado_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`usuario_id`,`rol_id`),
  KEY `idx_usuario_rol_rol` (`rol_id`),
  CONSTRAINT `fk_usuario_rol_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_usuario_rol_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuario_rol`
--

LOCK TABLES `usuario_rol` WRITE;
/*!40000 ALTER TABLE `usuario_rol` DISABLE KEYS */;
INSERT INTO `usuario_rol` VALUES (1,1,'2026-11-28 09:06:55'),(2,4,'2026-11-29 10:04:44');
/*!40000 ALTER TABLE `usuario_rol` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `ultimo_acceso_at` datetime DEFAULT NULL,
  `password_cambiado_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_usuarios_email` (`email`),
  KEY `idx_usuarios_activo_nombre` (`activo`,`nombre`),
  CONSTRAINT `chk_usuarios_activo` CHECK (`activo` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Juan','juanpisbird@gmail.com','$2y$10$3P2K5Nx5ESRu7s3LY2DP5OuRoKMkgtmpgzxtra2b29spmuXhzSjUS',1,'2026-11-30 11:16:51','2026-11-28 09:06:55','2026-11-28 09:06:55','2026-11-30 11:16:51'),(2,'Pedro','pedrovazquez@gmail.com','$2y$10$3.4JJRQvdFGLgo03qL4FpeuNQvvPfmGBQAAt0gv2mEmRJZNBtGnmC',1,'2026-11-29 10:05:01','2026-11-29 10:04:44','2026-11-29 10:04:44','2026-11-29 10:05:01');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'sigimo'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-30 12:27:22
