<?php
require 'config/db.php';

$sql = "ALTER TABLE vehiculos 
  ADD COLUMN tipo_ingreso ENUM('Propio', 'Consignacion') NOT NULL DEFAULT 'Propio' AFTER estado,
  ADD COLUMN id_cliente_consignacion INT NULL AFTER tipo_ingreso,
  ADD COLUMN comision_consignacion_pct DECIMAL(5,2) NULL AFTER id_cliente_consignacion,
  ADD CONSTRAINT fk_vehiculo_cliente_consig FOREIGN KEY (id_cliente_consignacion) REFERENCES clientes(id_cliente) ON DELETE SET NULL";

if ($conn->query($sql)) {
    echo "¡Exito! Schema updated.";
} else {
    echo "Error: " . $conn->error;
}
