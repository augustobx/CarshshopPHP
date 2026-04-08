-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 08-04-2026 a las 09:43:43
-- Versión del servidor: 8.0.42
-- Versión de PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `c2801249_csdbv4`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` int NOT NULL,
  `nombre_completo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dni` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `telefono` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `domicilio` text COLLATE utf8mb4_unicode_ci,
  `comentarios` text COLLATE utf8mb4_unicode_ci,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `nombre_completo`, `dni`, `fecha_nacimiento`, `telefono`, `email`, `domicilio`, `comentarios`, `fecha_registro`) VALUES
(1, 'Augusto Basquez', '0', '1993-11-10', '3329684696', 'augustobasquez@gmail.com', 'Pavon 345', 'SC', '2025-10-17 08:48:17'),
(2, 'candela gonzalez', '43513522', '2000-04-13', '3329332800', '', 'davila 147', '', '2025-10-18 10:31:01'),
(3, 'jose carlos soria', '35001541', '1989-11-03', '3329333334', '', '9 de julio 65 gdor. castro ', '', '2025-10-18 10:32:38'),
(4, 'gustavo dario tonetti ', '36381262', '1992-03-30', '3329389467', '', 'ruta 9 km 213 s/n', '', '2025-10-18 10:34:10'),
(5, 'candela miño', '40189984', '1997-06-27', '3329557444', '', 'payador ayrala 2800', '', '2025-10-18 10:36:15'),
(6, 'miguel angel motta', '33422965', '1988-01-19', '3329628342', '', '3 de febrero 705', '', '2025-10-18 10:38:04'),
(7, 'maria eugenia martinez', '32657310', '1987-02-09', '3329628342', '', 'joaquin v. gonzalez 865', '', '2025-10-18 10:39:53'),
(8, 'maria sol caviedes', '39763549', '1997-07-07', '', '', 'laprida 1116 baradero', '', '2025-10-20 10:41:30'),
(9, 'Juan gonzalez', '37952812', '1993-12-06', '3329476248', '', 'miguel rosello 97', '', '2025-10-20 10:42:29'),
(10, 'guido andres sosa ferreira', '94852858', '1987-01-16', '1132393150', '', 'los claveles 33333 escobar', '', '2025-10-20 10:43:50'),
(11, 'jorge mariano sendon', '24599400', '1975-10-22', '3329633722', '', 'combate de obligado 1790', '', '2025-10-20 10:44:49'),
(12, 'juan carlos scazzariello', '12528775', '1957-03-11', '3329509002', '', 'san lorenzo 25', '', '2025-10-20 10:46:06'),
(13, 'mariela veronica ferraro', '27725176', '1977-11-17', '2477504799', '', 'san martin 25', '', '2025-10-20 10:48:11'),
(14, 'sergio daniel ibarrola', '27723446', '1979-10-21', '3329544902', '', 'javier rivero 1220', '', '2025-10-20 10:49:22'),
(15, 'gaston gerini', '37675130', NULL, '+5512988669204', '', 'benefactora sanpedrina 401', '', '2025-10-20 10:51:58'),
(16, 'mauro david velazquez', '29031370', '1982-01-01', '1156004105', '', 'anibal de anton 2180', '', '2025-10-20 10:53:19'),
(17, 'facundo nicolas scorsa', '35316756', '1990-09-17', '', '', 'pueyredon 1878 villa ballester', '', '2025-10-20 10:54:30'),
(18, 'jorge nicolas bolla', '36660464', '1992-03-08', '3329649011', '', '25 de mayo 2580', '', '2025-10-20 10:56:15'),
(19, 'macarena luz budiño', '41579853', '1997-01-24', '3329403434', '', 'casella y belgrano s/n 167 14 fonavi 1', '', '2025-10-20 10:57:38'),
(20, 'marcos antonio olivera', '43196837', '2001-04-06', '3329539539', '', 'liniers 2150', '', '2025-10-20 11:00:13'),
(21, 'nicolas emanuel gauna', '33950641', '1988-07-18', '3329310969', '', 'maipu 611 snta lucia', '', '2025-10-20 11:01:26'),
(22, 'salvador antonio bordonaro', '22394577', '1971-10-01', '3329200822', '', 'san juan 656 gdor. castro ', '', '2025-10-20 11:02:45'),
(23, 'romina gisela medina', '32324136', '1986-05-22', '', '', 'molina 470', '', '2025-10-20 11:04:13'),
(24, 'maria jose romero', '40979645', '1996-10-30', '3329333794', '', 'guemes 1435', '', '2025-10-20 11:05:21'),
(25, 'veronica andrea almada', '22476063', '1972-01-22', '3329642848', '', 'san lorenzo 902', '', '2025-10-20 11:06:18'),
(26, 'norma hornestina scipioni', '17559735', '1965-11-03', '3329316843', '', 'romulo naon 790', '', '2025-10-20 11:07:38'),
(27, 'maria eugenia manchone', '31907905', '1985-12-02', '3329665494', '', 'maximo millan 1170', '', '2025-10-20 11:09:00'),
(28, 'melisa cirilo', '32957518', '1987-07-23', '3329555758', '', 'bottaro 420', '', '2025-10-20 11:10:00'),
(29, 'dante paladini', '33950557', '1988-08-16', '3329555758', '', 'salta 730', '', '2025-10-20 11:11:22'),
(30, 'mariano miguel vecchio', '30433397', '1983-11-08', '3329542863', '', 'caroni 635', '', '2025-10-20 11:13:37'),
(31, 'vanesa susana farias ', '30050533', '1983-04-16', '3329337754', '', 'alvarado 555', '', '2025-10-20 11:15:01'),
(32, 'lucas alberto valeiras', '29320610', '1982-03-12', '3329337754', '', 'alvarado 555', '', '2025-10-20 11:16:07'),
(33, 'nicolas bustamante', '41072620', '1998-03-14', '3329381981', '', 'larralde 215', '', '2025-10-20 11:17:07'),
(34, 'miguel eduardo taurizano', 'M7963435', '1950-05-15', '3329469394', '', 'roque saenz peña 55', '', '2025-10-20 11:18:34'),
(35, 'olga susana de vicenzi', '10946206', '1954-06-24', '3329469394', '', 'roque saenz peña 55', '', '2025-10-20 11:20:14'),
(36, 'osmar alvide buffet', '10976639', '1953-11-05', '3489566227', '', 'ricardo rojas 1190 villa nueva buenos aires', '', '2025-10-20 11:21:57'),
(37, 'daniela fernanda landi ', '28305345', '1980-09-20', '3329563590', '', 'rivadavia 285 rio tala', '', '2025-10-20 11:23:48'),
(38, 'gabriel alberto acosta', '23950662', '1974-06-20', '3413399089', '', 'el lapacho 644', '', '2025-10-20 11:24:59'),
(39, 'marcos eliseo almada', '32957501', '1987-07-11', '3329331432', '', '11 de septiembre 1830', '', '2025-10-20 11:26:14'),
(40, 'eliana estefania duran', '32957581', '1987-08-23', '3329331432', '', '11 de septiemnre 1830', '', '2025-10-20 11:27:08'),
(41, 'geronimo pozzi alcon', '45569817', '2004-02-27', '2235161236', '', 'guemes 760', '', '2025-10-20 11:28:16'),
(42, 'matias bernardo laborde', '31270229', '1984-10-05', '3407440913', '', 'fray luis beltran 951 villa ramallo ', '', '2025-10-21 11:11:06'),
(44, 'pablo cuevas', '0dd', '2025-01-01', '3329385859', '', '', '', '2025-10-23 10:37:43'),
(45, 'gerez franco', '42391299', '2000-02-28', '3329336230', '', 'belgrano 2355 ', '', '2025-10-23 10:39:34'),
(46, 'gonzalo bustamante', '11111', '2000-02-01', '3329338875', '', '', '', '2025-10-23 10:42:36'),
(47, 'rocio lujan zarate', '35114498', '1990-04-12', '3329568898', '', 'carlos noseda 1220', '', '2025-10-23 10:43:40'),
(48, 'leonardo marsico', '32193746', '1986-04-02', '3329568898', '', 'carlos noseda 1220', '', '2025-10-23 10:44:35'),
(49, 'romina soledad rolandria ', '36208034', '1990-12-12', '3329479787', '', 'uruguay 1820', '', '2025-10-23 10:48:46'),
(50, 'laura veronica ortiz', '23437788', '1974-02-11', '3329545429', '', 'sarmiento bis 2520', '', '2025-10-23 10:56:55'),
(51, 'marcelo alejandro consolini', '23065345', '1972-11-25', '3329339695', '', 'libertad 168', '', '2025-10-23 10:58:39'),
(52, 'georgina andrea don', '31675936', '1985-08-20', '1133681838', '', 'crisologo larralde 2065 ', '', '2025-10-23 11:00:32'),
(53, 'gisela vanina macchia ', '23065330', '1972-11-22', '3329554827', '', 'joaquin v. gonzalez 915', '', '2025-10-23 11:01:45'),
(54, 'esteban arbonies', '26164787', '1977-11-12', '3329594181', '', 'litoral 1875', '', '2025-10-23 11:03:24'),
(55, 'carlos alberto alvarez', 'm8558968', '1951-03-30', '3329641208', '', 'chivilcoy 1390', '', '2025-10-23 11:05:18'),
(56, 'ariel oscar pucurull', '36550204', '1992-01-08', '3329618669', '', 'albandea 435', '', '2025-10-23 11:06:22'),
(57, 'leonardo fabian ortega', '24599348', '1975-09-26', '3329542346', '', 'azcuenaga 590', '', '2025-10-23 11:07:40'),
(58, 'malena sciarra', '44365865', '2002-09-26', '3329623756', '', 'guemes 975', '', '2025-10-23 11:09:16'),
(59, 'maximiliano augusto frumento', '32521190', '1987-01-16', '3329592438', '', 'sarmiento 340', '', '2025-10-23 11:12:44'),
(60, 'nelson ruben sanso ', '33950625', '1988-09-04', '3329536518', '', '24 de febrero 2155', '', '2025-10-23 11:14:47'),
(61, 'angeles cid', '31756913', '1985-07-15', '3329536518', '', 'general pueyrredon 475', '', '2025-10-23 11:15:50'),
(62, 'pablo joaquin florenzano', '27187703', '1979-03-12', '3407440168', '', 'buenos aires 546 ramallo', '', '2025-10-23 11:18:13'),
(63, 'damian fabricio panciroli', '23065508', '1973-01-29', '3329539044', '', 'pellegrini 1924', '', '2025-10-23 11:21:07'),
(64, 'maria francisca urrutia ', '24791381', '1975-07-22', '3329538759', '', 'oliveira cesar 1370', '', '2025-10-23 11:29:19'),
(65, 'victor romero ', '2222', '1990-02-02', '3329515188', '', '', '', '2025-10-23 11:30:16'),
(68, 'abel peugeot ', '2222d', '2000-03-03', '3329520889', '', 'ffff', '', '2025-10-23 11:31:24'),
(69, 'fabio vlta. obligado ', '5555', '1990-05-05', '-', '', '-', '', '2025-10-23 11:32:02'),
(70, 'evangelina alfonso', '-------', '1990-04-05', '3329621721', '', 'asss', '', '2025-10-23 11:33:05'),
(71, 'gabriel ceceres', '23065733', '1973-05-17', '3489514908', '', 'fasdfdsa', '', '2025-10-23 11:35:03'),
(73, 'micaela amarillo', '-5651g', '1990-05-04', '3329406520', '', 'fdas', '', '2025-10-23 11:36:41'),
(74, 'tomas faccio', 'asdsdf', '1998-06-05', '3329668869', '', 'asfd', '', '2025-10-23 11:39:25'),
(75, 'leoncino cabrera', '6565465', '2000-05-06', '3329388580', '', 'ljgkl', '', '2025-10-23 11:42:23'),
(76, 'walter sanchez', '25305048', '1977-01-13', '3329574361', '', 'colon 365', '', '2025-10-23 11:44:50'),
(77, 'eduardo gallina', '10670782', '1953-05-25', '', '', 'honorio pueyrredon 415', '', '2025-10-23 11:46:42'),
(79, 'marcela araujo', 'sdGSDFG', '1990-05-05', '3329549093', '', 'dfhfah', '', '2025-10-23 11:49:17'),
(80, 'mariana marcell', '65465', '2000-05-06', '3329522538', '', 'kgfgilh', '', '2025-10-23 11:50:10'),
(81, 'noelia diaz ', 'iojoip', '1999-05-06', '3329537610', '', 'kjhgj', '', '2025-10-23 11:51:40'),
(82, 'adolfo vetta', 'sfdf', '1996-05-06', '3329543611', '', 'sdasdg', '', '2025-10-23 11:54:38'),
(83, 'lucia galan', '655631', '1990-05-01', '3329470452', '', 'fghdf', '', '2025-10-23 11:55:19'),
(84, 'omar pucurull', 'asdfd', '1970-02-05', '3329532537', '', 'sadfsdg', '', '2025-10-23 11:55:49'),
(85, 'carlos furgaracho', '54564', '1970-02-05', '3329321873', '', 'sadgs', '', '2025-10-23 11:57:03'),
(86, 'lucrecia scarfo', '36261', '1990-05-05', '3329647617', '', 'dfag', '', '2025-10-23 11:57:38'),
(87, 'lautaro corti', '56551', '1992-02-06', '3329623940', '', 'fsdag', '', '2025-10-23 11:58:06'),
(88, 'luciana noto', '5656', '1990-05-06', '3329566075', '', 'uyg', '', '2025-10-23 12:01:45'),
(89, 'andres mora', '65466', '1980-05-06', '3329476372', '', 'rthsr', '', '2025-10-23 12:03:03'),
(90, 'bruno rolfo', '654564', '1990-05-02', '3329339171', '', 'kjgh', '', '2025-10-23 12:04:41'),
(93, 'ariel maciel', '04665465', '1985-05-06', '3329200828', '', 'ighkjl', '', '2025-10-23 12:07:44'),
(94, 'dario montaldi', '32657309', '1986-07-20', '3329328014', '', 'dr rojas 2030', '', '2025-10-23 12:09:03'),
(95, 'walter pinto', '65456', '1990-06-05', '3329668157', '', 'liugiul', '', '2025-10-23 12:11:53'),
(96, 'lucas rojas', '29320834', '1982-06-01', '3329561606', '', 'crisologo larralde 1129', '', '2025-10-23 12:13:19'),
(97, 'patricia mesquida ', '27214031', '1979-02-06', '3329666736', '', 'litoral 1875', '', '2025-10-23 12:14:17'),
(98, 'emmanuel berna', '30740710', '1990-06-06', '3329570959', '', 'asdf', '', '2025-10-23 12:15:58'),
(99, 'sergio novo ', 'dfghdf', '1900-02-02', '3329304565', '', 'sdasg', '', '2025-10-23 12:31:54'),
(100, 'esteban mosquera', '37185510', '1993-01-22', '3329598788', '', 'caseros 1335', '', '2025-10-23 12:33:06'),
(102, 'diego ledesma ', '0dsfasdg', '2000-06-03', '3329597741', '', 'fsdghda', '', '2025-10-23 12:34:28'),
(103, 'nelson torrens', 'sdgfsd', '1990-02-06', '3329200903', '', 'sdgasd', '', '2025-10-23 12:35:26'),
(104, 'martin david ortega', '27817639', '1980-03-17', '3329628948', '', '11 de septiembre 320', '', '2025-10-27 10:09:30'),
(105, 'candela maria gonzalez', '40492231', '1997-08-06', '3329337028', '', 'pavon 555', '', '2025-11-18 18:39:55'),
(106, 'laura sarlengo', '34347643', '1988-12-09', '1126469624', '', '', '', '2025-11-29 11:33:22'),
(107, 'jorge andres emilio', '36101855', '1991-05-02', '1125559010', '', '', '', '2025-12-01 11:47:58'),
(108, 'fernando ariel emilio', '43260575', '2001-05-02', '1125559010', '', '', '', '2025-12-01 11:49:08'),
(109, 'miguel angel naya', '10080959', '1951-11-19', '3329557449', '', 'ituzaingo 2420', '', '2025-12-01 12:06:48'),
(110, 'maria julieta alfonzo', '41072648', '1998-03-20', '', '', 'rivadavia 420 - rio tala ', '', '2025-12-02 11:07:47'),
(111, 'lorena beatriz carraud', '32657461', '1987-04-01', '3329474660', '', 'la laguna 45', '', '2025-12-02 19:01:45'),
(112, 'german orlando velo', '30433217', '1983-08-13', ' 3329474660', '', 'bozano 565', '', '2025-12-16 09:17:54'),
(113, 'maria luz ortega mados', '39962113', '1995-01-23', '3329569461', '', 'alvarado 40', '', '2025-12-16 09:23:57'),
(114, 'gustavo jorge egea', '31319531', '1985-06-11', '2634595818', '', 'albuera 370 san martin mendoza', '', '2025-12-20 10:28:19'),
(115, 'tomas osvaldo perez', '39146908', '1995-08-21', '3329513056', '', 'ituzaingo 195', '', '2026-01-05 09:05:15'),
(116, 'raul daniel mirri ', '24599329', '1975-12-29', '3329338718', '', 'hipolito yrigoyen 1140', '', '2026-01-16 18:05:48'),
(117, 'pablo tobias antola', '41724171', '1999-07-09', '', '', 'casella 260 pb 01 fonavi 2 monoblok k', '', '2026-01-27 18:42:25'),
(118, 'ivan alejandro garcia ', '36006550', '1990-11-11', '3329337512', '', 'mateo sbert 1195', '', '2026-02-02 09:22:21'),
(119, 'lucas matias ale', '34932814', '1989-10-12', '', '', 'la laprida 880', '', '2026-02-12 09:09:13'),
(120, 'walter dario loza', '29162931', '1982-04-21', '', '', 'bolivar s/n gdor. castro ', '', '2026-02-12 09:10:25'),
(121, 'agustin mirri ', '6541538', '1999-01-01', '', '', '', '', '2026-02-12 09:10:55'),
(122, 'luis alberto rolon', '39286549', '1996-01-12', '3329320566', '', 'gnral pueyrredon 790', '', '2026-02-12 09:26:35'),
(123, 'pedro buchaman', '37752945', '1993-07-16', '11 5904-4958', '', 'las lomas s/n pilar', '', '2026-02-12 09:29:30'),
(124, 'luciano armando ojeda', '31211365', '1984-11-11', '3329517757', '', 'bartolome mitre 2301', '', '2026-02-12 09:33:23'),
(125, 'mauro jorge cagnoni', '30.683.168', '1983-10-07', '3329520979', '', 'sarmiento 1250', '', '2026-02-12 11:42:34'),
(126, 'Franco Figueroa', '38692101', '1994-12-28', '3329568509', '', 'cruz roja 1180', '', '2026-02-19 19:31:50'),
(127, 'marina carla fiore', '28525196', '1981-01-15', '', '', 'moreno 1174 villa constitucion', '', '2026-02-27 17:54:24'),
(128, 'perez martin', '46427469', NULL, '', '', '', '', '2026-03-12 18:32:28'),
(129, 'braian miguel monje', '45864027', NULL, '', '', '', '', '2026-03-12 18:42:47'),
(130, 'juan pablo gonzalez', '38294639', NULL, '', '', '', '', '2026-03-12 18:58:11'),
(131, 'dalonzo german andres', '21674135', NULL, '', '', '', '', '2026-03-12 19:26:45'),
(132, 'zarate damian ', '30740834', NULL, '', '', '', '', '2026-03-12 20:09:42'),
(133, 'pablo ricardo canales', '20490710', '1968-12-23', '3329415509', '', 'rene simon 1505 baradero', '', '2026-03-14 10:06:52'),
(134, 'juse luis diodati', '14699021', '1961-11-16', '3329598571', '', 'sarmiento 1295', '', '2026-03-14 10:16:20'),
(135, 'rodrigo peiro', '20821428', NULL, '', '', '', '', '2026-03-18 10:05:45'),
(136, 'pascual valentino', '44932202', NULL, '3329639235', '', '', '', '2026-03-19 09:36:21'),
(140, 'nestor fabian gonzalez', '18547120', '1957-06-29', '3329582638', '', 'bajada al puerto 1975', '', '2026-03-19 17:56:53'),
(141, 'martin cid', '42685958', '2000-10-02', '3329335498', '', 'liniers 575', '', '2026-03-19 18:00:18'),
(142, 'conde mariano esteban', '33397230', NULL, '', '', '', '', '2026-03-31 12:24:32'),
(143, 'antonio insfran', '94116989', '1981-08-02', '3329647087', '', 'dsffhf', '', '2026-04-01 12:47:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente_documentos`
--

