-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1:3306
-- Tiempo de generación: 01-07-2026 a las 20:13:23
-- Versión del servidor: 8.4.7
-- Versión de PHP: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sgmcr`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `alertas`
--

DROP TABLE IF EXISTS `alertas`;
CREATE TABLE IF NOT EXISTS `alertas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `solicitud_id` int DEFAULT NULL,
  `medicion_id` int DEFAULT NULL,
  `fecha_alerta` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('Pendiente','Atendida') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
  PRIMARY KEY (`id`),
  KEY `medicion_id` (`medicion_id`),
  KEY `fk_alertas_solicitudes` (`solicitud_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `centros_poblados`
--

DROP TABLE IF EXISTS `centros_poblados`;
CREATE TABLE IF NOT EXISTS `centros_poblados` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `distrito_id` int DEFAULT NULL,
  `municipalidad_id` int DEFAULT NULL,
  `distrito` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provincia` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `departamento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_centros_distrito_id` (`distrito_id`),
  KEY `idx_centros_municipalidad_id` (`municipalidad_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `centros_poblados`
--

INSERT INTO `centros_poblados` (`id`, `nombre`, `distrito_id`, `municipalidad_id`, `distrito`, `provincia`, `departamento`) VALUES
(1, 'CONCHACHIRI', 1, 2, 'TARATA', 'TARATA', 'TACNA'),
(2, 'CHAPI II', 2, 1, 'PALCA', 'TACNA', 'TACNA'),
(3, 'CAUSURI', 2, 1, 'PALCA', 'TACNA', 'TACNA'),
(4, 'VILA VILANI', 2, 1, 'PALCA', 'TACNA', 'TACNA'),
(9, 'PRUMUGE AGRO', NULL, 5, 'ALTO DE LA ALIANZA', 'TACNA', 'TACNA'),
(10, 'PEÑA COLORADA', NULL, 1, 'PALCA', 'TACNA', 'TACNA'),
(11, 'CHACHACOMANI', NULL, 2, 'TARATA', 'TARATA', 'TACNA'),
(12, 'CRISTO REY', NULL, 6, 'YARADA LOS PALOS', 'TACNA', 'TACNA'),
(13, '10 DE MAYO', NULL, 6, 'YARADA LOS PALOS', 'TACNA', 'TACNA'),
(14, 'CINTRO CENTRAL', NULL, 4, 'LOCUMBA', 'JORGE BASADRE', 'TACNA'),
(15, 'TOCOCA DOS', NULL, 3, 'CALANA', 'TACNA', 'TACNA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `centro_cuestionario`
--

DROP TABLE IF EXISTS `centro_cuestionario`;
CREATE TABLE IF NOT EXISTS `centro_cuestionario` (
  `id` int NOT NULL AUTO_INCREMENT,
  `centro_poblado_id` int NOT NULL,
  `nombre_conocido` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `patron_ccpp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ubigeo_dd` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ubigeo_pp` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ubigeo_ddi` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ubigeo_ccpp` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zona_utm` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coordenada_este` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coordenada_norte` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `altitud_msnm` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `entrevistados_json` longtext COLLATE utf8mb4_unicode_ci,
  `condicion_centro` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `viviendas_total` int DEFAULT NULL,
  `viviendas_habitadas` int DEFAULT NULL,
  `poblacion_total` int DEFAULT NULL,
  `lengua_1` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lengua_1_otro` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lengua_2` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lengua_2_otro` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `servicio_energia` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `servicio_internet` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `servicio_celular` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `servicio_telecable` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `servicio_telefono` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `municipalidad_en_cp` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vias_acceso_json` longtext COLLATE utf8mb4_unicode_ci,
  `cuenta_sistema_agua` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `abastecimiento_agua` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `abastecimiento_agua_otro` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cuenta_ubs` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `excretas_json` longtext COLLATE utf8mb4_unicode_ci,
  `familias_pagan` enum('SI','NO') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `obra_anio_tipo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `obra_anio` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `obra_costo_tipo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `obra_costo` decimal(12,2) DEFAULT NULL,
  `constructor` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `constructor_otro` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `intervencion_tipo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `intervencion_anio` varchar(4) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `percepcion_json` longtext COLLATE utf8mb4_unicode_ci,
  `prestador_asistencia` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_actualizacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `centro_poblado_id` (`centro_poblado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `distritos`
--

DROP TABLE IF EXISTS `distritos`;
CREATE TABLE IF NOT EXISTS `distritos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `provincia` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `departamento` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_distrito_ubicacion` (`nombre`,`provincia`,`departamento`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `distritos`
--

INSERT INTO `distritos` (`id`, `nombre`, `provincia`, `departamento`) VALUES
(2, 'PALCA', 'TACNA', 'TACNA'),
(1, 'TARATA', 'TARATA', 'TACNA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ficha_adjuntos`
--

DROP TABLE IF EXISTS `ficha_adjuntos`;
CREATE TABLE IF NOT EXISTS `ficha_adjuntos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ficha_id` int NOT NULL,
  `archivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_original` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_mime` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tamano` int DEFAULT '0',
  `categoria` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ficha_adjuntos_ficha` (`ficha_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ficha_adjuntos`
--

INSERT INTO `ficha_adjuntos` (`id`, `ficha_id`, `archivo`, `nombre_original`, `tipo_mime`, `tamano`, `categoria`, `fecha_creacion`) VALUES
(1, 1, 'adjunto_1_20260615_170946_4f6e1058.pdf', 'ffc2d7ac-e7c8-4481-9414-94fa196be2f2.pdf', 'application/pdf', 255754, 'Formato monitoreo cloro residual', '2026-06-15 17:09:46'),
(2, 2, 'adjunto_2_20260616_033422_3f2ea581.pdf', 'ffc2d7ac-e7c8-4481-9414-94fa196be2f2.pdf', 'application/pdf', 255754, 'Formato monitoreo cloro residual', '2026-06-16 03:34:22'),
(3, 3, 'adjunto_3_20260618_222533_47b80e9b.pdf', '658926ea-b74a-45d6-8368-0221663fb7a6.pdf', 'application/pdf', 2086626, 'Formato monitoreo cloro residual', '2026-06-18 22:25:33'),
(4, 4, 'adjunto_4_20260618_223036_a8c61123.pdf', 'ACTA MODULO 3.pdf', 'application/pdf', 934897, 'Formato monitoreo cloro residual', '2026-06-18 22:30:36'),
(5, 5, 'adjunto_5_20260618_230445_9e5edc3f.pdf', 'img20260515_09031100.pdf', 'application/pdf', 267865, 'Formato monitoreo cloro residual', '2026-06-18 23:04:45'),
(6, 6, 'adjunto_6_20260618_230859_5817d56a.pdf', 'img20260515_09031100.pdf', 'application/pdf', 267865, 'Formato monitoreo cloro residual', '2026-06-18 23:08:59'),
(7, 7, 'adjunto_7_20260622_222513_e1806b8e.pdf', 'RHE10416887336E00191.pdf', 'application/pdf', 3973, 'Formato monitoreo cloro residual', '2026-06-22 22:25:13'),
(8, 8, 'adjunto_8_20260623_035213_cc9e7abd.pdf', 'LABORATORIO LISTAS ACL.pdf', 'application/pdf', 814415, 'Formato monitoreo cloro residual', '2026-06-23 03:52:13'),
(9, 9, 'adjunto_9_20260624_195553_5c1a72a6.pdf', 'ANEXOS (1).pdf', 'application/pdf', 207318, 'Formato monitoreo cloro residual', '2026-06-24 19:55:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ficha_red_distribucion`
--

DROP TABLE IF EXISTS `ficha_red_distribucion`;
CREATE TABLE IF NOT EXISTS `ficha_red_distribucion` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ficha_id` int NOT NULL,
  `numero` int NOT NULL,
  `ubicacion_punto` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `punto_toma` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_muestreo` date DEFAULT NULL,
  `hora_muestreo` time DEFAULT NULL,
  `cloro_residual_mgL` decimal(5,2) DEFAULT NULL,
  `usuario_nombre` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_dni` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_firma` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `ficha_id` (`ficha_id`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ficha_red_distribucion`
--

INSERT INTO `ficha_red_distribucion` (`id`, `ficha_id`, `numero`, `ubicacion_punto`, `punto_toma`, `fecha_muestreo`, `hora_muestreo`, `cloro_residual_mgL`, `usuario_nombre`, `usuario_dni`, `usuario_firma`) VALUES
(1, 1, 1, 'Reservorio', 'Reservorio', '2026-06-15', '10:00:00', 0.80, NULL, NULL, 0),
(2, 1, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-15', '10:30:00', 0.70, 'EDGAR DIEGO CHARA APAZA', '71322936', 0),
(3, 1, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-15', '10:55:00', 0.60, 'LUZ MAMANI PEÑA', '00502122', 0),
(4, 1, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-15', '11:05:00', 0.50, 'JAZMIN CHURA QUENTA', '74585963', 0),
(5, 2, 1, 'Reservorio', 'Reservorio', '2026-06-15', '12:00:00', 7.00, NULL, NULL, 0),
(6, 2, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-15', '12:06:00', 6.00, 'DIEGO CHARA', '71322936', 0),
(7, 2, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-15', '12:20:00', 5.50, 'ANTONIA MAMANI', '74458546', 0),
(8, 2, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-15', '12:40:00', 5.00, 'JULIA GOMEZ', '74455859', 0),
(9, 3, 1, 'Reservorio', 'Reservorio', '2026-06-18', '10:00:00', 4.01, NULL, NULL, 0),
(10, 3, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-18', '10:15:00', 3.99, NULL, NULL, 0),
(11, 3, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-18', '10:35:00', 3.85, NULL, NULL, 0),
(12, 3, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-18', '10:55:00', NULL, NULL, NULL, 0),
(13, 4, 1, 'Reservorio', 'Reservorio', '2026-06-18', '05:00:00', 0.30, NULL, NULL, 0),
(14, 4, 2, 'Primera Vivienda', 'Primera Vivienda', NULL, '05:10:00', 0.30, NULL, NULL, 0),
(15, 4, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', NULL, '05:20:00', 0.30, NULL, NULL, 0),
(16, 4, 4, 'Ultima Vivienda', 'Ultima Vivienda', NULL, '05:40:00', 0.30, NULL, NULL, 0),
(17, 5, 1, 'Reservorio', 'Reservorio', '2026-06-18', '10:00:00', 6.01, NULL, NULL, 0),
(18, 5, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-18', '10:20:00', 6.01, 'EDGAR DIEGO CHARA APAZA', '71322936', 0),
(19, 5, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-18', '10:50:00', 6.01, 'DIEGO CHARA', '71322936', 0),
(20, 5, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-18', '11:00:00', 6.01, 'DIEGO CHARA', '71322936', 0),
(21, 6, 1, 'Reservorio', 'Reservorio', '2026-06-18', '10:00:00', 0.26, NULL, NULL, 0),
(22, 6, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-18', '10:20:00', 0.26, NULL, NULL, 0),
(23, 6, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-18', '10:30:00', 0.26, NULL, NULL, 0),
(24, 6, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-18', '10:40:00', 0.26, NULL, NULL, 0),
(25, 7, 1, 'Reservorio', 'Reservorio', '2026-06-22', '10:00:00', 1.40, NULL, NULL, 0),
(26, 7, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-22', '10:20:00', 1.30, 'LUIS GONZALES', '71322936', 0),
(27, 7, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-22', '10:45:00', 1.20, 'ALFREDO GONZALES', '71322936', 0),
(28, 7, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-22', '10:55:00', 0.58, 'JULIAN MAMANI', '71322936', 0),
(29, 8, 1, 'Reservorio', 'Reservorio', '2026-06-22', '11:00:00', 1.40, NULL, NULL, 0),
(30, 8, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-22', '11:15:00', 1.00, 'PEPE MAMANI', '71322945', 0),
(31, 8, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-22', '11:30:00', 0.80, 'JUAN MAMANI', '71322922', 0),
(32, 8, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-22', '11:45:00', 0.60, 'JULIA QUISPE', '71322914', 0),
(33, 9, 1, 'Reservorio', 'Reservorio', '2026-06-24', '10:00:00', 1.40, NULL, NULL, 0),
(34, 9, 2, 'Primera Vivienda', 'Primera Vivienda', '2026-06-24', '10:15:00', 1.20, 'LUIS GONZALES', '71322936', 0),
(35, 9, 3, 'Vivienda Intermedia', 'Vivienda Intermedia', '2026-06-24', '10:25:00', 0.90, 'PEPE MAMANI', '71322945', 0),
(36, 9, 4, 'Ultima Vivienda', 'Ultima Vivienda', '2026-06-24', '10:45:00', 0.80, 'jhon mamani', '85541225', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ficha_tecnica`
--

DROP TABLE IF EXISTS `ficha_tecnica`;
CREATE TABLE IF NOT EXISTS `ficha_tecnica` (
  `id` int NOT NULL AUTO_INCREMENT,
  `centro_poblado_id` int DEFAULT NULL,
  `localidad_anexo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `distrito` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provincia` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `departamento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `establecimiento_salud` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_registro` date DEFAULT NULL,
  `municipalidad` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jass` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_sistema_agua` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_bombeo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre_fuente_captacion` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reservorio_1_fecha` date DEFAULT NULL,
  `reservorio_1_hora` time DEFAULT NULL,
  `reservorio_1_valor` decimal(5,2) DEFAULT NULL,
  `reservorio_2_fecha` date DEFAULT NULL,
  `reservorio_2_hora` time DEFAULT NULL,
  `reservorio_2_valor` decimal(5,2) DEFAULT NULL,
  `ubicacion_punto` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `punto_toma` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_muestreo` date DEFAULT NULL,
  `hora_muestreo` time DEFAULT NULL,
  `cloro_residual_mgL` decimal(5,2) DEFAULT NULL,
  `usuario_nombre` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_dni` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `usuario_firma` tinyint(1) DEFAULT '0',
  `observacion_1` text COLLATE utf8mb4_unicode_ci,
  `observacion_2` text COLLATE utf8mb4_unicode_ci,
  `representante_oc` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `responsable_area_tecnica` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `representante_drvcs_grvcs` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pdf_archivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pdf_nombre_original` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ficha_centro_poblado` (`centro_poblado_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ficha_tecnica`
--

INSERT INTO `ficha_tecnica` (`id`, `centro_poblado_id`, `localidad_anexo`, `distrito`, `provincia`, `departamento`, `establecimiento_salud`, `fecha_registro`, `municipalidad`, `jass`, `tipo_sistema_agua`, `tipo_bombeo`, `nombre_fuente_captacion`, `reservorio_1_fecha`, `reservorio_1_hora`, `reservorio_1_valor`, `reservorio_2_fecha`, `reservorio_2_hora`, `reservorio_2_valor`, `ubicacion_punto`, `punto_toma`, `fecha_muestreo`, `hora_muestreo`, `cloro_residual_mgL`, `usuario_nombre`, `usuario_dni`, `usuario_firma`, `observacion_1`, `observacion_2`, `representante_oc`, `responsable_area_tecnica`, `representante_drvcs_grvcs`, `pdf_archivo`, `pdf_nombre_original`) VALUES
(1, 2, 'CHAPI II', 'PALCA', 'TACNA', 'TACNA', 'PUESTO DE SALUD CHAPI II', '2026-06-15', 'Municipalidad de palca', 'JASS CHAPI II', 'Gravedad simple', 'Red', 'S23212223202', '2026-06-15', '10:00:00', 0.80, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-15', '10:00:00', 0.80, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_1_20260615_170946_4f6e1058.pdf', 'ffc2d7ac-e7c8-4481-9414-94fa196be2f2.pdf'),
(2, 4, 'VILA VILANI', 'PALCA', 'TACNA', 'TACNA', 'PUESTO DE SALUD VILANI VILANI', '2026-06-15', 'Municipalidad de palca', 'JASS VILA VILANI', 'Gravedad simple', 'Red', 'S23212223205', '2026-06-15', '12:00:00', 7.00, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-15', '12:00:00', 7.00, 'Javier', NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_2_20260616_033422_3f2ea581.pdf', 'ffc2d7ac-e7c8-4481-9414-94fa196be2f2.pdf'),
(3, 4, 'VILA VILANI', 'PALCA', 'TACNA', 'TACNA', 'PUESTO SALUD VILA VILANI', '2026-06-18', 'Municipalidad Palca', 'JASS VILA VILANI', 'Gravedad simple', 'Red', 'S23212223252', '2026-06-18', '10:00:00', 4.01, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-18', '10:00:00', 4.01, 'Javier', NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_3_20260618_222533_47b80e9b.pdf', '658926ea-b74a-45d6-8368-0221663fb7a6.pdf'),
(4, 2, 'CHAPI II', 'PALCA', 'TACNA', 'TACNA', 'PUESTO DE SALUD CHAPI II', '2026-06-18', 'Municipalidad de palca', 'JASS CHAPI II', 'Gravedad simple', 'Red', 'S23212223205', '2026-06-18', '05:00:00', 0.30, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-18', '05:00:00', 0.30, 'Javier', NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_4_20260618_223036_a8c61123.pdf', 'ACTA MODULO 3.pdf'),
(5, 2, 'CHAPI II', 'PALCA', 'TACNA', 'TACNA', 'PUESTO DE SALUD CHAPI II', '2026-06-18', 'Municipalidad de palca', 'JASS CHAPI II', 'Gravedad simple', 'Red', 'S23212223205', '2026-06-18', '10:00:00', 6.01, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-18', '10:00:00', 6.01, 'Javier', NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_5_20260618_230445_9e5edc3f.pdf', 'img20260515_09031100.pdf'),
(6, 2, 'CHAPI II', 'PALCA', 'TACNA', 'TACNA', 'PUESTO DE SALUD CHAPI II', '2026-06-18', 'Municipalidad de palca', 'JASS CHAPI II', 'Gravedad simple', 'Red', 'S23212223202', '2026-06-18', '10:00:00', 0.26, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-18', '10:00:00', 0.26, 'Javier', NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_6_20260618_230859_5817d56a.pdf', 'img20260515_09031100.pdf'),
(7, 9, 'PRUMUGE AGRO', 'ALTO DE LA ALIANZA', 'TACNA', 'TACNA', 'PUESTO DE SALUD ALTO DE LA ALIANZA', '2026-06-22', 'Municipalidad Alto de la alianza', 'JASS PROMUGE AGRO', 'Gravedad simple', 'Reservorio', '2301020008', '2026-06-22', '10:00:00', 1.40, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-22', '10:00:00', 1.40, 'Javier', NULL, 0, 'NINGUNA', NULL, NULL, NULL, NULL, 'adjunto_7_20260622_222513_e1806b8e.pdf', 'RHE10416887336E00191.pdf'),
(8, 13, '10 DE MAYO', 'YARADA LOS PALOS', 'TACNA', 'TACNA', 'PUESTO DE SALUD 10 DE MAYO', '2026-06-22', 'MUNICIPALIDAD YARADA LOS PALOS', 'JASS YARADA LOS PALOS', 'Gravedad simple', 'Reservorio', 'S230111002001', '2026-06-22', '11:00:00', 1.40, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-22', '11:00:00', 1.40, 'Javier', NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_8_20260623_035213_cc9e7abd.pdf', 'LABORATORIO LISTAS ACL.pdf'),
(9, 14, 'CINTRO CENTRAL', 'LOCUMBA', 'JORGE BASADRE', 'TACNA', 'PUESTO DE SALUD CINTO CENTRAL', '2026-06-24', 'Municipalidad de locumba', 'JASS CINTRO CENTRAL', 'Gravedad simple', 'Reservorio', 'S23011100222', '2026-06-24', '10:00:00', 1.40, NULL, NULL, NULL, 'Reservorio', 'Reservorio', '2026-06-24', '10:00:00', 1.40, 'Javier', NULL, 0, NULL, NULL, NULL, NULL, NULL, 'adjunto_9_20260624_195553_5c1a72a6.pdf', 'ANEXOS (1).pdf');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `jass`
--

DROP TABLE IF EXISTS `jass`;
CREATE TABLE IF NOT EXISTS `jass` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `centro_poblado_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_jass_centros` (`centro_poblado_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `jass`
--

INSERT INTO `jass` (`id`, `nombre`, `centro_poblado_id`) VALUES
(1, 'JASS CHAPI II', 2),
(2, 'JASS VILA VILANI', 4),
(3, 'JASS PROMUGE AGRO', 9),
(4, 'JASS YARADA LOS PALOS', 13),
(5, 'JASS CINTRO CENTRAL', 14),
(6, 'JASS CALANA', 15);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `municipalidades`
--

DROP TABLE IF EXISTS `municipalidades`;
CREATE TABLE IF NOT EXISTS `municipalidades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `distrito` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provincia` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `departamento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `municipalidades`
--

INSERT INTO `municipalidades` (`id`, `nombre`, `distrito`, `provincia`, `departamento`) VALUES
(1, 'MUNICIPALIDAD DISTRITAL DE PALCA', 'PALCA', 'TACNA', 'TACNA'),
(2, 'MUNICIPALIDAD DISTRITAL DE TARATA', 'TARATA', 'TARATA', 'TACNA'),
(3, 'MUNICIPALIDAD DISTRITAL DE CALANA', 'CALANA', 'TACNA', 'TACNA'),
(4, 'MUNICIPALIDAD DISTRITAL DE LOCUMBA', 'LOCUMBA', 'JORGE BASADRE', 'TACNA'),
(5, 'MUNICIPALIDAD DISTRITAL ALTO DE LA ALIANZA', 'ALTO DE LA ALIANZA', 'TACNA', 'TACNA'),
(6, 'MUNICIPALIDAD DISTRITAL YARADA LOS PALOS', 'YARADA LOS PALOS', 'TACNA', 'TACNA'),
(7, 'MUNICIPALIDAD DE LOCUMBA', 'LOCUMBA', 'JORGE BASADRE', 'TACNA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `periodos_monitoreo`
--

DROP TABLE IF EXISTS `periodos_monitoreo`;
CREATE TABLE IF NOT EXISTS `periodos_monitoreo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre_periodo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci DEFAULT 'Activo',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `programacion_asistencia`
--

DROP TABLE IF EXISTS `programacion_asistencia`;
CREATE TABLE IF NOT EXISTS `programacion_asistencia` (
  `id` int NOT NULL AUTO_INCREMENT,
  `solicitud_id` int NOT NULL,
  `fecha_programada` date NOT NULL,
  `hora_programada` time NOT NULL,
  `tecnico_asignado` int NOT NULL,
  `zona_localizacion` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Programada','Confirmada','Reprogramada','Finalizada') COLLATE utf8mb4_unicode_ci DEFAULT 'Programada',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `fecha_confirmacion` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_programacion_solicitudes` (`solicitud_id`),
  KEY `fk_programacion_tecnicos` (`tecnico_asignado`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `programacion_asistencia`
--

INSERT INTO `programacion_asistencia` (`id`, `solicitud_id`, `fecha_programada`, `hora_programada`, `tecnico_asignado`, `zona_localizacion`, `estado`, `observaciones`, `fecha_confirmacion`) VALUES
(1, 1, '2026-06-20', '10:00:00', 3, 'CHAPI II', 'Finalizada', 'SE PIDE QUE ESTE PRESENTE UN MIEMBRO DE LAS JASS', '2026-06-01 21:14:06'),
(2, 2, '2026-06-11', '11:00:00', 3, 'CHAPI II', 'Programada', 'hunhunuhnh', '2026-06-01 21:16:20'),
(3, 3, '2026-06-05', '11:00:00', 3, 'D', 'Programada', '', '2026-06-03 23:39:19'),
(4, 3, '2026-06-05', '10:00:00', 3, 'TARATA', 'Finalizada', 'NINGUNA', '2026-06-15 21:23:18'),
(5, 4, '2026-06-17', '11:00:00', 3, 'TARATA', 'Finalizada', 'SE DARA ASISTENCIA TECNICA', '2026-06-16 03:28:27'),
(6, 5, '2026-06-19', '11:00:00', 3, 'chapi ii', 'Programada', '', '2026-06-18 23:02:01'),
(7, 6, '2026-06-23', '11:00:00', 3, 'ALTO DE LA ALIANZA', 'Finalizada', 'SE ESPERA PUNTUAL', '2026-06-23 03:34:32'),
(8, 7, '2026-06-24', '11:00:00', 3, 'CINTRO CENTRAL', 'Finalizada', '', '2026-06-24 19:48:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `puntos_muestreo`
--

DROP TABLE IF EXISTS `puntos_muestreo`;
CREATE TABLE IF NOT EXISTS `puntos_muestreo` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sistema_agua_id` int NOT NULL,
  `tipo_punto` enum('Reservorio','Primera Vivienda','Vivienda Intermedia','Última Vivienda') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_puntos_sistemas` (`sistema_agua_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes`
--

DROP TABLE IF EXISTS `reportes`;
CREATE TABLE IF NOT EXISTS `reportes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo` enum('Cloro','Asistencia','Solicitud','Alerta') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_generacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `generado_por` int NOT NULL,
  `contenido` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `fk_reportes_usuarios` (`generado_por`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre_rol` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre_rol` (`nombre_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id`, `nombre_rol`, `descripcion`) VALUES
(1, 'Administrador', 'Encargado de Administrar toda la funcionalidad del sistema '),
(2, 'Municipalidad', 'Usuario municipal que solicita asistencia tecnica'),
(3, 'Gobierno Regional', 'Usuario del gobierno regional que agenda y atiende asistencias tecnicas');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sistemas_agua`
--

DROP TABLE IF EXISTS `sistemas_agua`;
CREATE TABLE IF NOT EXISTS `sistemas_agua` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_sistema` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `centro_poblado_id` int NOT NULL,
  `municipalidad_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_sistemas_centros` (`centro_poblado_id`),
  KEY `fk_sistemas_municipalidades` (`municipalidad_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `sistemas_agua`
--

INSERT INTO `sistemas_agua` (`id`, `nombre`, `tipo_sistema`, `centro_poblado_id`, `municipalidad_id`) VALUES
(3, '2301020008', 'Gravedad sin tratamiento', 9, 5),
(4, 'S230107006101', 'Gravedad sin tratamiento', 3, 1),
(5, 'S230107007001', 'Gravedad sin tratamiento', 4, 1),
(6, 'S230111002001', 'Gravedad sin tratamiento', 13, 6),
(7, 'S23011100222', 'Gravedad sin tratamiento', 14, 4),
(8, 'S2301070061012', 'Gravedad sin tratamiento', 15, 3);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_asistencia`
--

DROP TABLE IF EXISTS `solicitudes_asistencia`;
CREATE TABLE IF NOT EXISTS `solicitudes_asistencia` (
  `id` int NOT NULL AUTO_INCREMENT,
  `centro_poblado_id` int NOT NULL,
  `usuario_id` int NOT NULL,
  `motivo` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `fecha_solicitud` date NOT NULL,
  `estado` enum('Pendiente','En Proceso','Atendida') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
  `tecnico_asignado` int DEFAULT NULL,
  `fecha_atencion` date DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `fk_solicitudes_centros` (`centro_poblado_id`),
  KEY `fk_solicitudes_usuarios` (`usuario_id`),
  KEY `fk_solicitudes_tecnicos` (`tecnico_asignado`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes_asistencia`
--

INSERT INTO `solicitudes_asistencia` (`id`, `centro_poblado_id`, `usuario_id`, `motivo`, `descripcion`, `fecha_solicitud`, `estado`, `tecnico_asignado`, `fecha_atencion`, `observaciones`) VALUES
(1, 2, 5, 'SE SOLICITA ASITENCIA TECNICA PORQUE ESTA MALA  LA CLORACION', 'CON URGENCIA', '2026-06-01', 'Atendida', 3, '2026-06-18', 'SE PIDE QUE ESTE PRESENTE UN MIEMBRO DE LAS JASS'),
(2, 1, 3, 'hbhububhubhubhu', 'uh8huhuhuh', '2026-06-01', 'En Proceso', 3, '2026-06-11', 'hunhunuhnh'),
(3, 1, 3, 'VISITA TECNICA', 'DIKHDASKDADAKJDSALS', '2026-06-03', 'Atendida', 3, '2026-06-15', 'NINGUNA'),
(4, 1, 3, 'EL SISTEMA NO SE ENCUNTRA CLORADO', 'EL SISTEMA NO SE ENCUNTRA CLORADO', '2026-06-16', 'Atendida', 3, '2026-06-15', 'SE DARA ASISTENCIA TECNICA'),
(5, 2, 3, 'el sitema no funciona , o no se encuentra clorando', '', '2026-06-18', 'En Proceso', 3, '2026-06-19', ''),
(6, 9, 3, 'SOLICITO ASISTENCIA TECNICA , `PORQUE FALTA DE CONOCIMIENTOS , NUEVA JASS .', 'NUEVA JASS', '2026-06-23', 'Atendida', 3, '2026-06-22', 'SE ESPERA PUNTUAL'),
(7, 14, 3, 'BAJO NIVEL DE CLORACION', 'URGENCIA', '2026-06-24', 'Atendida', 3, '2026-06-24', '');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `correo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contrasena` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol_id` int NOT NULL,
  `municipalidad_id` int DEFAULT NULL,
  `estado` tinyint(1) DEFAULT '1',
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `correo` (`correo`),
  KEY `fk_usuarios_roles` (`rol_id`),
  KEY `idx_usuarios_municipalidad_id` (`municipalidad_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `correo`, `contrasena`, `rol_id`, `municipalidad_id`, `estado`, `fecha_creacion`) VALUES
(1, 'Diego', 'edgarsenati@gmail.com', '$2y$12$/7HCxDxiFVIyONMYGPbyZu7oJM5Jp6ZIC0jw2yysHjMHqTVSskbk6', 1, NULL, 1, '2026-05-25 00:22:03'),
(2, 'erika', 'erika@gmail.com', '$2y$12$pgqlo9qbiMh0aFULSFI9Zefr6qb3wrTXLSr0i1MC3BV0KiEVJXFfm', 1, NULL, 0, '2026-05-25 00:38:21'),
(3, 'Javier', 'Javier@gmail.com', '$2y$10$OYMg34T9TZ987LhdggV6j.MnPf/sSA6SbUIzt0AivR9LfKRIsUU42', 1, NULL, 1, '2026-05-25 01:14:21'),
(4, 'alfredo', 'alfredo@gmail.com', '$2y$10$5sLd4qsSLz6I2QDAMfMDwOirqkjlg0KrA9oRmksWLq2xkFJGEHwc.', 1, NULL, 0, '2026-05-25 01:25:59'),
(5, 'luis', 'luis@gmail.com', '$2y$10$X/wa/4CyuUbYkAtNFiP96Ow0DWxI3mXYcnPUd.uCQjbgMi0TU.nLW', 2, NULL, 1, '2026-06-01 17:03:06'),
(6, 'carlos', 'carlos@gmail.com', '$2y$10$M139ypGM40P3Xq8qm/cL9eOi7Cw/ICGa0myL7F5ozwlB4XlwQztAm', 2, NULL, 1, '2026-06-15 21:33:01'),
(7, 'edwin vargas poma', 'edwin@gmail.com', '$2y$10$Q7pLim9WlZbRvOgHdaC5DebBC5oqZZKzxPoovejCK6FmFYzu6.f1i', 2, 3, 1, '2026-06-23 04:23:16'),
(8, 'joel vargas poma', 'joel@gmail.com', '$2y$10$V5sK6gEH16eVOryk.W9eY.hlqAnLqJrohMaDYTTmRzO2mFsAyWcgK', 2, 1, 1, '2026-06-23 04:29:21');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_centros_poblados`
--

DROP TABLE IF EXISTS `usuario_centros_poblados`;
CREATE TABLE IF NOT EXISTS `usuario_centros_poblados` (
  `usuario_id` int NOT NULL,
  `centro_poblado_id` int NOT NULL,
  PRIMARY KEY (`usuario_id`,`centro_poblado_id`),
  KEY `idx_usuario_centros_centro` (`centro_poblado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario_centros_poblados`
--

INSERT INTO `usuario_centros_poblados` (`usuario_id`, `centro_poblado_id`) VALUES
(8, 2),
(8, 3),
(8, 4),
(8, 10);

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `alertas`
--
ALTER TABLE `alertas`
  ADD CONSTRAINT `fk_alertas_solicitudes` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes_asistencia` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `centros_poblados`
--
ALTER TABLE `centros_poblados`
  ADD CONSTRAINT `fk_centros_distritos` FOREIGN KEY (`distrito_id`) REFERENCES `distritos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_centros_municipalidades` FOREIGN KEY (`municipalidad_id`) REFERENCES `municipalidades` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `centro_cuestionario`
--
ALTER TABLE `centro_cuestionario`
  ADD CONSTRAINT `fk_cuestionario_centros` FOREIGN KEY (`centro_poblado_id`) REFERENCES `centros_poblados` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `ficha_adjuntos`
--
ALTER TABLE `ficha_adjuntos`
  ADD CONSTRAINT `fk_ficha_adjuntos_ficha` FOREIGN KEY (`ficha_id`) REFERENCES `ficha_tecnica` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `ficha_red_distribucion`
--
ALTER TABLE `ficha_red_distribucion`
  ADD CONSTRAINT `fk_ficha_red_ficha` FOREIGN KEY (`ficha_id`) REFERENCES `ficha_tecnica` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `ficha_tecnica`
--
ALTER TABLE `ficha_tecnica`
  ADD CONSTRAINT `fk_ficha_centros` FOREIGN KEY (`centro_poblado_id`) REFERENCES `centros_poblados` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `jass`
--
ALTER TABLE `jass`
  ADD CONSTRAINT `fk_jass_centros` FOREIGN KEY (`centro_poblado_id`) REFERENCES `centros_poblados` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `programacion_asistencia`
--
ALTER TABLE `programacion_asistencia`
  ADD CONSTRAINT `fk_programacion_solicitudes` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes_asistencia` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_programacion_tecnicos` FOREIGN KEY (`tecnico_asignado`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `puntos_muestreo`
--
ALTER TABLE `puntos_muestreo`
  ADD CONSTRAINT `fk_puntos_sistemas` FOREIGN KEY (`sistema_agua_id`) REFERENCES `sistemas_agua` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `reportes`
--
ALTER TABLE `reportes`
  ADD CONSTRAINT `fk_reportes_usuarios` FOREIGN KEY (`generado_por`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `sistemas_agua`
--
ALTER TABLE `sistemas_agua`
  ADD CONSTRAINT `fk_sistemas_centros` FOREIGN KEY (`centro_poblado_id`) REFERENCES `centros_poblados` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sistemas_municipalidades` FOREIGN KEY (`municipalidad_id`) REFERENCES `municipalidades` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `solicitudes_asistencia`
--
ALTER TABLE `solicitudes_asistencia`
  ADD CONSTRAINT `fk_solicitudes_centros` FOREIGN KEY (`centro_poblado_id`) REFERENCES `centros_poblados` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_solicitudes_tecnicos` FOREIGN KEY (`tecnico_asignado`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_solicitudes_usuarios` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `fk_usuarios_roles` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario_centros_poblados`
--
ALTER TABLE `usuario_centros_poblados`
  ADD CONSTRAINT `fk_usuario_centros_centro` FOREIGN KEY (`centro_poblado_id`) REFERENCES `centros_poblados` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuario_centros_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
