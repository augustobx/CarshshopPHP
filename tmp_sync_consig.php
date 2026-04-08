<?php
require 'config/db.php';

// Find vehicles with tipo_ingreso='Consignacion' that are not in consignaciones_agencia
$sql = "SELECT id_vehiculo, id_cliente_consignacion, precio_venta_usd, comision_consignacion_pct 
        FROM vehiculos 
        WHERE tipo_ingreso = 'Consignacion' 
        AND id_vehiculo NOT IN (SELECT id_vehiculo FROM consignaciones_agencia)";

$res = $conn->query($sql);

$count = 0;
if ($res && $res->num_rows > 0) {
    while ($row = $res->fetch_assoc()) {
        $id_vehiculo = $row['id_vehiculo'];
        $id_cli = $row['id_cliente_consignacion'];
        $pm = $row['precio_venta_usd'] > 0 ? $row['precio_venta_usd'] : 0.00;
        $com = $row['comision_consignacion_pct'] > 0 ? $row['comision_consignacion_pct'] : 0.00;
        
        $ins = $conn->prepare("INSERT INTO consignaciones_agencia (id_vehiculo, id_cliente, precio_minimo_usd, comision_porcentaje, estado, fecha_inicio) VALUES (?, ?, ?, ?, 'Activa', NOW())");
        $ins->bind_param("iidd", $id_vehiculo, $id_cli, $pm, $com);
        $ins->execute();
        $ins->close();
        $count++;
    }
}
echo "Synced $count vehicle(s).";
