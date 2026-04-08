-- Schema para Módulo de Préstamos / Planes de Cuotas
CREATE TABLE IF NOT EXISTS `prestamos` (
  `id_prestamo` int(11) NOT NULL AUTO_INCREMENT,
  `id_cliente` int(11) NOT NULL,
  `monto_capital_usd` decimal(12,2) NOT NULL DEFAULT '0.00',
  `monto_capital_ars` decimal(12,2) NOT NULL DEFAULT '0.00',
  `cantidad_cuotas` int(11) NOT NULL DEFAULT '0',
  `interes_mensual` decimal(5,2) DEFAULT '0.00',
  `tna` decimal(5,2) DEFAULT '0.00',
  `valor_cuota_usd` decimal(12,2) DEFAULT '0.00',
  `fecha_creacion` date NOT NULL,
  `estado` enum('En curso','Finalizado') NOT NULL DEFAULT 'En curso',
  PRIMARY KEY (`id_prestamo`),
  KEY `idx_prestamos_cliente` (`id_cliente`),
  CONSTRAINT `fk_prestamos_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `prestamo_cuotas` (
  `id_cuota` int(11) NOT NULL AUTO_INCREMENT,
  `id_prestamo` int(11) NOT NULL,
  `numero_cuota` int(11) NOT NULL,
  `fecha_vencimiento` date NOT NULL,
  `monto_usd` decimal(12,2) NOT NULL,
  `estado` enum('Pendiente','Pagada') NOT NULL DEFAULT 'Pendiente',
  `fecha_pago` datetime DEFAULT NULL,
  PRIMARY KEY (`id_cuota`),
  KEY `idx_prestamo_cuotas_prestamo` (`id_prestamo`),
  KEY `idx_prestamo_cuotas_estado` (`estado`),
  CONSTRAINT `fk_prestamo_cuotas_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamos` (`id_prestamo`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
