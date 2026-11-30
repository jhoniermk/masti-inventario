-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: masti_inventario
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
-- Current Database: `masti_inventario`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `masti_inventario` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `masti_inventario`;

--
-- Table structure for table `computadores`
--

DROP TABLE IF EXISTS `computadores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `computadores` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tipo` enum('Torre','Portátil','Todo en Uno') NOT NULL,
  `marca` varchar(100) NOT NULL,
  `modelo` varchar(150) NOT NULL,
  `serial` varchar(100) NOT NULL,
  `placa` varchar(15) NOT NULL,
  `procesador` varchar(200) DEFAULT NULL,
  `ram` varchar(50) DEFAULT NULL,
  `almacenamiento` varchar(100) DEFAULT NULL,
  `estado` enum('Bueno','Regular','Malo','En mantenimiento','Fuera de servicio') NOT NULL DEFAULT 'Bueno',
  `observaciones` text DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_serial` (`serial`),
  UNIQUE KEY `uq_placa` (`placa`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_estado` (`estado`),
  KEY `idx_marca` (`marca`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `computadores`
--

LOCK TABLES `computadores` WRITE;
/*!40000 ALTER TABLE `computadores` DISABLE KEYS */;
INSERT INTO `computadores` VALUES (1,'Portátil','HP','ProBook 440 G8','5CD1234ABC','118-00123','Intel Core i5-1135G7','16 GB','512 GB SSD','Bueno','Equipo asignado al área de soporte para actividades administrativas.','2026-10-15 00:35:37','2026-10-15 00:35:37'),(2,'Torre','Lenovo','ThinkCentre M720','MJA0128C30','118-03456','Intel Core i7-8700','8 GB','1 TB HDD','Bueno',NULL,'2026-10-15 00:35:37','2026-10-15 00:35:37'),(3,'Todo en Uno','Dell','OptiPlex 7780','D3F4G5H617','118-07890','Intel Core i7-10700','16 GB','512 GB SSD','En mantenimiento','Pantalla con falla intermitente.','2026-10-15 00:35:37','2026-10-15 00:35:37'),(4,'Portátil','Acer','Aspire 5','NXCVB12345','118-01234','AMD Ryzen 5 5500U','8 GB','256 GB SSD','Regular','Batería con vida reducida.','2026-10-15 00:35:37','2026-10-15 00:35:37'),(5,'Torre','HP','EliteDesk 800 G6','8Y7T6R5E4W','118-05678','Intel Core i5-10500','16 GB','512 GB SSD','Bueno',NULL,'2026-10-15 00:35:37','2026-10-15 00:35:37'),(6,'Portátil','Lenovo','IdeaPad 3','Q1W2E3R4T5','118-03012','AMD Ryzen 3 3250U','8 GB','1 TB HDD','Bueno',NULL,'2026-10-15 00:35:37','2026-10-15 00:35:37'),(7,'Todo en Uno','HP','ProOne 600 G6','Z9X8C7V6B5','118-09456','Intel Core i5-10500','8 GB','256 GB SSD','Fuera de servicio','Daño en tarjeta madre.','2026-10-15 00:35:37','2026-10-15 00:35:37'),(8,'Torre','Dell','OptiPlex 7060','LKJHGF1234','118-06789','Intel Core i7-8700','16 GB','1 TB HDD','En mantenimiento','Actualización de sistema operativo en proceso.','2026-10-15 00:35:37','2026-10-15 00:35:37'),(9,'Torre','HP','EliteDesk 705 G4','MXL9283726','118-02345','AMD Ryzen 5 Pro 2400G','8 GB','512 GB SSD','Bueno','','2026-10-15 00:39:01','2026-10-15 00:39:01'),(10,'Portátil','Lenovo','ThinkPad E15','SN-TEST-00099','118-00099','Intel Core i5-1135G7','8 GB','512 GB SSD','Bueno','','2026-10-15 00:52:17','2026-10-15 00:52:17');
/*!40000 ALTER TABLE `computadores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `diagnosticos`
--

DROP TABLE IF EXISTS `diagnosticos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `diagnosticos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `entrada_id` int(10) unsigned NOT NULL,
  `diagnostico_tecnico` text DEFAULT NULL,
  `procedimiento` text DEFAULT NULL,
  `estado` enum('Pendiente','En diagnóstico','Finalizado','Con reparación') NOT NULL DEFAULT 'Pendiente',
  `fecha_diagnostico` date DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_entrada` (`entrada_id`),
  CONSTRAINT `fk_diag_entrada` FOREIGN KEY (`entrada_id`) REFERENCES `entradas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `diagnosticos`
--

LOCK TABLES `diagnosticos` WRITE;
/*!40000 ALTER TABLE `diagnosticos` DISABLE KEYS */;
INSERT INTO `diagnosticos` VALUES (1,19,NULL,NULL,'Pendiente',NULL,'2026-10-15 01:46:50','2026-10-15 01:46:50'),(2,20,NULL,NULL,'Pendiente',NULL,'2026-10-15 01:46:50','2026-10-15 01:46:50'),(3,21,NULL,NULL,'Pendiente',NULL,'2026-10-15 01:46:50','2026-10-15 01:46:50'),(4,22,NULL,NULL,'Pendiente',NULL,'2026-10-15 01:46:50','2026-10-15 01:46:50'),(5,23,NULL,NULL,'Pendiente',NULL,'2026-10-15 01:46:50','2026-10-15 01:46:50'),(6,24,'Equipo no enciende; se detecta falla en adaptador de corriente interno. Pendiente de revisión de placa madre.',NULL,'En diagnóstico','2026-10-15','2026-10-15 01:46:50','2026-10-15 01:46:50'),(7,15,'Pantalla presenta líneas horizontales intermitentes; posible daño en cable flex o en controlador de pantalla.',NULL,'En diagnóstico','2026-10-14','2026-10-15 01:46:50','2026-10-15 01:46:50'),(8,16,'Disco duro con sectores defectuosos; sistema operativo presenta lentitud crítica al arrancar.',NULL,'En diagnóstico','2026-10-14','2026-10-15 01:46:50','2026-10-15 01:46:50'),(9,11,'Teclado con mǧltiples teclas sin respuesta; se evidencia daño físico por derrame de líquido.',NULL,'En diagnóstico','2026-10-13','2026-10-15 01:46:50','2026-10-15 01:46:50'),(10,12,'Ventilador bloqueado; temperatura del procesador elevada al 100% bajo carga mínima.',NULL,'En diagnóstico','2026-10-13','2026-10-15 01:46:50','2026-10-15 01:46:50'),(11,17,'Falla en memoria RAM; el equipo presenta pantallas azules de forma recurrente.','Diagnóstico confirmado: módulo RAM slot 2 defectuoso. En espera de repuesto aprobado.','Con reparación','2026-10-14','2026-10-15 01:46:50','2026-10-15 01:46:50'),(12,13,'Puerto USB-C dañado físicamente; no reconoce dispositivos externos.','Se cotizó reemplazo de placa de puertos laterales. Proceso de adquisición en curso.','Con reparación','2026-10-13','2026-10-15 01:46:50','2026-10-15 01:46:50'),(13,9,'Batería completamente fuera de servicio; no retiene carga ni siquiera enchufada.','Se solicita batería original al proveedor. Equipo en espera.','Con reparación','2026-10-12','2026-10-15 01:46:50','2026-10-15 01:46:50'),(14,18,'Sistema operativo corrupto; el equipo no cargaba el escritorio.','Reinstalación limpia de Windows 11 Pro, instalación de controladores y actualización del sistema. Equipo funcionando correctamente.','Finalizado','2026-10-14','2026-10-15 01:46:50','2026-10-15 01:46:50'),(15,14,'Sobrecalentamiento por acumulación de polvo en disipador y ventilador.','Limpieza profunda interna, reemplazo de pasta tǸrmica del procesador, calibración de velocidad del ventilador. Temperatura normalizada.','Finalizado','2026-10-13','2026-10-15 01:46:50','2026-10-15 01:46:50'),(16,7,'Cable flex de pantalla roto; imagen no se visualizaba al abrir el equipo.','Sustitución de cable flex original. Pantalla operando al 100% sin líneas ni parpadeos.','Finalizado','2026-10-12','2026-10-15 01:46:50','2026-10-15 01:46:50'),(17,8,'Controlador de red inalǭmbrica dañado; el equipo no detectaba redes WiFi.','Instalación de tarjeta de red inalǭmbrica USB externa y actualización de controladores.','Finalizado','2026-10-12','2026-10-15 01:46:50','2026-10-15 01:46:50'),(18,10,'SSD con fallos de lectura/escritura; datos inaccesibles.','Clonación de datos recuperables a unidad nueva, instalación de SSD de reemplazo y reinstalación del sistema operativo.','Finalizado','2026-10-12','2026-10-15 01:46:50','2026-10-15 01:46:50'),(19,1,'Batería del CMOS agotada; el equipo perdía fecha y hora al apagarse.','Sustitución de batería CMOS CR2032. Configuración de BIOS restaurada.','Finalizado','2026-10-11','2026-10-15 01:46:50','2026-10-15 01:46:50'),(20,2,'Puertos USB sin respuesta por controladora dañada.','Actualización de BIOS a versión mǭs reciente y reinstalación de controladores USB. Puertos operativos.','Finalizado','2026-10-11','2026-10-15 01:46:50','2026-10-15 01:46:50'),(21,3,'Sistema operativo infectado con malware; rendimiento crítico.','Eliminación de malware, limpieza del registro, reinstalación de herramientas de seguridad.','Finalizado','2026-10-11','2026-10-15 01:46:50','2026-10-15 01:46:50'),(22,4,'Conector de carga dañado; el equipo no cargaba la batería.','Reemplazo del conector DC. Carga de batería verificada.','Finalizado','2026-10-11','2026-10-15 01:46:50','2026-10-15 01:46:50'),(23,5,'Memoria RAM insuficiente para las aplicaciones institucionales.','Instalación de módulo de 8 GB adicional. Rendimiento mejorado notablemente.','Finalizado','2026-10-11','2026-10-15 01:46:50','2026-10-15 01:46:50'),(24,6,'Teclado con teclas pegadas por derrame de cafǸ.','Limpieza profunda con alcohol isopropílico. Todas las teclas operativas.','Finalizado','2026-10-11','2026-10-15 01:46:50','2026-10-15 01:46:50');
/*!40000 ALTER TABLE `diagnosticos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `entradas`
--

DROP TABLE IF EXISTS `entradas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `entradas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `tipo` enum('Torre','Portátil','Todo en Uno') NOT NULL,
  `marca` varchar(100) NOT NULL,
  `modelo` varchar(150) NOT NULL,
  `serial` varchar(100) NOT NULL,
  `placa` varchar(15) NOT NULL,
  `dependencia` varchar(200) NOT NULL,
  `quien_entrega` varchar(200) NOT NULL,
  `cargo` varchar(150) DEFAULT NULL,
  `contacto` varchar(50) DEFAULT NULL,
  `motivo` text NOT NULL,
  `accesorios` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('Pendiente','En revisión','Recibido','Entregado') NOT NULL DEFAULT 'Pendiente',
  `fecha_ingreso` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_codigo` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `entradas`
--

LOCK TABLES `entradas` WRITE;
/*!40000 ALTER TABLE `entradas` DISABLE KEYS */;
INSERT INTO `entradas` VALUES (1,'TK-2026-019','Torre','HP','EliteDesk 800 G5','SN-OGI-0019','118-15001','Oficina de Gestión Informática','Pedro Mena','Administrador de sistemas','3125551234','Equipo no enciende al pulsar el botón de encendido.','Cable de poder',NULL,'Pendiente','2026-10-15 08:30:00','2026-10-15 01:01:42'),(2,'TK-2026-020','Portátil','Dell','Latitude E5540','SN-VIC-0020','118-15002','Vicerrectoría Académica','Carmen Palma','Secretaria','3114442345','Pantalla parpadeante en ciertas aplicaciones.','Cargador',NULL,'Pendiente','2026-10-15 09:00:00','2026-10-15 01:01:42'),(3,'TK-2026-021','Torre','Lenovo','ThinkCentre M720','SN-REC-0021','118-15003','Rectoría','Alberto Mora','Auxiliar administrativo','3156671234','Lentitud extrema y fallos durante el arranque.','Ninguno',NULL,'Pendiente','2026-10-15 09:45:00','2026-10-15 01:01:42'),(4,'TK-2026-022','Portátil','Acer','Aspire 5 A515','SN-TES-0022','118-15004','Tesorería','Diana Torres','Contadora','3187778901','Teclado con teclas trabadas y sin respuesta.','Cargador y funda',NULL,'En revisión','2026-10-15 10:15:00','2026-10-15 01:01:42'),(5,'TK-2026-023','Todo en Uno','HP','ProOne 400 G5','SN-ALM-0023','118-15005','Almacén','Luis Perea','Almacenista','3119990012','Monitor sin señal de video al encender.','Ninguno',NULL,'Pendiente','2026-10-15 10:50:00','2026-10-15 01:01:42'),(6,'TK-2026-024','Portátil','Asus','VivoBook 14 X412','SN-FCN-0024','118-15006','Facultad de Ciencias Naturales','Sandra Vega','Docente','3141112223','Batería no carga y dura menos de 30 minutos.','Cargador original',NULL,'Pendiente','2026-10-15 11:20:00','2026-10-15 01:01:42'),(7,'TK-2026-015','Portátil','HP','ProBook 440 G8','5CD1234ABC','118-13041','Bienestar Universitario','Laura Mosquera','Auxiliar administrativa','3125550182','No enciende y presenta ruido interno.','Cargador y maletín',NULL,'Pendiente','2026-10-14 09:15:00','2026-10-15 01:01:42'),(8,'TK-2026-016','Torre','Dell','OptiPlex 7090','ML0A18C23D','118-13042','Registros y Control','Carlos Pérez','Técnico de soporte','3136663344','Pantalla en negro, no detecta monitor externo.','Cables VGA y HDMI',NULL,'En revisión','2026-10-14 10:30:00','2026-10-15 01:01:42'),(9,'TK-2026-017','Portátil','Lenovo','ThinkPad E14','897T6R5E4W','118-13038','Facultad de Ingeniería','Ana Torres','Coordinadora académica','3148884455','Disco duro con errores. Sistema muy lento.','Mouse USB',NULL,'Recibido','2026-10-14 11:45:00','2026-10-15 01:01:42'),(10,'TK-2026-018','Todo en Uno','Dell','OptiPlex 7410','Q1W2E3R4T5','118-13056','Administración','Miguel Rojas','Asistente administrativo','3159995566','Sobrecalentamiento y apagado repentino.','Ninguno',NULL,'En revisión','2026-10-14 14:20:00','2026-10-15 01:01:42'),(11,'TK-2026-011','Torre','HP','ProDesk 600 G6','ZK3Q8V7B6N','118-13057','Biblioteca','Paula Medina','Bibliotecaria','3161116677','No reconoce unidades USB. Puerto dañado.','Cable de poder',NULL,'Pendiente','2026-10-13 08:00:00','2026-10-15 01:01:42'),(12,'TK-2026-012','Portátil','Acer','Aspire 5','LKJHGF1234','118-13059','Dirección Académica','Luis García','Director académico','3172227788','Pantalla con líneas horizontales.','Cargador',NULL,'Recibido','2026-10-13 09:30:00','2026-10-15 01:01:42'),(13,'TK-2026-013','Portátil','Asus','VivoBook 15','PLM9N8B7V3','118-13061','Talento Humano','María López','Gestora de talento','3183338899','Teclado sin funcionar y WiFi inestable.','Ninguno',NULL,'En revisión','2026-10-13 10:15:00','2026-10-15 01:01:42'),(14,'TK-2026-014','Todo en Uno','Lenovo','ThinkCentre M70q','NKCVB12345','118-13063','Planeación','Jorge Díaz','Planeador institucional','3194449900','Arranque lento y fallos aleatorios.','Mouse inalámbrico',NULL,'Pendiente','2026-10-13 11:30:00','2026-10-15 01:01:42'),(15,'TK-2026-007','Portátil','Samsung','Galaxy Book2','SN-TH-0007','118-12031','Talento Humano','Rosa Cano','Analista RR.HH.','3100001122','Pantalla parpadea al ejecutar ciertos programas.','Cargador',NULL,'Entregado','2026-10-12 08:30:00','2026-10-15 01:01:42'),(16,'TK-2026-008','Torre','Dell','OptiPlex 5070','SN-PLN-0008','118-12033','Planeación','Andrés Ríos','Coordinador de planeación','3111112233','No arranca y emite pitidos al encender.','Cables completos',NULL,'Entregado','2026-10-12 09:45:00','2026-10-15 01:01:42'),(17,'TK-2026-009','Portátil','HP','EliteBook 840','SN-VIA-0009','118-12035','Vicerrectoría Administrativa','Claudia Mesa','Secretaria de vicerrectoría','3122223344','Disco duro fallando. Errores BSOD.','Cargador y maletín',NULL,'Entregado','2026-10-12 10:20:00','2026-10-15 01:01:42'),(18,'TK-2026-010','Portátil','Lenovo','IdeaPad 3 15IGL05','SN-REC-0010','118-12037','Rectoría','Mauricio Reyes','Asesor de rectoría','3133334455','Batería no carga. Dura menos de 1 hora.','Cargador original',NULL,'Entregado','2026-10-12 11:00:00','2026-10-15 01:01:42'),(19,'TK-2026-001','Torre','HP','ProDesk 400 G7','SN-DEP-0001','118-11001','Departamento de Sistemas','Camilo López','Técnico de sistemas','3100110011','Daño en tarjeta de red. Sin acceso a internet.','Cables USB',NULL,'Entregado','2026-10-11 08:00:00','2026-10-15 01:01:42'),(20,'TK-2026-002','Portátil','Dell','Inspiron 15 3501','SN-BIB-0002','118-11002','Biblioteca','Valentina Cruz','Auxiliar de biblioteca','3111220022','Pantalla rota por caída accidental.','Cargador',NULL,'Entregado','2026-10-11 09:00:00','2026-10-15 01:01:42'),(21,'TK-2026-003','Todo en Uno','Apple','iMac 21.5 2019','SN-FCE-0003','118-11003','Facultad de Ciencias Económicas','Jorge Morales','Docente de economía','3122330033','Sistema operativo dañado. No inicia correctamente.','Ninguno',NULL,'Entregado','2026-10-11 10:00:00','2026-10-15 01:01:42'),(22,'TK-2026-004','Portátil','Asus','ZenBook Pro UX480','SN-TES-0004','118-11004','Tesorería','Patricia Soto','Tesorera institucional','3133440044','Teclado y touchpad sin respuesta alguna.','Cargador y estuche',NULL,'Entregado','2026-10-11 11:00:00','2026-10-15 01:01:42'),(23,'TK-2026-005','Torre','Lenovo','ThinkCentre M90n','SN-REC-0005','118-11005','Rectoría','Simón Castro','Auxiliar de rectoría','3144550055','Fuente de poder dañada. No enciende.','Ninguno',NULL,'Entregado','2026-10-11 14:00:00','2026-10-15 01:01:42'),(24,'TK-2026-006','Portátil','HP','Pavilion 15-eh1068','SN-FAI-0006','118-11006','Facultad de Ingeniería','Diana Mosquera','Profesora de ingeniería','3155660066','WiFi no funciona y pantalla muy oscura.','Cargador',NULL,'Entregado','2026-10-11 15:30:00','2026-10-15 01:01:42'),(49,'TK-2026-025','','HP','ProBook 445 G9','5CD2025TEST','118-15099','Biblioteca','Andrea Palacios','Auxiliar de biblioteca','3124567890','El equipo presenta falla en la pantalla y no enciende correctamente. Se solicita revisión técnica.','',NULL,'Pendiente','2026-10-15 01:12:14','2026-10-15 01:12:14');
/*!40000 ALTER TABLE `entradas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimientos`
--

DROP TABLE IF EXISTS `movimientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `movimientos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) DEFAULT NULL,
  `tabla_origen` varchar(50) NOT NULL,
  `modulo` varchar(60) DEFAULT NULL,
  `registro_id` int(10) unsigned NOT NULL,
  `tipo_accion` enum('CREAR','EDITAR','ELIMINAR','VER') NOT NULL,
  `tipo_movimiento` varchar(80) DEFAULT NULL,
  `estado` enum('Completado','Pendiente','Cancelado') NOT NULL DEFAULT 'Completado',
  `descripcion` text DEFAULT NULL,
  `usuario` varchar(100) DEFAULT 'sistema',
  `ip` varchar(45) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tabla` (`tabla_origen`,`registro_id`),
  KEY `idx_fecha` (`fecha`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimientos`
--

LOCK TABLES `movimientos` WRITE;
/*!40000 ALTER TABLE `movimientos` DISABLE KEYS */;
INSERT INTO `movimientos` VALUES (1,'MV-2026-001','computadores','Equipos',9,'CREAR','Registro de equipo','Completado','Equipo HP EliteDesk 705 G4 – placa 118-02345','sistema','::1','2026-10-15 00:39:01'),(2,'MV-2026-002','computadores','Equipos',10,'CREAR','Registro de equipo','Completado','Equipo Lenovo ThinkPad E15 – placa 118-00099','sistema','::1','2026-10-15 00:52:17'),(3,'MV-2026-003','entradas','Entradas',49,'CREAR','Entrada registrada','Completado','TK-2026-025 – HP ProBook 445 G9 (Biblioteca)','sistema','::1','2026-10-15 01:12:14'),(4,'MV-2026-004','prestamos','Prestamos',1,'CREAR','Prestamo','Completado','Prestamo PR-2026-001 registrado a Laura Mosquera. Computador Torre Dell asignado a dependencia.','admin','192.168.1.10','2026-01-15 09:30:00'),(5,'MV-2026-005','prestamos','Prestamos',2,'CREAR','Prestamo','Completado','Prestamo PR-2026-002 registrado a Carlos Ramirez. Portǭtil HP asignado a Secretaria Academica.','admin','192.168.1.10','2026-01-22 10:15:00'),(6,'MV-2026-006','prestamos','Prestamos',3,'CREAR','Prestamo','Completado','Prestamo PR-2026-003 registrado a Juan Perez. Equipo entregado con accesorios completos.','admin','192.168.1.11','2026-02-05 08:45:00'),(7,'MV-2026-007','prestamos','Prestamos',4,'CREAR','Prestamo','Completado','Prestamo PR-2026-004 registrado a Maria Gomez. Todo en Uno asignado a Direccion Academica.','admin','192.168.1.10','2026-02-18 14:20:00'),(8,'MV-2026-008','prestamos','Prestamos',5,'CREAR','Prestamo','Completado','Prestamo PR-2026-005 registrado a Andres Castillo. Portǭtil Acer asignado temporalmente.','admin','192.168.1.12','2026-03-10 11:00:00'),(9,'MV-2026-009','prestamos','Prestamos',6,'CREAR','Prestamo','Completado','Prestamo PR-2026-006 registrado a Sofia Morales. Equipo con cable de poder y mouse.','admin','192.168.1.10','2026-03-25 09:00:00'),(10,'MV-2026-010','prestamos','Prestamos',7,'CREAR','Prestamo','Completado','Prestamo PR-2026-007 registrado a Daniel Herrera. Portǭtil Lenovo asignado para evento.','admin','192.168.1.11','2026-04-03 08:00:00'),(11,'MV-2026-011','prestamos','Prestamos',8,'CREAR','Prestamo','Completado','Prestamo PR-2026-008 registrado a Carolina Diaz. Torre HP entregada a Bienestar.','admin','192.168.1.10','2026-04-18 13:30:00'),(12,'MV-2026-012','prestamos','Prestamos',12,'CREAR','Prestamo','Completado','Prestamo PR-2026-012 registrado a Jorge Lemos. Portǭtil HP activo en uso.','admin','192.168.1.10','2026-09-01 08:30:00'),(13,'MV-2026-013','prestamos','Prestamos',13,'CREAR','Prestamo','Completado','Prestamo PR-2026-013 registrado a Marcela Ibargueen. Torre Lenovo activa.','admin','192.168.1.13','2026-09-15 10:45:00'),(14,'MV-2026-014','prestamos','Prestamos',1,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-001 recibido de Laura Mosquera en buen estado.','admin','192.168.1.10','2026-02-28 15:00:00'),(15,'MV-2026-015','prestamos','Prestamos',2,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-002 recibido de Carlos Ramirez. Accesorios completos.','admin','192.168.1.10','2026-03-05 16:30:00'),(16,'MV-2026-016','prestamos','Prestamos',3,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-003 devuelto por Juan Perez sin novedades.','admin','192.168.1.11','2026-04-12 11:15:00'),(17,'MV-2026-017','prestamos','Prestamos',4,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-004 devuelto por Maria Gomez. Estado bueno.','admin','192.168.1.10','2026-04-20 14:00:00'),(18,'MV-2026-018','prestamos','Prestamos',5,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-005 devuelto por Andres Castillo.','admin','192.168.1.12','2026-05-08 10:30:00'),(19,'MV-2026-019','prestamos','Prestamos',6,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-006 devuelto por Sofia Morales. Mouse no devuelto.','admin','192.168.1.10','2026-05-30 09:45:00'),(20,'MV-2026-020','prestamos','Prestamos',7,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-007 entregado de vuelta por Daniel Herrera.','admin','192.168.1.11','2026-05-15 12:00:00'),(21,'MV-2026-021','prestamos','Prestamos',8,'EDITAR','Devolucion','Completado','Devolucion completada: equipo PR-2026-008 devuelto por Carolina Diaz. Teclado con daño leve.','admin','192.168.1.10','2026-06-02 10:00:00'),(22,'MV-2026-022','diagnosticos','Diagnosticos',1,'CREAR','Diagnostico iniciado','Completado','Diagnostico tecnico iniciado. Equipo presenta fallo en sistema de enfriamiento.','admin','192.168.1.10','2026-06-05 08:00:00'),(23,'MV-2026-023','diagnosticos','Diagnosticos',2,'CREAR','Diagnostico iniciado','Completado','Diagnostico tecnico iniciado. Revision de hardware solicitada por usuario.','admin','192.168.1.11','2026-06-12 09:30:00'),(24,'MV-2026-024','diagnosticos','Diagnosticos',3,'CREAR','Diagnostico iniciado','Completado','Diagnostico tecnico registrado. Pantalla con pixeles muertos, requiere cambio.','admin','192.168.1.10','2026-07-03 10:00:00'),(25,'MV-2026-025','diagnosticos','Diagnosticos',6,'EDITAR','Diagnostico actualizado','Completado','Diagnostico actualizado a estado En diagnostico. Tecnico asignado para revision.','admin','192.168.1.12','2026-08-15 11:00:00'),(26,'MV-2026-026','diagnosticos','Diagnosticos',7,'EDITAR','Diagnostico actualizado','Completado','Diagnostico finalizado. Disco duro reemplazado, equipo funcional.','admin','192.168.1.10','2026-08-28 14:30:00'),(27,'MV-2026-027','salidas','Salidas',1,'CREAR','Salida registrada','Completado','Salida registrada. Equipo reparado entregado a Secretaria Academica, recibido por Claudia Torres.','admin','192.168.1.10','2026-07-15 14:00:00'),(28,'MV-2026-028','salidas','Salidas',2,'CREAR','Salida registrada','Completado','Salida registrada. Equipo diagnosticado entregado a Vicerrectoria, recibido por Roberto Mesa.','admin','192.168.1.10','2026-07-22 15:30:00'),(29,'MV-2026-029','salidas','Salidas',3,'CREAR','Salida registrada','Completado','Salida registrada. Equipo con cambio de RAM entregado a Bienestar Universitario.','admin','192.168.1.11','2026-08-01 09:00:00'),(30,'MV-2026-030','salidas','Salidas',4,'EDITAR','Salida actualizada','Completado','Salida actualizada. Se agrego informacion de accesorios entregados.','admin','192.168.1.10','2026-08-05 11:00:00');
/*!40000 ALTER TABLE `movimientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `prestamos`
--

DROP TABLE IF EXISTS `prestamos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `prestamos` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `computador_id` int(10) unsigned NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `tipo` enum('Entregado','Recibido') NOT NULL DEFAULT 'Entregado',
  `dependencia_origen` varchar(120) DEFAULT NULL,
  `dependencia_destino` varchar(120) DEFAULT NULL,
  `persona_entrega` varchar(120) DEFAULT NULL,
  `persona_recibe` varchar(120) NOT NULL,
  `fecha_prestamo` date NOT NULL,
  `fecha_devolucion_prev` date DEFAULT NULL,
  `fecha_devolucion_real` date DEFAULT NULL,
  `estado_inicial` enum('Bueno','Regular','Malo') NOT NULL DEFAULT 'Bueno',
  `accesorios` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('Activo','Devuelto','Vencido') NOT NULL DEFAULT 'Activo',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `fk_prestamo_computador` (`computador_id`),
  CONSTRAINT `fk_prestamo_computador` FOREIGN KEY (`computador_id`) REFERENCES `computadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `prestamos`
--

LOCK TABLES `prestamos` WRITE;
/*!40000 ALTER TABLE `prestamos` DISABLE KEYS */;
INSERT INTO `prestamos` VALUES (1,3,'PR-2026-001','Entregado','Gestión Informǭtica','Bienestar Universitario','Jhonier Mosquera','Laura Mosquera','2026-09-02','2026-09-16','2026-09-15','Bueno','Cargador, Mouse','Equipo entregado para apoyo en actividades de bienestar.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(2,5,'PR-2026-002','Recibido','Rectoría','Gestión Informǭtica','Ana Córdoba','Carlos Ramírez','2026-09-05','2026-09-20','2026-09-18','Bueno','Cargador','Equipo recibido en prǸstamo temporal para revisión.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(3,7,'PR-2026-003','Entregado','Gestión Informǭtica','Facultad de Ciencias','Jhonier Mosquera','Juan PǸrez','2026-09-08','2026-09-22','2026-09-21','Bueno','Cargador, Maletín','PrǸstamo para actividades acadǸmicas de la facultad.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(4,2,'PR-2026-004','Recibido','Planeación','Gestión Informǭtica','María Torres','María Gómez','2026-09-12','2026-09-26','2026-09-25','Regular','Cable de poder','Equipo recibido con pantalla con rayaduras menores.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(5,4,'PR-2026-005','Entregado','Gestión Informǭtica','Registro AcadǸmico','Jhonier Mosquera','AndrǸs Castillo','2026-09-15','2026-09-30','2026-09-28','Bueno','Cargador, Teclado','Soporte para proceso de matrículas.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(6,8,'PR-2026-006','Recibido','Tesorería','Gestión Informǭtica','Sandra Lozano','Sofía Morales','2026-09-20','2026-10-04','2026-10-03','Bueno','Cargador','PrǸstamo solicitado para cierre fiscal.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(7,6,'PR-2026-007','Entregado','Gestión Informǭtica','Dirección de Extensión','Jhonier Mosquera','Daniel Herrera','2026-09-25','2026-10-09','2026-10-08','Bueno','Cargador, Mouse','Apoyo a evento de extensión universitaria.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(8,9,'PR-2026-008','Recibido','Recursos Humanos','Gestión Informǭtica','Patricia IbargǬen','Carolina Díaz','2026-09-30','2026-10-14','2026-10-12','Bueno','Cargador','Equipo recibido mientras se tramita mantenimiento.','Devuelto','2026-10-18 21:38:35','2026-10-18 21:38:35'),(9,10,'PR-2026-009','Entregado','Gestión Informǭtica','Departamento de Sistemas','Jhonier Mosquera','Rodrigo Asprilla','2026-09-10','2026-09-24',NULL,'Bueno','Cargador','Sin devolución. Pendiente de gestión.','Vencido','2026-10-18 21:38:35','2026-10-18 21:38:35'),(10,3,'PR-2026-010','Recibido','Secretaría General','Gestión Informǭtica','Yenny Mena','Hernǭn Cuesta','2026-09-15','2026-09-29',NULL,'Regular','Cable de poder','Sin devolución. Se notificó al ǭrea.','Vencido','2026-10-18 21:38:35','2026-10-18 21:38:35'),(11,5,'PR-2026-011','Entregado','Gestión Informǭtica','Decanatura de Ingeniería','Jhonier Mosquera','Diana Córdoba','2026-09-18','2026-10-02',NULL,'Bueno','Cargador, Mouse','Sin devolución. Segunda notificación enviada.','Vencido','2026-10-18 21:38:35','2026-10-18 21:38:35'),(12,1,'PR-2026-012','Entregado','Gestión Informǭtica','Bienestar Universitario','Jhonier Mosquera','Jorge Lemos','2026-10-10','2026-10-25',NULL,'Bueno','Cargador, Maletín','Equipo para apoyo institucional.','Activo','2026-10-18 21:38:35','2026-10-18 21:38:35'),(13,6,'PR-2026-013','Recibido','Vicerrectoría AcadǸmica','Gestión Informǭtica','AngǸlica Torres','Marcela IbargǬen','2026-10-13','2026-10-30',NULL,'Bueno','Cargador','PrǸstamo mientras se repara el equipo de la oficina.','Activo','2026-10-18 21:38:35','2026-10-18 21:38:35'),(14,8,'PR-2026-014','Entregado','Gestión Informǭtica','Centro de Idiomas','Jhonier Mosquera','Ernesto Palacio','2026-10-15','2026-11-01',NULL,'Bueno','Cargador, Mouse, Teclado','Apoyo a laboratorio de idiomas.','Activo','2026-10-18 21:38:35','2026-10-18 21:38:35'),(15,2,'PR-2026-015','Entregado','Gestión Informǭtica','Facultad de Ciencias Naturales','Jhonier Mosquera','Sandra Rodríguez','2026-10-18','2026-11-05',NULL,'Bueno','Cargador','PrǸstamo para actividades de investigación.','Activo','2026-10-18 21:38:35','2026-10-18 21:38:35');
/*!40000 ALTER TABLE `prestamos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `salidas`
--

DROP TABLE IF EXISTS `salidas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salidas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `entrada_id` int(10) unsigned NOT NULL,
  `dependencia_destino` varchar(120) NOT NULL,
  `persona_recibe` varchar(120) NOT NULL,
  `cargo_recibe` varchar(100) DEFAULT NULL,
  `fecha_salida` date NOT NULL,
  `diagnostico_rel` varchar(250) DEFAULT NULL,
  `accesorios_entregados` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('Pendiente','Listo para entregar','Entregado') NOT NULL DEFAULT 'Pendiente',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_entrada` (`entrada_id`),
  CONSTRAINT `fk_salida_entrada` FOREIGN KEY (`entrada_id`) REFERENCES `entradas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salidas`
--

LOCK TABLES `salidas` WRITE;
/*!40000 ALTER TABLE `salidas` DISABLE KEYS */;
INSERT INTO `salidas` VALUES (1,6,'Facultad de Ciencias Naturales','Carlos Palacios','Coordinador de sistemas','2026-10-12','Correctivo finalizado: limpieza de teclado','Cargador, Mouse','Equipo entregado en perfectas condiciones. Teclas operativas.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(2,5,'Almacén','Sandra Rodríguez','Secretaria acadǸmica','2026-10-12','Correctivo finalizado: ampliación de RAM','Cargador','Rendimiento mejorado. Se verifica arranque correcto.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(3,4,'Tesorería','Luis Mosquera','Auxiliar administrativo','2026-10-13','Correctivo finalizado: reemplazo conector DC','Cargador, Cable de poder','Carga de batería verificada. Sin fallas.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(4,3,'Rectoría','AngǸlica Torres','Docente','2026-10-13','Correctivo finalizado: eliminación de malware','Cargador','Sistema limpio y actualizado. Antivirus instalado.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(5,2,'Vicerrectoría Académica','Rodrigo Asprilla','Jefe de dependencia','2026-10-14','Correctivo finalizado: reparación de puertos USB','Mouse, Teclado','Puertos USB operativos. Controladores actualizados.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(6,1,'Oficina de Gestión Informática','Yenny Mena','Auxiliar de biblioteca','2026-10-14','Correctivo finalizado: sustitución batería CMOS','Cable de poder','Fecha y hora estables. BIOS restaurado correctamente.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(7,10,'Administración','Hernǭn Cuesta','TǸcnico de soporte','2026-10-15','Correctivo finalizado: reemplazo de SSD','Cargador, Mouse, Teclado','Datos recuperados. Sistema reinstalado.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(8,8,'Registros y Control','Diana Córdoba','Directora de facultad','2026-10-17','Correctivo finalizado: tarjeta de red inalǭmbrica','Cargador','WiFi operativo. Validación funcional realizada hoy.','Entregado','2026-10-17 21:12:20','2026-10-17 21:12:20'),(9,7,'Bienestar Universitario','Jorge Lemos','Coordinador acadǸmico','2026-10-17','Correctivo finalizado: reemplazo cable flex pantalla','Cargador, Maletín','Pantalla sin fallas. Listo para recogida.','Listo para entregar','2026-10-17 21:12:20','2026-10-17 21:12:20'),(10,14,'Planeación','Patricia Hinestroza','Secretaria de decanatura','2026-10-17','Correctivo finalizado: limpieza y pasta tǸrmica','Cargador, Mouse','Temperatura normalizada. Pendiente de recogida.','Listo para entregar','2026-10-17 21:12:20','2026-10-17 21:12:20'),(11,18,'Rectoría','Marcela IbargǬen','Jefa de talento humano','2026-10-17','Correctivo finalizado: reinstalación del sistema operativo','Cargador, Teclado','','Pendiente','2026-10-17 21:12:20','2026-10-17 21:12:20'),(12,17,'Vicerrectoría Administrativa','Ernesto Palacio','Auxiliar de rectoría','2026-10-17','Correctivo finalizado: actualización de BIOS','Cargador, Cable de poder','','Pendiente','2026-10-17 21:12:20','2026-10-17 21:12:20');
/*!40000 ALTER TABLE `salidas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'masti_inventario'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-20  8:01:57
