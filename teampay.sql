-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 09-12-2025 a las 06:27:36
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `teampay`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `id_pago` int(10) NOT NULL COMMENT 'Clave única del registro de pago.',
  `id_usuario` int(10) NOT NULL COMMENT '¡CLAVE! Quién hizo el pago.',
  `semana` int(2) NOT NULL COMMENT 'El número de semana del año (1-52).',
  `anio` year(4) NOT NULL COMMENT 'El año del pago.',
  `fecha_pago` date NOT NULL COMMENT 'La fecha en que se registró.',
  `monto_pagado` decimal(5,2) NOT NULL COMMENT 'Cantidad pagada (ej. 100.00 o 110.00).',
  `es_mora` tinyint(1) NOT NULL COMMENT '1 si pagó mora, 0 si no.'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int(10) NOT NULL COMMENT 'Es la clave única de cada miembro.',
  `nombre` varchar(100) NOT NULL COMMENT 'Nombre completo.',
  `email` varchar(100) NOT NULL COMMENT 'El correo que usarán para entrar.',
  `password_hash` varchar(255) NOT NULL COMMENT 'Guardará la contraseña cifrada.',
  `rol` enum('ceo','tesorero','miembro','secretario') NOT NULL COMMENT 'El tipo de acceso que tendrá.',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `email`, `password_hash`, `rol`, `fecha_registro`) VALUES
(1, 'Admin CEO', 'ceo@teampay.com', '$2y$10$L3D4fJODkEPK3AclW9mCLupWPrzKWKmbZ74.fmgGevcZn.JwbHQry', 'ceo', '2025-12-07 21:44:26'),
(2, 'Admin Tesorero', 'tesorero@teampay.com', '$2y$10$L3D4fJODkEPK3AclW9mCLupWPrzKWKmbZ74.fmgGevcZn.JwbHQry', 'tesorero', '2025-12-07 21:44:26'),
(3, 'Admin Secretario', 'secretario@teampay.com', '$2y$10$L3D4fJODkEPK3AclW9mCLupWPrzKWKmbZ74.fmgGevcZn.JwbHQry', 'secretario', '2025-12-07 21:51:21'),
(4, 'Miembro Regular 1', 'miembro1@teampay.com', '$2y$10$L3D4fJODkEPK3AclW9mCLupWPrzKWKmbZ74.fmgGevcZn.JwbHQry', 'miembro', '2025-12-07 21:51:21'),
(5, 'Miembro Regular 2', 'miembro2@teampay.com', '$2y$10$L3D4fJODkEPK3AclW9mCLupWPrzKWKmbZ74.fmgGevcZn.JwbHQry', 'miembro', '2025-12-07 21:51:21'),
(6, 'Miembro Regular 3', 'miembro3@teampay.com', '$2y$10$L3D4fJODkEPK3AclW9mCLupWPrzKWKmbZ74.fmgGevcZn.JwbHQry', 'miembro', '2025-12-07 21:51:21'),
(7, 'Miembro Regular 4', 'miembro4@teampay.com', '$2y$10$L3D4fJODkEPK3AclW9mCLupWPrzKWKmbZ74.fmgGevcZn.JwbHQry', 'miembro', '2025-12-07 21:51:21');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`id_pago`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `id_pago` int(10) NOT NULL AUTO_INCREMENT COMMENT 'Clave única del registro de pago.';

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(10) NOT NULL AUTO_INCREMENT COMMENT 'Es la clave única de cada miembro.', AUTO_INCREMENT=8;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
