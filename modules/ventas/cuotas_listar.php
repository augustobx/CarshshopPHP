<?php
require '../../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit();
}

$id_venta = isset($_GET['id_venta']) ? (int)$_GET['id_venta'] : 0;
if ($id_venta <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'id_venta inválido']);
    exit();
}

// ¿Existe columna estado_venta?
$hasEstadoVenta = false;
$qryCol = $conn->prepare("
    SELECT 1 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'ventas' 
      AND COLUMN_NAME = 'estado_venta'
    LIMIT 1
");
$qryCol->execute();
$hasEstadoVenta = (bool)$qryCol->get_result()->fetch_row();
$qryCol->close();

// Venta
$venta = null;
if ($hasEstadoVenta) {
    $sqlV = "SELECT v.id_venta, v.forma_pago, v.cantidad_cuotas, v.valor_cuota_usd,
                    v.precio_final_usd, v.estado_venta, v.cotizacion_dolar_venta,
                    ve.marca, ve.modelo, c.nombre_completo AS cliente
             FROM ventas v
             LEFT JOIN vehiculos ve ON ve.id_vehiculo = v.id_vehiculo
             LEFT JOIN clientes  c  ON c.id_cliente  = v.id_cliente
             WHERE v.id_venta = ?";
} else {
    $sqlV = "SELECT v.id_venta, v.forma_pago, v.cantidad_cuotas, v.valor_cuota_usd,
                    v.precio_final_usd, v.cotizacion_dolar_venta,
                    ve.marca, ve.modelo, c.nombre_completo AS cliente
             FROM ventas v
             LEFT JOIN vehiculos ve ON ve.id_vehiculo = v.id_vehiculo
             LEFT JOIN clientes  c  ON c.id_cliente  = v.id_cliente
             WHERE v.id_venta = ?";
}
$stmtV = $conn->prepare($sqlV);
$stmtV->bind_param("i", $id_venta);
$stmtV->execute();
$venta = $stmtV->get_result()->fetch_assoc();
$stmtV->close();

if (!$venta) {
    echo json_encode(['status' => 'error', 'message' => 'Venta no encontrada']);
    exit();
}

// Listar cuotas
$sqlL = "SELECT id_cuota, id_venta, numero_cuota, fecha_vencimiento, monto_usd, estado, fecha_pago
         FROM venta_cuotas
         WHERE id_venta = ?
         ORDER BY numero_cuota ASC";
$stmtL = $conn->prepare($sqlL);
$stmtL->bind_param("i", $id_venta);
$stmtL->execute();
$res = $stmtL->get_result();

$cuotas = [];
while ($row = $res->fetch_assoc()) $cuotas[] = $row;
$stmtL->close();

// Fallback: generar cuotas si no hay y la venta es en cuotas
$forma = strtolower($venta['forma_pago'] ?? '');
$cant  = (int)($venta['cantidad_cuotas'] ?? 0);
$valor = (float)($venta['valor_cuota_usd'] ?? 0);

if (empty($cuotas) && $forma === 'cuotas' && $cant > 0) {
    if ($valor <= 0) {
        $valor = round(max(0.0, (float)$venta['precio_final_usd']) / $cant, 2);
    }

    $conn->query("
        CREATE TABLE IF NOT EXISTS venta_cuotas (
          id_cuota INT AUTO_INCREMENT PRIMARY KEY,
          id_venta INT NOT NULL,
          numero_cuota INT NOT NULL,
          fecha_vencimiento DATE NULL,
          monto_usd DECIMAL(12,2) NOT NULL DEFAULT 0,
          estado ENUM('Pendiente','Pagada') NOT NULL DEFAULT 'Pendiente',
          fecha_pago DATETIME NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX (id_venta, numero_cuota),
          CONSTRAINT fk_vc_venta FOREIGN KEY (id_venta) REFERENCES ventas(id_venta) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");

    $conn->begin_transaction();
    try {
        $base = new DateTime(); // hoy
        $sum = 0.0;
        for ($n=1; $n<=$cant; $n++){
            $f = (clone $base);
            $f->modify("+$n month");
            $fv = $f->format('Y-m-d');
            $monto = ($n < $cant) ? $valor : round(($venta['precio_final_usd'] - $sum), 2);
            $sum = round($sum + $monto, 2);

            $stmtC = $conn->prepare("
                INSERT INTO venta_cuotas (id_venta, numero_cuota, fecha_vencimiento, monto_usd, estado)
                VALUES (?, ?, ?, ?, 'Pendiente')
            ");
            $stmtC->bind_param("iisd", $id_venta, $n, $fv, $monto);
            $stmtC->execute();
            $stmtC->close();
        }
        $conn->commit();

        // Re-listar
        $stmtL = $conn->prepare($sqlL);
        $stmtL->bind_param("i", $id_venta);
        $stmtL->execute();
        $res = $stmtL->get_result();
        $cuotas = [];
        while ($row = $res->fetch_assoc()) $cuotas[] = $row;
        $stmtL->close();

    } catch (Exception $e){
        $conn->rollback();
    }
}

// Agrupar y calcular estado si no existe campo
$pendientes = [];
$pagadas    = [];
$pagado_usd = 0.0;
$cotiz = (float)($venta['cotizacion_dolar_venta'] ?? 0);

foreach ($cuotas as $q) {
    $q['monto_ars'] = $cotiz > 0 ? (float)$q['monto_usd'] * $cotiz : 0;
    
    // Formatear fechas en PHP para evitar bugs de zona horaria en JS
    if (!empty($q['fecha_vencimiento'])) {
        $q['fecha_vencimiento'] = date('d/m/Y', strtotime($q['fecha_vencimiento']));
    }
    if (!empty($q['fecha_pago'])) {
        $q['fecha_pago'] = date('d/m/Y H:i', strtotime($q['fecha_pago']));
    }
    if ($q['estado'] === 'Pagada') {
        $pagadas[] = $q;
        $pagado_usd += (float)$q['monto_usd'];
    } else {
        $pendientes[] = $q;
    }
}

$estadoVenta = $hasEstadoVenta
    ? ($venta['estado_venta'] ?? 'En Proceso')
    : ((count($pendientes) === 0 && count($cuotas) > 0) ? 'Finalizada' : 'En Proceso');

echo json_encode([
    'status'  => 'success',
    'venta'   => [
        'id_venta'     => $venta['id_venta'],
        'cliente'      => $venta['nombre_completo'] ?? $venta['cliente'] ?? '',
        'vehiculo'     => trim(($venta['marca'] ?? '').' '.($venta['modelo'] ?? '')),
        'estado_venta' => $estadoVenta
    ],
    'cuotas'             => $cuotas,         // compatibilidad
    'cuotas_pendientes'  => $pendientes,     // nuevas
    'cuotas_pagadas'     => $pagadas,        // nuevas
    'resumen' => [
        'total_cuotas' => count($cuotas),
        'pagadas'      => count($pagadas),
        'pendientes'   => count($pendientes),
        'pagado_usd'   => round($pagado_usd, 2)
    ]
]);