CREATE TABLE `cliente_documentos` (
  `id_documento` int NOT NULL,
  `id_cliente` int NOT NULL,
  `nombre_archivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `path_archivo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_subida` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion`
--

CREATE TABLE `configuracion` (
  `clave` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `configuracion`
--

INSERT INTO `configuracion` (`clave`, `valor`) VALUES
('bg_image', 'assets/img/backgrounds/bg_1772030559_233.png'),
('dolar', '1405'),
('dolar_blue', '1405'),
('dolar_blue_venta', '1405'),
('dolar_field', 'venta'),
('dolar_source', 'blue'),
('theme_mode', 'thematic'),
('tna', '48.00'),
('tna_anual', '60.00'),
('tna_mensual', '');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `consignaciones`
--

CREATE TABLE `consignaciones` (
  `id_consignacion` int NOT NULL,
  `id_vehiculo` int DEFAULT NULL,
  `id_vendedor_ext` int DEFAULT NULL,
  `precio_consignacion_usd` decimal(10,2) DEFAULT NULL,
  `fecha_asignacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_devolucion` datetime DEFAULT NULL,
  `estado_consignacion` enum('Activa','Finalizada') COLLATE utf8mb4_unicode_ci DEFAULT 'Activa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `consignaciones_agencia`
--

CREATE TABLE `consignaciones_agencia` (
  `id_consignacion_agencia` int NOT NULL,
  `id_vehiculo` int NOT NULL,
  `id_cliente` int NOT NULL,
  `precio_minimo_usd` decimal(10,2) NOT NULL,
  `comision_porcentaje` decimal(5,2) DEFAULT '0.00',
  `estado` enum('Activa','Finalizada') COLLATE utf8mb4_unicode_ci DEFAULT 'Activa',
  `fecha_inicio` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_fin` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `consignaciones_agencia`
--

INSERT INTO `consignaciones_agencia` (`id_consignacion_agencia`, `id_vehiculo`, `id_cliente`, `precio_minimo_usd`, `comision_porcentaje`, `estado`, `fecha_inicio`, `fecha_fin`) VALUES
(1, 91, 143, 17857.14, 8.40, 'Activa', '2026-04-01 12:50:50', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `consignacion_agencia_pagos`
--

CREATE TABLE `consignacion_agencia_pagos` (
  `id_pago` int NOT NULL,
  `id_consignacion_agencia` int NOT NULL,
  `monto_pago_usd` decimal(10,2) NOT NULL,
  `fecha_pago` datetime DEFAULT CURRENT_TIMESTAMP,
  `comentario` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `consignacion_pagos`
--

CREATE TABLE `consignacion_pagos` (
  `id_pago` int NOT NULL,
  `id_consignacion` int NOT NULL,
  `monto_pago_usd` decimal(10,2) NOT NULL,
  `fecha_pago` datetime DEFAULT CURRENT_TIMESTAMP,
  `comentario` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cotizaciones`
--

CREATE TABLE `cotizaciones` (
  `id_cotizacion` int NOT NULL,
  `id_vehiculo` int DEFAULT NULL,
  `nombre_cliente` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `cantidad_cuotas` int DEFAULT NULL,
  `tna` decimal(10,2) DEFAULT NULL,
  `precio_usd` decimal(15,2) DEFAULT NULL,
  `anticipo_usd` decimal(15,2) DEFAULT NULL,
  `dolar` decimal(15,2) DEFAULT NULL,
  `saldo_financiar_usd` decimal(15,2) DEFAULT NULL,
  `cuota_mensual_usd` decimal(15,2) DEFAULT NULL,
  `cuota_mensual_ars` decimal(15,2) DEFAULT NULL,
  `total_a_pagar_usd` decimal(15,2) DEFAULT NULL,
  `total_a_pagar_ars` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cotizaciones`
--

INSERT INTO `cotizaciones` (`id_cotizacion`, `id_vehiculo`, `nombre_cliente`, `fecha_inicio`, `cantidad_cuotas`, `tna`, `precio_usd`, `anticipo_usd`, `dolar`, `saldo_financiar_usd`, `cuota_mensual_usd`, `cuota_mensual_ars`, `total_a_pagar_usd`, `total_a_pagar_ars`, `created_at`) VALUES
(1, 2, 'cliente prueba', '2025-10-14', 12, 0.00, 106761600.00, 35211.00, 1420.00, 106726389.00, 8893865.75, NULL, 106726389.00, NULL, '2025-10-14 21:06:58');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `gastos`
--

CREATE TABLE `gastos` (
  `id_gasto` int NOT NULL,
  `id_tarea` int DEFAULT NULL,
  `monto_ars` decimal(12,2) DEFAULT NULL,
  `monto_usd` decimal(10,2) DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `fecha_gasto` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `gastos`
--

INSERT INTO `gastos` (`id_gasto`, `id_tarea`, `monto_ars`, `monto_usd`, `descripcion`, `fecha_gasto`) VALUES
(1, 11, 185000.00, 124.58, '', '2025-10-17'),
(2, 35, 285000.00, 199.30, '', '2026-03-03'),
(3, 36, 11000.00, 7.69, '', '2026-03-03'),
(4, 37, 190000.00, 132.87, '', '2026-03-04'),
(5, 38, 33500.00, 23.43, '', '2026-03-04'),
(6, 39, 350000.00, 244.76, '', '2026-03-04'),
(7, 40, 28000.00, 19.58, '', '2026-03-07'),
(8, 41, 100000.00, 69.93, '', '2026-03-10'),
(9, 42, 163000.00, 113.99, '', '2026-03-10'),
(10, 43, 200000.00, 140.35, '', '2026-03-11'),
(11, 46, 25000.00, 17.54, '', '2026-03-12'),
(12, 45, 66000.00, 46.32, '', '2026-03-12'),
(13, 44, 267000.00, 187.37, '', '2026-03-12'),
(14, 47, 111660.00, 78.63, '', '2026-03-14'),
(15, 48, 822372.20, 57913.54, '', '2026-03-14'),
(17, 50, 150000.00, 105.63, '', '2026-03-17'),
(18, 51, 230000.00, 160.28, '', '2026-02-10'),
(19, 33, 90000.00, 62.72, '', '2026-03-20'),
(20, 32, 65000.00, 45.30, '', '2026-03-20'),
(21, 52, 95000.00, 66.20, '', '2026-03-21'),
(22, 53, 11000.00, 7.67, '', '2026-03-21'),
(23, 13, 45000.00, 31.36, '', '2026-03-25'),
(24, 12, 300000.00, 209.06, '', '2026-03-25'),
(25, 55, 80000.00, 55.75, '', '2026-03-25'),
(26, 56, 150000.00, 104.53, '', '2026-03-25'),
(27, 57, 100000.00, 69.69, '', '2026-03-25'),
(28, 58, 60000.00, 42.25, '', '2026-03-27'),
(29, 59, 150000.00, 106.01, '', '2026-03-27'),
(30, 60, 160000.00, 113.07, '', '2026-03-30'),
(31, 61, 200000.00, 142.35, '', '2026-04-03'),
(32, 62, 500000.00, 355.87, '', '2026-04-06'),
(33, 63, 190000.00, 135.23, '', '2026-04-06');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamos`
--

CREATE TABLE `prestamos` (
  `id_prestamo` int NOT NULL,
  `id_cliente` int NOT NULL,
  `monto_capital_usd` decimal(12,2) NOT NULL DEFAULT '0.00',
  `monto_capital_ars` decimal(12,2) NOT NULL DEFAULT '0.00',
  `cantidad_cuotas` int NOT NULL DEFAULT '0',
  `interes_mensual` decimal(5,2) DEFAULT '0.00',
  `tna` decimal(5,2) DEFAULT '0.00',
  `valor_cuota_usd` decimal(12,2) DEFAULT '0.00',
  `fecha_creacion` date NOT NULL,
  `estado` enum('En curso','Finalizado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En curso'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `prestamos`
--

INSERT INTO `prestamos` (`id_prestamo`, `id_cliente`, `monto_capital_usd`, `monto_capital_ars`, `cantidad_cuotas`, `interes_mensual`, `tna`, `valor_cuota_usd`, `fecha_creacion`, `estado`) VALUES
(1, 39, 9448.95, 13512000.00, 24, 0.00, 0.00, 393.71, '2026-03-11', 'En curso'),
(2, 25, 7578.95, 10800000.00, 24, 0.00, 0.00, 315.79, '2026-03-12', 'En curso'),
(3, 87, 5661.97, 8040000.00, 24, 0.00, 0.00, 235.92, '2026-03-12', 'En curso'),
(4, 3, 3295.77, 4680000.00, 18, 0.00, 0.00, 183.10, '2026-03-12', 'En curso'),
(5, 96, 7191.55, 10212000.00, 12, 0.00, 0.00, 599.30, '2026-03-12', 'En curso'),
(6, 128, 3746.48, 5320000.00, 14, 0.00, 0.00, 267.61, '2026-03-12', 'En curso'),
(7, 10, 11506.06, 16338600.00, 18, 0.00, 0.00, 639.23, '2026-03-12', 'En curso'),
(8, 129, 5260.56, 7470000.00, 18, 0.00, 0.00, 292.25, '2026-03-12', 'En curso'),
(9, 103, 8332.39, 11832000.00, 12, 0.00, 0.00, 694.37, '2026-03-12', 'En curso'),
(10, 130, 8856.34, 12576000.00, 12, 0.00, 0.00, 738.03, '2026-03-12', 'En curso'),
(11, 2, 16478.87, 23400000.00, 6, 0.00, 0.00, 2746.48, '2026-03-12', 'En curso'),
(12, 100, 2957.75, 4200000.00, 12, 0.00, 0.00, 246.48, '2026-03-12', 'En curso'),
(13, 99, 7605.63, 10800000.00, 12, 0.00, 0.00, 633.80, '2026-03-12', 'En curso'),
(14, 14, 6756.34, 9594000.00, 18, 0.00, 0.00, 375.35, '2026-03-12', 'En curso'),
(15, 131, 3887.32, 5520000.00, 24, 0.00, 0.00, 161.97, '2026-03-12', 'En curso'),
(16, 16, 5915.49, 8400000.00, 24, 0.00, 0.00, 246.48, '2026-03-12', 'En curso'),
(17, 6, 7605.63, 10800000.00, 24, 0.00, 0.00, 316.90, '2026-03-12', 'En curso'),
(18, 22, 12169.01, 17280000.00, 12, 0.00, 0.00, 1014.08, '2026-03-12', 'En curso'),
(19, 124, 12356.34, 17546000.00, 4, 0.00, 0.00, 3089.08, '2026-03-12', 'En curso'),
(20, 125, 10647.89, 15120000.00, 24, 0.00, 0.00, 443.66, '2026-03-12', 'Finalizado'),
(21, 132, 2281.69, 3240000.00, 2, 0.00, 0.00, 1140.85, '2026-03-12', 'En curso'),
(22, 119, 5509.86, 7824000.00, 24, 0.00, 0.00, 229.58, '2026-03-12', 'En curso'),
(23, 20, 4842.25, 6876000.00, 18, 0.00, 0.00, 269.01, '2026-03-12', 'En curso'),
(24, 94, 10259.15, 14568000.00, 24, 0.00, 0.00, 427.46, '2026-03-12', 'En curso'),
(25, 90, 6678.00, 9482760.00, 18, 0.00, 0.00, 371.00, '2026-03-13', 'En curso'),
(26, 115, 6660.00, 9457200.00, 12, 0.00, 0.00, 555.00, '2026-03-13', 'En curso');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamo_cuotas`
--

CREATE TABLE `prestamo_cuotas` (
  `id_cuota` int NOT NULL,
  `id_prestamo` int NOT NULL,
  `numero_cuota` int NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `monto_usd` decimal(12,2) NOT NULL,
  `estado` enum('Pendiente','Pagada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendiente',
  `fecha_pago` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `prestamo_cuotas`
--

INSERT INTO `prestamo_cuotas` (`id_cuota`, `id_prestamo`, `numero_cuota`, `fecha_vencimiento`, `monto_usd`, `estado`, `fecha_pago`) VALUES
(1, 1, 1, '2025-08-10', 393.71, 'Pagada', '2026-03-11 11:20:20'),
(2, 1, 2, '2025-09-10', 393.71, 'Pagada', '2026-03-11 11:20:22'),
(3, 1, 3, '2025-10-10', 393.71, 'Pagada', '2026-03-11 11:22:41'),
(4, 1, 4, '2025-11-10', 393.71, 'Pagada', '2026-03-11 11:20:24'),
(5, 1, 5, '2025-12-10', 393.71, 'Pagada', '2026-03-11 11:20:25'),
(6, 1, 6, '2026-01-10', 393.71, 'Pagada', '2026-03-11 11:20:25'),
(7, 1, 7, '2026-02-10', 393.71, 'Pagada', '2026-03-11 11:20:53'),
(8, 1, 8, '2026-03-10', 393.71, 'Pagada', '2026-03-11 11:20:57'),
(9, 1, 9, '2026-04-10', 393.71, 'Pagada', '2026-04-07 19:05:18'),
(10, 1, 10, '2026-05-10', 393.71, 'Pendiente', NULL),
(11, 1, 11, '2026-06-10', 393.71, 'Pendiente', NULL),
(12, 1, 12, '2026-07-10', 393.71, 'Pendiente', NULL),
(13, 1, 13, '2026-08-10', 393.71, 'Pendiente', NULL),
(14, 1, 14, '2026-09-10', 393.71, 'Pendiente', NULL),
(15, 1, 15, '2026-10-10', 393.71, 'Pendiente', NULL),
(16, 1, 16, '2026-11-10', 393.71, 'Pendiente', NULL),
(17, 1, 17, '2026-12-10', 393.71, 'Pendiente', NULL),
(18, 1, 18, '2027-01-10', 393.71, 'Pendiente', NULL),
(19, 1, 19, '2027-02-10', 393.71, 'Pendiente', NULL),
(20, 1, 20, '2027-03-10', 393.71, 'Pendiente', NULL),
(21, 1, 21, '2027-04-10', 393.71, 'Pendiente', NULL),
(22, 1, 22, '2027-05-10', 393.71, 'Pendiente', NULL),
(23, 1, 23, '2027-06-10', 393.71, 'Pendiente', NULL),
(24, 1, 24, '2027-07-10', 393.71, 'Pendiente', NULL),
(25, 2, 1, '2025-05-10', 315.79, 'Pagada', '2026-03-12 10:18:30'),
(26, 2, 2, '2025-06-10', 315.79, 'Pagada', '2026-03-12 10:18:31'),
(27, 2, 3, '2025-07-10', 315.79, 'Pagada', '2026-03-12 10:18:32'),
(28, 2, 4, '2025-08-10', 315.79, 'Pagada', '2026-03-12 10:18:33'),
(29, 2, 5, '2025-09-10', 315.79, 'Pagada', '2026-03-12 10:18:33'),
(30, 2, 6, '2025-10-10', 315.79, 'Pagada', '2026-03-12 10:18:34'),
(31, 2, 7, '2025-11-10', 315.79, 'Pagada', '2026-03-12 10:18:35'),
(32, 2, 8, '2025-12-10', 315.79, 'Pagada', '2026-03-12 10:18:36'),
(33, 2, 9, '2026-01-10', 315.79, 'Pagada', '2026-03-12 10:18:37'),
(34, 2, 10, '2026-02-10', 315.79, 'Pagada', '2026-03-12 10:18:38'),
(35, 2, 11, '2026-03-10', 315.79, 'Pagada', '2026-03-12 10:18:40'),
(36, 2, 12, '2026-04-10', 315.79, 'Pagada', '2026-04-07 19:05:38'),
(37, 2, 13, '2026-05-10', 315.79, 'Pendiente', NULL),
(38, 2, 14, '2026-06-10', 315.79, 'Pendiente', NULL),
(39, 2, 15, '2026-07-10', 315.79, 'Pendiente', NULL),
(40, 2, 16, '2026-08-10', 315.79, 'Pendiente', NULL),
(41, 2, 17, '2026-09-10', 315.79, 'Pendiente', NULL),
(42, 2, 18, '2026-10-10', 315.79, 'Pendiente', NULL),
(43, 2, 19, '2026-11-10', 315.79, 'Pendiente', NULL),
(44, 2, 20, '2026-12-10', 315.79, 'Pendiente', NULL),
(45, 2, 21, '2027-01-10', 315.79, 'Pendiente', NULL),
(46, 2, 22, '2027-02-10', 315.79, 'Pendiente', NULL),
(47, 2, 23, '2027-03-10', 315.79, 'Pendiente', NULL),
(48, 2, 24, '2027-04-10', 315.79, 'Pendiente', NULL),
(49, 3, 1, '2024-11-10', 235.92, 'Pagada', '2026-03-12 17:57:45'),
(50, 3, 2, '2024-12-10', 235.92, 'Pagada', '2026-03-12 17:57:46'),
(51, 3, 3, '2025-01-10', 235.92, 'Pagada', '2026-03-12 17:57:47'),
(52, 3, 4, '2025-02-10', 235.92, 'Pagada', '2026-03-12 17:57:47'),
(53, 3, 5, '2025-03-10', 235.92, 'Pagada', '2026-03-12 17:57:48'),
(54, 3, 6, '2025-04-10', 235.92, 'Pagada', '2026-03-12 17:57:48'),
(55, 3, 7, '2025-05-10', 235.92, 'Pagada', '2026-03-12 17:57:49'),
(56, 3, 8, '2025-06-10', 235.92, 'Pagada', '2026-03-12 17:57:49'),
(57, 3, 9, '2025-07-10', 235.92, 'Pagada', '2026-03-12 17:57:50'),
(58, 3, 10, '2025-08-10', 235.92, 'Pagada', '2026-03-12 17:57:50'),
(59, 3, 11, '2025-09-10', 235.92, 'Pagada', '2026-03-12 17:57:50'),
(60, 3, 12, '2025-10-10', 235.92, 'Pagada', '2026-03-12 17:57:51'),
(61, 3, 13, '2025-11-10', 235.92, 'Pagada', '2026-03-12 17:57:51'),
(62, 3, 14, '2025-12-10', 235.92, 'Pagada', '2026-03-12 17:57:52'),
(63, 3, 15, '2026-01-10', 235.92, 'Pagada', '2026-03-12 17:57:52'),
(64, 3, 16, '2026-02-10', 235.92, 'Pagada', '2026-03-12 17:57:55'),
(65, 3, 17, '2026-03-10', 235.92, 'Pendiente', NULL),
(66, 3, 18, '2026-04-10', 235.92, 'Pendiente', NULL),
(67, 3, 19, '2026-05-10', 235.92, 'Pendiente', NULL),
(68, 3, 20, '2026-06-10', 235.92, 'Pendiente', NULL),
(69, 3, 21, '2026-07-10', 235.92, 'Pendiente', NULL),
(70, 3, 22, '2026-08-10', 235.92, 'Pendiente', NULL),
(71, 3, 23, '2026-09-10', 235.92, 'Pendiente', NULL),
(72, 3, 24, '2026-10-10', 235.92, 'Pendiente', NULL),
(73, 4, 1, '2025-06-10', 183.10, 'Pagada', '2026-03-12 18:06:31'),
(74, 4, 2, '2025-07-10', 183.10, 'Pagada', '2026-03-12 18:06:32'),
(75, 4, 3, '2025-08-10', 183.10, 'Pagada', '2026-03-12 18:06:35'),
(76, 4, 4, '2025-09-10', 183.10, 'Pagada', '2026-03-12 18:06:36'),
(77, 4, 5, '2025-10-10', 183.10, 'Pagada', '2026-03-12 18:06:37'),
(78, 4, 6, '2025-11-10', 183.10, 'Pagada', '2026-03-12 18:06:39'),
(79, 4, 7, '2025-12-10', 183.10, 'Pagada', '2026-03-12 18:06:40'),
(80, 4, 8, '2026-01-10', 183.10, 'Pagada', '2026-03-12 18:06:41'),
(81, 4, 9, '2026-02-10', 183.10, 'Pagada', '2026-03-12 18:06:43'),
(82, 4, 10, '2026-03-10', 183.10, 'Pagada', '2026-03-12 18:06:45'),
(83, 4, 11, '2026-04-10', 183.10, 'Pendiente', NULL),
(84, 4, 12, '2026-05-10', 183.10, 'Pendiente', NULL),
(85, 4, 13, '2026-06-10', 183.10, 'Pendiente', NULL),
(86, 4, 14, '2026-07-10', 183.10, 'Pendiente', NULL),
(87, 4, 15, '2026-08-10', 183.10, 'Pendiente', NULL),
(88, 4, 16, '2026-09-10', 183.10, 'Pendiente', NULL),
(89, 4, 17, '2026-10-10', 183.10, 'Pendiente', NULL),
(90, 4, 18, '2026-11-10', 183.10, 'Pendiente', NULL),
(91, 5, 1, '2025-06-10', 599.30, 'Pagada', '2026-03-12 18:29:54'),
(92, 5, 2, '2025-07-10', 599.30, 'Pagada', '2026-03-12 18:29:55'),
(93, 5, 3, '2025-08-10', 599.30, 'Pagada', '2026-03-12 18:29:55'),
(94, 5, 4, '2025-09-10', 599.30, 'Pagada', '2026-03-12 18:29:55'),
(95, 5, 5, '2025-10-10', 599.30, 'Pagada', '2026-03-12 18:29:56'),
(96, 5, 6, '2025-11-10', 599.30, 'Pagada', '2026-03-12 18:29:56'),
(97, 5, 7, '2025-12-10', 599.30, 'Pagada', '2026-03-12 18:29:57'),
(98, 5, 8, '2026-01-10', 599.30, 'Pagada', '2026-03-12 18:29:58'),
(99, 5, 9, '2026-02-10', 599.30, 'Pagada', '2026-03-12 18:29:59'),
(100, 5, 10, '2026-03-10', 599.30, 'Pagada', '2026-03-12 18:30:09'),
(101, 5, 11, '2026-04-10', 599.30, 'Pendiente', NULL),
(102, 5, 12, '2026-05-10', 599.30, 'Pendiente', NULL),
(103, 6, 1, '2025-05-10', 267.61, 'Pagada', '2026-03-12 18:35:05'),
(104, 6, 2, '2025-06-10', 267.61, 'Pagada', '2026-03-12 18:35:05'),
(105, 6, 3, '2025-07-10', 267.61, 'Pagada', '2026-03-12 18:35:06'),
(106, 6, 4, '2025-08-10', 267.61, 'Pagada', '2026-03-12 18:35:06'),
(107, 6, 5, '2025-09-10', 267.61, 'Pagada', '2026-03-12 18:35:06'),
(108, 6, 6, '2025-10-10', 267.61, 'Pagada', '2026-03-12 18:35:07'),
(109, 6, 7, '2025-11-10', 267.61, 'Pagada', '2026-03-12 18:35:08'),
(110, 6, 8, '2025-12-10', 267.61, 'Pagada', '2026-03-12 18:35:08'),
(111, 6, 9, '2026-01-10', 267.61, 'Pagada', '2026-03-12 18:35:10'),
(112, 6, 10, '2026-02-10', 267.61, 'Pagada', '2026-03-12 18:35:10'),
(113, 6, 11, '2026-03-10', 267.61, 'Pagada', '2026-03-12 18:35:11'),
(114, 6, 12, '2026-04-10', 267.61, 'Pendiente', NULL),
(115, 6, 13, '2026-05-10', 267.61, 'Pendiente', NULL),
(116, 6, 14, '2026-06-10', 267.61, 'Pendiente', NULL),
(117, 7, 1, '2025-11-10', 639.23, 'Pagada', '2026-03-12 18:39:44'),
(118, 7, 2, '2025-12-10', 639.23, 'Pagada', '2026-03-12 18:39:45'),
(119, 7, 3, '2026-01-10', 639.23, 'Pagada', '2026-03-12 18:39:45'),
(120, 7, 4, '2026-02-10', 639.23, 'Pagada', '2026-03-12 18:39:46'),
(121, 7, 5, '2026-03-10', 639.23, 'Pagada', '2026-03-12 18:39:51'),
(122, 7, 6, '2026-04-10', 639.23, 'Pendiente', NULL),
(123, 7, 7, '2026-05-10', 639.23, 'Pendiente', NULL),
(124, 7, 8, '2026-06-10', 639.23, 'Pendiente', NULL),
(125, 7, 9, '2026-07-10', 639.23, 'Pendiente', NULL),
(126, 7, 10, '2026-08-10', 639.23, 'Pendiente', NULL),
(127, 7, 11, '2026-09-10', 639.23, 'Pendiente', NULL),
(128, 7, 12, '2026-10-10', 639.23, 'Pendiente', NULL),
(129, 7, 13, '2026-11-10', 639.23, 'Pendiente', NULL),
(130, 7, 14, '2026-12-10', 639.23, 'Pendiente', NULL),
(131, 7, 15, '2027-01-10', 639.23, 'Pendiente', NULL),
(132, 7, 16, '2027-02-10', 639.23, 'Pendiente', NULL),
(133, 7, 17, '2027-03-10', 639.23, 'Pendiente', NULL),
(134, 7, 18, '2027-04-10', 639.23, 'Pendiente', NULL),
(135, 8, 1, '2026-01-10', 292.25, 'Pagada', '2026-03-12 18:44:13'),
(136, 8, 2, '2026-02-10', 292.25, 'Pagada', '2026-03-12 18:44:14'),
(137, 8, 3, '2026-03-10', 292.25, 'Pagada', '2026-03-12 18:44:16'),
(138, 8, 4, '2026-04-10', 292.25, 'Pendiente', NULL),
(139, 8, 5, '2026-05-10', 292.25, 'Pendiente', NULL),
(140, 8, 6, '2026-06-10', 292.25, 'Pendiente', NULL),
(141, 8, 7, '2026-07-10', 292.25, 'Pendiente', NULL),
(142, 8, 8, '2026-08-10', 292.25, 'Pendiente', NULL),
(143, 8, 9, '2026-09-10', 292.25, 'Pendiente', NULL),
(144, 8, 10, '2026-10-10', 292.25, 'Pendiente', NULL),
(145, 8, 11, '2026-11-10', 292.25, 'Pendiente', NULL),
(146, 8, 12, '2026-12-10', 292.25, 'Pendiente', NULL),
(147, 8, 13, '2027-01-10', 292.25, 'Pendiente', NULL),
(148, 8, 14, '2027-02-10', 292.25, 'Pendiente', NULL),
(149, 8, 15, '2027-03-10', 292.25, 'Pendiente', NULL),
(150, 8, 16, '2027-04-10', 292.25, 'Pendiente', NULL),
(151, 8, 17, '2027-05-10', 292.25, 'Pendiente', NULL),
(152, 8, 18, '2027-06-10', 292.25, 'Pendiente', NULL),
(153, 9, 1, '2025-11-10', 694.37, 'Pagada', '2026-03-12 18:55:04'),
(154, 9, 2, '2025-12-10', 694.37, 'Pagada', '2026-03-12 18:55:09'),
(155, 9, 3, '2026-01-10', 694.37, 'Pagada', '2026-03-12 18:55:10'),
(156, 9, 4, '2026-02-10', 694.37, 'Pagada', '2026-03-12 18:55:11'),
(157, 9, 5, '2026-03-10', 694.37, 'Pagada', '2026-03-12 18:55:12'),
(158, 9, 6, '2026-04-10', 694.37, 'Pendiente', NULL),
(159, 9, 7, '2026-05-10', 694.37, 'Pendiente', NULL),
(160, 9, 8, '2026-06-10', 694.37, 'Pendiente', NULL),
(161, 9, 9, '2026-07-10', 694.37, 'Pendiente', NULL),
(162, 9, 10, '2026-08-10', 694.37, 'Pendiente', NULL),
(163, 9, 11, '2026-09-10', 694.37, 'Pendiente', NULL),
(164, 9, 12, '2026-10-10', 694.37, 'Pendiente', NULL),
(165, 10, 1, '2025-12-10', 738.03, 'Pagada', '2026-03-12 18:58:59'),
(166, 10, 2, '2026-01-10', 738.03, 'Pagada', '2026-03-12 18:59:00'),
(167, 10, 3, '2026-02-10', 738.03, 'Pagada', '2026-03-12 18:59:01'),
(168, 10, 4, '2026-03-10', 738.03, 'Pendiente', NULL),
(169, 10, 5, '2026-04-10', 738.03, 'Pendiente', NULL),
(170, 10, 6, '2026-05-10', 738.03, 'Pendiente', NULL),
(171, 10, 7, '2026-06-10', 738.03, 'Pendiente', NULL),
(172, 10, 8, '2026-07-10', 738.03, 'Pendiente', NULL),
(173, 10, 9, '2026-08-10', 738.03, 'Pendiente', NULL),
(174, 10, 10, '2026-09-10', 738.03, 'Pendiente', NULL),
(175, 10, 11, '2026-10-10', 738.03, 'Pendiente', NULL),
(176, 10, 12, '2026-11-10', 738.03, 'Pendiente', NULL),
(177, 11, 1, '2026-04-12', 2746.48, 'Pagada', '2026-03-12 19:05:33'),
(178, 11, 2, '2026-05-12', 2746.48, 'Pagada', '2026-03-12 19:05:39'),
(179, 11, 3, '2026-06-12', 2746.48, 'Pagada', '2026-03-12 19:05:34'),
(180, 11, 4, '2026-07-12', 2746.48, 'Pagada', '2026-03-12 19:05:40'),
(181, 11, 5, '2026-08-12', 2746.48, 'Pagada', '2026-03-12 19:05:36'),
(182, 11, 6, '2026-09-12', 2746.48, 'Pendiente', NULL),
(183, 12, 1, '2025-10-10', 246.48, 'Pagada', '2026-03-12 19:14:28'),
(184, 12, 2, '2025-11-10', 246.48, 'Pagada', '2026-03-12 19:14:29'),
(185, 12, 3, '2025-12-10', 246.48, 'Pagada', '2026-03-12 19:14:32'),
(186, 12, 4, '2026-01-10', 246.48, 'Pagada', '2026-03-12 19:14:33'),
(187, 12, 5, '2026-02-10', 246.48, 'Pagada', '2026-03-12 19:14:34'),
(188, 12, 6, '2026-03-10', 246.48, 'Pagada', '2026-03-12 19:14:35'),
(189, 12, 7, '2026-04-10', 246.48, 'Pendiente', NULL),
(190, 12, 8, '2026-05-10', 246.48, 'Pendiente', NULL),
(191, 12, 9, '2026-06-10', 246.48, 'Pendiente', NULL),
(192, 12, 10, '2026-07-10', 246.48, 'Pendiente', NULL),
(193, 12, 11, '2026-08-10', 246.48, 'Pendiente', NULL),
(194, 12, 12, '2026-09-10', 246.48, 'Pendiente', NULL),
(195, 13, 1, '2025-10-10', 633.80, 'Pagada', '2026-03-12 19:18:29'),
(196, 13, 2, '2025-11-10', 633.80, 'Pagada', '2026-03-12 19:18:30'),
(197, 13, 3, '2025-12-10', 633.80, 'Pagada', '2026-03-12 19:18:31'),
(198, 13, 4, '2026-01-10', 633.80, 'Pagada', '2026-03-12 19:18:32'),
(199, 13, 5, '2026-02-10', 633.80, 'Pagada', '2026-03-12 19:18:32'),
(200, 13, 6, '2026-03-10', 633.80, 'Pagada', '2026-03-12 19:18:33'),
(201, 13, 7, '2026-04-10', 633.80, 'Pendiente', NULL),
(202, 13, 8, '2026-05-10', 633.80, 'Pendiente', NULL),
(203, 13, 9, '2026-06-10', 633.80, 'Pendiente', NULL),
(204, 13, 10, '2026-07-10', 633.80, 'Pendiente', NULL),
(205, 13, 11, '2026-08-10', 633.80, 'Pendiente', NULL),
(206, 13, 12, '2026-09-10', 633.80, 'Pendiente', NULL),
(207, 14, 1, '2025-10-10', 375.35, 'Pagada', '2026-03-12 19:20:06'),
(208, 14, 2, '2025-11-10', 375.35, 'Pagada', '2026-03-12 19:20:06'),
(209, 14, 3, '2025-12-10', 375.35, 'Pagada', '2026-03-12 19:20:09'),
(210, 14, 4, '2026-01-10', 375.35, 'Pagada', '2026-03-12 19:20:09'),
(211, 14, 5, '2026-02-10', 375.35, 'Pagada', '2026-03-12 19:20:10'),
(212, 14, 6, '2026-03-10', 375.35, 'Pagada', '2026-03-12 19:20:12'),
(213, 14, 7, '2026-04-10', 375.35, 'Pagada', '2026-04-07 19:03:46'),
(214, 14, 8, '2026-05-10', 375.35, 'Pendiente', NULL),
(215, 14, 9, '2026-06-10', 375.35, 'Pendiente', NULL),
(216, 14, 10, '2026-07-10', 375.35, 'Pendiente', NULL),
(217, 14, 11, '2026-08-10', 375.35, 'Pendiente', NULL),
(218, 14, 12, '2026-09-10', 375.35, 'Pendiente', NULL),
(219, 14, 13, '2026-10-10', 375.35, 'Pendiente', NULL),
(220, 14, 14, '2026-11-10', 375.35, 'Pendiente', NULL),
(221, 14, 15, '2026-12-10', 375.35, 'Pendiente', NULL),
(222, 14, 16, '2027-01-10', 375.35, 'Pendiente', NULL),
(223, 14, 17, '2027-02-10', 375.35, 'Pendiente', NULL),
(224, 14, 18, '2027-03-10', 375.35, 'Pendiente', NULL),
(225, 15, 1, '2025-07-10', 161.97, 'Pagada', '2026-03-12 19:27:42'),
(226, 15, 2, '2025-08-10', 161.97, 'Pagada', '2026-03-12 19:27:43'),
(227, 15, 3, '2025-09-10', 161.97, 'Pagada', '2026-03-12 19:27:45'),
(228, 15, 4, '2025-10-10', 161.97, 'Pagada', '2026-03-12 19:27:46'),
(229, 15, 5, '2025-11-10', 161.97, 'Pagada', '2026-03-12 19:27:48'),
(230, 15, 6, '2025-12-10', 161.97, 'Pagada', '2026-03-12 19:27:49'),
(231, 15, 7, '2026-01-10', 161.97, 'Pagada', '2026-03-12 19:27:50'),
(232, 15, 8, '2026-02-10', 161.97, 'Pagada', '2026-03-12 19:27:51'),
(233, 15, 9, '2026-03-10', 161.97, 'Pagada', '2026-03-12 19:27:52'),
(234, 15, 10, '2026-04-10', 161.97, 'Pendiente', NULL),
(235, 15, 11, '2026-05-10', 161.97, 'Pendiente', NULL),
(236, 15, 12, '2026-06-10', 161.97, 'Pendiente', NULL),
(237, 15, 13, '2026-07-10', 161.97, 'Pendiente', NULL),
(238, 15, 14, '2026-08-10', 161.97, 'Pendiente', NULL),
(239, 15, 15, '2026-09-10', 161.97, 'Pendiente', NULL),
(240, 15, 16, '2026-10-10', 161.97, 'Pendiente', NULL),
(241, 15, 17, '2026-11-10', 161.97, 'Pendiente', NULL),
(242, 15, 18, '2026-12-10', 161.97, 'Pendiente', NULL),
(243, 15, 19, '2027-01-10', 161.97, 'Pendiente', NULL),
(244, 15, 20, '2027-02-10', 161.97, 'Pendiente', NULL),
(245, 15, 21, '2027-03-10', 161.97, 'Pendiente', NULL),
(246, 15, 22, '2027-04-10', 161.97, 'Pendiente', NULL),
(247, 15, 23, '2027-05-10', 161.97, 'Pendiente', NULL),
(248, 15, 24, '2027-06-10', 161.97, 'Pendiente', NULL),
(249, 16, 1, '2025-10-10', 246.48, 'Pagada', '2026-03-12 19:29:52'),
(250, 16, 2, '2025-11-10', 246.48, 'Pagada', '2026-03-12 19:29:52'),
(251, 16, 3, '2025-12-10', 246.48, 'Pagada', '2026-03-12 19:29:54'),
(252, 16, 4, '2026-01-10', 246.48, 'Pagada', '2026-03-12 19:29:55'),
(253, 16, 5, '2026-02-10', 246.48, 'Pagada', '2026-03-12 19:29:56'),
(254, 16, 6, '2026-03-10', 246.48, 'Pagada', '2026-03-12 19:29:58'),
(255, 16, 7, '2026-04-10', 246.48, 'Pendiente', NULL),
(256, 16, 8, '2026-05-10', 246.48, 'Pendiente', NULL),
(257, 16, 9, '2026-06-10', 246.48, 'Pendiente', NULL),
(258, 16, 10, '2026-07-10', 246.48, 'Pendiente', NULL),
(259, 16, 11, '2026-08-10', 246.48, 'Pendiente', NULL),
(260, 16, 12, '2026-09-10', 246.48, 'Pendiente', NULL),
(261, 16, 13, '2026-10-10', 246.48, 'Pendiente', NULL),
(262, 16, 14, '2026-11-10', 246.48, 'Pendiente', NULL),
(263, 16, 15, '2026-12-10', 246.48, 'Pendiente', NULL),
(264, 16, 16, '2027-01-10', 246.48, 'Pendiente', NULL),
(265, 16, 17, '2027-02-10', 246.48, 'Pendiente', NULL),
(266, 16, 18, '2027-03-10', 246.48, 'Pendiente', NULL),
(267, 16, 19, '2027-04-10', 246.48, 'Pendiente', NULL),
(268, 16, 20, '2027-05-10', 246.48, 'Pendiente', NULL),
(269, 16, 21, '2027-06-10', 246.48, 'Pendiente', NULL),
(270, 16, 22, '2027-07-10', 246.48, 'Pendiente', NULL),
(271, 16, 23, '2027-08-10', 246.48, 'Pendiente', NULL),
(272, 16, 24, '2027-09-10', 246.48, 'Pendiente', NULL),
(273, 17, 1, '2025-08-10', 316.90, 'Pagada', '2026-03-12 19:38:45'),
(274, 17, 2, '2025-09-10', 316.90, 'Pagada', '2026-03-12 19:38:46'),
(275, 17, 3, '2025-10-10', 316.90, 'Pagada', '2026-03-12 19:38:47'),
(276, 17, 4, '2025-11-10', 316.90, 'Pagada', '2026-03-12 19:38:47'),
(277, 17, 5, '2025-12-10', 316.90, 'Pagada', '2026-03-12 19:38:48'),
(278, 17, 6, '2026-01-10', 316.90, 'Pagada', '2026-03-12 19:38:49'),
(279, 17, 7, '2026-02-10', 316.90, 'Pagada', '2026-03-12 19:38:49'),
(280, 17, 8, '2026-03-10', 316.90, 'Pagada', '2026-03-12 19:38:50'),
(281, 17, 9, '2026-04-10', 316.90, 'Pendiente', NULL),
(282, 17, 10, '2026-05-10', 316.90, 'Pendiente', NULL),
(283, 17, 11, '2026-06-10', 316.90, 'Pendiente', NULL),
(284, 17, 12, '2026-07-10', 316.90, 'Pendiente', NULL),
(285, 17, 13, '2026-08-10', 316.90, 'Pendiente', NULL),
(286, 17, 14, '2026-09-10', 316.90, 'Pendiente', NULL),
(287, 17, 15, '2026-10-10', 316.90, 'Pendiente', NULL),
(288, 17, 16, '2026-11-10', 316.90, 'Pendiente', NULL),
(289, 17, 17, '2026-12-10', 316.90, 'Pendiente', NULL),
(290, 17, 18, '2027-01-10', 316.90, 'Pendiente', NULL),
(291, 17, 19, '2027-02-10', 316.90, 'Pendiente', NULL),
(292, 17, 20, '2027-03-10', 316.90, 'Pendiente', NULL),
(293, 17, 21, '2027-04-10', 316.90, 'Pendiente', NULL),
(294, 17, 22, '2027-05-10', 316.90, 'Pendiente', NULL),
(295, 17, 23, '2027-06-10', 316.90, 'Pendiente', NULL),
(296, 17, 24, '2027-07-10', 316.90, 'Pendiente', NULL),
(297, 18, 1, '2026-02-10', 1014.08, 'Pagada', '2026-03-12 19:44:00'),
(298, 18, 2, '2026-03-10', 1014.08, 'Pagada', '2026-03-12 19:44:01'),
(299, 18, 3, '2026-04-10', 1014.08, 'Pendiente', NULL),
(300, 18, 4, '2026-05-10', 1014.08, 'Pendiente', NULL),
(301, 18, 5, '2026-06-10', 1014.08, 'Pendiente', NULL),
(302, 18, 6, '2026-07-10', 1014.08, 'Pendiente', NULL),
(303, 18, 7, '2026-08-10', 1014.08, 'Pendiente', NULL),
(304, 18, 8, '2026-09-10', 1014.08, 'Pendiente', NULL),
(305, 18, 9, '2026-10-10', 1014.08, 'Pendiente', NULL),
(306, 18, 10, '2026-11-10', 1014.08, 'Pendiente', NULL),
(307, 18, 11, '2026-12-10', 1014.08, 'Pendiente', NULL),
(308, 18, 12, '2027-01-10', 1014.08, 'Pendiente', NULL),
(309, 19, 1, '2026-02-10', 3089.08, 'Pagada', '2026-03-12 19:45:20'),
(310, 19, 2, '2026-03-10', 3089.08, 'Pagada', '2026-03-12 19:45:22'),
(311, 19, 3, '2026-04-10', 3089.08, 'Pendiente', NULL),
(312, 19, 4, '2026-05-10', 3089.08, 'Pendiente', NULL),
(313, 20, 1, '2026-03-10', 443.66, 'Pagada', '2026-03-13 18:14:40'),
(314, 20, 2, '2026-04-10', 443.66, 'Pagada', '2026-03-13 18:14:40'),
(315, 20, 3, '2026-05-10', 443.66, 'Pagada', '2026-03-13 18:14:41'),
(316, 20, 4, '2026-06-10', 443.66, 'Pagada', '2026-03-13 18:14:42'),
(317, 20, 5, '2026-07-10', 443.66, 'Pagada', '2026-03-13 18:14:42'),
(318, 20, 6, '2026-08-10', 443.66, 'Pagada', '2026-03-13 18:14:43'),
(319, 20, 7, '2026-09-10', 443.66, 'Pagada', '2026-03-13 18:14:44'),
(320, 20, 8, '2026-10-10', 443.66, 'Pagada', '2026-03-13 18:14:44'),
(321, 20, 9, '2026-11-10', 443.66, 'Pagada', '2026-03-13 18:14:45'),
(322, 20, 10, '2026-12-10', 443.66, 'Pagada', '2026-03-13 18:14:45'),
(323, 20, 11, '2027-01-10', 443.66, 'Pagada', '2026-03-13 18:14:45'),
(324, 20, 12, '2027-02-10', 443.66, 'Pagada', '2026-03-13 18:14:46'),
(325, 20, 13, '2027-03-10', 443.66, 'Pagada', '2026-03-13 18:14:46'),
(326, 20, 14, '2027-04-10', 443.66, 'Pagada', '2026-03-13 18:14:47'),
(327, 20, 15, '2027-05-10', 443.66, 'Pagada', '2026-03-13 18:14:47'),
(328, 20, 16, '2027-06-10', 443.66, 'Pagada', '2026-03-13 18:14:47'),
(329, 20, 17, '2027-07-10', 443.66, 'Pagada', '2026-03-13 18:14:48'),
(330, 20, 18, '2027-08-10', 443.66, 'Pagada', '2026-03-13 18:14:48'),
(331, 20, 19, '2027-09-10', 443.66, 'Pagada', '2026-03-13 18:14:49'),
(332, 20, 20, '2027-10-10', 443.66, 'Pagada', '2026-03-13 18:14:50'),
(333, 20, 21, '2027-11-10', 443.66, 'Pagada', '2026-03-13 18:14:51'),
(334, 20, 22, '2027-12-10', 443.66, 'Pagada', '2026-03-13 18:14:51'),
(335, 20, 23, '2028-01-10', 443.66, 'Pagada', '2026-03-13 18:14:52'),
(336, 20, 24, '2028-02-10', 443.66, 'Pagada', '2026-03-13 18:14:53'),
(337, 21, 1, '2026-03-10', 1140.85, 'Pagada', '2026-03-12 20:10:52'),
(338, 21, 2, '2026-04-10', 1140.85, 'Pendiente', NULL),
(339, 22, 1, '2026-03-10', 229.58, 'Pagada', '2026-03-12 20:12:34'),
(340, 22, 2, '2026-04-10', 229.58, 'Pendiente', NULL),
(341, 22, 3, '2026-05-10', 229.58, 'Pendiente', NULL),
(342, 22, 4, '2026-06-10', 229.58, 'Pendiente', NULL),
(343, 22, 5, '2026-07-10', 229.58, 'Pendiente', NULL),
(344, 22, 6, '2026-08-10', 229.58, 'Pendiente', NULL),
(345, 22, 7, '2026-09-10', 229.58, 'Pendiente', NULL),
(346, 22, 8, '2026-10-10', 229.58, 'Pendiente', NULL),
(347, 22, 9, '2026-11-10', 229.58, 'Pendiente', NULL),
(348, 22, 10, '2026-12-10', 229.58, 'Pendiente', NULL),
(349, 22, 11, '2027-01-10', 229.58, 'Pendiente', NULL),
(350, 22, 12, '2027-02-10', 229.58, 'Pendiente', NULL),
(351, 22, 13, '2027-03-10', 229.58, 'Pendiente', NULL),
(352, 22, 14, '2027-04-10', 229.58, 'Pendiente', NULL),
(353, 22, 15, '2027-05-10', 229.58, 'Pendiente', NULL),
(354, 22, 16, '2027-06-10', 229.58, 'Pendiente', NULL),
(355, 22, 17, '2027-07-10', 229.58, 'Pendiente', NULL),
(356, 22, 18, '2027-08-10', 229.58, 'Pendiente', NULL),
(357, 22, 19, '2027-09-10', 229.58, 'Pendiente', NULL),
(358, 22, 20, '2027-10-10', 229.58, 'Pendiente', NULL),
(359, 22, 21, '2027-11-10', 229.58, 'Pendiente', NULL),
(360, 22, 22, '2027-12-10', 229.58, 'Pendiente', NULL),
(361, 22, 23, '2028-01-10', 229.58, 'Pendiente', NULL),
(362, 22, 24, '2028-02-10', 229.58, 'Pendiente', NULL),
(363, 23, 1, '2025-03-10', 269.01, 'Pagada', '2026-03-12 20:16:30'),
(364, 23, 2, '2025-04-10', 269.01, 'Pagada', '2026-03-12 20:16:32'),
(365, 23, 3, '2025-05-10', 269.01, 'Pagada', '2026-03-12 20:16:33'),
(366, 23, 4, '2025-06-10', 269.01, 'Pagada', '2026-03-12 20:16:34'),
(367, 23, 5, '2025-07-10', 269.01, 'Pagada', '2026-03-12 20:16:35'),
(368, 23, 6, '2025-08-10', 269.01, 'Pagada', '2026-03-12 20:16:36'),
(369, 23, 7, '2025-09-10', 269.01, 'Pagada', '2026-03-12 20:16:36'),
(370, 23, 8, '2025-10-10', 269.01, 'Pagada', '2026-03-12 20:16:37'),
(371, 23, 9, '2025-11-10', 269.01, 'Pagada', '2026-03-12 20:16:37'),
(372, 23, 10, '2025-12-10', 269.01, 'Pagada', '2026-03-12 20:16:37'),
(373, 23, 11, '2026-01-10', 269.01, 'Pagada', '2026-03-12 20:16:43'),
(374, 23, 12, '2026-02-10', 269.01, 'Pagada', '2026-03-12 20:16:44'),
(375, 23, 13, '2026-03-10', 269.01, 'Pagada', '2026-03-12 20:16:46'),
(376, 23, 14, '2026-04-10', 269.01, 'Pendiente', NULL),
(377, 23, 15, '2026-05-10', 269.01, 'Pendiente', NULL),
(378, 23, 16, '2026-06-10', 269.01, 'Pendiente', NULL),
(379, 23, 17, '2026-07-10', 269.01, 'Pendiente', NULL),
(380, 23, 18, '2026-08-10', 269.01, 'Pendiente', NULL),
(381, 24, 1, '2025-04-10', 427.46, 'Pagada', '2026-03-12 20:19:05'),
(382, 24, 2, '2025-05-10', 427.46, 'Pagada', '2026-03-12 20:19:06'),
(383, 24, 3, '2025-06-10', 427.46, 'Pagada', '2026-03-12 20:19:06'),
(384, 24, 4, '2025-07-10', 427.46, 'Pagada', '2026-03-12 20:19:07'),
(385, 24, 5, '2025-08-10', 427.46, 'Pagada', '2026-03-12 20:19:07'),
(386, 24, 6, '2025-09-10', 427.46, 'Pagada', '2026-03-12 20:19:08'),
(387, 24, 7, '2025-10-10', 427.46, 'Pagada', '2026-03-12 20:19:09'),
(388, 24, 8, '2025-11-10', 427.46, 'Pagada', '2026-03-12 20:19:09'),
(389, 24, 9, '2025-12-10', 427.46, 'Pagada', '2026-03-12 20:19:10'),
(390, 24, 10, '2026-01-10', 427.46, 'Pagada', '2026-03-12 20:19:36'),
(391, 24, 11, '2026-02-10', 427.46, 'Pagada', '2026-03-12 20:19:37'),
(392, 24, 12, '2026-03-10', 427.46, 'Pagada', '2026-03-12 20:19:41'),
(393, 24, 13, '2026-04-10', 427.46, 'Pagada', '2026-04-03 17:58:00'),
(394, 24, 14, '2026-05-10', 427.46, 'Pendiente', NULL),
(395, 24, 15, '2026-06-10', 427.46, 'Pendiente', NULL),
(396, 24, 16, '2026-07-10', 427.46, 'Pendiente', NULL),
(397, 24, 17, '2026-08-10', 427.46, 'Pendiente', NULL),
(398, 24, 18, '2026-09-10', 427.46, 'Pendiente', NULL),
(399, 24, 19, '2026-10-10', 427.46, 'Pendiente', NULL),
(400, 24, 20, '2026-11-10', 427.46, 'Pendiente', NULL),
(401, 24, 21, '2026-12-10', 427.46, 'Pendiente', NULL),
(402, 24, 22, '2027-01-10', 427.46, 'Pendiente', NULL),
(403, 24, 23, '2027-02-10', 427.46, 'Pendiente', NULL),
(404, 24, 24, '2027-03-10', 427.46, 'Pendiente', NULL),
(405, 25, 1, '2025-02-10', 371.00, 'Pagada', '2026-03-13 09:19:14'),
(406, 25, 2, '2025-03-10', 371.00, 'Pagada', '2026-03-13 09:19:15'),
(407, 25, 3, '2025-04-10', 371.00, 'Pagada', '2026-03-13 09:19:15'),
(408, 25, 4, '2025-05-10', 371.00, 'Pagada', '2026-03-13 09:19:16'),
(409, 25, 5, '2025-06-10', 371.00, 'Pagada', '2026-03-13 09:19:16'),
(410, 25, 6, '2025-07-10', 371.00, 'Pagada', '2026-03-13 09:19:16'),
(411, 25, 7, '2025-08-10', 371.00, 'Pagada', '2026-03-13 09:19:16'),
(412, 25, 8, '2025-09-10', 371.00, 'Pagada', '2026-03-13 09:19:17'),
(413, 25, 9, '2025-10-10', 371.00, 'Pagada', '2026-03-13 09:19:18'),
(414, 25, 10, '2025-11-10', 371.00, 'Pagada', '2026-03-13 09:19:18'),
(415, 25, 11, '2025-12-10', 371.00, 'Pagada', '2026-03-13 09:19:18'),
(416, 25, 12, '2026-01-10', 371.00, 'Pagada', '2026-03-13 09:19:20'),
(417, 25, 13, '2026-02-10', 371.00, 'Pagada', '2026-03-13 09:19:20'),
(418, 25, 14, '2026-03-10', 371.00, 'Pagada', '2026-03-13 09:19:23'),
(419, 25, 15, '2026-04-10', 371.00, 'Pagada', '2026-04-07 19:04:35'),
(420, 25, 16, '2026-05-10', 371.00, 'Pendiente', NULL),
(421, 25, 17, '2026-06-10', 371.00, 'Pendiente', NULL),
(422, 25, 18, '2026-07-10', 371.00, 'Pendiente', NULL),
(423, 26, 1, '2026-02-10', 555.00, 'Pagada', '2026-03-13 09:22:11'),
(424, 26, 2, '2026-03-10', 555.00, 'Pagada', '2026-03-13 09:22:17'),
(425, 26, 3, '2026-04-10', 555.00, 'Pagada', '2026-03-31 09:04:52'),
(426, 26, 4, '2026-05-10', 555.00, 'Pendiente', NULL),
(427, 26, 5, '2026-06-10', 555.00, 'Pendiente', NULL),
(428, 26, 6, '2026-07-10', 555.00, 'Pendiente', NULL),
(429, 26, 7, '2026-08-10', 555.00, 'Pendiente', NULL),
(430, 26, 8, '2026-09-10', 555.00, 'Pendiente', NULL),
(431, 26, 9, '2026-10-10', 555.00, 'Pendiente', NULL),
(432, 26, 10, '2026-11-10', 555.00, 'Pendiente', NULL),
(433, 26, 11, '2026-12-10', 555.00, 'Pendiente', NULL),
(434, 26, 12, '2027-01-10', 555.00, 'Pendiente', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `senias`
--

CREATE TABLE `senias` (
  `id_senia` int NOT NULL,
  `id_vehiculo` int NOT NULL,
  `id_cliente` int NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `monto_ars` decimal(12,2) DEFAULT NULL,
  `monto_usd` decimal(12,2) DEFAULT NULL,
  `cotizacion_usada` decimal(12,2) NOT NULL,
  `estado` enum('Activa','Cancelada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Activa',
  `comentario` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tareas`
--

CREATE TABLE `tareas` (
  `id_tarea` int NOT NULL,
  `id_vehiculo` int DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado_tarea` enum('Pendiente','Finalizada') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
  `fecha_finalizacion` datetime DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tareas`
--

INSERT INTO `tareas` (`id_tarea`, `id_vehiculo`, `descripcion`, `estado_tarea`, `fecha_finalizacion`, `fecha_creacion`) VALUES
(11, 16, 'cambio bujias', 'Finalizada', NULL, '2025-10-17 18:35:12'),
(12, 29, 'pintura paragolpe trasero $300.000', 'Finalizada', NULL, '2026-01-08 09:16:34'),
(13, 29, 'cacha interior espejo $45.000', 'Finalizada', NULL, '2026-01-08 09:16:54'),
(15, 68, 'pintura paragolp   $300.000', 'Pendiente', NULL, '2026-02-03 17:47:52'),
(16, 68, 'Motor', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(17, 68, 'Tren delantero', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(18, 68, 'Tren trasero', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(19, 68, 'Frenos', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(20, 68, 'Chapa y pintura', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(21, 68, 'Electronica', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(22, 68, 'Cerraduras', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(23, 68, 'Cubiertas', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(24, 68, 'Agregados', 'Pendiente', NULL, '2026-02-03 17:48:00'),
(27, 65, 'volante $105.000', 'Pendiente', NULL, '2026-02-12 11:35:37'),
(28, 65, 'pullido $150.000', 'Pendiente', NULL, '2026-02-12 11:35:44'),
(29, 65, 'paragolpes $300.000', 'Pendiente', NULL, '2026-02-12 11:35:56'),
(30, 69, 'frenos $306.000', 'Finalizada', NULL, '2026-02-12 11:38:44'),
(31, 67, 'cubiertas $185.000', 'Pendiente', NULL, '2026-02-12 11:39:32'),
(32, 70, 'tasas de rueda $65.000', 'Finalizada', NULL, '2026-02-12 11:40:02'),
(33, 70, 'volante $90.000', 'Finalizada', NULL, '2026-02-12 11:40:13'),
(34, 1, 'paragolpe', 'Pendiente', NULL, '2026-02-23 18:16:12'),
(35, 48, 'tren delantero', 'Finalizada', NULL, '2026-03-03 18:02:43'),
(36, 48, 'lampara', 'Finalizada', NULL, '2026-03-03 18:04:58'),
(37, 76, 'CUBIERTAS', 'Finalizada', NULL, '2026-03-04 17:52:09'),
(38, 76, 'BURLETES', 'Finalizada', NULL, '2026-03-04 17:52:46'),
(39, 69, 'EMBRAGUES', 'Finalizada', NULL, '2026-03-04 17:54:47'),
(40, 77, 'cable acelerador', 'Finalizada', NULL, '2026-03-07 11:39:16'),
(41, 53, 'vtv', 'Finalizada', NULL, '2026-03-10 11:23:00'),
(42, 64, 'palanca de cambio', 'Finalizada', NULL, '2026-03-10 12:13:23'),
(43, 75, 'arreglo de golpe en techo', 'Finalizada', NULL, '2026-03-11 11:55:02'),
(44, 83, 'cubiertas', 'Finalizada', NULL, '2026-03-12 11:29:01'),
(45, 83, 'manoplas y manija embreague', 'Finalizada', NULL, '2026-03-12 11:29:12'),
(46, 83, 'cubre piñon', 'Finalizada', NULL, '2026-03-12 11:29:19'),
(47, 42, 'patente', 'Finalizada', NULL, '2026-03-14 12:22:53'),
(48, 53, 'PATENTE', 'Finalizada', NULL, '2026-03-14 13:25:53'),
(50, 87, 'tren delantero', 'Finalizada', NULL, '2026-03-17 11:04:12'),
(51, 82, 'reparacion zocalo', 'Finalizada', NULL, '2026-03-19 17:51:13'),
(52, 62, 'mecanica', 'Finalizada', NULL, '2026-03-21 10:39:20'),
(53, 69, 'repuesto manguera', 'Finalizada', NULL, '2026-03-21 11:45:52'),
(55, 90, 'cambio de cubiertas', 'Finalizada', NULL, '2026-03-25 11:30:59'),
(56, 62, 'mano obra cardan', 'Finalizada', NULL, '2026-03-25 11:50:02'),
(57, 69, 'mano obra circuito agua', 'Finalizada', NULL, '2026-03-25 11:50:34'),
(58, 78, 'buje de parrilla', 'Finalizada', NULL, '2026-03-27 12:36:27'),
(59, 62, 'pintura zocalo', 'Finalizada', NULL, '2026-03-27 18:35:09'),
(60, 87, 'mano obra tren delantero', 'Finalizada', NULL, '2026-03-30 17:48:06'),
(61, 79, 'tren delantero', 'Finalizada', NULL, '2026-04-03 18:57:08'),
(62, 16, 'tratamiento', 'Finalizada', NULL, '2026-04-06 12:52:27'),
(63, 70, 'cubiertas x2', 'Finalizada', NULL, '2026-04-06 12:59:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int NOT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol` enum('Admin','Vendedor','RRHH') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `email`, `password`, `rol`) VALUES
(8, 'Juan Manuel', 'sendonjuanma@gmail.com', '$2y$10$.H9i8sJVAamA5gVGZ9aspug69fpSOgrZxOyjJY9cl74B4TvqCnYKu', 'Admin'),
(9, 'Sebastian', 'Sebiitaas666@gmail.com', '$2y$10$epyVAV25T/BjNr9m7MX6MuiS5rD0lyAwmtRpsClp0ynIyv77SLYBq', 'Admin'),
(10, 'SANTINO AYALA', 'SANTINOAYALA514@GMAIL.COM', '$2y$10$iVfxAqAaMwEFz.U7/Uto4epRcuzEtasbj73ep5KWRMCO/qznQTygG', 'Vendedor'),
(11, 'DesarrolladorVendedor', 'desa@nanolabs.com.ar', '$2y$10$nyYMPROATNuk/NhF/z.sI.nlCaTurEiTi016SuF8Jf..gB4mhV0Um', 'Admin'),
(12, 'oriana machado ', 'oriananairmachado@gmail.com', '$2y$10$Udu8cCWR8hNKA45dE7wL4.c3hQf/6hr.4PPWq.GXcARcXYY/ycsRK', 'RRHH'),
(13, 'lucila batle', 'batllelucila@gmail.com', '$2y$10$wQagk9clFpdtCIPdQjmnvOfi6S/lXRPSGZ.tjjbLpStnrMuotGBH6', 'RRHH');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculos`
--

CREATE TABLE `vehiculos` (
  `id_vehiculo` int NOT NULL,
  `marca` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `modelo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `anio` int DEFAULT NULL,
  `transmision` enum('Manual','Automática') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `traccion` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `puertas` int DEFAULT NULL,
  `motor` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `km` int DEFAULT NULL,
  `patente` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vin` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `precio_compra_ars` decimal(12,2) DEFAULT NULL,
  `precio_compra_usd` decimal(10,2) DEFAULT NULL,
  `precio_venta_usd` decimal(10,2) DEFAULT NULL,
  `precio_venta_ars` decimal(12,2) DEFAULT NULL,
  `estado` enum('En Preparación','Listo para Venta','En Consignación','Señado','Vendido') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En Preparación',
  `tipo_ingreso` enum('Propio','Consignacion') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Propio',
  `id_cliente_consignacion` int DEFAULT NULL,
  `comision_consignacion_pct` decimal(5,2) DEFAULT NULL,
  `fecha_ingreso` datetime DEFAULT CURRENT_TIMESTAMP,
  `cotizacion_alta` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `vehiculos`
--

INSERT INTO `vehiculos` (`id_vehiculo`, `marca`, `modelo`, `anio`, `transmision`, `traccion`, `puertas`, `motor`, `color`, `km`, `patente`, `vin`, `precio_compra_ars`, `precio_compra_usd`, `precio_venta_usd`, `precio_venta_ars`, `estado`, `tipo_ingreso`, `id_cliente_consignacion`, `comision_consignacion_pct`, `fecha_ingreso`, `cotizacion_alta`) VALUES
(1, 'AUDI', 'Q3', 2018, 'Automática', 'DELANTERA', 5, '1.4TSI', 'blanco', 101000, 'AD144DV', NULL, 26000000.00, 16993.46, 24509.80, 37500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-15 12:32:29', 1445.00),
(8, 'volkswagen', 'amarok 2.0l tdi 180cv', 2013, 'Automática', '4x4', 4, '2.0 tdi', 'azul', 187000, 'MQD526', NULL, 20245000.00, 13914.09, 18556.70, 27000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 11:39:04', 1465.00),
(9, 'renault', 'duster luxe nav', 2013, 'Manual', '4x2', 5, '2.0 gnc', 'blanco', 131000, 'MTZ635', NULL, 12490000.00, 8525.60, 10853.24, 15900000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 12:02:04', 1465.00),
(10, 'honda', 'crv lx', 2009, 'Automática', '4x2', 5, '2.4', 'gris', 214000, 'HNY902', NULL, 11720000.00, 8253.52, 8450.70, 12000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 12:03:57', 1465.00),
(11, 'volkswagen', 'polo track msi', 2025, 'Manual', 'DELANTERA', 5, '1.6', 'gris oscuro', 0, 'AH258DI', NULL, 23933000.00, 16448.80, 17869.42, 26000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 12:10:02', 1465.00),
(12, 'chery', 'tiggo confort', 2016, 'Manual', '4x2', 5, '1.6', 'blanco', 99000, 'AA154YY', NULL, 10320000.00, 6949.49, 9427.61, 14000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 12:11:44', 1465.00),
(13, 'peugeot', '208 allure', 2025, 'Automática', 'DELANTERA', 5, '1.6', 'azul', 0, 'AH371IN', NULL, 26260000.00, 17683.50, 20875.42, 31000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 12:14:03', 1465.00),
(14, 'volkswagen', 'amarok highline', 2018, 'Automática', '4x2', 4, '2.0 tdi', 'gris plata', 156000, 'AC263WW', NULL, 29000000.00, 19795.22, 24914.68, 36500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 12:15:52', 1465.00),
(15, 'toyota', 'etios x', 2023, 'Manual', 'DELANTERA', 5, '1.5', 'blanco perlado', 40000, 'AG383IP', NULL, 19000000.00, 13286.71, 16433.57, 23500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 12:19:06', 1465.00),
(16, 'volkswagen', 'vento advance plus', 2016, 'Automática', 'DELANTERA', 4, '2.5', 'negro', 124000, 'AA584FZ', NULL, 15500000.00, 10839.16, 15034.97, 21500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 12:21:05', 1465.00),
(17, 'peugeot', '207 allure', 2013, 'Manual', 'DELANTERA', 4, '1.4', 'blanco', 130000, 'MBH539', NULL, 8163000.00, 5572.01, 7849.83, 11500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 12:25:32', 1465.00),
(18, 'ford', 'fiesta ambiente', 2009, 'Manual', 'DELANTERA', 5, '1.6', 'beige', 180000, 'HXA907', NULL, 6000000.00, 4095.56, 6484.64, 9500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 12:28:49', 1465.00),
(19, 'chevrolet', 'sonic ltz', 2013, 'Manual', 'DELANTERA', 5, '1.6', 'azul', 209000, 'MHU791', NULL, 8025000.00, 5477.82, 8191.13, 12000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 12:48:03', 1465.00),
(20, 'fiat', 'fastback', 2025, 'Automática', 'DELANTERA', 5, '1.3 turbo', 'gris selenium', 0, 'AH349VW', NULL, 33680000.00, 22911.56, 25850.34, 38000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 16:56:40', 1470.00),
(21, 'volkswagen', 't-cross comfortline', 2025, 'Automática', 'DELANTERA', 5, '1.0 turbo', 'blanco', 0, 'AH349VZ', NULL, 37280000.00, 24366.01, 27124.18, 41500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 16:58:17', 1470.00),
(22, 'volkswagen', 'amarok 2.0l tdi 180cv', 2017, 'Manual', '4x4', 4, '2.0 tdi', 'gris plata', 164000, 'AB383IN', NULL, 25423000.00, 17472.85, 21649.48, 31500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 17:01:35', 1470.00),
(23, 'renault', 'kwid outsider', 2025, 'Manual', 'DELANTERA', 5, '1.0', 'blanco', 0, 'AH533EB', NULL, 18500000.00, 12714.78, 15738.83, 22900000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 17:28:08', 1485.00),
(24, 'volkswagen', 'suran trendline', 2011, 'Manual', 'DELANTERA', 5, '1.6GNC', 'gris plata', 148000, 'KIH422', NULL, 8690000.00, 5717.11, 8223.68, 12500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 17:30:16', 1485.00),
(25, 'fiat', '500 sport', 2013, 'Manual', 'DELANTERA', 3, '1.4', 'blanco', 94000, 'NBL987', NULL, 12500000.00, 8591.07, 10996.56, 16000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 17:31:42', 1485.00),
(26, 'citroen', 'berlingo bussines', 2016, 'Manual', 'DELANTERA', 4, '1.6 HDI', 'blanco', 155000, 'AA614ST', NULL, 11568000.00, 8089.51, 10139.86, 14500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 17:33:57', 1485.00),
(27, 'volkswagen', 'gol trend pack 1', 2013, 'Manual', 'DELANTERA', 5, '1.6', 'negro', 184000, 'MAU800', NULL, 9641000.00, 6492.26, 8754.21, 13000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 17:43:09', 1485.00),
(28, 'yamaha', 'ray rz 125', 2025, 'Automática', '1', 1, '125', 'rojo y negro', 340, 'A246DCK', NULL, 3500000.00, 2356.90, 3232.32, 4800000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 17:44:34', 1485.00),
(29, 'chevrolet', 'prisma ltz', 2014, 'Manual', 'DELANTERA', 4, '1.4', 'blanco', 158000, 'OHB281', NULL, 9000000.00, 6060.61, 9090.91, 13500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 18:32:56', 1485.00),
(30, 'renault', 'clio mio', 2013, 'Manual', 'DELANTERA', 3, '1.2', 'negro', 149000, 'MNJ538', NULL, 9000000.00, 6206.90, 8206.90, 11900000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 18:34:01', 1485.00),
(31, 'renault', 'kardian evolution 200', 2025, 'Automática', 'DELANTERA', 5, '1.0', 'gris plata', 0, 'NO', NULL, 27500000.00, 17973.86, 24509.80, 37500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 18:38:39', 1485.00),
(32, 'volkswagen', 'amarok 2.0l tdi 180cv', 2024, 'Manual', '4x4', 4, '2.0 tdi', 'beige', 0, 'AG847UB', NULL, 43600000.00, 29360.27, 31986.53, 47500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 18:39:55', 1485.00),
(33, 'ford', 'ka sel', 2017, 'Manual', 'DELANTERA', 5, '1.5', 'gris plata', 82000, 'AB250XD', NULL, 13300000.00, 8956.23, 11111.11, 16500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-17 18:55:20', 1485.00),
(34, 'ford', 'ka sel freestyle', 2019, 'Manual', 'DELANTERA', 5, '1.5', 'negro', 101000, 'AD824CQ', NULL, 14334000.00, 10094.37, 11478.87, 16300000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-17 19:01:29', 1485.00),
(35, 'volkswagen', 'nivus confortline', 2021, 'Automática', 'DELANTERA', 5, '1.0 turbo', 'gris', 94000, 'AE715TJ', NULL, 22530000.00, 14970.10, 18604.65, 28000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-21 11:12:28', 1505.00),
(36, 'fiat', 'fiorino endurace', 2025, 'Manual', 'DELANTERA', 3, '1.3', 'blanco', 0, '-', NULL, 22500000.00, 14950.17, 17940.20, 27000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-21 11:46:18', 1505.00),
(37, 'fiat', 'fiorino endurace', 2025, 'Manual', 'DELANTERA', 3, '1.3', 'blanco', 0, '--', NULL, 24000000.00, 16494.85, 18556.70, 27000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-21 11:48:51', 1505.00),
(38, 'peugeot', '208 allure', 2025, 'Automática', 'DELANTERA', 5, '1.6', 'gris topo', 0, 'AH514HG', NULL, 27350000.00, 18417.51, 20875.42, 31000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-21 12:13:27', 1505.00),
(39, 'volkswagen', 'amarok v6 confortline', 2022, 'Automática', '4x4', 4, '3.0 turbo', 'blanco', 110000, 'AF653VW', NULL, 36000000.00, 24242.42, 28215.49, 41900000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-21 12:17:25', 1505.00),
(40, 'peugeot', '308 avtive', 2016, 'Manual', 'DELANTERA', 5, '1.6GNC', 'gris plata', 101000, 'AA022UG', NULL, 14268000.00, 9386.84, 11118.42, 16900000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-22 11:43:04', 1520.00),
(41, 'renault', 'kangoo furgon', 2025, 'Manual', 'DELANTERA', 3, '1.6', 'blanco', 0, 'AH079KC', NULL, 27000000.00, 17763.16, 19078.95, 29000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-22 11:46:51', 1520.00),
(42, 'volkswagen', 'vento highline', 2016, 'Automática', 'DELANTERA', 4, '1.4TSI', 'blanco', 112000, 'AA731MP', NULL, 20900000.00, 14615.38, 17482.52, 25000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-22 11:51:38', 1520.00),
(43, 'volkswagen', 'tera comfortline', 2025, 'Automática', 'DELANTERA', 5, '1.0 turbo', 'blanco', 0, '---', NULL, 34000000.00, 23367.70, 24742.27, 36000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-10-22 12:05:43', 1520.00),
(44, 'peugeot', '308 allure nav', 2016, 'Manual', 'DELANTERA', 5, '1.6', 'azul', 121000, 'AA163LE', NULL, 13500000.00, 9507.04, 12323.94, 17500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-10-23 09:30:34', 1520.00),
(45, 'volkswagen', 'polo highline', 2019, 'Manual', 'DELANTERA', 5, '1.6GNC', 'azul', 65000, 'AE060CB', NULL, 19500000.00, 12745.10, 15359.48, 23500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-11-11 17:32:17', 1465.00),
(46, 'volkswagen', 'polo comfortline', 2025, 'Automática', 'DELANTERA', 5, '1.0', 'rojo', 0, '---S', NULL, 30500000.00, 20819.11, 22184.30, 32500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-11-11 17:33:20', 1465.00),
(47, 'volkswagen', 'saveiro cross', 2017, 'Manual', 'DELANTERA', 2, '1.6', 'azul', 100000, 'DSFGSD', NULL, 17500000.00, 12237.76, 13916.08, 19900000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-11-11 17:35:02', 1465.00),
(48, 'volkswagen', 'vento luxury', 2013, 'Automática', 'DELANTERA', 4, '2.5', 'azul', 148000, 'MKD005', NULL, 17500000.00, 12237.76, 13076.92, 18700000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-12-01 11:57:29', 1455.00),
(49, 'volkswagen', 'tera comfortline', 2025, 'Automática', 'DELANTERA', 5, '1.0 turbo', 'gris oscuro', 0, 'AH456OZ', NULL, 34000000.00, 23367.70, 25429.55, 37000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-12-01 12:05:34', 1455.00),
(50, 'volkswagen', 'polo track msi', 2025, 'Manual', 'DELANTERA', 5, '1.6', 'gris oscuro', 0, '--SDA--', NULL, 25250000.00, 17353.95, 19243.99, 28000000.00, '', 'Propio', NULL, NULL, '2025-12-02 19:02:26', 1455.00),
(51, 'volkswagen', 'polo track msi', 2025, 'Manual', 'DELANTERA', 5, '1.6', 'gris oscuro', 0, 'DASFDGA', NULL, 25000000.00, 17182.13, 19243.99, 28000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-12-16 09:14:55', 1455.00),
(52, 'volkswagen', 't-cross comfortline', 2025, 'Automática', 'DELANTERA', 5, '1.0 turbo', 'gris oscuro', 0, 'ASDAGSD', NULL, 39000000.00, 26804.12, 29209.62, 42500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-12-16 09:26:53', 1455.00),
(53, 'nissan', 'kicks sense', 2021, 'Manual', 'DELANTERA', 5, '1.6', 'gris oscuro', 94000, 'AE789LL', NULL, 18995000.00, 13283.22, 17412.59, 24900000.00, 'Vendido', 'Propio', NULL, NULL, '2025-12-20 10:21:15', 1455.00),
(54, 'volkswagen', 'gol trend trendline', 2018, 'Manual', 'delantera', 5, '1.6', 'blanco', 94000, 'ADSFDSG', NULL, 9999999999.99, 11500000.00, 11149.83, 16000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-12-20 10:25:59', 1455.00),
(55, 'volkswagen', 'amarok v6 highline', 2024, 'Automática', '4x4', 4, '3.0 turbo', 'gris plata', 15000, 'AG778DY', NULL, 57000000.00, 38383.84, 41750.84, 62000000.00, 'Vendido', 'Propio', NULL, NULL, '2025-12-20 10:32:51', 1485.00),
(56, 'peugeot', '208 allure pk', 2023, 'Manual', 'DELANTERA', 5, '1.6', 'blanco', 44000, 'AG306QL', NULL, 19500000.00, 13636.36, 17132.87, 24500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2025-12-27 10:15:13', 1490.00),
(57, 'volkswagen', 'gol trend trendline', 2021, 'Manual', 'DELANTERA', 5, '1.6', 'blanco', 67000, 'AE939WX', NULL, 16300000.00, 10976.43, 12457.91, 18500000.00, 'Vendido', 'Propio', NULL, NULL, '2025-12-27 11:15:57', 1485.00),
(58, 'volkswagen', 'amarok highline v6', 2021, 'Automática', '4x4', 4, '3.0 turbo', 'gris oscuro', 164, 'AF112DG', NULL, 40000000.00, 27972.03, 30769.23, 44000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-01-03 10:15:39', 1520.00),
(59, 'volkswagen', 'amarok trendline 140cv', 2022, 'Manual', '4x2', 4, '2.0 tdi', 'blanco', 60000, 'AF404MA', NULL, 30000000.00, 20979.02, 25174.83, 36000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-01-06 11:38:02', 1520.00),
(60, 'renault', 'kangoo furgon', 2026, 'Manual', 'DELANTERA', 3, '1.6', 'blanco', 0, 'ADSGFASD', NULL, 0.00, 0.00, 1379.31, 2000000.00, 'Vendido', 'Propio', NULL, NULL, '2026-01-16 18:08:20', 1450.00),
(61, 'renault', 'kangoo furgon', 2022, 'Manual', 'DELANTERA', 3, '1.6GNC', 'gris oscuro', 80000, 'AF171GQ', NULL, 18500000.00, 12937.06, 15734.27, 22500000.00, 'Vendido', 'Propio', NULL, NULL, '2026-01-16 18:11:42', 1430.00),
(62, 'ford', 'ranger xlt', 2015, 'Manual', '4x2', 4, '3.2t', 'blanco', 190000, 'OWA508', NULL, 19000000.00, 13240.42, 17421.60, 25000000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-01-26 17:54:11', 1435.00),
(63, 'honda', 'crf-r', 2008, 'Manual', '-', 456, '250', 'rojo', 36, 'DFDJASHD', NULL, 7425000.00, 5000.00, 6000.00, 8910000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-02-02 09:24:55', 1485.00),
(64, 'volkswagen', 'vento', 2010, 'Manual', 'DELANTERA', 4, '2.5', 'gris oscuro', 170000, 'IZY957', NULL, 10000000.00, 6896.55, 8965.52, 13000000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-02-03 11:10:16', NULL),
(65, 'peugeot', '206 xr', 2008, 'Manual', 'DELANTERA', 5, '1.6', 'negro', 173000, 'HLA291', NULL, 5350000.00, 3676.98, 4811.00, 7000000.00, 'Vendido', 'Propio', NULL, NULL, '2026-02-03 11:11:33', 1450.00),
(66, 'ford', 'focus exe', 2011, 'Manual', 'DELANTERA', 4, '2.0', 'negro', 130000, 'KKW703', NULL, 8500000.00, 5862.07, 7241.38, 10500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-02-03 11:37:15', 1450.00),
(67, 'renault', 'kangoo furgon', 2020, 'Manual', 'DELANTERA', 3, '1.6', 'gris oscuro', 100000, 'AE839CY', NULL, 17000000.00, 11971.83, 14788.73, 21000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-02-03 11:43:24', 1450.00),
(68, 'volkswagen', 'taos high bi tono', 2024, 'Automática', 'DELANTERA', 5, '1.4TSI', 'blanco', 36000, 'AG497NP', NULL, 46800000.00, 32275.86, 35517.24, 51500000.00, 'Vendido', 'Propio', NULL, NULL, '2026-02-03 17:44:33', 1450.00),
(69, 'chevrolet', 'corsa', 2009, 'Manual', 'DELANTERA', 3, '1.4', 'gris', 170000, 'IBZ 562', NULL, 5000000.00, 3484.32, 5226.48, 7500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-02-06 10:37:15', 1455.00),
(70, 'volkswagen', 'gol trend', 2016, 'Manual', 'DELANTERA', 5, '1.6', 'gris plata', 184000, 'AA412QX', NULL, 10000000.00, 6872.85, 9278.35, 13500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-02-06 17:46:04', 1455.00),
(71, 'volkswagen', 'polo track msi', 2026, 'Manual', 'DELANTERA', 5, '1.6', 'gris oscuro', 0, 'AI073BH', NULL, 25000000.00, 17182.13, 19243.99, 28000000.00, 'Vendido', 'Propio', NULL, NULL, '2026-02-12 09:24:45', NULL),
(72, 'peugeot', '208 allure', 2026, 'Manual', 'DELANTERA', 5, '1.6', 'blanco', 0, 'AH856GH', NULL, 28500000.00, 19587.63, 21305.84, 31000000.00, 'Vendido', 'Propio', NULL, NULL, '2026-02-12 09:32:06', NULL),
(73, 'honda', 'tornado 250', 2024, 'Manual', '-', 0, '250', 'rojo', 900, 'A208CSQ', NULL, 6800000.00, 4673.54, 5841.92, 8500000.00, 'Vendido', 'Propio', NULL, NULL, '2026-02-17 09:51:58', NULL),
(74, 'renault', 'sandero stepway', 2024, 'Automática', 'DELANTERA', 5, '1.6GNC', 'gris oscuro', 92000, 'AG405QO', NULL, 22000000.00, 15438.60, 18245.61, 26000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-02-23 18:38:38', NULL),
(75, 'renault', 'sandero stepway', 2023, 'Automática', 'DELANTERA', 5, '1.6', 'gris oscuro', 43000, 'AG405FC', NULL, 22000000.00, 15331.01, 17770.03, 25500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-02-23 18:40:01', 1425.00),
(76, 'renault', 'sandero', 2020, 'Manual', 'DELANTERA', 5, '1.6', 'azul', 63000, 'AE337KN', NULL, 15000000.00, 10489.51, 12587.41, 18000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-03-04 17:51:43', 1430.00),
(77, 'HONDA', 'XR TORNADO 250', 2023, 'Manual', 'TRASERA', 0, '250', 'ROJO', 13000, 'A191PIG', NULL, 6800000.00, 4755.24, 5594.41, 8000000.00, 'Vendido', 'Propio', NULL, NULL, '2026-03-04 20:02:40', 1430.00),
(78, 'volkswagen', 'fox msi', 2015, 'Manual', 'delantera', 5, '1.6', 'gris oscuro', 95000, 'OSA497', NULL, 13000000.00, 9154.93, 11056.34, 15700000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-12 10:43:42', 1425.00),
(79, 'volkswagen', 'fox', 2013, 'Manual', 'delantera', 5, '1.6', 'azul oscuro', 126000, 'NGR260', NULL, 11500000.00, 8185.05, 9750.89, 13700000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-12 10:48:21', 1425.00),
(80, 'nissan', 'kicks exclusive', 2021, 'Automática', 'delantera', 5, '1.6', 'gris plata', 60000, 'AF123EA', NULL, 24000000.00, 16842.11, 21754.39, 31000000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-12 10:50:10', 1425.00),
(81, 'ford', 'ranger', 2022, 'Automática', '4x2', 4, '3.2', 'blanco', 110000, 'AF349RD', NULL, 31000000.00, 21754.39, 26666.67, 38000000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-12 10:51:22', 1425.00),
(82, 'chevrolet', 'onix lt', 2018, 'Manual', 'delantera', 5, '1.4', 'blanco', 80000, 'AC230RD', NULL, 14900000.00, 10383.28, 11846.69, 17000000.00, 'Vendido', 'Propio', NULL, NULL, '2026-03-12 10:57:31', 1425.00),
(83, 'suzuki', 'rmz450', 2014, 'Manual', '---', 0, '450cc', 'amarillo', 30, '067KCH', NULL, 9975000.00, 7000.00, 9000.00, 12825000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-12 11:27:52', 1425.00),
(84, 'volkswagen', 'taos comfortline', 2022, 'Automática', 'delantera', 5, '1.4tsi', 'beige', 90000, 'AF451TW', NULL, 34000000.00, 23943.66, 26760.56, 38000000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-12 17:56:19', 1420.00),
(85, 'volkswagen', 'vento highline', 2019, 'Automática', 'delantera', 4, '1.4tsi', 'gris oscuro', 110000, 'AD450KL', NULL, 27000000.00, 19014.08, 22887.32, 32500000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-03-14 10:13:29', 1420.00),
(86, 'volkswagen', 'amarok tredline', 2026, 'Manual', '4x2', 4, '2.0t', 'blanco', 0, 'AH533FY', NULL, 100.00, 0.07, 2112.68, 3000000.00, 'Vendido', 'Propio', NULL, NULL, '2026-03-14 10:28:44', 1420.00),
(87, 'volkswagen', 'fox highline', 2011, 'Manual', 'DELANTERA', 5, '1.6', 'gris plata', 126000, 'KMZ392', '9BWAB45ZXC4052400', 11300000.00, 7957.75, 9154.93, 13000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-03-16 11:32:38', 1420.00),
(88, 'toyota', 'corolla seg', 2017, 'Automática', 'delantera', 4, '2.0', 'gris oscuro', 145000, 'AB716QP', NULL, 20000000.00, 14084.51, 17957.75, 25500000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-17 17:27:49', 1420.00),
(89, 'toyota', 'hilux srv', 2007, 'Manual', '4x2', 4, '3.0t', 'beige', 300000, 'GPS150', NULL, 19000000.00, 13240.42, 17421.60, 25000000.00, 'En Preparación', 'Propio', NULL, NULL, '2026-03-18 11:31:22', 1435.00),
(90, 'volkswagen', 'amarok tredline', 2023, 'Manual', 'delantera', 4, '2.0t', 'blanco', 87000, 'AG326GU', NULL, 31000000.00, 21602.79, 25087.11, 36000000.00, 'Listo para Venta', 'Propio', NULL, NULL, '2026-03-25 11:15:02', 1435.00),
(91, 'toyota', 'hilux srv', 2007, 'Manual', NULL, NULL, '3.0t', 'blanco', 178000, 'FYZ421', NULL, 0.00, 0.00, 17857.14, 25000000.00, 'En Consignación', 'Consignacion', 143, 8.40, '2026-04-01 12:50:50', 1400.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculo_anotaciones`
--

CREATE TABLE `vehiculo_anotaciones` (
  `id_anotacion` int NOT NULL,
  `id_vehiculo` int NOT NULL,
  `id_usuario` int NOT NULL,
  `anotacion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_creacion` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculo_precios_historial`
--

CREATE TABLE `vehiculo_precios_historial` (
  `id` int NOT NULL,
  `id_vehiculo` int NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `precio_usd` decimal(12,2) DEFAULT NULL,
  `precio_ars` decimal(12,2) DEFAULT NULL,
  `cotizacion` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `dolar_ref` decimal(12,2) DEFAULT NULL,
  `motivo` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT 'actualizacion'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `vehiculo_precios_historial`
--

INSERT INTO `vehiculo_precios_historial` (`id`, `id_vehiculo`, `tipo`, `fecha`, `precio_usd`, `precio_ars`, `cotizacion`, `dolar_ref`, `motivo`) VALUES
(1, 1, 'compra', '2025-10-15 12:32:29', 17993.08, 26000000.00, 1445.0000, NULL, 'alta'),
(2, 1, 'venta', '2025-10-15 12:32:29', 26297.58, 38000000.00, 1445.0000, NULL, 'alta'),
(3, 8, 'compra', '2025-10-17 11:39:04', 13819.11, 20245000.00, 1465.0000, NULL, 'alta'),
(4, 8, 'venta', '2025-10-17 11:39:04', 18771.33, 27500000.00, 1465.0000, NULL, 'alta'),
(5, 9, 'compra', '2025-10-17 12:02:04', 8525.60, 12490000.00, 1465.0000, NULL, 'alta'),
(6, 9, 'venta', '2025-10-17 12:02:04', 10853.24, 15900000.00, 1465.0000, NULL, 'alta'),
(7, 10, 'compra', '2025-10-17 12:03:57', 8000.00, 11720000.00, 1465.0000, NULL, 'alta'),
(8, 10, 'venta', '2025-10-17 12:03:57', 10170.65, 14900000.00, 1465.0000, NULL, 'alta'),
(9, 11, 'compra', '2025-10-17 12:10:02', 16336.52, 23933000.00, 1465.0000, NULL, 'alta'),
(10, 11, 'venta', '2025-10-17 12:10:02', 18976.11, 27800000.00, 1465.0000, NULL, 'alta'),
(11, 12, 'compra', '2025-10-17 12:11:44', 7044.37, 10320000.00, 1465.0000, NULL, 'alta'),
(12, 12, 'venta', '2025-10-17 12:11:44', 11604.10, 17000000.00, 1465.0000, NULL, 'alta'),
(13, 13, 'compra', '2025-10-17 12:14:03', 17924.91, 26260000.00, 1465.0000, NULL, 'alta'),
(14, 13, 'venta', '2025-10-17 12:14:03', 21501.71, 31500000.00, 1465.0000, NULL, 'alta'),
(15, 14, 'compra', '2025-10-17 12:15:52', 19795.22, 29000000.00, 1465.0000, NULL, 'alta'),
(16, 14, 'venta', '2025-10-17 12:15:52', 24914.68, 36500000.00, 1465.0000, NULL, 'alta'),
(17, 15, 'compra', '2025-10-17 12:19:06', 12969.28, 19000000.00, 1465.0000, NULL, 'alta'),
(18, 15, 'venta', '2025-10-17 12:19:06', 17064.85, 25000000.00, 1465.0000, NULL, 'alta'),
(19, 16, 'compra', '2025-10-17 12:21:05', 10580.20, 15500000.00, 1465.0000, NULL, 'alta'),
(20, 16, 'venta', '2025-10-17 12:21:05', 15358.36, 22500000.00, 1465.0000, NULL, 'alta'),
(21, 17, 'compra', '2025-10-17 12:25:32', 5572.01, 8163000.00, 1465.0000, NULL, 'alta'),
(22, 17, 'venta', '2025-10-17 12:25:32', 7849.83, 11500000.00, 1465.0000, NULL, 'alta'),
(23, 18, 'compra', '2025-10-17 12:28:49', 4095.56, 6000000.00, 1465.0000, NULL, 'alta'),
(24, 18, 'venta', '2025-10-17 12:28:49', 6484.64, 9500000.00, 1465.0000, NULL, 'alta'),
(25, 19, 'compra', '2025-10-17 12:48:04', 5477.82, 8025000.00, 1465.0000, NULL, 'alta'),
(26, 19, 'venta', '2025-10-17 12:48:04', 8191.13, 12000000.00, 1465.0000, NULL, 'alta'),
(27, 20, 'compra', '2025-10-17 16:56:40', 22911.56, 33680000.00, 1470.0000, NULL, 'alta'),
(28, 20, 'venta', '2025-10-17 16:56:40', 25850.34, 38000000.00, 1470.0000, NULL, 'alta'),
(29, 21, 'compra', '2025-10-17 16:58:17', 25360.54, 37280000.00, 1470.0000, NULL, 'alta'),
(30, 21, 'venta', '2025-10-17 16:58:17', 29591.84, 43500000.00, 1470.0000, NULL, 'alta'),
(31, 22, 'compra', '2025-10-17 17:01:35', 17294.56, 25423000.00, 1470.0000, NULL, 'alta'),
(32, 22, 'venta', '2025-10-17 17:01:35', 21088.44, 31000000.00, 1470.0000, NULL, 'alta'),
(33, 23, 'compra', '2025-10-17 17:28:08', 12457.91, 18500000.00, 1485.0000, NULL, 'alta'),
(34, 23, 'venta', '2025-10-17 17:28:08', 14747.47, 21900000.00, 1485.0000, NULL, 'alta'),
(35, 24, 'compra', '2025-10-17 17:30:16', 5851.85, 8690000.00, 1485.0000, NULL, 'alta'),
(36, 24, 'venta', '2025-10-17 17:30:16', 8215.49, 12200000.00, 1485.0000, NULL, 'alta'),
(37, 25, 'compra', '2025-10-17 17:31:42', 8417.51, 12500000.00, 1485.0000, NULL, 'alta'),
(38, 25, 'venta', '2025-10-17 17:31:42', 107744.11, 160000000.00, 1485.0000, NULL, 'alta'),
(39, 26, 'compra', '2025-10-17 17:33:57', 7789.90, 11568000.00, 1485.0000, NULL, 'alta'),
(40, 26, 'venta', '2025-10-17 17:33:57', 9898.99, 14700000.00, 1485.0000, NULL, 'alta'),
(41, 27, 'compra', '2025-10-17 17:43:09', 6492.26, 9641000.00, 1485.0000, NULL, 'alta'),
(42, 27, 'venta', '2025-10-17 17:43:09', 8754.21, 13000000.00, 1485.0000, NULL, 'alta'),
(43, 28, 'compra', '2025-10-17 17:44:34', 2356.90, 3500000.00, 1485.0000, NULL, 'alta'),
(44, 28, 'venta', '2025-10-17 17:44:34', 3232.32, 4800000.00, 1485.0000, NULL, 'alta'),
(45, 29, 'compra', '2025-10-17 18:32:56', 6060.61, 9000000.00, 1485.0000, NULL, 'alta'),
(46, 29, 'venta', '2025-10-17 18:32:56', 9090.91, 13500000.00, 1485.0000, NULL, 'alta'),
(47, 30, 'compra', '2025-10-17 18:34:01', 6734.01, 10000000.00, 1485.0000, NULL, 'alta'),
(48, 30, 'venta', '2025-10-17 18:34:01', 7744.11, 11500000.00, 1485.0000, NULL, 'alta'),
(49, 31, 'compra', '2025-10-17 18:38:39', 18518.52, 27500000.00, 1485.0000, NULL, 'alta'),
(50, 31, 'venta', '2025-10-17 18:38:39', 23569.02, 35000000.00, 1485.0000, NULL, 'alta'),
(51, 32, 'compra', '2025-10-17 18:39:55', 29360.27, 43600000.00, 1485.0000, NULL, 'alta'),
(52, 32, 'venta', '2025-10-17 18:39:55', 31986.53, 47500000.00, 1485.0000, NULL, 'alta'),
(53, 33, 'compra', '2025-10-17 18:55:20', 8956.23, 13300000.00, 1485.0000, NULL, 'alta'),
(54, 33, 'venta', '2025-10-17 18:55:20', 11111.11, 16500000.00, 1485.0000, NULL, 'alta'),
(55, 34, 'compra', '2025-10-17 19:01:29', 9652.53, 14334000.00, 1485.0000, NULL, 'alta'),
(56, 34, 'venta', '2025-10-17 19:01:29', 12121.21, 18000000.00, 1485.0000, NULL, 'alta'),
(57, 35, 'compra', '2025-10-21 11:12:28', 14970.10, 22530000.00, 1505.0000, NULL, 'alta'),
(58, 35, 'venta', '2025-10-21 11:12:28', 18604.65, 28000000.00, 1505.0000, NULL, 'alta'),
(59, 36, 'compra', '2025-10-21 11:46:18', 14950.17, 22500000.00, 1505.0000, NULL, 'alta'),
(60, 36, 'venta', '2025-10-21 11:46:18', 17940.20, 27000000.00, 1505.0000, NULL, 'alta'),
(61, 37, 'compra', '2025-10-21 11:48:51', 15946.84, 24000000.00, 1505.0000, NULL, 'alta'),
(62, 37, 'venta', '2025-10-21 11:48:51', 16611.30, 25000000.00, 1505.0000, NULL, 'alta'),
(63, 38, 'compra', '2025-10-21 12:13:27', 18172.76, 27350000.00, 1505.0000, NULL, 'alta'),
(64, 38, 'venta', '2025-10-21 12:13:27', 20598.01, 31000000.00, 1505.0000, NULL, 'alta'),
(65, 39, 'compra', '2025-10-21 12:17:25', 23920.27, 36000000.00, 1505.0000, NULL, 'alta'),
(66, 39, 'venta', '2025-10-21 12:17:25', 30232.56, 45500000.00, 1505.0000, NULL, 'alta'),
(67, 40, 'compra', '2025-10-22 11:43:04', 9386.84, 14268000.00, 1520.0000, NULL, 'alta'),
(68, 40, 'venta', '2025-10-22 11:43:04', 11118.42, 16900000.00, 1520.0000, NULL, 'alta'),
(69, 41, 'compra', '2025-10-22 11:46:51', 17763.16, 27000000.00, 1520.0000, NULL, 'alta'),
(70, 41, 'venta', '2025-10-22 11:46:51', 20394.74, 31000000.00, 1520.0000, NULL, 'alta'),
(71, 42, 'compra', '2025-10-22 11:51:38', 13750.00, 20900000.00, 1520.0000, NULL, 'alta'),
(72, 42, 'venta', '2025-10-22 11:51:38', 16907.89, 25700000.00, 1520.0000, NULL, 'alta'),
(73, 43, 'compra', '2025-10-22 12:05:43', 22368.42, 34000000.00, 1520.0000, NULL, 'alta'),
(74, 43, 'venta', '2025-10-22 12:05:43', 24342.11, 37000000.00, 1520.0000, NULL, 'alta'),
(75, 44, 'compra', '2025-10-23 09:30:34', 8881.58, 13500000.00, 1520.0000, NULL, 'alta'),
(76, 44, 'venta', '2025-10-23 09:30:34', 11513.16, 17500000.00, 1520.0000, NULL, 'alta'),
(77, 45, 'compra', '2025-11-11 17:32:17', 13310.58, 19500000.00, 1465.0000, NULL, 'alta'),
(78, 45, 'venta', '2025-11-11 17:32:17', 16518.77, 24200000.00, 1465.0000, NULL, 'alta'),
(79, 46, 'compra', '2025-11-11 17:33:20', 20819.11, 30500000.00, 1465.0000, NULL, 'alta'),
(80, 46, 'venta', '2025-11-11 17:33:20', 22184.30, 32500000.00, 1465.0000, NULL, 'alta'),
(81, 47, 'compra', '2025-11-11 17:35:02', 11945.39, 17500000.00, 1465.0000, NULL, 'alta'),
(82, 47, 'venta', '2025-11-11 17:35:02', 15358.36, 22500000.00, 1465.0000, NULL, 'alta'),
(83, 48, 'compra', '2025-12-01 11:57:29', 12027.49, 17500000.00, 1455.0000, NULL, 'alta'),
(84, 48, 'venta', '2025-12-01 11:57:29', 13745.70, 20000000.00, 1455.0000, NULL, 'alta'),
(85, 49, 'compra', '2025-12-01 12:05:34', 23367.70, 34000000.00, 1455.0000, NULL, 'alta'),
(86, 49, 'venta', '2025-12-01 12:05:34', 25429.55, 37000000.00, 1455.0000, NULL, 'alta'),
(87, 50, 'compra', '2025-12-02 19:02:26', 17353.95, 25250000.00, 1455.0000, NULL, 'alta'),
(88, 50, 'venta', '2025-12-02 19:02:26', 19243.99, 28000000.00, 1455.0000, NULL, 'alta'),
(89, 51, 'compra', '2025-12-16 09:14:55', 17182.13, 25000000.00, 1455.0000, NULL, 'alta'),
(90, 51, 'venta', '2025-12-16 09:14:55', 19243.99, 28000000.00, 1455.0000, NULL, 'alta'),
(91, 52, 'compra', '2025-12-16 09:26:53', 26804.12, 39000000.00, 1455.0000, NULL, 'alta'),
(92, 52, 'venta', '2025-12-16 09:26:53', 29209.62, 42500000.00, 1455.0000, NULL, 'alta'),
(93, 53, 'compra', '2025-12-20 10:21:15', 13054.98, 18995000.00, 1455.0000, NULL, 'alta'),
(94, 53, 'venta', '2025-12-20 10:21:15', 17869.42, 26000000.00, 1455.0000, NULL, 'alta'),
(95, 54, 'compra', '2025-12-20 10:25:59', 8865.98, 12900000.00, 1455.0000, NULL, 'alta'),
(96, 54, 'venta', '2025-12-20 10:25:59', 12027.49, 17500000.00, 1455.0000, NULL, 'alta'),
(97, 55, 'compra', '2025-12-20 10:32:51', 38383.84, 57000000.00, 1485.0000, NULL, 'alta'),
(98, 55, 'venta', '2025-12-20 10:32:51', 41750.84, 62000000.00, 1485.0000, NULL, 'alta'),
(99, 76, 'compra', '2026-03-04 17:51:43', 10489.51, 15000000.00, 1430.0000, NULL, 'alta'),
(100, 76, 'venta', '2026-03-04 17:51:43', 12587.41, 18000000.00, 1430.0000, NULL, 'alta'),
(101, 77, 'compra', '2026-03-04 20:02:40', 4755.24, 6800000.00, 1430.0000, NULL, 'alta'),
(102, 77, 'venta', '2026-03-04 20:02:40', 5594.41, 8000000.00, 1430.0000, NULL, 'alta'),
(103, 78, 'compra', '2026-03-12 10:43:42', 9122.81, 13000000.00, 1425.0000, NULL, 'alta'),
(104, 78, 'venta', '2026-03-12 10:43:42', 10877.19, 15500000.00, 1425.0000, NULL, 'alta'),
(105, 79, 'compra', '2026-03-12 10:48:21', 8070.18, 11500000.00, 1425.0000, NULL, 'alta'),
(106, 79, 'venta', '2026-03-12 10:48:21', 9824.56, 14000000.00, 1425.0000, NULL, 'alta'),
(107, 80, 'compra', '2026-03-12 10:50:10', 16842.11, 24000000.00, 1425.0000, NULL, 'alta'),
(108, 80, 'venta', '2026-03-12 10:50:10', 21754.39, 31000000.00, 1425.0000, NULL, 'alta'),
(109, 81, 'compra', '2026-03-12 10:51:22', 21754.39, 31000000.00, 1425.0000, NULL, 'alta'),
(110, 81, 'venta', '2026-03-12 10:51:22', 26666.67, 38000000.00, 1425.0000, NULL, 'alta'),
(111, 82, 'compra', '2026-03-12 10:57:31', 10456.14, 14900000.00, 1425.0000, NULL, 'alta'),
(112, 82, 'venta', '2026-03-12 10:57:31', 11929.82, 17000000.00, 1425.0000, NULL, 'alta'),
(113, 83, 'compra', '2026-03-12 11:27:52', 7000.00, 9975000.00, 1425.0000, NULL, 'alta'),
(114, 83, 'venta', '2026-03-12 11:27:52', 9000.00, 12825000.00, 1425.0000, NULL, 'alta'),
(115, 84, 'compra', '2026-03-12 17:56:19', 23943.66, 34000000.00, 1420.0000, NULL, 'alta'),
(116, 84, 'venta', '2026-03-12 17:56:19', 26760.56, 38000000.00, 1420.0000, NULL, 'alta'),
(117, 85, 'compra', '2026-03-14 10:13:29', 19014.08, 27000000.00, 1420.0000, NULL, 'alta'),
(118, 85, 'venta', '2026-03-14 10:13:29', 22887.32, 32500000.00, 1420.0000, NULL, 'alta'),
(119, 86, 'compra', '2026-03-14 10:28:44', 0.07, 100.00, 1420.0000, NULL, 'alta'),
(120, 86, 'venta', '2026-03-14 10:28:44', 2112.68, 3000000.00, 1420.0000, NULL, 'alta'),
(121, 87, 'compra', '2026-03-16 11:32:38', 7957.75, 11300000.00, 1420.0000, NULL, 'alta'),
(122, 87, 'venta', '2026-03-16 11:32:38', 9154.93, 13000000.00, 1420.0000, NULL, 'alta'),
(123, 88, 'compra', '2026-03-17 17:27:49', 14084.51, 20000000.00, 1420.0000, NULL, 'alta'),
(124, 88, 'venta', '2026-03-17 17:27:49', 17957.75, 25500000.00, 1420.0000, NULL, 'alta'),
(125, 89, 'compra', '2026-03-18 11:31:22', 13240.42, 19000000.00, 1435.0000, NULL, 'alta'),
(126, 89, 'venta', '2026-03-18 11:31:22', 17421.60, 25000000.00, 1435.0000, NULL, 'alta'),
(127, 90, 'compra', '2026-03-25 11:15:02', 21602.79, 31000000.00, 1435.0000, NULL, 'alta'),
(128, 90, 'venta', '2026-03-25 11:15:02', 25087.11, 36000000.00, 1435.0000, NULL, 'alta'),
(129, 91, 'venta', '2026-04-01 12:50:50', 17857.14, 25000000.00, 1400.0000, NULL, 'alta');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vendedores_externos`
--

CREATE TABLE `vendedores_externos` (
  `id_vendedor_ext` int NOT NULL,
  `nombre_completo` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_concesionaria` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dni` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` text COLLATE utf8mb4_unicode_ci,
  `email_contacto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_alta` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `vendedores_externos`
--

INSERT INTO `vendedores_externos` (`id_vendedor_ext`, `nombre_completo`, `nombre_concesionaria`, `dni`, `telefono`, `direccion`, `email_contacto`, `fecha_alta`) VALUES
(1, 'franco tagliatori ', 'franquito', '', '3329604486', '', '', '2025-10-29 12:16:55');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas`
--

CREATE TABLE `ventas` (
  `id_venta` int NOT NULL,
  `id_vehiculo` int DEFAULT NULL,
  `id_cliente` int DEFAULT NULL,
  `id_vendedor_interno` int DEFAULT NULL,
  `precio_final_usd` decimal(10,2) NOT NULL,
  `precio_final_ars` decimal(12,2) DEFAULT NULL,
  `forma_pago` enum('Contado','Cuotas') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantidad_cuotas` int DEFAULT NULL,
  `valor_cuota_usd` decimal(10,2) DEFAULT NULL,
  `cotizacion_dolar_venta` decimal(10,2) DEFAULT NULL,
  `fecha_venta` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_inicio_cobro` date DEFAULT NULL,
  `estado_venta` enum('En Proceso','Finalizada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En Proceso',
  `senia_usd` decimal(15,2) DEFAULT '0.00',
  `interes_mensual` decimal(10,4) DEFAULT NULL,
  `tna` decimal(10,4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ventas`
--

INSERT INTO `ventas` (`id_venta`, `id_vehiculo`, `id_cliente`, `id_vendedor_interno`, `precio_final_usd`, `precio_final_ars`, `forma_pago`, `cantidad_cuotas`, `valor_cuota_usd`, `cotizacion_dolar_venta`, `fecha_venta`, `fecha_inicio_cobro`, `estado_venta`, `senia_usd`, `interes_mensual`, `tna`) VALUES
(1, 35, 42, NULL, 18604.65, NULL, 'Contado', NULL, NULL, NULL, '2025-10-21 00:00:00', NULL, '', 0.00, NULL, NULL),
(3, 36, 63, NULL, 17940.20, NULL, 'Contado', NULL, NULL, NULL, '2025-10-29 00:00:00', NULL, '', 0.00, NULL, NULL),
(4, 9, 104, NULL, 10416.67, 15000000.00, 'Contado', NULL, NULL, 1440.00, '2025-11-12 00:00:00', NULL, '', 0.00, NULL, NULL),
(5, 11, 106, NULL, 17869.42, 26000006.10, 'Contado', NULL, NULL, 1455.00, '2025-11-29 00:00:00', NULL, '', 0.00, NULL, NULL),
(6, 33, 44, NULL, 11042.38, 16066665.05, 'Contado', NULL, NULL, 1455.00, '2025-12-01 00:00:00', NULL, '', 0.00, NULL, NULL),
(7, 46, 105, NULL, 22336.77, 32500000.00, 'Contado', NULL, NULL, 1455.00, '2025-12-01 00:00:00', NULL, '', 0.00, NULL, NULL),
(8, 18, 108, NULL, 6460.48, 9400000.00, 'Contado', NULL, NULL, 1455.00, '2025-12-01 00:00:00', NULL, '', 0.00, NULL, NULL),
(9, 27, 107, NULL, 8591.07, 12500000.00, 'Contado', NULL, NULL, 1455.00, '2025-12-01 00:00:00', NULL, '', 0.00, NULL, NULL),
(10, 49, 109, NULL, 25429.55, 37000000.00, 'Contado', NULL, NULL, 1455.00, '2025-12-01 00:00:00', NULL, '', 0.00, NULL, NULL),
(11, 19, 110, NULL, 8591.07, 12500000.00, 'Contado', NULL, NULL, 1455.00, '2025-12-05 00:00:00', NULL, '', 0.00, NULL, NULL),
(12, 52, 113, NULL, 29209.62, 42499997.10, 'Contado', NULL, NULL, 1455.00, '2025-12-16 00:00:00', NULL, '', 0.00, NULL, NULL),
(13, 32, 114, NULL, 32989.69, 48000000.00, 'Contado', NULL, NULL, 1455.00, '2025-12-20 00:00:00', NULL, '', 0.00, NULL, NULL),
(14, 51, 112, NULL, 19243.99, 28000005.45, 'Contado', NULL, NULL, 1455.00, '2025-12-20 00:00:00', NULL, '', 0.00, NULL, NULL),
(15, 55, 22, NULL, 41750.84, 62000000.00, 'Contado', NULL, NULL, 1485.00, '2025-12-20 00:00:00', NULL, '', 0.00, NULL, NULL),
(16, 41, 116, NULL, 19078.95, 29000000.00, 'Contado', NULL, NULL, 1520.00, '2026-01-16 00:00:00', NULL, '', 0.00, NULL, NULL),
(17, 25, 118, NULL, 10774.41, 16000000.00, 'Contado', NULL, NULL, 1485.00, '2026-02-02 00:00:00', NULL, '', 0.00, NULL, NULL),
(18, 14, 115, NULL, 25172.41, 36500000.00, 'Contado', NULL, NULL, 1450.00, '2026-02-03 00:00:00', NULL, '', 0.00, NULL, NULL),
(19, 60, 121, NULL, 1374.57, 2000000.00, 'Contado', NULL, NULL, 1455.00, '2026-02-12 00:00:00', NULL, '', 0.00, NULL, NULL),
(20, 45, 120, NULL, 16151.20, 23500000.00, 'Cuotas', 24, 437.04, 1455.00, '2026-02-12 00:00:00', NULL, '', 0.00, 4.2000, 50.4000),
(21, 71, 122, NULL, 19243.99, 28000000.00, 'Contado', NULL, NULL, 1455.00, '2026-02-12 00:00:00', NULL, '', 0.00, NULL, NULL),
(22, 8, 123, NULL, 17869.42, 26000000.00, 'Contado', NULL, NULL, 1455.00, '2026-02-12 00:00:00', NULL, '', 0.00, NULL, NULL),
(23, 72, 124, NULL, 21305.84, 31000000.00, 'Contado', NULL, NULL, 1455.00, '2026-02-12 00:00:00', NULL, '', 0.00, NULL, NULL),
(24, 65, 103, NULL, 4811.00, 7000000.00, 'Cuotas', 12, 232.63, 1455.00, '2026-02-12 00:00:00', NULL, '', 0.00, 5.0000, 60.0000),
(25, 44, 125, NULL, 11683.85, 17000000.00, 'Cuotas', 24, 432.50, 1455.00, '2026-02-12 00:00:00', NULL, '', 0.00, 3.6000, 43.2000),
(26, 73, 22, NULL, 5841.92, 8500000.00, 'Cuotas', 12, 350.92, 1455.00, '2026-02-19 00:00:00', NULL, '', 0.00, 5.1000, 61.2000),
(27, 57, 126, NULL, 12371.13, 18000000.00, 'Cuotas', 12, 155.96, 1455.00, '2026-02-19 00:00:00', NULL, '', 0.00, 5.1000, 61.2000),
(28, 40, 117, NULL, 10909.09, 15600000.00, 'Contado', NULL, NULL, 1430.00, '2026-02-27 00:00:00', NULL, '', 0.00, NULL, NULL),
(29, 23, 127, NULL, 15034.97, 21500000.00, 'Contado', NULL, NULL, 1430.00, '2026-02-27 00:00:00', NULL, '', 0.00, NULL, NULL),
(30, 28, 45, NULL, 3368.42, 4800000.00, 'Contado', NULL, NULL, 1425.00, '2026-03-11 00:00:00', NULL, '', 0.00, NULL, NULL),
(31, 68, 133, NULL, 34859.15, 49500000.00, 'Cuotas', 3, 515.49, 1420.00, '2026-03-14 00:00:00', NULL, '', 33312.00, 0.0000, 0.0000),
(32, 86, 134, NULL, 2112.68, 3000000.00, 'Contado', NULL, NULL, 1420.00, '2026-03-14 00:00:00', NULL, '', 2112.00, NULL, NULL),
(33, 53, 135, NULL, 17351.92, 24900000.00, 'Contado', NULL, NULL, 1435.00, '2026-03-18 00:00:00', NULL, '', 0.00, NULL, NULL),
(34, 24, 132, NULL, 8710.80, 12500000.00, 'Cuotas', 2, 1128.92, 1435.00, '2026-03-19 00:00:00', NULL, '', 6452.00, 0.0000, 0.0000),
(35, 77, 136, NULL, 5574.91, 8000000.00, 'Cuotas', 24, 241.87, 1435.00, '2026-03-19 00:00:00', NULL, '', 2090.00, 2.7750, 33.3000),
(36, 77, 136, NULL, 5574.91, 8000000.00, 'Cuotas', 24, 241.87, 1435.00, '2026-03-19 00:00:00', NULL, '', 2090.00, 2.7750, 33.3000),
(37, 30, 119, NULL, 8292.68, 11900000.00, 'Cuotas', 24, 223.08, 1435.00, '2026-03-19 00:00:00', NULL, '', 5574.00, 4.0417, 48.5000),
(38, 61, 141, NULL, 15679.44, 22500000.00, 'Cuotas', 24, 299.93, 1435.00, '2026-03-19 00:00:00', NULL, '', 11180.00, 2.5000, 30.0000),
(39, 82, 140, NULL, 11971.83, 17000000.00, 'Cuotas', 18, 711.99, 1420.00, '2026-03-26 00:00:00', NULL, '', 0.00, 0.3917, 4.7000),
(40, 42, 142, NULL, 17722.42, 24900000.00, 'Cuotas', 24, 374.42, 1405.00, '2026-04-06 00:00:00', NULL, '', 12143.00, 2.5450, 30.5400);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ventas_backup_20251125`
--

CREATE TABLE `ventas_backup_20251125` (
  `id_venta` int NOT NULL DEFAULT '0',
  `id_vehiculo` int DEFAULT NULL,
  `id_cliente` int DEFAULT NULL,
  `id_vendedor_interno` int DEFAULT NULL,
  `precio_final_usd` decimal(10,2) NOT NULL,
  `precio_final_ars` decimal(12,2) DEFAULT NULL,
  `forma_pago` enum('Contado','Cuotas') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantidad_cuotas` int DEFAULT NULL,
  `valor_cuota_usd` decimal(10,2) DEFAULT NULL,
  `cotizacion_dolar_venta` decimal(10,2) DEFAULT NULL,
  `fecha_venta` datetime DEFAULT CURRENT_TIMESTAMP,
  `fecha_inicio_cobro` date DEFAULT NULL,
  `estado_venta` enum('En Proceso','Finalizada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En Proceso',
  `senia_usd` decimal(15,2) DEFAULT '0.00',
  `interes_mensual` decimal(10,4) DEFAULT NULL,
  `tna` decimal(10,4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `venta_cuotas`
--

CREATE TABLE `venta_cuotas` (
  `id_cuota` int NOT NULL,
  `id_venta` int NOT NULL,
  `numero_cuota` int NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `monto_usd` decimal(12,2) NOT NULL DEFAULT '0.00',
  `estado` enum('Pendiente','Pagada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendiente',
  `fecha_pago` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `venta_cuotas`
--

INSERT INTO `venta_cuotas` (`id_cuota`, `id_venta`, `numero_cuota`, `fecha_vencimiento`, `monto_usd`, `estado`, `fecha_pago`, `created_at`) VALUES
(1, 20, 1, '2026-02-12', 437.04, 'Pagada', '2026-03-12 10:12:54', '2026-02-12 09:20:25'),
(2, 20, 2, '2026-03-12', 437.04, 'Pagada', '2026-03-12 10:13:06', '2026-02-12 09:20:25'),
(3, 20, 3, '2026-04-12', 437.04, 'Pagada', '2026-04-07 19:04:49', '2026-02-12 09:20:25'),
(4, 20, 4, '2026-05-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:25'),
(5, 20, 5, '2026-06-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:25'),
(6, 20, 6, '2026-07-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(7, 20, 7, '2026-08-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(8, 20, 8, '2026-09-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(9, 20, 9, '2026-10-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(10, 20, 10, '2026-11-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(11, 20, 11, '2026-12-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(12, 20, 12, '2027-01-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(13, 20, 13, '2027-02-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(14, 20, 14, '2027-03-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(15, 20, 15, '2027-04-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(16, 20, 16, '2027-05-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(17, 20, 17, '2027-06-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(18, 20, 18, '2027-07-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(19, 20, 19, '2027-08-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(20, 20, 20, '2027-09-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(21, 20, 21, '2027-10-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(22, 20, 22, '2027-11-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(23, 20, 23, '2027-12-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(24, 20, 24, '2028-01-12', 437.04, 'Pendiente', NULL, '2026-02-12 09:20:26'),
(25, 24, 1, '2026-02-12', 232.63, 'Pagada', '2026-03-12 10:20:23', '2026-02-12 11:37:04'),
(26, 24, 2, '2026-03-12', 232.63, 'Pagada', '2026-03-12 10:20:24', '2026-02-12 11:37:04'),
(27, 24, 3, '2026-04-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(28, 24, 4, '2026-05-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(29, 24, 5, '2026-06-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(30, 24, 6, '2026-07-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(31, 24, 7, '2026-08-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(32, 24, 8, '2026-09-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(33, 24, 9, '2026-10-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(34, 24, 10, '2026-11-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(35, 24, 11, '2026-12-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(36, 24, 12, '2027-01-12', 232.63, 'Pendiente', NULL, '2026-02-12 11:37:04'),
(37, 25, 1, '2026-02-12', 432.50, 'Pagada', '2026-03-13 09:15:24', '2026-02-12 11:46:00'),
(38, 25, 2, '2026-03-12', 432.50, 'Pagada', '2026-03-13 09:15:25', '2026-02-12 11:46:00'),
(39, 25, 3, '2026-04-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(40, 25, 4, '2026-05-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(41, 25, 5, '2026-06-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(42, 25, 6, '2026-07-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(43, 25, 7, '2026-08-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(44, 25, 8, '2026-09-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(45, 25, 9, '2026-10-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(46, 25, 10, '2026-11-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(47, 25, 11, '2026-12-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(48, 25, 12, '2027-01-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(49, 25, 13, '2027-02-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(50, 25, 14, '2027-03-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(51, 25, 15, '2027-04-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(52, 25, 16, '2027-05-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(53, 25, 17, '2027-06-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(54, 25, 18, '2027-07-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:00'),
(55, 25, 19, '2027-08-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:01'),
(56, 25, 20, '2027-09-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:01'),
(57, 25, 21, '2027-10-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:01'),
(58, 25, 22, '2027-11-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:01'),
(59, 25, 23, '2027-12-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:01'),
(60, 25, 24, '2028-01-12', 432.50, 'Pendiente', NULL, '2026-02-12 11:46:01'),
(61, 26, 1, '2026-02-19', 350.92, 'Pagada', '2026-03-12 10:19:41', '2026-02-19 19:29:34'),
(62, 26, 2, '2026-03-19', 350.92, 'Pagada', '2026-03-12 10:19:49', '2026-02-19 19:29:34'),
(63, 26, 3, '2026-04-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(64, 26, 4, '2026-05-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(65, 26, 5, '2026-06-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(66, 26, 6, '2026-07-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(67, 26, 7, '2026-08-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(68, 26, 8, '2026-09-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(69, 26, 9, '2026-10-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(70, 26, 10, '2026-11-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(71, 26, 11, '2026-12-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(72, 26, 12, '2027-01-19', 350.92, 'Pendiente', NULL, '2026-02-19 19:29:34'),
(73, 27, 1, '2026-02-19', 155.96, 'Pagada', '2026-03-12 10:13:51', '2026-02-19 19:33:10'),
(74, 27, 2, '2026-03-19', 155.96, 'Pagada', '2026-03-12 10:13:52', '2026-02-19 19:33:10'),
(75, 27, 3, '2026-04-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:10'),
(76, 27, 4, '2026-05-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:10'),
(77, 27, 5, '2026-06-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:10'),
(78, 27, 6, '2026-07-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:10'),
(79, 27, 7, '2026-08-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:11'),
(80, 27, 8, '2026-09-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:11'),
(81, 27, 9, '2026-10-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:11'),
(82, 27, 10, '2026-11-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:11'),
(83, 27, 11, '2026-12-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:11'),
(84, 27, 12, '2027-01-19', 155.96, 'Pendiente', NULL, '2026-02-19 19:33:11'),
(85, 31, 1, '2026-04-10', 515.49, 'Pagada', '2026-03-31 09:03:40', '2026-03-14 10:11:32'),
(86, 31, 2, '2026-05-10', 515.49, 'Pendiente', NULL, '2026-03-14 10:11:32'),
(87, 31, 3, '2026-06-10', 515.49, 'Pendiente', NULL, '2026-03-14 10:11:32'),
(88, 34, 1, '2026-03-10', 1128.92, 'Pagada', '2026-03-19 10:09:51', '2026-03-19 10:09:36'),
(89, 34, 2, '2026-04-10', 1128.92, 'Pendiente', NULL, '2026-03-19 10:09:37'),
(90, 35, 1, '2026-03-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(91, 35, 2, '2026-04-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(92, 35, 3, '2026-05-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(93, 35, 4, '2026-06-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(94, 35, 5, '2026-07-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(95, 35, 6, '2026-08-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(96, 35, 7, '2026-09-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(97, 35, 8, '2026-10-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(98, 35, 9, '2026-11-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(99, 35, 10, '2026-12-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(100, 35, 11, '2027-01-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(101, 35, 12, '2027-02-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(102, 35, 13, '2027-03-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(103, 35, 14, '2027-04-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(104, 35, 15, '2027-05-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(105, 35, 16, '2027-06-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(106, 35, 17, '2027-07-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(107, 35, 18, '2027-08-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(108, 35, 19, '2027-09-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(109, 35, 20, '2027-10-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(110, 35, 21, '2027-11-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(111, 35, 22, '2027-12-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(112, 35, 23, '2028-01-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(113, 35, 24, '2028-02-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:10'),
(114, 36, 1, '2026-03-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(115, 36, 2, '2026-04-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(116, 36, 3, '2026-05-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(117, 36, 4, '2026-06-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(118, 36, 5, '2026-07-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(119, 36, 6, '2026-08-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(120, 36, 7, '2026-09-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(121, 36, 8, '2026-10-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(122, 36, 9, '2026-11-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(123, 36, 10, '2026-12-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(124, 36, 11, '2027-01-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(125, 36, 12, '2027-02-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(126, 36, 13, '2027-03-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(127, 36, 14, '2027-04-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(128, 36, 15, '2027-05-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(129, 36, 16, '2027-06-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(130, 36, 17, '2027-07-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(131, 36, 18, '2027-08-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(132, 36, 19, '2027-09-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(133, 36, 20, '2027-10-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(134, 36, 21, '2027-11-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(135, 36, 22, '2027-12-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(136, 36, 23, '2028-01-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(137, 36, 24, '2028-02-19', 241.87, 'Pendiente', NULL, '2026-03-19 10:17:12'),
(138, 37, 1, '2026-03-19', 223.08, 'Pagada', '2026-03-19 10:27:33', '2026-03-19 10:27:17'),
(139, 37, 2, '2026-04-19', 223.08, 'Pagada', '2026-04-07 19:04:10', '2026-03-19 10:27:17'),
(140, 37, 3, '2026-05-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:17'),
(141, 37, 4, '2026-06-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:17'),
(142, 37, 5, '2026-07-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:17'),
(143, 37, 6, '2026-08-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(144, 37, 7, '2026-09-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(145, 37, 8, '2026-10-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(146, 37, 9, '2026-11-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(147, 37, 10, '2026-12-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(148, 37, 11, '2027-01-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(149, 37, 12, '2027-02-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(150, 37, 13, '2027-03-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(151, 37, 14, '2027-04-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(152, 37, 15, '2027-05-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(153, 37, 16, '2027-06-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(154, 37, 17, '2027-07-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(155, 37, 18, '2027-08-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(156, 37, 19, '2027-09-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(157, 37, 20, '2027-10-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(158, 37, 21, '2027-11-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(159, 37, 22, '2027-12-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(160, 37, 23, '2028-01-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(161, 37, 24, '2028-02-19', 223.08, 'Pendiente', NULL, '2026-03-19 10:27:18'),
(162, 38, 1, '2026-04-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(163, 38, 2, '2026-05-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(164, 38, 3, '2026-06-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(165, 38, 4, '2026-07-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(166, 38, 5, '2026-08-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(167, 38, 6, '2026-09-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(168, 38, 7, '2026-10-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(169, 38, 8, '2026-11-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(170, 38, 9, '2026-12-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(171, 38, 10, '2027-01-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(172, 38, 11, '2027-02-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(173, 38, 12, '2027-03-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(174, 38, 13, '2027-04-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(175, 38, 14, '2027-05-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(176, 38, 15, '2027-06-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(177, 38, 16, '2027-07-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(178, 38, 17, '2027-08-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:47'),
(179, 38, 18, '2027-09-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:48'),
(180, 38, 19, '2027-10-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:48'),
(181, 38, 20, '2027-11-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:48'),
(182, 38, 21, '2027-12-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:48'),
(183, 38, 22, '2028-01-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:48'),
(184, 38, 23, '2028-02-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:48'),
(185, 38, 24, '2028-03-10', 299.93, 'Pendiente', NULL, '2026-03-19 18:03:48'),
(186, 39, 1, '2026-04-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(187, 39, 2, '2026-05-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(188, 39, 3, '2026-06-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(189, 39, 4, '2026-07-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(190, 39, 5, '2026-08-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(191, 39, 6, '2026-09-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(192, 39, 7, '2026-10-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(193, 39, 8, '2026-11-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(194, 39, 9, '2026-12-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(195, 39, 10, '2027-01-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(196, 39, 11, '2027-02-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(197, 39, 12, '2027-03-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(198, 39, 13, '2027-04-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(199, 39, 14, '2027-05-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(200, 39, 15, '2027-06-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(201, 39, 16, '2027-07-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(202, 39, 17, '2027-08-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(203, 39, 18, '2027-09-10', 711.99, 'Pendiente', NULL, '2026-03-26 12:11:43'),
(204, 40, 1, '2026-05-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(205, 40, 2, '2026-06-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(206, 40, 3, '2026-07-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(207, 40, 4, '2026-08-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(208, 40, 5, '2026-09-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(209, 40, 6, '2026-10-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(210, 40, 7, '2026-11-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(211, 40, 8, '2026-12-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(212, 40, 9, '2027-01-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(213, 40, 10, '2027-02-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(214, 40, 11, '2027-03-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:30'),
(215, 40, 12, '2027-04-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(216, 40, 13, '2027-05-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(217, 40, 14, '2027-06-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(218, 40, 15, '2027-07-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(219, 40, 16, '2027-08-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(220, 40, 17, '2027-09-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(221, 40, 18, '2027-10-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(222, 40, 19, '2027-11-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(223, 40, 20, '2027-12-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(224, 40, 21, '2028-01-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(225, 40, 22, '2028-02-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(226, 40, 23, '2028-03-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31'),
(227, 40, 24, '2028-04-10', 374.42, 'Pendiente', NULL, '2026-04-06 09:45:31');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- Indices de la tabla `cliente_documentos`
--
ALTER TABLE `cliente_documentos`
  ADD PRIMARY KEY (`id_documento`),
  ADD KEY `id_cliente` (`id_cliente`);

--
-- Indices de la tabla `configuracion`
--
ALTER TABLE `configuracion`
  ADD PRIMARY KEY (`clave`);

--
-- Indices de la tabla `consignaciones`
--
ALTER TABLE `consignaciones`
  ADD PRIMARY KEY (`id_consignacion`),
  ADD KEY `id_vehiculo` (`id_vehiculo`),
  ADD KEY `id_vendedor_ext` (`id_vendedor_ext`);

--
-- Indices de la tabla `consignaciones_agencia`
--
ALTER TABLE `consignaciones_agencia`
  ADD PRIMARY KEY (`id_consignacion_agencia`),
  ADD KEY `fk_cag_veh` (`id_vehiculo`),
  ADD KEY `fk_cag_cli` (`id_cliente`);

--
-- Indices de la tabla `consignacion_agencia_pagos`
--
ALTER TABLE `consignacion_agencia_pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `fk_cagp_cag` (`id_consignacion_agencia`);

--
-- Indices de la tabla `consignacion_pagos`
--
ALTER TABLE `consignacion_pagos`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `id_consignacion` (`id_consignacion`);

--
-- Indices de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD PRIMARY KEY (`id_cotizacion`);

--
-- Indices de la tabla `gastos`
--
ALTER TABLE `gastos`
  ADD PRIMARY KEY (`id_gasto`),
  ADD KEY `id_tarea` (`id_tarea`);

--
-- Indices de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD PRIMARY KEY (`id_prestamo`),
  ADD KEY `idx_prestamos_cliente` (`id_cliente`);

--
-- Indices de la tabla `prestamo_cuotas`
--
ALTER TABLE `prestamo_cuotas`
  ADD PRIMARY KEY (`id_cuota`),
  ADD KEY `idx_prestamo_cuotas_prestamo` (`id_prestamo`),
  ADD KEY `idx_prestamo_cuotas_estado` (`estado`);

--
-- Indices de la tabla `senias`
--
ALTER TABLE `senias`
  ADD PRIMARY KEY (`id_senia`),
  ADD KEY `idx_senias_veh` (`id_vehiculo`),
  ADD KEY `idx_senias_cli` (`id_cliente`);

--
-- Indices de la tabla `tareas`
--
ALTER TABLE `tareas`
  ADD PRIMARY KEY (`id_tarea`),
  ADD KEY `id_vehiculo` (`id_vehiculo`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD PRIMARY KEY (`id_vehiculo`),
  ADD UNIQUE KEY `patente` (`patente`),
  ADD UNIQUE KEY `vin` (`vin`),
  ADD KEY `fk_vehiculo_cliente_consig` (`id_cliente_consignacion`);

--
-- Indices de la tabla `vehiculo_anotaciones`
--
ALTER TABLE `vehiculo_anotaciones`
  ADD PRIMARY KEY (`id_anotacion`),
  ADD KEY `id_vehiculo` (`id_vehiculo`),
  ADD KEY `id_usuario` (`id_usuario`);

--
-- Indices de la tabla `vehiculo_precios_historial`
--
ALTER TABLE `vehiculo_precios_historial`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_vph_veh` (`id_vehiculo`);

--
-- Indices de la tabla `vendedores_externos`
--
ALTER TABLE `vendedores_externos`
  ADD PRIMARY KEY (`id_vendedor_ext`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- Indices de la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `id_vehiculo` (`id_vehiculo`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_vendedor_interno` (`id_vendedor_interno`);

--
-- Indices de la tabla `venta_cuotas`
--
ALTER TABLE `venta_cuotas`
  ADD PRIMARY KEY (`id_cuota`),
  ADD KEY `id_venta` (`id_venta`,`numero_cuota`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id_cliente` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=144;

--
-- AUTO_INCREMENT de la tabla `cliente_documentos`
--
ALTER TABLE `cliente_documentos`
  MODIFY `id_documento` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `consignaciones`
--
ALTER TABLE `consignaciones`
  MODIFY `id_consignacion` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `consignaciones_agencia`
--
ALTER TABLE `consignaciones_agencia`
  MODIFY `id_consignacion_agencia` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `consignacion_agencia_pagos`
--
ALTER TABLE `consignacion_agencia_pagos`
  MODIFY `id_pago` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `consignacion_pagos`
--
ALTER TABLE `consignacion_pagos`
  MODIFY `id_pago` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  MODIFY `id_cotizacion` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `gastos`
--
ALTER TABLE `gastos`
  MODIFY `id_gasto` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  MODIFY `id_prestamo` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `prestamo_cuotas`
--
ALTER TABLE `prestamo_cuotas`
  MODIFY `id_cuota` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=435;

--
-- AUTO_INCREMENT de la tabla `senias`
--
ALTER TABLE `senias`
  MODIFY `id_senia` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `tareas`
--
ALTER TABLE `tareas`
  MODIFY `id_tarea` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  MODIFY `id_vehiculo` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=92;

--
-- AUTO_INCREMENT de la tabla `vehiculo_anotaciones`
--
ALTER TABLE `vehiculo_anotaciones`
  MODIFY `id_anotacion` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `vehiculo_precios_historial`
--
ALTER TABLE `vehiculo_precios_historial`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

--
-- AUTO_INCREMENT de la tabla `vendedores_externos`
--
ALTER TABLE `vendedores_externos`
  MODIFY `id_vendedor_ext` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `ventas`
--
ALTER TABLE `ventas`
  MODIFY `id_venta` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT de la tabla `venta_cuotas`
--
ALTER TABLE `venta_cuotas`
  MODIFY `id_cuota` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=228;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `cliente_documentos`
--
ALTER TABLE `cliente_documentos`
  ADD CONSTRAINT `cliente_documentos_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE;

--
-- Filtros para la tabla `consignaciones`
--
ALTER TABLE `consignaciones`
  ADD CONSTRAINT `consignaciones_ibfk_1` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`),
  ADD CONSTRAINT `consignaciones_ibfk_2` FOREIGN KEY (`id_vendedor_ext`) REFERENCES `vendedores_externos` (`id_vendedor_ext`);

--
-- Filtros para la tabla `consignaciones_agencia`
--
ALTER TABLE `consignaciones_agencia`
  ADD CONSTRAINT `fk_cag_cli` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cag_veh` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE;

--
-- Filtros para la tabla `consignacion_agencia_pagos`
--
ALTER TABLE `consignacion_agencia_pagos`
  ADD CONSTRAINT `fk_cagp_cag` FOREIGN KEY (`id_consignacion_agencia`) REFERENCES `consignaciones_agencia` (`id_consignacion_agencia`) ON DELETE CASCADE;

--
-- Filtros para la tabla `consignacion_pagos`
--
ALTER TABLE `consignacion_pagos`
  ADD CONSTRAINT `consignacion_pagos_ibfk_1` FOREIGN KEY (`id_consignacion`) REFERENCES `consignaciones` (`id_consignacion`) ON DELETE CASCADE;

--
-- Filtros para la tabla `gastos`
--
ALTER TABLE `gastos`
  ADD CONSTRAINT `gastos_ibfk_1` FOREIGN KEY (`id_tarea`) REFERENCES `tareas` (`id_tarea`) ON DELETE CASCADE;

--
-- Filtros para la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD CONSTRAINT `fk_prestamos_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `prestamo_cuotas`
--
ALTER TABLE `prestamo_cuotas`
  ADD CONSTRAINT `fk_prestamo_cuotas_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamos` (`id_prestamo`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `senias`
--
ALTER TABLE `senias`
  ADD CONSTRAINT `fk_senia_cli` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_senia_veh` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE;

--
-- Filtros para la tabla `tareas`
--
ALTER TABLE `tareas`
  ADD CONSTRAINT `tareas_ibfk_1` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE;

--
-- Filtros para la tabla `vehiculos`
--
ALTER TABLE `vehiculos`
  ADD CONSTRAINT `fk_vehiculo_cliente_consig` FOREIGN KEY (`id_cliente_consignacion`) REFERENCES `clientes` (`id_cliente`) ON DELETE SET NULL;

--
-- Filtros para la tabla `vehiculo_anotaciones`
--
ALTER TABLE `vehiculo_anotaciones`
  ADD CONSTRAINT `vehiculo_anotaciones_ibfk_1` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE,
  ADD CONSTRAINT `vehiculo_anotaciones_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `vehiculo_precios_historial`
--
ALTER TABLE `vehiculo_precios_historial`
  ADD CONSTRAINT `fk_vph_veh` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ventas`
--
ALTER TABLE `ventas`
  ADD CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`id_vehiculo`) REFERENCES `vehiculos` (`id_vehiculo`),
  ADD CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`),
  ADD CONSTRAINT `ventas_ibfk_3` FOREIGN KEY (`id_vendedor_interno`) REFERENCES `usuarios` (`id_usuario`);

--
-- Filtros para la tabla `venta_cuotas`
--
ALTER TABLE `venta_cuotas`
  ADD CONSTRAINT `fk_vc_venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id_venta`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
