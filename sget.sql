-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 09-12-2026 a las 17:06:45
-- Versión del servidor: 10.11.19-MariaDB
-- Versión de PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sget`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `anuncio`
--

CREATE TABLE `anuncio` (
  `id_ann` int(11) NOT NULL,
  `titulo` varchar(150) NOT NULL,
  `subtitulo` varchar(255) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) NOT NULL,
  `enlace` varchar(255) DEFAULT NULL,
  `boton_texto` varchar(60) DEFAULT NULL,
  `color_tema` varchar(20) NOT NULL DEFAULT 'azul',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `destacado` tinyint(1) NOT NULL DEFAULT 0,
  `fec_inicio` date DEFAULT NULL,
  `fec_fin` date DEFAULT NULL,
  `Orden` int(11) NOT NULL DEFAULT 0,
  `veces_vista` int(11) NOT NULL DEFAULT 0,
  `creado_por` int(11) DEFAULT NULL,
  `fec_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `anuncio`
--

INSERT INTO `anuncio` (`id_ann`, `titulo`, `subtitulo`, `descripcion`, `imagen`, `enlace`, `boton_texto`, `color_tema`, `activo`, `destacado`, `fec_inicio`, `fec_fin`, `Orden`, `veces_vista`, `creado_por`, `fec_creacion`) VALUES
(26, '10% de descuento en viajes', 'agracias por elegirnos', 'gracias por escogernos', 'anuncio_20261208_194644_7bbbba68.webp', 'https://youtu.be/hQv0sOHXCn4?si=GaDXQE03bJh2zYDn', 'una regalo', 'morado', 1, 1, '2026-12-08', '2026-12-10', 0, 0, 1, '2026-12-09 00:46:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignacion`
--

CREATE TABLE `asignacion` (
  `id_asig` int(11) NOT NULL,
  `id_usu_asig` int(11) NOT NULL,
  `id_veh_asig` int(11) NOT NULL,
  `nom_via_asig` varchar(155) DEFAULT NULL,
  `fec_asig` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calificacion`
--

CREATE TABLE `calificacion` (
  `id_cal` int(11) NOT NULL,
  `id_via_cal` int(11) NOT NULL,
  `id_usu_rem` int(11) NOT NULL,
  `id_usu_des` int(11) NOT NULL,
  `pun_cal` tinyint(1) NOT NULL,
  `com_cal` varchar(255) DEFAULT NULL,
  `fec_cal` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `calificacion`
--

INSERT INTO `calificacion` (`id_cal`, `id_via_cal`, `id_usu_rem`, `id_usu_des`, `pun_cal`, `com_cal`, `fec_cal`) VALUES
(16, 120, 31, 32, 1, 'muy mala experiencia con el conductor', '2026-12-07 21:45:21'),
(17, 118, 31, 3, 1, 'xdddddd', '2026-12-07 21:54:09');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `migracion`
--

CREATE TABLE `migracion` (
  `id` int(11) NOT NULL,
  `archivo` varchar(190) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `fec_aplicada` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `migracion`
--

INSERT INTO `migracion` (`id`, `archivo`, `descripcion`, `fec_aplicada`) VALUES
(1, '002_corregir_datos_por_defecto.php', 'Corregir la inconsistencia de datos y los valores por defecto (Data Default Fallback)', '2026-12-03 22:25:33'),
(2, '003_estructura_y_tipos.php', 'Endurecer la estructura de la base de datos (tipos correctos, ENUMs, índices y tabla de notificaciones)', '2026-12-03 22:25:33'),
(3, '004_restaurar_restricciones.php', 'Restaurar la columna `usuario.restricciones` que usa el módulo de permisos', '2026-12-03 22:25:33'),
(4, '005_duracion_de_ruta.php', 'Duración estimada por ruta + base del cierre automático correcto', '2026-12-03 22:25:33'),
(5, '006_buzon_y_anuncios.php', 'Buzón de notificaciones con firma + módulo de anuncios de la landing', '2026-12-03 22:25:33'),
(6, '007_banner_y_anuncios_rotos.php', 'Banner por defecto del módulo de anuncios + reparación de imágenes rotas', '2026-12-03 22:25:33'),
(7, '008_embarque_y_cobro_reservas.php', 'Embarque real, no-presentación y valor pactado de las reservas', '2026-12-03 22:25:33'),
(8, '009_integridad_y_permisos.php', 'Integridad de datos, estados de vehículo, catálogo de permisos y usuarios de prueba', '2026-12-03 22:25:33'),
(9, '010_unico_sistema_permisos_y_tickets.php', 'Un solo sistema de permisos, calificación única, freno de login persistente y retiro de tablas huérfanas', '2026-12-03 22:25:33'),
(10, '011_banner_y_anuncio_por_defecto.php', 'Restaura el banner de la landing y el anuncio de ejemplo', '2026-12-03 22:25:33'),
(11, '012_pasajeros_temporales_en_ruta.php', 'Añade trazabilidad de pasajeros temporales registrados durante un viaje', '2026-12-03 22:25:33'),
(12, '012_sesiones_compartidas.php', 'Registra presencia de sesiones web y CLI', '2026-12-03 22:25:33'),
(13, '013_agrupacion_puestos.php', 'Añade cantidad_puestos y asientos_asignados a reserva para agrupar puestos', '2026-12-03 22:25:33'),
(14, '014_sincronizar_permisos_por_rol.php', 'Sincroniza las asignaciones de permisos del conductor y pasajero', '2026-12-03 22:25:33'),
(15, '015_limitar_alcance_conductor.php', '015_limitar_alcance_conductor', '2026-12-03 22:25:33'),
(16, '016_ajustar_permisos_operativos.php', 'Ajusta permisos operativos propios de pasajero y conductor', '2026-12-03 22:25:33'),
(17, '017_ledger_recaudos_cancelados.php', '017_ledger_recaudos_cancelados', '2026-12-03 22:25:33'),
(18, '018_estado_suspendido_viajes.php', '018_estado_suspendido_viajes', '2026-12-03 22:25:33'),
(19, '019_devoluciones_por_no_presentacion.php', '019_devoluciones_por_no_presentacion', '2026-12-03 22:25:33'),
(20, '020_esquema_sincronizacion.php', '020_esquema_sincronizacion', '2026-12-03 22:25:34');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificacion`
--

CREATE TABLE `notificacion` (
  `id_not` int(11) NOT NULL,
  `id_usu` int(11) NOT NULL,
  `tipo` varchar(40) NOT NULL DEFAULT 'aviso',
  `titulo` varchar(150) NOT NULL,
  `cuerpo` text NOT NULL,
  `id_via` int(11) DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `fec_envio` datetime NOT NULL DEFAULT current_timestamp(),
  `firma` varchar(160) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `notificacion`
--

INSERT INTO `notificacion` (`id_not`, `id_usu`, `tipo`, `titulo`, `cuerpo`, `id_via`, `leida`, `fec_envio`, `firma`) VALUES
(236, 3, 'viaje_asignado', 'Nuevo viaje asignado: Silvania-Fusagasuga', 'Se te asignó el viaje #117.\n\nRuta: Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 03/12/2026 04:05 PM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 117, 0, '2026-12-03 15:59:54', 'asignacion:117'),
(237, 31, 'viaje_perdido', 'Abordaje no confirmado', 'El viaje #117 (Silvania-Fusagasuga (Silvania → Fusagasuga)) inició su recorrido a las 16:05 del 03/12/2026 04:05 PM y tu abordaje no quedó confirmado antes de la salida.\n\nPuestos que tenías: 2\nEl sistema la marcó como NO PRESENTACIÓN y retiró esos puestos del manifiesto operativo.\n\nSi ya habías pagado, ese importe no se devuelve: el puesto se libera y queda disponible para otro pasajero. Si sí abordaste, comunícate con la administración.\n\n— Equipo SGET', 117, 1, '2026-12-03 16:05:02', 'viaje_perdido:117:31'),
(238, 3, 'viaje_asignado', 'Nuevo viaje asignado: Silvania-Fusagasuga', 'Se te asignó el viaje #118.\n\nRuta: Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 04/12/2026 10:35 PM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 118, 0, '2026-12-03 22:29:45', 'asignacion:118'),
(239, 31, 'viaje_finalizado', 'Viaje finalizado: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'El viaje #118 de la ruta Silvania-Fusagasuga (Silvania → Fusagasuga) finalizó. Llegada estimada: 03/12/2026 11:08 PM. Ya puedes consultar y calificar tu recorrido desde el historial.', 118, 1, '2026-12-03 22:38:21', 'viaje-finalizado:118:31'),
(240, 31, 'reserva_confirmada', 'Reserva confirmada: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'Tu reserva #187 quedó CONFIRMADA.\n\nViaje: #118 · Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 03/12/2026 10:38 PM\nValor pagado: $24.500\nMétodo: Pago al abordar\n\nPreséntate con tu documento y esta hora. Puedes ver el detalle desde tu historial.\n\n— Equipo SGET', 118, 1, '2026-12-03 22:39:03', 'reserva:187'),
(241, 32, 'viaje_asignado', 'Nuevo viaje asignado: Silvania-Fusagasuga', 'Se te asignó el viaje #119.\n\nRuta: Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 04/12/2026 07:52 AM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 119, 0, '2026-12-04 07:46:42', 'asignacion:119'),
(242, 1, 'sistema', 'Sesión CLI iniciada', 'Se inició una sesión en la consola SGET-CLI para tu cuenta.', NULL, 0, '2026-12-07 07:20:16', 'cli_sesion_inicio:a41c8bb14ffbd1a6871f6f90c5ad63f25ddf7600be4544354eea5446d3fd1e72'),
(243, 1, 'sistema', 'Sesión CLI finalizada', 'La sesión de la consola SGET-CLI se cerró.', NULL, 0, '2026-12-07 07:21:17', 'cli_sesion_cierre:a41c8bb14ffbd1a6871f6f90c5ad63f25ddf7600be4544354eea5446d3fd1e72'),
(244, 1, 'sistema', 'Sesión CLI iniciada', 'Se inició una sesión en la consola SGET-CLI para tu cuenta.', NULL, 0, '2026-12-07 07:22:11', 'cli_sesion_inicio:10fad726279c93c6598b36305c95501ae1ae8c14358d0b61455e073ef44a95a5'),
(245, 1, 'sistema', 'Sesión CLI finalizada', 'La sesión de la consola SGET-CLI se cerró.', NULL, 0, '2026-12-07 07:25:50', 'cli_sesion_cierre:10fad726279c93c6598b36305c95501ae1ae8c14358d0b61455e073ef44a95a5'),
(246, 32, 'viaje_asignado', 'Nuevo viaje asignado: Silvania-Fusagasuga', 'Se te asignó el viaje #120.\n\nRuta: Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 07/12/2026 03:53 PM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 120, 0, '2026-12-07 15:48:58', 'asignacion:120'),
(247, 1, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'El Conductor carlos agregó un pasajero temporal (3 puesto(s), total: $10.500,00) en el Viaje #120 a las 15:53:30. Pasajero: Carlo. Abordaje: Silvania. Destino: Fusagasuga. Método: Pago al abordar pendiente. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', 120, 0, '2026-12-07 15:53:30', NULL),
(248, 2, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'El Conductor carlos agregó un pasajero temporal (3 puesto(s), total: $10.500,00) en el Viaje #120 a las 15:53:30. Pasajero: Carlo. Abordaje: Silvania. Destino: Fusagasuga. Método: Pago al abordar pendiente. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', 120, 0, '2026-12-07 15:53:30', NULL),
(249, 22, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'El Conductor carlos agregó un pasajero temporal (3 puesto(s), total: $10.500,00) en el Viaje #120 a las 15:53:30. Pasajero: Carlo. Abordaje: Silvania. Destino: Fusagasuga. Método: Pago al abordar pendiente. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', 120, 0, '2026-12-07 15:53:30', NULL),
(250, 31, 'viaje_finalizado', 'Viaje finalizado: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'El viaje #120 de la ruta Silvania-Fusagasuga (Silvania → Fusagasuga) finalizó. Llegada estimada: 07/12/2026 04:23 PM. Ya puedes consultar y calificar tu recorrido desde el historial.', 120, 1, '2026-12-07 15:53:45', 'viaje-finalizado:120:31'),
(251, 33, 'viaje_finalizado', 'Viaje finalizado: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'El viaje #120 de la ruta Silvania-Fusagasuga (Silvania → Fusagasuga) finalizó. Llegada estimada: 07/12/2026 04:23 PM. Ya puedes consultar y calificar tu recorrido desde el historial.', 120, 0, '2026-12-07 15:53:45', 'viaje-finalizado:120:33'),
(252, 31, 'reserva_confirmada', 'Reserva confirmada: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'Tu reserva #188 quedó CONFIRMADA.\n\nViaje: #120 · Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 07/12/2026 03:53 PM\nValor pagado: $17.500\nMétodo: Pago al abordar\n\nPreséntate con tu documento y esta hora. Puedes ver el detalle desde tu historial.\n\n— Equipo SGET', 120, 1, '2026-12-07 15:54:28', 'reserva:188'),
(253, 33, 'reserva_confirmada', 'Reserva confirmada: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'Tu reserva #189 quedó CONFIRMADA.\n\nViaje: #120 · Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 07/12/2026 03:53 PM\nValor pagado: $10.500\nMétodo: Pago al abordar\n\nPreséntate con tu documento y esta hora. Puedes ver el detalle desde tu historial.\n\n— Equipo SGET', 120, 0, '2026-12-07 15:54:28', 'reserva:189'),
(254, 32, 'viaje_asignado', 'Nuevo viaje asignado: Fusagasug-Subia', 'Se te asignó el viaje #121.\n\nRuta: Fusagasug-Subia (Fusagasuga → Subia)\nSalida: 07/12/2026 04:00 PM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 121, 0, '2026-12-07 15:55:19', 'asignacion:121'),
(255, 32, 'viaje_asignado', 'Nuevo viaje asignado: Silvania-Fusagasuga', 'Se te asignó el viaje #122.\n\nRuta: Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 07/12/2026 04:20 PM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 122, 0, '2026-12-07 16:14:11', 'asignacion:122'),
(256, 1, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'Administración agregó un pasajero temporal (1 puesto(s), total: $3.500,00) en el Viaje #122 a las 16:14:56. Pasajero: Yeni. Abordaje: Silvania. Destino: Fusagasuga. Método: Efectivo pagado. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', 122, 0, '2026-12-07 16:14:56', NULL),
(257, 2, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'Administración agregó un pasajero temporal (1 puesto(s), total: $3.500,00) en el Viaje #122 a las 16:14:56. Pasajero: Yeni. Abordaje: Silvania. Destino: Fusagasuga. Método: Efectivo pagado. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', 122, 0, '2026-12-07 16:14:56', NULL),
(258, 22, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'Administración agregó un pasajero temporal (1 puesto(s), total: $3.500,00) en el Viaje #122 a las 16:14:56. Pasajero: Yeni. Abordaje: Silvania. Destino: Fusagasuga. Método: Efectivo pagado. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', 122, 0, '2026-12-07 16:14:56', NULL),
(259, 34, 'viaje_en_curso', 'Tu viaje salió: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'El viaje #122 (Silvania-Fusagasuga (Silvania → Fusagasuga)) ha iniciado su recorrido.\n\nSalida: 07/12/2026 04:20 PM\n\nSigue el avance desde el sistema. ¡Buen viaje!\n\n— Equipo SGET', 122, 0, '2026-12-07 16:20:03', NULL),
(260, 31, 'aviso', 'Reporte recibido · folio #1', 'Registramos tu reporte con el folio #1.\n\nLa administración lo está revisando y podrás seguir su estado desde tu panel. Si es urgente, preséntate en la terminal con tu documento.\n\n— Equipo SGET', 120, 1, '2026-12-07 16:41:12', NULL),
(261, 32, 'calificacion', 'Nueva calificación: Silvania-Fusagasuga', 'Un pasajero calificó tu servicio en el viaje #120 (Silvania-Fusagasuga).\n\nPuntaje: 1 de 5\nComentario: muy mala experiencia con el conductor\n\nPuedes ver el detalle y el promedio acumulado en el módulo de reseñas.\n\n— Equipo SGET', 120, 0, '2026-12-07 16:45:21', NULL),
(262, 31, 'aviso', 'Reporte recibido · folio #2', 'Registramos tu reporte con el folio #2.\n\nLa administración lo está revisando y podrás seguir su estado desde tu panel. Si es urgente, preséntate en la terminal con tu documento.\n\n— Equipo SGET', 118, 1, '2026-12-07 16:49:45', NULL),
(263, 3, 'calificacion', 'Nueva calificación: Silvania-Fusagasuga', 'Un pasajero calificó tu servicio en el viaje #118 (Silvania-Fusagasuga).\n\nPuntaje: 1 de 5\nComentario: xdddddd\n\nPuedes ver el detalle y el promedio acumulado en el módulo de reseñas.\n\n— Equipo SGET', 118, 0, '2026-12-07 16:54:09', NULL),
(264, 31, 'aviso', 'Reporte #2 · Asignado', 'Tu reporte está siendo revisado por el equipo.', 118, 1, '2026-12-07 17:03:05', 'reporte:2:asignado'),
(265, 31, 'aviso', 'Reporte #2 · Completado', 'Tu reporte se resolvió. Si el problema continúa, escríbenos de nuevo.', 118, 1, '2026-12-07 17:03:20', 'reporte:2:completado'),
(266, 31, 'aviso', 'Reporte #1 · Cerrado', 'Tu reporte se cerró.', 120, 1, '2026-12-07 17:04:42', 'reporte:1:cerrado'),
(267, 31, 'aviso', 'Reporte #2 · Cerrado', 'Tu reporte se cerró.', 118, 1, '2026-12-07 17:04:52', 'reporte:2:cerrado'),
(268, 31, 'viaje_finalizado', 'Viaje finalizado: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'El viaje #122 de la ruta Silvania-Fusagasuga (Silvania → Fusagasuga) finalizó. Llegada estimada: 07/12/2026 04:50 PM. Ya puedes consultar y calificar tu recorrido desde el historial.', 122, 1, '2026-12-07 17:06:54', 'viaje-finalizado:122:31'),
(269, 34, 'viaje_finalizado', 'Viaje finalizado: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'El viaje #122 de la ruta Silvania-Fusagasuga (Silvania → Fusagasuga) finalizó. Llegada estimada: 07/12/2026 04:50 PM. Ya puedes consultar y calificar tu recorrido desde el historial.', 122, 0, '2026-12-07 17:06:54', 'viaje-finalizado:122:34'),
(270, 3, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 0, '2026-12-07 17:10:53', NULL),
(271, 23, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 0, '2026-12-07 17:10:53', NULL),
(272, 32, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 0, '2026-12-07 17:10:53', NULL),
(273, 21, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 0, '2026-12-07 17:10:53', NULL),
(274, 24, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 0, '2026-12-07 17:10:53', NULL),
(275, 31, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 1, '2026-12-07 17:10:53', NULL),
(276, 33, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 0, '2026-12-07 17:10:53', NULL),
(277, 34, 'aviso', 'via cerrada', 'se calla una montaña por que no puso pared agachada', NULL, 0, '2026-12-07 17:10:53', NULL),
(278, 31, 'reserva_confirmada', 'Reserva confirmada: Silvania-Fusagasuga (Silvania → Fusagasuga)', 'Tu reserva #191 quedó CONFIRMADA.\n\nViaje: #122 · Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 07/12/2026 04:20 PM\nValor pagado: $17.500\nMétodo: Pago al abordar\n\nPreséntate con tu documento y esta hora. Puedes ver el detalle desde tu historial.\n\n— Equipo SGET', 122, 1, '2026-12-07 17:11:25', 'reserva:191'),
(279, 3, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 0, '2026-12-08 19:47:49', NULL),
(280, 23, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 0, '2026-12-08 19:47:49', NULL),
(281, 32, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 0, '2026-12-08 19:47:49', NULL),
(282, 21, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 0, '2026-12-08 19:47:49', NULL),
(283, 24, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 0, '2026-12-08 19:47:49', NULL),
(284, 31, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 1, '2026-12-08 19:47:49', NULL),
(285, 33, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 0, '2026-12-08 19:47:49', NULL),
(286, 34, 'aviso', 'muchas lluvias', 'calles tapadas xddd', NULL, 0, '2026-12-08 19:47:49', NULL),
(287, 32, 'viaje_asignado', 'Nuevo viaje asignado: Fusagasug-Barranquilla', 'Se te asignó el viaje #123.\n\nRuta: Fusagasug-Barranquilla (Fusagasuga → Barranquilla)\nSalida: 09/12/2026 07:55 PM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 123, 0, '2026-12-08 19:50:03', 'asignacion:123'),
(288, 32, 'viaje_en_curso', 'Salida anticipada: Fusagasug-Barranquilla (Fusagasuga → Barranquilla)', 'El viaje #123 (Fusagasug-Barranquilla (Fusagasuga → Barranquilla)) fue despachado antes de su hora programada (09/12/2026 07:55 PM).\n\nMotivo informado por la administración: ccccccccccccccccccc\n\nEl estado del viaje ya figura como En curso.', 123, 0, '2026-12-08 19:52:46', 'despacho-anticipado:123:32'),
(289, 35, 'viaje_asignado', 'Nuevo viaje asignado: Fusagasug-Cali', 'Se te asignó el viaje #124.\n\nRuta: Fusagasug-Cali (Fusagasuga → Cali)\nSalida: 09/12/2026 08:10 AM\nUnidad: ABC125\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 124, 0, '2026-12-09 08:03:56', 'asignacion:124'),
(290, 1, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'Administración agregó un pasajero temporal (8 puesto(s), total: $736.000,00) en el Viaje #124 a las 08:05:37. Pasajero: Fabian. Abordaje: Fusagasuga. Destino: Cali. Método: Efectivo pagado. Ruta: Fusagasug-Cali (Fusagasuga → Cali).', 124, 0, '2026-12-09 08:05:37', NULL),
(291, 2, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'Administración agregó un pasajero temporal (8 puesto(s), total: $736.000,00) en el Viaje #124 a las 08:05:37. Pasajero: Fabian. Abordaje: Fusagasuga. Destino: Cali. Método: Efectivo pagado. Ruta: Fusagasug-Cali (Fusagasuga → Cali).', 124, 0, '2026-12-09 08:05:37', NULL),
(292, 22, 'pago_registrado', 'Pasajero temporal agregado en ruta', 'Administración agregó un pasajero temporal (8 puesto(s), total: $736.000,00) en el Viaje #124 a las 08:05:37. Pasajero: Fabian. Abordaje: Fusagasuga. Destino: Cali. Método: Efectivo pagado. Ruta: Fusagasug-Cali (Fusagasuga → Cali).', 124, 0, '2026-12-09 08:05:37', NULL),
(293, 36, 'viaje_en_curso', 'Tu viaje salió: Fusagasug-Cali (Fusagasuga → Cali)', 'El viaje #124 (Fusagasug-Cali (Fusagasuga → Cali)) ha iniciado su recorrido.\n\nSalida: 09/12/2026 08:10 AM\n\nSigue el avance desde el sistema. ¡Buen viaje!\n\n— Equipo SGET', 124, 0, '2026-12-09 08:10:10', NULL),
(294, 32, 'viaje_asignado', 'Nuevo viaje asignado: Silvania-Fusagasuga', 'Se te asignó el viaje #125.\n\nRuta: Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 09/12/2026 09:50 AM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 125, 0, '2026-12-09 09:44:57', 'asignacion:125'),
(295, 1, 'sistema', 'Sesión CLI iniciada', 'Se inició una sesión en la consola SGET-CLI para tu cuenta.', NULL, 0, '2026-12-09 10:28:19', 'cli_sesion_inicio:421dce6b39c877b00738295244c4e197f1a906b06f0c1a184efb9b2c475de8a6'),
(296, 1, 'sistema', 'Sesión CLI finalizada', 'La sesión de la consola SGET-CLI se cerró.', NULL, 0, '2026-12-09 10:29:20', 'cli_sesion_cierre:421dce6b39c877b00738295244c4e197f1a906b06f0c1a184efb9b2c475de8a6'),
(297, 1, 'sistema', 'Sesión CLI iniciada', 'Se inició una sesión en la consola SGET-CLI para tu cuenta.', NULL, 0, '2026-12-09 10:30:22', 'cli_sesion_inicio:886be4e7e0bb1e57f0af01273ffe82b477c7b9c79a3a8b95e8a38a5b7dd85030'),
(298, 1, 'sistema', 'Sesión CLI finalizada', 'La sesión de la consola SGET-CLI se cerró.', NULL, 0, '2026-12-09 10:31:23', 'cli_sesion_cierre:886be4e7e0bb1e57f0af01273ffe82b477c7b9c79a3a8b95e8a38a5b7dd85030'),
(299, 1, 'sistema', 'Sesión CLI iniciada', 'Se inició una sesión en la consola SGET-CLI para tu cuenta.', NULL, 0, '2026-12-09 10:37:53', 'cli_sesion_inicio:d9d8a7990589a5741a3e4aa088caec2222a1683a4c47fd54128160440e7f248b'),
(300, 1, 'sistema', 'Sesión CLI finalizada', 'La sesión de la consola SGET-CLI se cerró.', NULL, 0, '2026-12-09 10:38:55', 'cli_sesion_cierre:d9d8a7990589a5741a3e4aa088caec2222a1683a4c47fd54128160440e7f248b'),
(301, 1, 'sistema', 'Sesión CLI iniciada', 'Se inició una sesión en la consola SGET-CLI para tu cuenta.', NULL, 0, '2026-12-09 10:48:52', 'cli_sesion_inicio:0d04ce6487fea253d3fa9f6045b9b415cbc870546b1b6c3a8a731e059f2087d5'),
(302, 1, 'sistema', 'Sesión CLI finalizada', 'La sesión de la consola SGET-CLI se cerró.', NULL, 0, '2026-12-09 10:49:53', 'cli_sesion_cierre:0d04ce6487fea253d3fa9f6045b9b415cbc870546b1b6c3a8a731e059f2087d5'),
(303, 32, 'viaje_asignado', 'Nuevo viaje asignado: Silvania-Fusagasuga', 'Se te asignó el viaje #126.\n\nRuta: Silvania-Fusagasuga (Silvania → Fusagasuga)\nSalida: 09/12/2026 11:03 AM\nUnidad: ABC123\nCupos: 23\n\nPreséntate con tiempo en la terminal y confirma tu llegada desde el módulo de viajes.\n\n— Equipo SGET', 126, 0, '2026-12-09 10:54:28', 'asignacion:126');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `permisos`
--

CREATE TABLE `permisos` (
  `id_permiso` int(11) NOT NULL,
  `nombre_permiso` varchar(100) NOT NULL,
  `modulo` varchar(50) NOT NULL,
  `id_rol` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `permisos`
--

INSERT INTO `permisos` (`id_permiso`, `nombre_permiso`, `modulo`, `id_rol`, `descripcion`) VALUES
(1, 'crear_ruta', 'rutas', 1, 'Permite registrar nuevas rutas'),
(2, 'editar_ruta', 'rutas', 1, 'Permite modificar rutas existentes'),
(3, 'eliminar_ruta', 'rutas', 1, 'Permite eliminar rutas del sistema'),
(4, 'crear_viaje', 'viaje', 2, 'Permite publicar/programar un nuevo viaje'),
(5, 'cancelar_viaje', 'viaje', 2, 'Permite cancelar un viaje programado'),
(6, 'redirigir_viaje', 'viaje', 2, 'Permite cambiar trayecto/destino de un viaje'),
(7, 'hacer_reserva', 'reserva', 3, 'Permite a los pasajeros reservar cupos'),
(8, 'cancelar_reserva', 'reserva', 3, 'Permite cancelar una reserva activa'),
(9, 'registrar_vehiculo', 'vehiculo', 1, 'Permite agregar vehículos a la flota'),
(10, 'asignar_conductor', 'asignacion', 1, 'Permite vincular un conductor a un vehículo'),
(11, 'gestionar_permisos', 'usuario', 1, 'Permite al administrador asignar permisos a los usuarios'),
(12, 'ver_reportes', 'reportes_pasajeros', 1, 'Permite gestionar y atender reportes de pasajeros'),
(13, 'suspender_ruta', 'rutas', 1, 'Permite suspender o reactivar una ruta'),
(14, 'suspender_usuario', 'usuario', 1, 'Permite suspender o reactivar una cuenta'),
(15, 'suspender_vehiculo', 'vehiculo', 1, 'Permite poner un vehículo fuera de servicio'),
(16, 'cancelar_viaje_admin', 'viaje', 1, 'Permite cancelar un viaje con anotación obligatoria'),
(17, 'ver_notificaciones', 'pasajero', 3, 'Permite ver el buzón de notificaciones'),
(18, 'gestionar_anuncios', 'anuncios', 1, 'Permite subir, editar, publicar y eliminar anuncios de la página de inicio'),
(19, 'gestionar_comunicados', 'comunicados', 1, 'Permite enviar avisos y comunicados al buzón de pasajeros y conductores'),
(20, 'gestionar_reportes_pasajeros', 'reportes_pasajeros', 1, 'Permite gestionar los reportes y quejas de los pasajeros'),
(28, 'acceder_admin', 'admin', 1, 'Permite entrar al panel general del administrador'),
(29, 'gestionar_usuarios', 'usuarios', 1, 'Permite crear, editar y eliminar usuarios'),
(30, 'gestionar_asignaciones', 'asignaciones', 1, 'Permite el recaudo en terminal y la corta de reservas'),
(31, 'gestionar_viajes', 'viajes', 1, 'Permite programar y editar viajes de toda la flota'),
(32, 'gestionar_vehiculos', 'vehiculos', 1, 'Permite administrar la flota de vehículos'),
(33, 'gestionar_permisos_mod', 'gestion_permisos', 1, 'Permite asignar permisos a los usuarios'),
(34, 'ver_logs', 'logs', 1, 'Permite consultar los registros de auditoría'),
(35, 'ver_reportes_panel', 'reportes', 1, 'Permite consultar el panel de información y sus PDF'),
(36, 'ver_calificaciones', 'ranking_conductores', 1, 'Permite ver el ranking y las reseñas de los conductores'),
(37, 'calificar_viaje', 'calificar', 3, 'Permite calificar un viaje terminado'),
(38, 'gestionar_reservas', 'reservas', 3, 'Permite reservar puesto en un viaje'),
(39, 'ver_buzon', 'notificaciones', 3, 'Permite consultar el buzón de notificaciones'),
(40, 'ver_manifiesto', 'manifiesto', 2, 'Permite ver y marcar el embarque de los viajes que conduce'),
(41, 'gestionar_propio_viaje', 'mis_viajes', 2, 'Permite consultar sus propios viajes'),
(63, 'operar_viaje', 'operar_viaje', 2, 'Permite marcar en curso y finalizar sus propios viajes');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `programacion`
--

CREATE TABLE `programacion` (
  `id_prog` int(11) NOT NULL,
  `id_veh_prog` int(11) NOT NULL,
  `id_via_prog` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_pasajeros`
--

CREATE TABLE `reportes_pasajeros` (
  `id_rep` int(11) NOT NULL,
  `id_usu_rep` int(11) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'Abierto',
  `id_via_rep` int(11) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reportes_pasajeros`
--

INSERT INTO `reportes_pasajeros` (`id_rep`, `id_usu_rep`, `descripcion`, `estado`, `id_via_rep`, `fecha`) VALUES
(1, 31, 'fue muy grosero con los pasajeros', 'cerrado', 120, '2026-12-07 21:41:12'),
(2, 31, 'por que se medio la gana', 'pendiente', 118, '2026-12-07 21:49:45');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reserva`
--

CREATE TABLE `reserva` (
  `id_res` int(11) NOT NULL,
  `id_via_res` int(11) NOT NULL,
  `id_usu_res` int(11) NOT NULL,
  `fech_res` timestamp NOT NULL DEFAULT current_timestamp(),
  `metodo_pago` varchar(50) NOT NULL DEFAULT 'Por definir',
  `valor_pagado` decimal(10,2) DEFAULT NULL,
  `estado_pago` enum('Pendiente','Confirmada','Cancelada') NOT NULL DEFAULT 'Pendiente',
  `fecha_pago` timestamp NULL DEFAULT NULL,
  `embarco` tinyint(1) DEFAULT NULL,
  `embarque_por` int(11) DEFAULT NULL,
  `embarque_fec` datetime DEFAULT NULL,
  `motivo_cancelacion` varchar(120) DEFAULT NULL,
  `cancelado_por` int(11) DEFAULT NULL,
  `fec_cancelacion` datetime DEFAULT NULL,
  `aviso_viaje_perdido` tinyint(1) NOT NULL DEFAULT 0,
  `es_temporal` tinyint(1) NOT NULL DEFAULT 0,
  `punto_abordaje` varchar(120) DEFAULT NULL,
  `destino_abordaje` varchar(120) DEFAULT NULL,
  `registrada_por` int(11) DEFAULT NULL,
  `cantidad_puestos` int(11) NOT NULL DEFAULT 1 COMMENT 'Total de puestos reservados en este registro agrupado',
  `asientos_asignados` varchar(255) DEFAULT NULL COMMENT 'Lista de asientos asignados (ej. 1,2,3)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reserva`
--

INSERT INTO `reserva` (`id_res`, `id_via_res`, `id_usu_res`, `fech_res`, `metodo_pago`, `valor_pagado`, `estado_pago`, `fecha_pago`, `embarco`, `embarque_por`, `embarque_fec`, `motivo_cancelacion`, `cancelado_por`, `fec_cancelacion`, `aviso_viaje_perdido`, `es_temporal`, `punto_abordaje`, `destino_abordaje`, `registrada_por`, `cantidad_puestos`, `asientos_asignados`) VALUES
(18, 28, 21, '2026-09-27 02:46:40', 'Efectivo al Abordar', 3500.00, 'Pendiente', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 1, NULL),
(19, 28, 21, '2026-09-27 02:46:40', 'Efectivo al Abordar', 3500.00, 'Pendiente', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 1, NULL),
(20, 28, 21, '2026-09-27 02:47:02', 'Efectivo al Abordar', 3500.00, 'Pendiente', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 1, NULL),
(22, 31, 21, '2026-09-28 12:13:38', 'Efectivo al Abordar', 3500.00, 'Pendiente', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 1, NULL),
(23, 31, 21, '2026-09-28 12:13:38', 'Efectivo al Abordar', 3500.00, 'Pendiente', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 1, NULL),
(67, 34, 21, '2026-09-28 14:01:03', 'Efectivo', 3500.00, 'Cancelada', NULL, 0, NULL, NULL, 'Cancelada antes de este registro', NULL, '2026-09-29 08:56:40', 0, 0, NULL, NULL, NULL, 1, NULL),
(144, 41, 21, '2026-09-29 14:28:07', 'Efectivo', 3500.00, 'Confirmada', '2026-09-29 14:28:07', NULL, NULL, NULL, NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 1, NULL),
(186, 117, 31, '2026-12-03 21:01:22', 'Efectivo al Abordar', 7000.00, 'Cancelada', NULL, 0, NULL, '2026-12-03 16:05:02', 'No se confirmó el abordaje antes de que el viaje iniciara.', NULL, NULL, 1, 0, NULL, NULL, NULL, 2, '1,2'),
(187, 118, 31, '2026-12-04 03:31:15', 'Efectivo al Abordar', 24500.00, 'Confirmada', '2026-12-04 03:39:03', 1, 3, '2026-12-03 22:33:07', NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 7, '1,2,3,4,5,6,7'),
(188, 120, 31, '2026-12-07 20:49:41', 'Efectivo al Abordar', 17500.00, 'Confirmada', '2026-12-07 20:54:28', 1, 32, '2026-12-07 15:51:02', NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 5, '1,2,3,4,5'),
(189, 120, 33, '2026-12-07 20:53:30', 'Pago al abordar', 10500.00, 'Confirmada', '2026-12-07 20:54:28', 1, 32, '2026-12-07 15:53:32', NULL, NULL, NULL, 0, 1, 'Silvania', 'Fusagasuga', 32, 3, NULL),
(190, 122, 34, '2026-12-07 21:14:56', 'Efectivo', 3500.00, 'Confirmada', '2026-12-07 21:14:55', 1, 32, '2026-12-07 16:16:12', NULL, NULL, NULL, 0, 1, 'Silvania', 'Fusagasuga', 1, 1, NULL),
(191, 122, 31, '2026-12-07 21:15:25', 'Efectivo al Abordar', 17500.00, 'Confirmada', '2026-12-07 22:11:25', 1, 32, '2026-12-07 16:16:23', NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 5, '2,3,4,5,6'),
(192, 124, 36, '2026-12-09 13:05:37', 'Efectivo', 736000.00, 'Confirmada', '2026-12-09 13:05:37', 1, 35, '2026-12-09 08:06:20', NULL, NULL, NULL, 0, 1, 'Fusagasuga', 'Cali', 1, 8, NULL),
(193, 124, 31, '2026-12-09 13:06:51', 'Efectivo al Abordar', 644000.00, 'Pendiente', NULL, 1, 35, '2026-12-09 08:07:53', NULL, NULL, NULL, 0, 0, NULL, NULL, NULL, 7, '9,10,11,12,13,14,15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reserva_devolucion`
--

CREATE TABLE `reserva_devolucion` (
  `id_devolucion` bigint(20) NOT NULL,
  `id_reserva` int(11) NOT NULL,
  `nombre_solicitante` varchar(100) NOT NULL,
  `documento_solicitante` varchar(30) NOT NULL,
  `motivo_solicitud` varchar(255) NOT NULL,
  `motivo_no_abordo` varchar(255) NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `estado` enum('confirmada') NOT NULL DEFAULT 'confirmada',
  `registrada_por` int(11) NOT NULL,
  `fecha_registro` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reserva_pago_movimiento`
--

CREATE TABLE `reserva_pago_movimiento` (
  `id_movimiento` bigint(20) NOT NULL,
  `id_reserva` int(11) NOT NULL,
  `tipo` enum('cobro','reembolso') NOT NULL,
  `valor` decimal(10,2) NOT NULL,
  `fecha_movimiento` datetime NOT NULL,
  `metodo_pago` varchar(50) DEFAULT NULL,
  `conciliacion` enum('confirmado','pendiente') NOT NULL DEFAULT 'confirmado',
  `clave_origen` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reserva_pago_movimiento`
--

INSERT INTO `reserva_pago_movimiento` (`id_movimiento`, `id_reserva`, `tipo`, `valor`, `fecha_movimiento`, `metodo_pago`, `conciliacion`, `clave_origen`) VALUES
(1, 144, 'cobro', 3500.00, '2026-09-29 09:28:07', 'Efectivo', 'confirmado', 'historico-cobro-144'),
(2, 187, 'cobro', 24500.00, '2026-12-03 22:39:03', 'Pago al abordar', 'confirmado', 'liquidacion-viaje-118-reserva-187'),
(3, 188, 'cobro', 17500.00, '2026-12-07 15:54:28', 'Pago al abordar', 'confirmado', 'liquidacion-viaje-120-reserva-188'),
(4, 189, 'cobro', 10500.00, '2026-12-07 15:54:28', 'Pago al abordar', 'confirmado', 'liquidacion-viaje-120-reserva-189'),
(5, 190, 'cobro', 3500.00, '2026-12-07 16:14:56', 'Efectivo', 'confirmado', 'pasajero-ruta-190'),
(6, 191, 'cobro', 17500.00, '2026-12-07 17:11:25', 'Pago al abordar', 'confirmado', 'liquidacion-viaje-122-reserva-191'),
(7, 192, 'cobro', 736000.00, '2026-12-09 08:05:37', 'Efectivo', 'confirmado', 'pasajero-ruta-192');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `restricciones`
--

CREATE TABLE `restricciones` (
  `id_res` int(11) NOT NULL,
  `id_usu` int(11) NOT NULL,
  `modulo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol`
--

CREATE TABLE `rol` (
  `id_rol` int(11) NOT NULL,
  `nom_rol` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `rol`
--

INSERT INTO `rol` (`id_rol`, `nom_rol`) VALUES
(1, 'Administrador'),
(2, 'Conductor'),
(3, 'Pasajero');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol_permiso`
--

CREATE TABLE `rol_permiso` (
  `id_rol` int(11) NOT NULL,
  `id_permiso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `rol_permiso`
--

INSERT INTO `rol_permiso` (`id_rol`, `id_permiso`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(1, 6),
(1, 7),
(1, 8),
(1, 9),
(1, 10),
(1, 11),
(1, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(1, 19),
(1, 20),
(1, 28),
(1, 29),
(1, 30),
(1, 31),
(1, 32),
(1, 33),
(1, 34),
(1, 35),
(1, 36),
(1, 37),
(1, 38),
(1, 39),
(1, 40),
(1, 41),
(1, 63),
(2, 4),
(2, 5),
(2, 17),
(2, 39),
(2, 40),
(2, 41),
(2, 63),
(3, 7),
(3, 8),
(3, 17),
(3, 37),
(3, 38),
(3, 39);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rutas`
--

CREATE TABLE `rutas` (
  `id_rut` int(11) NOT NULL,
  `nom_rut` varchar(100) NOT NULL,
  `dis_rut` decimal(10,2) NOT NULL DEFAULT 0.00,
  `val_rut` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ori_rut` varchar(100) NOT NULL DEFAULT 'Por definir',
  `des_rut` varchar(100) NOT NULL DEFAULT 'Por definir',
  `img_rut` varchar(255) DEFAULT NULL,
  `hora_salida` time DEFAULT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `duracion_min` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `rutas`
--

INSERT INTO `rutas` (`id_rut`, `nom_rut`, `dis_rut`, `val_rut`, `ori_rut`, `des_rut`, `img_rut`, `hora_salida`, `estado`, `duracion_min`) VALUES
(1, 'Silvania-Fusagasuga', 10.00, 3500.00, 'Silvania', 'Fusagasuga', 'ruta_1790477095_1b7782e3.jpg', NULL, 1, 30),
(901, 'Fusagasug-Cali', 388.00, 92000.00, 'Fusagasuga', 'Cali', 'ruta_20261204_063054_cc0efc6b6e5d.jpg', NULL, 1, 517),
(902, 'Fusagasug-Ibague', 131.00, 33999.94, 'Fusagasuga', 'Ibague', 'ruta_20261204_063940_cc1403292d91.jpg', NULL, 1, 175),
(903, 'Fusagasug-Subia', 25.70, 13000.00, 'Fusagasuga', 'Subia', 'ruta_20261204_064315_69784e3656fc.jpg', NULL, 1, 34),
(904, 'Fusagasug-Barranquilla', 1065.00, 250000.00, 'Fusagasuga', 'Barranquilla', 'ruta_20261204_064841_6c86635bf69b.jpg', NULL, 1, 1420),
(905, 'Fusagasug-Guirardot', 70.00, 22000.00, 'Fusagasuga', 'Guirardot', 'ruta_20261204_065335_2f4f3b3033bc.jpg', NULL, 1, 93),
(906, 'Fusagasug-pandi', 42.20, 18000.00, 'Fusagasuga', 'pandi', 'ruta_20261204_065857_389de9dea5df.jpg', NULL, 1, 56);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sget_login_intentos`
--

CREATE TABLE `sget_login_intentos` (
  `clave` char(64) NOT NULL,
  `documento` varchar(20) NOT NULL,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `intentos` int(11) NOT NULL DEFAULT 0,
  `ventana_inicio` datetime NOT NULL DEFAULT current_timestamp(),
  `ultimo_intento` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `sget_login_intentos`
--

INSERT INTO `sget_login_intentos` (`clave`, `documento`, `ip`, `intentos`, `ventana_inicio`, `ultimo_intento`) VALUES
('85d19b9a34ad06b493c160e3e56434c33587cfdfcfa44e83b705191236c3a5cf', '1069774', '::1', 1, '2026-12-04 07:36:01', '2026-12-04 07:36:01');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sget_logs_auditoria`
--

CREATE TABLE `sget_logs_auditoria` (
  `id_log` int(11) NOT NULL,
  `id_usu` int(11) DEFAULT NULL,
  `nom_usu_log` varchar(100) DEFAULT NULL,
  `nom_rol_log` varchar(100) DEFAULT NULL,
  `accion` varchar(50) NOT NULL,
  `descripcion` text NOT NULL,
  `ip_origen` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `fec_log` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `sget_logs_auditoria`
--

INSERT INTO `sget_logs_auditoria` (`id_log`, `id_usu`, `nom_usu_log`, `nom_rol_log`, `accion`, `descripcion`, `ip_origen`, `user_agent`, `fec_log`) VALUES
(1, 2, 'Kevin Hernández', 'Sin Rol', 'LOGOUT', 'El usuario \'Kevin Hernández\' cerró su sesión en SGET.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-24 12:49:45'),
(2, 3, 'Derrick  Mendoza', 'Pasajero', 'CREAR_USUARIO', 'Auto-registro de nuevo Pasajero: \'Derrick  Mendoza\' (Doc: 110648).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-24 12:50:27'),
(3, NULL, 'Anónimo / Sistema', 'Sin Rol', 'LOGIN_FALLIDO', 'Intento de ingreso con documento no registrado: 106972.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-24 12:50:37'),
(4, NULL, 'Anónimo / Sistema', 'Sin Rol', 'LOGIN_FALLIDO', 'Intento de ingreso con documento no registrado: 106972.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-24 12:50:49'),
(5, 3, 'Derrick  Mendoza', 'Pasajero', 'LOGIN', 'El usuario \'Derrick  Mendoza\' (Doc: 110648) inició sesión exitosamente.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/153.0.0.0 Safari/537.36', '2026-09-24 12:51:12'),
(491, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:36:58'),
(492, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:36:59'),
(493, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:37:11'),
(494, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:37:31'),
(495, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:37:32'),
(496, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:46:15'),
(497, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:46:17'),
(498, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:52:15'),
(499, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:52:20'),
(500, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:54:56'),
(501, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #117 programado para el 2026-12-03 16:05:00 (conductor 3 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 20:59:54'),
(502, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:00:38'),
(503, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'COMPLETAR_CUENTA_GOOGLE', 'Cuenta Google completada/vinculada para el usuario #31 (113050).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:01:08'),
(504, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:01:56'),
(505, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:02:07'),
(506, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:02:08'),
(507, 1, 'Administrador Principal', 'Sin Rol', 'EDITAR_USUARIO', 'Usuario «Derrick  Mendoza» (Doc: 110648, Rol: Conductor) guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:02:40'),
(508, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:02:46'),
(509, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:03:26'),
(510, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:03:27'),
(511, 1, 'Administrador Principal', 'Sin Rol', 'EDITAR_USUARIO', 'Usuario «Derrick  Mendoza» (Doc: 110648, Rol: Conductor) guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:04:25'),
(512, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-03 21:10:11'),
(513, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:29:04'),
(514, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:29:05'),
(515, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #118 programado para el 2026-12-04 22:35:00 (conductor 3 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:29:45'),
(516, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:30:48'),
(517, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:30:56'),
(518, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:32:02'),
(519, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:32:25'),
(520, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:32:26'),
(521, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:32:44'),
(522, 3, 'Derrick  Mendoza', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #3 (Derrick  Mendoza, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:32:56'),
(523, 3, 'Derrick  Mendoza', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:32:58'),
(524, 3, 'Derrick  Mendoza', 'Sin Rol', 'EMBARCAR_PASAJERO', 'Pasajero #31 · viaje #118 · 1 reserva(s), abordaje confirmado por Derrick  Mendoza. El pago queda pendiente de cierre.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:33:07'),
(525, 3, 'Derrick  Mendoza', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Derrick  Mendoza.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:35:40'),
(526, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:35:52'),
(527, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:35:53'),
(528, 1, 'Administrador Principal', 'Sin Rol', 'EDITAR_VIAJE', 'Viaje #118 actualizado para el 2026-12-03 22:38:00 (conductor 3 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:36:28'),
(529, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:36:46'),
(530, 3, 'Derrick  Mendoza', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #3 (Derrick  Mendoza, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:37:00'),
(531, 3, 'Derrick  Mendoza', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:37:06'),
(532, 3, 'Derrick  Mendoza', 'Sin Rol', 'FINALIZAR_VIAJE', 'Viaje #118 finalizado por Derrick  Mendoza.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:38:21'),
(533, 3, 'Derrick  Mendoza', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Derrick  Mendoza.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:38:37'),
(534, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:38:44'),
(535, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:38:46'),
(536, 1, 'Administrador Principal', 'Sin Rol', 'LIQUIDAR_RECAUDO_VIAJE', 'Viaje #118 · 7 puesto(s), 1 pasajero(s), total $24.500. Liquidado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:39:03'),
(537, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 03:39:22'),
(538, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:26:28'),
(539, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:26:29'),
(540, 1, 'Administrador Principal', 'Sin Rol', 'ELIMINAR_RUTA', 'Ruta #900 «PruebaConc» eliminada.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:26:47'),
(541, 1, 'Administrador Principal', 'Sin Rol', 'GUARDAR_RUTA', 'Ruta #901 «Fusagasug-Cali» (Fusagasuga → Cali, 517 min) guardada por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:30:54'),
(542, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:36:17'),
(543, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:38:45'),
(544, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:38:46'),
(545, 1, 'Administrador Principal', 'Sin Rol', 'GUARDAR_RUTA', 'Ruta #902 «Fusagasug-Ibague» (Fusagasuga → Ibague, 175 min) guardada por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:39:40'),
(546, 1, 'Administrador Principal', 'Sin Rol', 'GUARDAR_RUTA', 'Ruta #903 «Fusagasug-Subia» (Fusagasuga → Subia, 34 min) guardada por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:43:15'),
(547, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:47:39'),
(548, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:47:42'),
(549, 1, 'Administrador Principal', 'Sin Rol', 'GUARDAR_RUTA', 'Ruta #904 «Fusagasug-Barranquilla» (Fusagasuga → Barranquilla, 1420 min) guardada por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:48:41'),
(550, 1, 'Administrador Principal', 'Sin Rol', 'GUARDAR_RUTA', 'Ruta #905 «Fusagasug-Guirardot» (Fusagasuga → Guirardot, 93 min) guardada por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:53:35'),
(551, 1, 'Administrador Principal', 'Sin Rol', 'GUARDAR_RUTA', 'Ruta #906 «Fusagasug-pandi» (Fusagasuga → pandi, 56 min) guardada por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 11:58:57'),
(552, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:02:59'),
(553, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_USUARIO', 'Usuario «carlos» (Doc: 10012, Rol: Conductor) guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:03:39'),
(554, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:15:07'),
(555, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:15:16'),
(556, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:15:16'),
(557, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VEHICULO', 'Vehículo ABC125 (Chevrolet N300) [Disponible] guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:15:55'),
(558, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VEHICULO', 'Vehículo XYZ456 (Renault Master) [Disponible] guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:16:28'),
(559, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VEHICULO', 'Vehículo DEF789 (Chevrolet NPR) [Disponible] guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:16:54'),
(560, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VEHICULO', 'Vehículo GHI234 (Kia Pregio) [Disponible] guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:17:14'),
(561, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VEHICULO', 'Vehículo JKL567 (Mazda Bongo) [Disponible] guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:17:38'),
(562, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:26:23'),
(563, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:31:17'),
(564, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:34:36'),
(565, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-04 12:34:37'),
(566, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-04 12:36:09'),
(567, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-04 12:36:10'),
(568, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-04 12:44:13'),
(569, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VEHICULO', 'Vehículo MNO890 (Hyundai H1) [Disponible] guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-04 12:46:00'),
(570, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #119 programado para el 2026-12-04 07:52:00 (conductor 32 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-04 12:46:42'),
(571, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-04 12:47:43'),
(572, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-04 12:47:52'),
(573, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 12:02:08'),
(574, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 12:02:09'),
(575, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 12:17:03'),
(576, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 12:20:36'),
(577, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-07 12:20:37'),
(578, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:05:44'),
(579, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:05:46'),
(580, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:12:54'),
(581, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:22:53'),
(582, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:43:00'),
(583, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #120 programado para el 2026-12-07 15:53:00 (conductor 32 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:48:58'),
(584, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:49:18'),
(585, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:49:29'),
(586, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:50:41'),
(587, 32, 'carlos', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #32 (carlos, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:50:50'),
(588, 32, 'carlos', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:50:50'),
(589, 32, 'carlos', 'Sin Rol', 'EMBARCAR_PASAJERO', 'Pasajero #31 · viaje #120 · 1 reserva(s), abordaje confirmado por carlos. El pago queda pendiente de cierre.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:51:02'),
(590, 32, 'carlos', 'Conductor', 'PASAJERO_TEMPORAL_RUTA', 'El Conductor carlos agregó un pasajero temporal (3 puesto(s), total: $10.500,00) en el Viaje #120 a las 15:53:30. Pasajero: Carlo. Abordaje: Silvania. Destino: Fusagasuga. Método: Pago al abordar pendiente. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:53:30'),
(591, 32, 'carlos', 'Sin Rol', 'EMBARCAR_PASAJERO', 'Pasajero #33 · viaje #120 · 1 reserva(s), abordaje confirmado por carlos. El pago queda pendiente de cierre.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:53:32'),
(592, 32, 'carlos', 'Sin Rol', 'FINALIZAR_VIAJE', 'Viaje #120 finalizado por carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:53:45'),
(593, 32, 'carlos', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:53:52'),
(594, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:53:59'),
(595, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:54:00'),
(596, 1, 'Administrador Principal', 'Sin Rol', 'LIQUIDAR_RECAUDO_VIAJE', 'Viaje #120 · 8 puesto(s), 2 pasajero(s), total $28.000. Liquidado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:54:28'),
(597, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #121 programado para el 2026-12-07 16:00:00 (conductor 32 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 20:55:19'),
(598, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:02:48'),
(599, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:02:56'),
(600, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:02:56'),
(601, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:11:34'),
(602, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:11:38'),
(603, 1, 'Administrador Principal', 'Sin Rol', 'FINALIZAR_VIAJE', 'Viaje #121 finalizado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:13:52'),
(604, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #122 programado para el 2026-12-07 16:20:00 (conductor 32 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:14:11'),
(605, 1, 'Administrador Principal', 'Administrador', 'PASAJERO_TEMPORAL_RUTA', 'Administración agregó un pasajero temporal (1 puesto(s), total: $3.500,00) en el Viaje #122 a las 16:14:56. Pasajero: Yeni. Abordaje: Silvania. Destino: Fusagasuga. Método: Efectivo pagado. Ruta: Silvania-Fusagasuga (Silvania → Fusagasuga).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:14:56'),
(606, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:15:08'),
(607, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:15:15'),
(608, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:15:37'),
(609, 32, 'carlos', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #32 (carlos, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:15:47'),
(610, 32, 'carlos', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:15:48'),
(611, 32, 'carlos', 'Sin Rol', 'EMBARCAR_PASAJERO', 'Pasajero #34 · viaje #122 · 1 reserva(s), abordaje confirmado por carlos. El pago queda pendiente de cierre.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:16:12'),
(612, 32, 'carlos', 'Sin Rol', 'EMBARCAR_PASAJERO', 'Pasajero #31 · viaje #122 · 1 reserva(s), abordaje confirmado por carlos. El pago queda pendiente de cierre.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:16:23'),
(613, 32, 'carlos', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:17:02'),
(614, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:17:09'),
(615, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:21:16'),
(616, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:21:20'),
(617, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:35:18'),
(618, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:35:19'),
(619, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:35:27'),
(620, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:40:34'),
(621, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:40:37'),
(622, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:40:41'),
(623, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'CREAR_REPORTE', 'Reporte #1 creado por el pasajero #31 sobre el viaje #120.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:41:12'),
(624, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:44:43'),
(625, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'CALIFICAR', 'Pasajero #31 calificó con 1/5 el viaje #120 (conductor #32).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:45:21'),
(626, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:49:18'),
(627, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:49:23'),
(628, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'CREAR_REPORTE', 'Reporte #2 creado por el pasajero #31 sobre el viaje #118.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:49:45'),
(629, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:53:55'),
(630, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'CALIFICAR', 'Pasajero #31 calificó con 1/5 el viaje #118 (conductor #3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:54:09'),
(631, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 21:59:15'),
(632, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:01:26'),
(633, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:01:32'),
(634, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:01:33'),
(635, 1, 'Administrador Principal', 'Sin Rol', 'ACTUALIZAR_REPORTE', 'Reporte #2 pasó a «asignado» por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:03:05'),
(636, 1, 'Administrador Principal', 'Sin Rol', 'ACTUALIZAR_REPORTE', 'Reporte #2 pasó a «completado» por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:03:20'),
(637, 1, 'Administrador Principal', 'Sin Rol', 'ACTUALIZAR_REPORTE', 'Reporte #1 pasó a «cerrado» por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:04:42'),
(638, 1, 'Administrador Principal', 'Sin Rol', 'ACTUALIZAR_REPORTE', 'Reporte #2 pasó a «cerrado» por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:04:52'),
(639, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:06:54'),
(640, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:07:03'),
(641, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:08:40'),
(642, 32, 'carlos', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #32 (carlos, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:08:55'),
(643, 32, 'carlos', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:08:56'),
(644, 32, 'carlos', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:09:39'),
(645, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:09:46'),
(646, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:09:48'),
(647, 1, 'Administrador Principal', 'Sin Rol', 'DIFUSION_AVISO', 'Comunicado «via cerrada» enviado a 3 usuario(s) por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:10:53'),
(648, 1, 'Administrador Principal', 'Sin Rol', 'DIFUSION_AVISO', 'Comunicado «via cerrada» enviado a 5 usuario(s) por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:10:53'),
(649, 1, 'Administrador Principal', 'Sin Rol', 'LIQUIDAR_RECAUDO_VIAJE', 'Viaje #122 · 5 puesto(s), 1 pasajero(s), total $17.500. Liquidado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:11:25'),
(650, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:12:14'),
(651, 32, 'carlos', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #32 (carlos, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:12:23'),
(652, 32, 'carlos', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:12:24'),
(653, 32, 'carlos', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:12:46'),
(654, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:12:52'),
(655, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:12:52'),
(656, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:24:39'),
(657, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:28:58'),
(658, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:28:58'),
(659, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-07 22:29:53'),
(660, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:31:08'),
(661, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:31:10'),
(662, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:37:50'),
(663, 1, 'Administrador Principal', 'Sin Rol', 'ACTUALIZAR_REPORTE', 'Reporte #2 pasó a «asignado» por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:41:34'),
(664, 1, 'Administrador Principal', 'Sin Rol', 'ACTUALIZAR_REPORTE', 'Reporte #2 pasó a «completado» por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:42:20');
INSERT INTO `sget_logs_auditoria` (`id_log`, `id_usu`, `nom_usu_log`, `nom_rol_log`, `accion`, `descripcion`, `ip_origen`, `user_agent`, `fec_log`) VALUES
(665, 1, 'Administrador Principal', 'Sin Rol', 'ACTUALIZAR_REPORTE', 'Reporte #2 pasó a «pendiente» por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:42:36'),
(666, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_ANUNCIO', 'Anuncio #26 «10% de descuento en viajes» guardado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:46:44'),
(667, 1, 'Administrador Principal', 'Sin Rol', 'ELIMINAR_ANUNCIO', 'Anuncio #21 «Bienvenido a SGET» eliminado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:46:50'),
(668, 1, 'Administrador Principal', 'Sin Rol', 'DIFUSION_AVISO', 'Comunicado «muchas lluvias» enviado a 3 usuario(s) por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:47:49'),
(669, 1, 'Administrador Principal', 'Sin Rol', 'DIFUSION_AVISO', 'Comunicado «muchas lluvias» enviado a 5 usuario(s) por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:47:49'),
(670, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_USUARIO', 'Usuario «carlos 2» (Doc: 10013, Rol: Conductor) guardado por Administrador Principal', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:48:57'),
(671, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #123 programado para el 2026-12-09 19:55:00 (conductor 32 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:50:03'),
(672, 1, 'Administrador Principal', 'Sin Rol', 'DESPACHO_ANTICIPADO', 'Viaje #123 adelantado por Administrador Principal. Motivo: ccccccccccccccccccc', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:52:46'),
(673, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:55:57'),
(674, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:56:10'),
(675, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 00:56:11'),
(676, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 01:08:53'),
(677, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 01:22:29'),
(678, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 01:22:30'),
(679, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 01:26:53'),
(680, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 01:31:31'),
(681, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 01:31:32'),
(682, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 01:37:53'),
(683, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 11:37:01'),
(684, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 11:37:02'),
(685, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:41:56'),
(686, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:41:57'),
(687, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:42:32'),
(688, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:42:39'),
(689, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:42:40'),
(690, 1, 'Administrador Principal', 'Sin Rol', 'EDITAR_ANUNCIO', 'Anuncio #26 «10% de descuento en viajes» guardado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:45:22'),
(691, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:52:34'),
(692, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:57:01'),
(693, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:57:05'),
(694, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:57:10'),
(695, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:57:45'),
(696, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:59:09'),
(697, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 11:59:11'),
(698, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-09 12:06:34'),
(699, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:02:38'),
(700, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:02:39'),
(701, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #124 programado para el 2026-12-09 08:10:00 (conductor 35 / vehiculo 901)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:03:56'),
(702, 1, 'Administrador Principal', 'Administrador', 'PASAJERO_TEMPORAL_RUTA', 'Administración agregó un pasajero temporal (8 puesto(s), total: $736.000,00) en el Viaje #124 a las 08:05:37. Pasajero: Fabian. Abordaje: Fusagasuga. Destino: Cali. Método: Efectivo pagado. Ruta: Fusagasug-Cali (Fusagasuga → Cali).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:05:37'),
(703, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:05:48'),
(704, 35, 'carlos 2', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #35 (carlos 2, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:06:00'),
(705, 35, 'carlos 2', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:06:01'),
(706, 35, 'carlos 2', 'Sin Rol', 'EMBARCAR_PASAJERO', 'Pasajero #36 · viaje #124 · 1 reserva(s), abordaje confirmado por carlos 2. El pago queda pendiente de cierre.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:06:20'),
(707, 35, 'carlos 2', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: carlos 2.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:06:30'),
(708, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:06:37'),
(709, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:07:34'),
(710, 35, 'carlos 2', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #35 (carlos 2, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:07:43'),
(711, 35, 'carlos 2', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:07:44'),
(712, 35, 'carlos 2', 'Sin Rol', 'EMBARCAR_PASAJERO', 'Pasajero #31 · viaje #124 · 1 reserva(s), abordaje confirmado por carlos 2. El pago queda pendiente de cierre.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:07:53'),
(713, 35, 'carlos 2', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: carlos 2.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:08:41'),
(714, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:08:55'),
(715, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:18:02'),
(716, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:18:07'),
(717, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO_FALLIDO', 'Intento fallido de desbloqueo por inactividad del usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:18:11'),
(718, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:18:19'),
(719, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:18:20'),
(720, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:18:25'),
(721, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:18:32'),
(722, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:23:08'),
(723, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:35:17'),
(724, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:36:47'),
(725, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:36:58'),
(726, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:36:59'),
(727, 1, 'Administrador Principal', 'Sin Rol', 'FINALIZAR_VIAJE', 'Viaje #123 finalizado por Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:37:19'),
(728, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:37:35'),
(729, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 13:37:44'),
(730, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:39:15'),
(731, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:39:32'),
(732, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:39:33'),
(733, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:41:45'),
(734, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:42:21'),
(735, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:43:17'),
(736, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:43:26'),
(737, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:43:27'),
(738, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #125 programado para el 2026-12-09 09:50:00 (conductor 32 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:44:57'),
(739, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:48:41'),
(740, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:48:51'),
(741, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:52:30'),
(742, 32, 'carlos', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #32 (carlos, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:52:45'),
(743, 32, 'carlos', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:52:46'),
(744, 32, 'carlos', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 14:57:19'),
(745, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:01:11'),
(746, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:01:12'),
(747, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:02:32'),
(748, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:02:40'),
(749, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:05:43'),
(750, 32, 'carlos', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #32 (carlos, rol 2).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:05:57'),
(751, 32, 'carlos', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:05:58'),
(752, 32, 'carlos', 'Sin Rol', 'FINALIZAR_VIAJE', 'Viaje #125 finalizado por carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:06:25'),
(753, 32, 'carlos', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: carlos.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:06:50'),
(754, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:06:57'),
(755, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:07:32'),
(756, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:07:36'),
(757, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:07:45'),
(758, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #31.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:09:59'),
(759, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:14:08'),
(760, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGIN_GOOGLE', 'Acceso con Google del usuario #31 (Juan Diego Paz Novoa, rol 3).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:17:28'),
(761, 31, 'Juan Diego Paz Novoa', 'Sin Rol', 'LOGOUT', 'Cierre de sesión voluntary. Usuario: Juan Diego Paz Novoa.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:18:51'),
(762, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:19:49'),
(763, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:19:51'),
(764, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:24:34'),
(765, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:28:53'),
(766, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:33:13'),
(767, 1, 'Administrador Principal', 'Sin Rol', 'DESBLOQUEO', 'Sesión desbloqueada por el usuario #1.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:37:23'),
(768, 1, 'Administrador Principal', 'Administrador', 'INICIO_SESION_CLI', 'Inicio de sesión desde SGET-CLI.', 'Desconocida', 'SGET-CLI', '2026-12-09 15:37:53'),
(769, 1, 'Administrador Principal', 'Administrador', 'CIERRE_SESION_CLI', 'Cierre de sesión de SGET-CLI.', 'Desconocida', 'SGET-CLI', '2026-12-09 15:38:55'),
(770, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:43:51'),
(771, 1, 'Administrador Principal', 'Sin Rol', 'INICIAR_SESION', 'Inicio de sesión del usuario #1 (Administrador Principal, rol 1).', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:48:05'),
(772, 1, 'Administrador Principal', 'Sin Rol', 'CAMBIAR_MODO', 'Contexto activo: laboral.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:48:05'),
(773, 1, 'Administrador Principal', 'Administrador', 'INICIO_SESION_CLI', 'Inicio de sesión desde SGET-CLI.', 'Desconocida', 'SGET-CLI', '2026-12-09 15:48:52'),
(774, 1, 'Administrador Principal', 'Administrador', 'CIERRE_SESION_CLI', 'Cierre de sesión de SGET-CLI.', 'Desconocida', 'SGET-CLI', '2026-12-09 15:49:53'),
(775, 1, 'Administrador Principal', 'Sin Rol', 'CREAR_VIAJE', 'Viaje #126 programado para el 2026-12-09 11:03:00 (conductor 32 / vehiculo 1)', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:54:28'),
(776, 1, 'Administrador Principal', 'Sin Rol', 'LOGOUT', 'Cierre de sesión por inactividad: la contraseña no se confirmó a tiempo. Usuario: Administrador Principal.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-12-09 15:59:28');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sget_sesiones_compartidas`
--

CREATE TABLE `sget_sesiones_compartidas` (
  `id_sesion` bigint(20) UNSIGNED NOT NULL,
  `id_usu` int(11) NOT NULL,
  `cliente` enum('web','cli') NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `iniciada_en` datetime NOT NULL DEFAULT current_timestamp(),
  `ultima_actividad` datetime NOT NULL DEFAULT current_timestamp(),
  `cerrada_en` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `sget_sesiones_compartidas`
--

INSERT INTO `sget_sesiones_compartidas` (`id_sesion`, `id_usu`, `cliente`, `token_hash`, `iniciada_en`, `ultima_actividad`, `cerrada_en`) VALUES
(1, 1, 'web', '82272ac958592bbf50deef40982cdb36c811fa80cb76f10dd2d059ab1c6b199c', '2026-12-03 22:29:04', '2026-12-03 22:30:48', '2026-12-03 22:30:48'),
(2, 31, 'web', 'ecf819e90fc3268eb6582fa63e8e9ee94b75b3e9a8904e93f0438f62904a6f4f', '2026-12-03 22:30:56', '2026-12-03 22:32:02', '2026-12-03 22:32:02'),
(3, 1, 'web', 'a782bafbc85cf83f06d8b7bd96ff8df69df22338f10c101270b071ff672c70b7', '2026-12-03 22:32:25', '2026-12-03 22:32:44', '2026-12-03 22:32:44'),
(4, 3, 'web', '3b8459d11dc283c08eb6fc954836a999ce17b17865d6f017d90516298c4e0cb9', '2026-12-03 22:32:56', '2026-12-03 22:35:40', '2026-12-03 22:35:40'),
(5, 1, 'web', 'fc2dcd15745d003692c15ccce3176d88054f67a64afe442f3c5e1497dbabe369', '2026-12-03 22:35:52', '2026-12-03 22:36:46', '2026-12-03 22:36:46'),
(6, 3, 'web', '888215e33ba50cdabdfffc4d14f39e71f8fc5ae66396596490828b42bab060de', '2026-12-03 22:37:00', '2026-12-03 22:38:37', '2026-12-03 22:38:37'),
(7, 1, 'web', '726a3e9a620502013374903ef68339f2412bb93bc84553f8410ef98440ee3911', '2026-12-03 22:38:44', '2026-12-03 22:39:22', '2026-12-03 22:39:22'),
(8, 1, 'web', 'd4bd0377aa8c960c0c635eb739905cdcb65a346ded70755e18caba428e66e6b5', '2026-12-04 06:26:28', '2026-12-04 06:36:17', '2026-12-04 06:36:17'),
(9, 1, 'web', 'c831f15191a5ce89a927ed02e99f84a7ac11e99b4067ba73eb06fbb224bc642a', '2026-12-04 06:38:45', '2026-12-04 07:15:07', '2026-12-04 07:15:07'),
(10, 1, 'web', 'e6fe58aadf1f94ccf2e88986d8607acac459e795e638543d6fef6457985d4895', '2026-12-04 07:15:16', '2026-12-04 07:31:17', '2026-12-04 07:31:17'),
(11, 1, 'web', 'e5e9facc89eb69c6820616cfb830a6e13c1ddd9e0362abb8bfe1be640afc6921', '2026-12-04 07:34:36', '2026-12-04 07:35:36', NULL),
(12, 1, 'web', '7da8fc44bf7e3751a93d31cd2b438d622515e7643ce2a8553ec37ff9000b1bdf', '2026-12-04 07:36:09', '2026-12-04 07:47:43', '2026-12-04 07:47:43'),
(13, 31, 'web', 'b819d9b33f9219b94aa6f6a379541581e8df13cfc7686671ab057c160b2a639d', '2026-12-04 07:47:52', '2026-12-04 07:48:07', NULL),
(14, 1, 'web', '12fad1c5971b570f058fa533da48894cd723e4e3234053a55186e8192eac7116', '2026-12-07 07:02:08', '2026-12-07 07:17:03', '2026-12-07 07:17:03'),
(15, 1, 'cli', 'a41c8bb14ffbd1a6871f6f90c5ad63f25ddf7600be4544354eea5446d3fd1e72', '2026-12-07 07:20:16', '2026-12-07 07:21:17', '2026-12-07 07:21:17'),
(16, 1, 'web', '1ad2fcc64263272ed2dbdd0a6355c4959972f393bd9d3f3c0346c4bd9ebc0db5', '2026-12-07 07:20:36', '2026-12-07 07:27:54', NULL),
(17, 1, 'cli', '10fad726279c93c6598b36305c95501ae1ae8c14358d0b61455e073ef44a95a5', '2026-12-07 07:22:11', '2026-12-07 07:25:50', '2026-12-07 07:25:50'),
(18, 1, 'web', '5339142e9b087c59e54c9f61dcfae9f27b6b4f5c05d716d3959f88f9a9aecd0b', '2026-12-07 15:05:44', '2026-12-07 15:49:18', '2026-12-07 15:49:18'),
(19, 31, 'web', '7326b1b1058b0e8840bc008c619839a4f85a743294b161d178f1bb089e1bb223', '2026-12-07 15:49:29', '2026-12-07 15:50:41', '2026-12-07 15:50:41'),
(20, 32, 'web', 'ec821bffdeb8ba54c02ce2adc09595811f2218e48407c2977af2d74e8e749278', '2026-12-07 15:50:50', '2026-12-07 15:53:52', '2026-12-07 15:53:52'),
(21, 1, 'web', '41e30bb0862b5676d1ec7b1fbd2469eeffcb5d7d44fcd19f432a9804853529fb', '2026-12-07 15:53:59', '2026-12-07 16:02:48', '2026-12-07 16:02:48'),
(22, 1, 'web', 'c0e2e083d5c0df287878e45ef3c0cfd6d53dc3f02421629134c3febd809dd908', '2026-12-07 16:02:56', '2026-12-07 16:15:08', '2026-12-07 16:15:08'),
(23, 31, 'web', 'daa4021477e65fadd4248ca50b8e588c856edfc80da4b8055b0429d075564362', '2026-12-07 16:15:15', '2026-12-07 16:15:37', '2026-12-07 16:15:37'),
(24, 32, 'web', '096de9fb744d9e7a7e3f739933646a42a106868fbd6de8ec633b972d3989d960', '2026-12-07 16:15:47', '2026-12-07 16:17:02', '2026-12-07 16:17:02'),
(25, 31, 'web', '42577e4c509402bff5631d4a87f08b10dab45c82b33b4618166f524fd0f95b88', '2026-12-07 16:17:09', '2026-12-07 16:35:19', '2026-12-07 16:35:19'),
(26, 31, 'web', '47763ad0fc83d91e085bb35f1dc568d6a1bc0309d76a94e14aec31bb133dbae9', '2026-12-07 16:35:27', '2026-12-07 17:01:26', '2026-12-07 17:01:26'),
(27, 1, 'web', '03328553b01374629b15c9c84725da45a208946a20e264c1646e857b1bd371d6', '2026-12-07 17:01:32', '2026-12-07 17:06:54', '2026-12-07 17:06:54'),
(28, 31, 'web', 'd3809a27ff4800cc4368fcd0a09216025f904ccc1b59667475ab5ec3a5a1d598', '2026-12-07 17:07:03', '2026-12-07 17:08:40', '2026-12-07 17:08:40'),
(29, 32, 'web', '85004dd751abcf9ce8ba598a679bcaf8f271fcd997a0cf8f3e91f581f73b77f6', '2026-12-07 17:08:55', '2026-12-07 17:09:39', '2026-12-07 17:09:39'),
(30, 1, 'web', 'c18b196312e9688153601e5cad7a6f2314fd01f6e45649828874df9c34e6bd94', '2026-12-07 17:09:46', '2026-12-07 17:12:14', '2026-12-07 17:12:14'),
(31, 32, 'web', 'c52076d4c8368adcc6b534beda34118a19c6a7c4429e226071a04417241491d6', '2026-12-07 17:12:23', '2026-12-07 17:12:46', '2026-12-07 17:12:46'),
(32, 1, 'web', '8154030d499c4d4a3cbddb5d5d5c919e44ee7fd7def7d75a623488b52845da70', '2026-12-07 17:12:52', '2026-12-07 17:24:39', '2026-12-07 17:24:39'),
(33, 1, 'web', 'fc856b47a1f942d678986e2228bb09f55ed2fdc3f7725e9e93971e00793875c6', '2026-12-07 17:28:58', '2026-12-07 17:29:53', '2026-12-07 17:29:53'),
(34, 1, 'web', '6dfa1c11de6b8763535bad7dbadfb360eb46a76c17ee305e7b966d53881e2220', '2026-12-08 19:31:08', '2026-12-08 19:55:57', '2026-12-08 19:55:57'),
(35, 1, 'web', '0188cd3d3542efcc76b0832cbd06cd51a1f35c84c8c88fc1a7280ad30f5fb0b3', '2026-12-08 19:56:10', '2026-12-08 20:08:53', '2026-12-08 20:08:53'),
(36, 1, 'web', '13e3dae02594cb9477448f9dddf48d794ab4fbe52afc34dae006b7724a869924', '2026-12-08 20:22:29', '2026-12-08 20:26:53', '2026-12-08 20:26:53'),
(37, 1, 'web', '42547bf4e1a7d81f691f0b79dec4be9de4741cce6cb7c276d4fa12982cdd505f', '2026-12-08 20:31:31', '2026-12-08 20:37:53', '2026-12-08 20:37:53'),
(38, 1, 'web', '4a3067cac84fc58006e3aa9bf43fb9be9e106ca11c09c853a498ce72945c1e02', '2026-12-09 06:37:01', '2026-12-09 06:40:03', NULL),
(39, 1, 'web', 'acd74529f2925f6b4977534766b1797ee34c672d405744261b967f286cce1fec', '2026-12-09 06:41:56', '2026-12-09 06:42:32', '2026-12-09 06:42:32'),
(40, 1, 'web', 'a37323edb20e96c7606401d1fe0ac47b29717c3615b51d2f909e540c38ea776c', '2026-12-09 06:42:39', '2026-12-09 06:57:45', '2026-12-09 06:57:45'),
(41, 1, 'web', 'beb7691fb189eb8395e77befa62866cae0315e2c2dc4ade7b9922443e41162ca', '2026-12-09 06:59:09', '2026-12-09 07:06:34', '2026-12-09 07:06:34'),
(42, 1, 'web', '7a643c332b668059214c88ef866fea86d4f8d346f36a853462cbfa26c0ba3059', '2026-12-09 08:02:38', '2026-12-09 08:05:48', '2026-12-09 08:05:48'),
(43, 35, 'web', 'f682f58206c59f1c534c4b404ff1ef562bd69ef693fd9ef24e6eb34b567bf066', '2026-12-09 08:06:00', '2026-12-09 08:06:30', '2026-12-09 08:06:30'),
(44, 31, 'web', '9eb044426e6aa09595d2160972c3f62a499eb7d7927e10605c86810f62f865a2', '2026-12-09 08:06:37', '2026-12-09 08:07:34', '2026-12-09 08:07:34'),
(45, 35, 'web', '9ed333025932446288cbdaa5ce890fc64b79c34d46f4c6b664519c7fea3edce3', '2026-12-09 08:07:43', '2026-12-09 08:08:41', '2026-12-09 08:08:41'),
(46, 31, 'web', '9a877d1a38b2ba2c569789fef82ef1903988bf523d1e7b0abbb4f1a493cfbdb4', '2026-12-09 08:08:55', '2026-12-09 08:18:11', '2026-12-09 08:18:11'),
(47, 1, 'web', '90dc6a5632f3d0db062963094b92f8071ff7cc57909150a74c64d1714f29941f', '2026-12-09 08:18:19', '2026-12-09 08:18:25', '2026-12-09 08:18:25'),
(48, 31, 'web', 'f200adcb9f4cc34eb1643d5d693c420104425c5e04f7f6e4c5402d2cf5d3e0a0', '2026-12-09 08:18:32', '2026-12-09 08:23:08', '2026-12-09 08:23:08'),
(49, 31, 'web', 'a5b13787a85dfc46bc604cabd9624318fce7ed26d388da949699d3c0b0a1261f', '2026-12-09 08:35:17', '2026-12-09 08:36:47', '2026-12-09 08:36:47'),
(50, 1, 'web', '4938a001a39e6b0960ba1828d13796c07e1ad5314877536351b8481bb7576497', '2026-12-09 08:36:58', '2026-12-09 08:37:35', '2026-12-09 08:37:35'),
(51, 31, 'web', 'fda8a9943e8c46045ff8207c0d484cb040a0fc7876ba24f236fc043faff79fb2', '2026-12-09 08:37:44', '2026-12-09 09:39:15', '2026-12-09 09:39:15'),
(52, 1, 'web', '0c4e3708eaa46b56a104ab49cf96fdccc3dafd6fe0fdda4539181cb079098750', '2026-12-09 09:39:32', '2026-12-09 09:41:45', '2026-12-09 09:41:45'),
(53, 31, 'web', 'faf7a5b251b217a1512b603f9018fb07202238d6f78617659529d371d956447e', '2026-12-09 09:42:20', '2026-12-09 09:43:17', '2026-12-09 09:43:17'),
(54, 1, 'web', 'd6f4356ae900698b0d383b2577a059e262a4c18a35a481bc04b15dde6a9381ac', '2026-12-09 09:43:26', '2026-12-09 09:48:41', '2026-12-09 09:48:41'),
(55, 31, 'web', 'f3d78ef4ac027ef88043050bbbafc28f172278acc3aa440da0328e23a76a3b7f', '2026-12-09 09:48:51', '2026-12-09 09:52:30', '2026-12-09 09:52:30'),
(56, 32, 'web', '63cd605fae294dcd0bbb4ca72e434b097d5a2e74e52fdeefee61400be1b11ff7', '2026-12-09 09:52:45', '2026-12-09 09:57:19', '2026-12-09 09:57:19'),
(57, 1, 'web', '4a37a6f0e6ea9835b36fba0fecaee903cf19baf2f204940cd98f1fc48702bb72', '2026-12-09 10:01:11', '2026-12-09 10:02:32', '2026-12-09 10:02:32'),
(58, 31, 'web', '62041a79e8e3e2aa829517d95b1c72a22c21d03d91d5e2c873d437800e34312c', '2026-12-09 10:02:40', '2026-12-09 10:05:43', '2026-12-09 10:05:43'),
(59, 32, 'web', '234e08a6f496c1d07a87937e71b2fa7ca491225e0d641fc4d74903069ef9933b', '2026-12-09 10:05:57', '2026-12-09 10:06:50', '2026-12-09 10:06:50'),
(60, 1, 'web', '6dbff5eec72cd1cc9d4c583f52fb4b287ea0e3bfad164de8ce5d5f159e8ba0e3', '2026-12-09 10:06:57', '2026-12-09 10:07:36', '2026-12-09 10:07:36'),
(61, 31, 'web', 'd536a95ac8286e12f374b5721c2d197b59cab6a2683bb916dc3f84dabbebfc6e', '2026-12-09 10:07:45', '2026-12-09 10:14:08', '2026-12-09 10:14:08'),
(62, 31, 'web', 'f83424429a5f97caf40a9d30ae59deec9b2bc360dceed14bd1ba3623cc6c29e5', '2026-12-09 10:17:28', '2026-12-09 10:18:51', '2026-12-09 10:18:51'),
(63, 1, 'web', '284498907a4681022cd43c925410621c42a328f31deeb25ee2100dad6f3d6d65', '2026-12-09 10:19:49', '2026-12-09 10:43:51', '2026-12-09 10:43:51'),
(64, 1, 'cli', '421dce6b39c877b00738295244c4e197f1a906b06f0c1a184efb9b2c475de8a6', '2026-12-09 10:28:19', '2026-12-09 10:29:20', '2026-12-09 10:29:20'),
(65, 1, 'cli', '886be4e7e0bb1e57f0af01273ffe82b477c7b9c79a3a8b95e8a38a5b7dd85030', '2026-12-09 10:30:22', '2026-12-09 10:31:23', '2026-12-09 10:31:23'),
(66, 1, 'cli', 'd9d8a7990589a5741a3e4aa088caec2222a1683a4c47fd54128160440e7f248b', '2026-12-09 10:37:53', '2026-12-09 10:38:55', '2026-12-09 10:38:55'),
(67, 1, 'web', '40eecf625b396673a43013432399ac52c46cab272ca973d4b6653b7d5b34ccce', '2026-12-09 10:48:05', '2026-12-09 10:59:28', '2026-12-09 10:59:28'),
(68, 1, 'cli', '0d04ce6487fea253d3fa9f6045b9b415cbc870546b1b6c3a8a731e059f2087d5', '2026-12-09 10:48:52', '2026-12-09 10:49:53', '2026-12-09 10:49:53');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sget_tokens_movil`
--

CREATE TABLE `sget_tokens_movil` (
  `id_tok` int(11) NOT NULL,
  `id_usu` int(11) NOT NULL,
  `token_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `refresh_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `dispositivo` varchar(100) DEFAULT NULL,
  `device_id` varchar(100) DEFAULT NULL,
  `ip_origen` varchar(45) DEFAULT NULL,
  `expira_en` datetime NOT NULL,
  `refresh_expira_en` datetime NOT NULL,
  `revocado_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usu` int(11) NOT NULL,
  `tip_doc_usu` varchar(10) NOT NULL,
  `num_doc_usu` varchar(20) NOT NULL,
  `nom_usu` varchar(100) NOT NULL,
  `corre_usu` varchar(100) NOT NULL,
  `tel_usu` varchar(20) DEFAULT NULL,
  `id_rol_usu` int(11) NOT NULL,
  `pass_usu` varchar(200) NOT NULL,
  `estado` tinyint(1) NOT NULL DEFAULT 1,
  `est_con_usu` int(11) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `acepta_politica` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_acepta_politica` datetime DEFAULT NULL,
  `restricciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`id_usu`, `tip_doc_usu`, `num_doc_usu`, `nom_usu`, `corre_usu`, `tel_usu`, `id_rol_usu`, `pass_usu`, `estado`, `est_con_usu`, `google_id`, `acepta_politica`, `fecha_acepta_politica`, `restricciones`) VALUES
(1, 'CC', '107249', 'Administrador Principal', 'admin@sget.com', '3000000000', 1, '$2y$12$gZJCPTSNh/94FboAPL1JHuyopwGP3f5Liu8PtsK.ATD671kz1MbPm', 1, NULL, NULL, 0, NULL, NULL),
(2, '', 'G-393841', 'Kevin Hernández', 'kh0342349@gmail.com', NULL, 1, '$2y$10$rwiuxHsIVP3dlxZApS0EMOUEFhmqY1i5ADptBAVoSXJFwRwHV6eZu', 1, NULL, '106864215924894393841', 0, NULL, NULL),
(3, 'CC', '110648', 'Derrick  Mendoza', 'df@m.com', NULL, 2, '$2y$12$gT6EI9d46jXFWKzrdoCCWOhj1BO/biQYTIXKqniXwASOO6qGuypmS', 1, 1, NULL, 1, '2026-09-24 14:50:27', NULL),
(21, 'CC', '123456', 'Pepe', 'pp@m.com', NULL, 3, '$2y$10$8Xw.dkYG/LdH7GnPLkTgcuf8nVgAg32X2auZZrcQTII0opasF/TcG', 1, NULL, NULL, 1, '2026-09-26 20:20:14', NULL),
(22, 'CC', '900000001', 'Administrador de Prueba', 'admin@sget.local', NULL, 1, '$2y$10$tJmVhMKxex097Op65LHxqO8Ojced2gBEWvQXwF/TGANyhbFFkfRI.', 1, NULL, NULL, 1, '2026-10-02 20:02:56', NULL),
(23, 'CC', '900000002', 'Conductor de Prueba', 'conductor@sget.local', NULL, 2, '$2y$10$ZxTPXpNBFWwfJWeQP4vlie09/LSfkeDxL8Zp96GPBguECxZJ9m/q.', 1, 1, NULL, 1, '2026-10-02 20:02:57', NULL),
(24, 'CC', '900000003', 'Pasajero de Prueba', 'pasajero@sget.local', NULL, 3, '$2y$10$cmcbcEIb6HnhwWlzdLi.5egH7cQqO6mFtYZ3csFw7M4/F2jEsdKIW', 1, NULL, NULL, 1, '2026-10-02 20:02:57', NULL),
(31, 'CC', '113050', 'Juan Diego Paz Novoa', 'paz502314@gmail.com', NULL, 3, '$2y$12$QnMMhnhp5lsLhPS5phJ4zeeghRxCPQWASI/LXANqkKfPc6klyooUm', 1, NULL, '103894915928909987640', 1, '2026-12-03 16:01:08', NULL),
(32, 'CC', '10012', 'carlos', 'carlos2314@gmail.com', NULL, 2, '$2y$12$0mkPKmTWsbQWB2g.2dkI1us8aiHLsGJ539lkEgfvNOrPsPqA4oc9C', 1, 0, NULL, 0, NULL, NULL),
(33, 'CC', 'OCAS-261207-2629', 'Carlo', 'ocasional-2612072629@sget.local', NULL, 3, '$2y$12$p95I67iIBJx3panFWVXbZ.MaukTMLGoZsKWNhsMC8Ni8xR8qjyrQa', 1, NULL, NULL, 0, NULL, NULL),
(34, 'CC', '2435012', 'Yeni', 'ocasional-2435012@sget.local', NULL, 3, '$2y$12$BsV1lZkx/DZN.MKrFXGhSekcDcqGq9as/m/xEV7oxOwuTL0fiww46', 1, NULL, NULL, 0, NULL, NULL),
(35, 'CC', '10013', 'carlos 2', 'paz50@gmail.com', NULL, 2, '$2y$12$.ZuBwS0Dr.Uii77sAffIAuK7UespPYMaChJelg3.jN97uhC47C8f2', 1, 0, NULL, 0, NULL, NULL),
(36, 'CC', '11048', 'Fabian', 'ocasional-11048@sget.local', NULL, 3, '$2y$12$ylDZYVDh69pjqr0DPPKQau/o9DowX2AC3vavvfDvPxs3QUpEdulP.', 1, NULL, NULL, 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_permisos`
--

CREATE TABLE `usuario_permisos` (
  `id_usu` int(11) NOT NULL,
  `id_permiso` int(11) NOT NULL,
  `permitido` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario_permiso_denegado`
--

CREATE TABLE `usuario_permiso_denegado` (
  `id_usu` int(11) NOT NULL,
  `id_permiso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vehiculo`
--

CREATE TABLE `vehiculo` (
  `id_veh` int(11) NOT NULL,
  `pla_veh` varchar(10) NOT NULL,
  `mode_veh` varchar(50) NOT NULL DEFAULT 'Sin modelo',
  `cap_veh` int(11) NOT NULL DEFAULT 0,
  `est_veh` enum('Disponible','Asignado','Mantenimiento','Fuera de servicio') NOT NULL DEFAULT 'Disponible'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `vehiculo`
--

INSERT INTO `vehiculo` (`id_veh`, `pla_veh`, `mode_veh`, `cap_veh`, `est_veh`) VALUES
(1, 'ABC123', 'Toyota', 23, 'Asignado'),
(901, 'ABC125', 'Chevrolet N300', 23, 'Asignado'),
(902, 'XYZ456', 'Renault Master', 28, 'Disponible'),
(903, 'DEF789', 'Chevrolet NPR', 26, 'Disponible'),
(904, 'GHI234', 'Kia Pregio', 24, 'Disponible'),
(905, 'JKL567', 'Mazda Bongo', 30, 'Disponible'),
(906, 'MNO890', 'Hyundai H1', 25, 'Disponible');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `viaje`
--

CREATE TABLE `viaje` (
  `id_via` int(11) NOT NULL,
  `nom_via` varchar(100) DEFAULT NULL,
  `fec_via` date NOT NULL,
  `hor_sal_via` time NOT NULL,
  `hor_lleg_via` time DEFAULT NULL,
  `val_via` decimal(12,2) NOT NULL DEFAULT 0.00,
  `id_rut_via` int(11) NOT NULL,
  `id_usu_via` int(11) NOT NULL,
  `est_via` enum('Programado','En curso','Suspendido','Finalizado','Cancelado') NOT NULL DEFAULT 'Programado',
  `id_veh` int(11) DEFAULT NULL,
  `cup_tot` int(11) NOT NULL DEFAULT 0,
  `cup_dis` int(11) NOT NULL DEFAULT 0,
  `salio` tinyint(1) NOT NULL DEFAULT 0,
  `motivo_cancelacion` varchar(60) DEFAULT NULL,
  `anotacion_cancelacion` text DEFAULT NULL,
  `cancelado_por` int(11) DEFAULT NULL,
  `fec_cancelacion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `viaje`
--

INSERT INTO `viaje` (`id_via`, `nom_via`, `fec_via`, `hor_sal_via`, `hor_lleg_via`, `val_via`, `id_rut_via`, `id_usu_via`, `est_via`, `id_veh`, `cup_tot`, `cup_dis`, `salio`, `motivo_cancelacion`, `anotacion_cancelacion`, `cancelado_por`, `fec_cancelacion`) VALUES
(1, 'Viaje #1', '2026-09-26', '07:00:00', NULL, 3500.00, 1, 3, 'Finalizado', 1, 0, 0, 1, NULL, NULL, NULL, NULL),
(28, 'Viaje #2', '2026-09-28', '06:00:00', NULL, 3500.00, 1, 3, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(31, 'Viaje #29', '2026-09-29', '10:30:00', NULL, 3500.00, 1, 3, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(32, 'Viaje #32', '2026-09-29', '06:00:00', NULL, 3500.00, 1, 3, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(33, 'Viaje #33', '2026-09-29', '06:00:00', NULL, 3500.00, 1, 3, 'Cancelado', 1, 23, 23, 1, 'falta_conductor', 'Conductor con incapasidad', 2, '2026-09-28 08:28:59'),
(34, 'PRUEBA RECAUDO 2026-09-28 08:30', '2026-09-29', '06:00:00', NULL, 3500.00, 1, 3, 'Finalizado', 1, 25, 23, 1, NULL, NULL, NULL, NULL),
(41, 'PRUEBA RECAUDO 2026-09-29 06:47', '2026-09-30', '06:00:00', NULL, 3500.00, 1, 3, 'Finalizado', 1, 25, 24, 1, NULL, NULL, NULL, NULL),
(117, 'Viaje #42', '2026-12-03', '16:05:00', '16:35:00', 3500.00, 1, 3, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(118, 'Viaje #118', '2026-12-03', '22:38:00', '23:08:00', 3500.00, 1, 3, 'Finalizado', 1, 23, 16, 1, NULL, NULL, NULL, NULL),
(119, 'Viaje #119', '2026-12-04', '07:52:00', '08:22:00', 3500.00, 1, 32, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(120, 'Viaje #120', '2026-12-07', '15:53:00', '16:23:00', 3500.00, 1, 32, 'Finalizado', 1, 23, 15, 1, NULL, NULL, NULL, NULL),
(121, 'Viaje #121', '2026-12-07', '16:00:00', '16:34:00', 13000.00, 903, 32, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(122, 'Viaje #122', '2026-12-07', '16:20:00', '16:50:00', 3500.00, 1, 32, 'Finalizado', 1, 23, 17, 1, NULL, NULL, NULL, NULL),
(123, 'Viaje #123', '2026-12-09', '19:55:00', '19:35:00', 250000.00, 904, 32, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(124, 'Viaje #124', '2026-12-09', '08:10:00', '16:47:00', 92000.00, 901, 35, 'En curso', 901, 23, 8, 1, NULL, NULL, NULL, NULL),
(125, 'Viaje #125', '2026-12-09', '09:50:00', '10:20:00', 3500.00, 1, 32, 'Finalizado', 1, 23, 23, 1, NULL, NULL, NULL, NULL),
(126, 'Viaje #126', '2026-12-09', '11:03:00', '11:33:00', 3500.00, 1, 32, 'En curso', 1, 23, 23, 1, NULL, NULL, NULL, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `anuncio`
--
ALTER TABLE `anuncio`
  ADD PRIMARY KEY (`id_ann`),
  ADD KEY `ux_anuncio_activo` (`activo`,`fec_inicio`,`fec_fin`),
  ADD KEY `ux_anuncio_orden` (`Orden`);

--
-- Indices de la tabla `asignacion`
--
ALTER TABLE `asignacion`
  ADD PRIMARY KEY (`id_asig`),
  ADD KEY `fk_asignacion_usuario` (`id_usu_asig`),
  ADD KEY `fk_asignacion_vehiculo` (`id_veh_asig`);

--
-- Indices de la tabla `calificacion`
--
ALTER TABLE `calificacion`
  ADD PRIMARY KEY (`id_cal`),
  ADD KEY `fk_calificacion_viaje` (`id_via_cal`),
  ADD KEY `fk_calificacion_remitente` (`id_usu_rem`),
  ADD KEY `fk_calificacion_destinatario` (`id_usu_des`);

--
-- Indices de la tabla `migracion`
--
ALTER TABLE `migracion`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_migracion_archivo` (`archivo`);

--
-- Indices de la tabla `notificacion`
--
ALTER TABLE `notificacion`
  ADD PRIMARY KEY (`id_not`),
  ADD UNIQUE KEY `ux_notif_firma` (`id_usu`,`firma`),
  ADD KEY `fk_notif_usuario` (`id_usu`),
  ADD KEY `fk_notif_viaje` (`id_via`),
  ADD KEY `idx_notif_buzon` (`id_usu`,`leida`,`fec_envio`);

--
-- Indices de la tabla `permisos`
--
ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id_permiso`),
  ADD UNIQUE KEY `nombre_permiso` (`nombre_permiso`);

--
-- Indices de la tabla `programacion`
--
ALTER TABLE `programacion`
  ADD PRIMARY KEY (`id_prog`),
  ADD KEY `fk_programacion_vehiculo` (`id_veh_prog`),
  ADD KEY `fk_programacion_viaje` (`id_via_prog`);

--
-- Indices de la tabla `reportes_pasajeros`
--
ALTER TABLE `reportes_pasajeros`
  ADD PRIMARY KEY (`id_rep`),
  ADD KEY `fk_reportes_usuario` (`id_usu_rep`),
  ADD KEY `fk_reportes_viaje` (`id_via_rep`),
  ADD KEY `idx_reportes_estado_fecha` (`estado`,`fecha`);

--
-- Indices de la tabla `reserva`
--
ALTER TABLE `reserva`
  ADD PRIMARY KEY (`id_res`),
  ADD KEY `fk_reserva_viaje` (`id_via_res`),
  ADD KEY `fk_reserva_usuario` (`id_usu_res`),
  ADD KEY `ix_reserva_viaje_estado` (`id_via_res`,`estado_pago`),
  ADD KEY `ix_reserva_usuario_viaje` (`id_usu_res`,`id_via_res`),
  ADD KEY `ix_reserva_usuario_estado_fecha` (`id_usu_res`,`estado_pago`,`fech_res`),
  ADD KEY `ix_reserva_temporal_viaje` (`id_via_res`,`es_temporal`),
  ADD KEY `ix_reserva_embarco` (`embarco`),
  ADD KEY `fk_reserva_cancelador` (`cancelado_por`);

--
-- Indices de la tabla `reserva_devolucion`
--
ALTER TABLE `reserva_devolucion`
  ADD PRIMARY KEY (`id_devolucion`),
  ADD UNIQUE KEY `uq_devolucion_reserva` (`id_reserva`),
  ADD KEY `ix_devolucion_fecha` (`fecha_registro`),
  ADD KEY `fk_devolucion_usuario` (`registrada_por`);

--
-- Indices de la tabla `reserva_pago_movimiento`
--
ALTER TABLE `reserva_pago_movimiento`
  ADD PRIMARY KEY (`id_movimiento`),
  ADD UNIQUE KEY `uk_pago_clave_origen` (`clave_origen`),
  ADD KEY `ix_pago_reserva` (`id_reserva`,`tipo`,`conciliacion`);

--
-- Indices de la tabla `restricciones`
--
ALTER TABLE `restricciones`
  ADD PRIMARY KEY (`id_res`);

--
-- Indices de la tabla `rol`
--
ALTER TABLE `rol`
  ADD PRIMARY KEY (`id_rol`);

--
-- Indices de la tabla `rol_permiso`
--
ALTER TABLE `rol_permiso`
  ADD PRIMARY KEY (`id_rol`,`id_permiso`),
  ADD KEY `fk_rol_permiso_permiso` (`id_permiso`);

--
-- Indices de la tabla `rutas`
--
ALTER TABLE `rutas`
  ADD PRIMARY KEY (`id_rut`);

--
-- Indices de la tabla `sget_login_intentos`
--
ALTER TABLE `sget_login_intentos`
  ADD PRIMARY KEY (`clave`),
  ADD KEY `idx_login_intentos_doc` (`documento`);

--
-- Indices de la tabla `sget_logs_auditoria`
--
ALTER TABLE `sget_logs_auditoria`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_logs_usuario` (`id_usu`);

--
-- Indices de la tabla `sget_sesiones_compartidas`
--
ALTER TABLE `sget_sesiones_compartidas`
  ADD PRIMARY KEY (`id_sesion`),
  ADD UNIQUE KEY `uq_sget_sesion_token` (`token_hash`),
  ADD KEY `idx_sget_sesion_usuario_cliente` (`id_usu`,`cliente`,`cerrada_en`,`ultima_actividad`);

--
-- Indices de la tabla `sget_tokens_movil`
--
ALTER TABLE `sget_tokens_movil`
  ADD PRIMARY KEY (`id_tok`),
  ADD UNIQUE KEY `uq_tok_hash` (`token_hash`),
  ADD UNIQUE KEY `uq_tok_refresh` (`refresh_hash`),
  ADD KEY `ix_tok_usuario` (`id_usu`,`revocado_en`),
  ADD KEY `ix_tok_device` (`id_usu`,`device_id`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usu`),
  ADD UNIQUE KEY `uq_usuario_documento` (`num_doc_usu`),
  ADD UNIQUE KEY `uq_usuario_correo` (`corre_usu`),
  ADD UNIQUE KEY `uq_usuario_google` (`google_id`),
  ADD KEY `fk_usuario_rol` (`id_rol_usu`),
  ADD KEY `idx_usuario_rol_estado` (`id_rol_usu`,`estado`);

--
-- Indices de la tabla `usuario_permisos`
--
ALTER TABLE `usuario_permisos`
  ADD PRIMARY KEY (`id_usu`,`id_permiso`),
  ADD KEY `fk_permiso_catalogo` (`id_permiso`);

--
-- Indices de la tabla `usuario_permiso_denegado`
--
ALTER TABLE `usuario_permiso_denegado`
  ADD PRIMARY KEY (`id_usu`,`id_permiso`),
  ADD KEY `fk_denegado_permiso` (`id_permiso`);

--
-- Indices de la tabla `vehiculo`
--
ALTER TABLE `vehiculo`
  ADD PRIMARY KEY (`id_veh`),
  ADD KEY `idx_vehiculo_estado` (`est_veh`);

--
-- Indices de la tabla `viaje`
--
ALTER TABLE `viaje`
  ADD PRIMARY KEY (`id_via`),
  ADD KEY `fk_viaje_rutas` (`id_rut_via`),
  ADD KEY `fk_viaje_usuario` (`id_usu_via`),
  ADD KEY `fk_viaje_vehiculo` (`id_veh`),
  ADD KEY `idx_viaje_salida` (`est_via`,`fec_via`,`hor_sal_via`),
  ADD KEY `idx_viaje_ruta_estado` (`id_rut_via`,`est_via`,`fec_via`),
  ADD KEY `idx_viaje_conductor` (`id_usu_via`,`est_via`,`fec_via`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `anuncio`
--
ALTER TABLE `anuncio`
  MODIFY `id_ann` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `asignacion`
--
ALTER TABLE `asignacion`
  MODIFY `id_asig` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `calificacion`
--
ALTER TABLE `calificacion`
  MODIFY `id_cal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `migracion`
--
ALTER TABLE `migracion`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `notificacion`
--
ALTER TABLE `notificacion`
  MODIFY `id_not` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=304;

--
-- AUTO_INCREMENT de la tabla `permisos`
--
ALTER TABLE `permisos`
  MODIFY `id_permiso` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- AUTO_INCREMENT de la tabla `programacion`
--
ALTER TABLE `programacion`
  MODIFY `id_prog` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reportes_pasajeros`
--
ALTER TABLE `reportes_pasajeros`
  MODIFY `id_rep` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `reserva`
--
ALTER TABLE `reserva`
  MODIFY `id_res` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=194;

--
-- AUTO_INCREMENT de la tabla `reserva_devolucion`
--
ALTER TABLE `reserva_devolucion`
  MODIFY `id_devolucion` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reserva_pago_movimiento`
--
ALTER TABLE `reserva_pago_movimiento`
  MODIFY `id_movimiento` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `restricciones`
--
ALTER TABLE `restricciones`
  MODIFY `id_res` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `rol`
--
ALTER TABLE `rol`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `rutas`
--
ALTER TABLE `rutas`
  MODIFY `id_rut` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=907;

--
-- AUTO_INCREMENT de la tabla `sget_logs_auditoria`
--
ALTER TABLE `sget_logs_auditoria`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=777;

--
-- AUTO_INCREMENT de la tabla `sget_sesiones_compartidas`
--
ALTER TABLE `sget_sesiones_compartidas`
  MODIFY `id_sesion` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT de la tabla `sget_tokens_movil`
--
ALTER TABLE `sget_tokens_movil`
  MODIFY `id_tok` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT de la tabla `vehiculo`
--
ALTER TABLE `vehiculo`
  MODIFY `id_veh` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=907;

--
-- AUTO_INCREMENT de la tabla `viaje`
--
ALTER TABLE `viaje`
  MODIFY `id_via` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=127;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `asignacion`
--
ALTER TABLE `asignacion`
  ADD CONSTRAINT `fk_asignacion_usuario` FOREIGN KEY (`id_usu_asig`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_asignacion_vehiculo` FOREIGN KEY (`id_veh_asig`) REFERENCES `vehiculo` (`id_veh`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `calificacion`
--
ALTER TABLE `calificacion`
  ADD CONSTRAINT `fk_calificacion_destinatario` FOREIGN KEY (`id_usu_des`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_calificacion_remitente` FOREIGN KEY (`id_usu_rem`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_calificacion_viaje` FOREIGN KEY (`id_via_cal`) REFERENCES `viaje` (`id_via`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `notificacion`
--
ALTER TABLE `notificacion`
  ADD CONSTRAINT `fk_notif_usuario` FOREIGN KEY (`id_usu`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notif_viaje` FOREIGN KEY (`id_via`) REFERENCES `viaje` (`id_via`) ON DELETE SET NULL;

--
-- Filtros para la tabla `programacion`
--
ALTER TABLE `programacion`
  ADD CONSTRAINT `fk_programacion_vehiculo` FOREIGN KEY (`id_veh_prog`) REFERENCES `vehiculo` (`id_veh`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_programacion_viaje` FOREIGN KEY (`id_via_prog`) REFERENCES `viaje` (`id_via`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `reportes_pasajeros`
--
ALTER TABLE `reportes_pasajeros`
  ADD CONSTRAINT `fk_reportes_usuario` FOREIGN KEY (`id_usu_rep`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reportes_viaje` FOREIGN KEY (`id_via_rep`) REFERENCES `viaje` (`id_via`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `reserva`
--
ALTER TABLE `reserva`
  ADD CONSTRAINT `fk_reserva_cancelador` FOREIGN KEY (`cancelado_por`) REFERENCES `usuario` (`id_usu`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reserva_usuario` FOREIGN KEY (`id_usu_res`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reserva_viaje` FOREIGN KEY (`id_via_res`) REFERENCES `viaje` (`id_via`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `reserva_devolucion`
--
ALTER TABLE `reserva_devolucion`
  ADD CONSTRAINT `fk_devolucion_reserva` FOREIGN KEY (`id_reserva`) REFERENCES `reserva` (`id_res`),
  ADD CONSTRAINT `fk_devolucion_usuario` FOREIGN KEY (`registrada_por`) REFERENCES `usuario` (`id_usu`);

--
-- Filtros para la tabla `reserva_pago_movimiento`
--
ALTER TABLE `reserva_pago_movimiento`
  ADD CONSTRAINT `fk_pago_mov_reserva` FOREIGN KEY (`id_reserva`) REFERENCES `reserva` (`id_res`) ON DELETE CASCADE;

--
-- Filtros para la tabla `rol_permiso`
--
ALTER TABLE `rol_permiso`
  ADD CONSTRAINT `fk_rol_permiso_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rol_permiso_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `sget_logs_auditoria`
--
ALTER TABLE `sget_logs_auditoria`
  ADD CONSTRAINT `fk_logs_usuario` FOREIGN KEY (`id_usu`) REFERENCES `usuario` (`id_usu`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Filtros para la tabla `sget_sesiones_compartidas`
--
ALTER TABLE `sget_sesiones_compartidas`
  ADD CONSTRAINT `fk_sget_sesion_usuario` FOREIGN KEY (`id_usu`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `sget_tokens_movil`
--
ALTER TABLE `sget_tokens_movil`
  ADD CONSTRAINT `fk_tok_usuario` FOREIGN KEY (`id_usu`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol_usu`) REFERENCES `rol` (`id_rol`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario_permisos`
--
ALTER TABLE `usuario_permisos`
  ADD CONSTRAINT `fk_permiso_catalogo` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_permiso_usuario` FOREIGN KEY (`id_usu`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario_permiso_denegado`
--
ALTER TABLE `usuario_permiso_denegado`
  ADD CONSTRAINT `fk_denegado_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_denegado_usuario` FOREIGN KEY (`id_usu`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Filtros para la tabla `viaje`
--
ALTER TABLE `viaje`
  ADD CONSTRAINT `fk_viaje_rutas` FOREIGN KEY (`id_rut_via`) REFERENCES `rutas` (`id_rut`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_viaje_usuario` FOREIGN KEY (`id_usu_via`) REFERENCES `usuario` (`id_usu`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_viaje_vehiculo` FOREIGN KEY (`id_veh`) REFERENCES `vehiculo` (`id_veh`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
