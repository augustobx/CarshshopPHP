<?php
require '../../config/db.php';
require_once '../../includes/CurrencyManager.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['error' => 'No autorizado', 'results' => []]);
    exit();
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$incluir_vendidos = isset($_GET['incluir_vendidos']) && $_GET['incluir_vendidos'] === 'true';

if (strlen($q) < 2) {
    echo json_encode(['error' => 'Consulta muy corta', 'results' => [], 'query' => $q]);
    exit();
}

// Inicializar Currency Manager
$currency = new CurrencyManager($conn);
$cotizacion_actual = $currency->getCotizacion();

// Construir consulta SQL con gastos (vehiculos -> tareas -> gastos)
$sql = "SELECT 
            v.id_vehiculo, 
            v.marca, 
            v.modelo, 
            v.anio, 
            v.patente,
            v.estado,
            v.precio_compra_usd,
            v.precio_compra_ars,
            v.precio_venta_usd,
            v.precio_venta_ars,
            v.cotizacion_alta,
            COALESCE(SUM(g.monto_usd), 0) as total_gastos_usd,
            COALESCE(SUM(g.monto_ars), 0) as total_gastos_ars
        FROM vehiculos v
        LEFT JOIN tareas t ON t.id_vehiculo = v.id_vehiculo
        LEFT JOIN gastos g ON g.id_tarea = t.id_tarea
        WHERE (v.marca LIKE ? OR v.modelo LIKE ? OR v.patente LIKE ? OR CONCAT(v.marca, ' ', v.modelo) LIKE ?)";

// Solo filtrar vendidos si NO se pidió incluirlos
if (!$incluir_vendidos) {
    $sql .= " AND v.estado != 'Vendido'";
}

$sql .= " GROUP BY v.id_vehiculo
          ORDER BY v.fecha_ingreso DESC
          LIMIT 15";

$like = '%' . $q . '%';
$stmt = $conn->prepare($sql);
$stmt->bind_param('ssss', $like, $like, $like, $like);
$stmt->execute();
$result = $stmt->get_result();

$vehiculos = [];
while ($row = $result->fetch_assoc()) {
    // Obtener precios base
    $precio_compra_usd = (float)($row['precio_compra_usd'] ?? 0);
    $precio_compra_ars = (float)($row['precio_compra_ars'] ?? 0);
    $precio_venta_usd = (float)($row['precio_venta_usd'] ?? 0);
    $precio_venta_ars = (float)($row['precio_venta_ars'] ?? 0);
    
    $total_gastos_usd = (float)($row['total_gastos_usd'] ?? 0);
    $total_gastos_ars = (float)($row['total_gastos_ars'] ?? 0);
    
    // CALCULAR COSTO TOTAL (Precio Compra + Gastos) en ARS
    if ($precio_compra_ars <= 0 && $precio_compra_usd > 0) {
        $precio_compra_ars = $currency->usdToArs($precio_compra_usd);
    }
    if ($precio_compra_usd <= 0 && $precio_compra_ars > 0) {
        $precio_compra_usd = $currency->arsToUsd($precio_compra_ars);
    }
    
    if ($total_gastos_ars <= 0 && $total_gastos_usd > 0) {
        $total_gastos_ars = $currency->usdToArs($total_gastos_usd);
    }
    if ($total_gastos_usd <= 0 && $total_gastos_ars > 0) {
        $total_gastos_usd = $currency->arsToUsd($total_gastos_ars);
    }
    
    $costo_total_ars = $precio_compra_ars + $total_gastos_ars;
    $costo_total_usd = $currency->arsToUsd($costo_total_ars);
    
    if ($precio_venta_ars <= 0 && $precio_venta_usd > 0) {
        $precio_venta_ars = $currency->usdToArs($precio_venta_usd);
    }
    if ($precio_venta_usd <= 0 && $precio_venta_ars > 0) {
        $precio_venta_usd = $currency->arsToUsd($precio_venta_ars);
    }
    
    // Buscar seña activa para este vehículo
    $senia_ars = 0;
    $senia_usd = 0;
    $tiene_senia = false;
    $stmtS = $conn->prepare("SELECT monto_ars, monto_usd FROM senias WHERE id_vehiculo = ? AND estado = 'Activa' LIMIT 1");
    $stmtS->bind_param('i', $row['id_vehiculo']);
    $stmtS->execute();
    $seniaRow = $stmtS->get_result()->fetch_assoc();
    $stmtS->close();
    if ($seniaRow) {
        $tiene_senia = true;
        $senia_ars = (float)($seniaRow['monto_ars'] ?? 0);
        $senia_usd = (float)($seniaRow['monto_usd'] ?? 0);
        // Normalizar si falta un lado
        if ($senia_ars <= 0 && $senia_usd > 0 && $cotizacion_actual > 0) {
            $senia_ars = $senia_usd * $cotizacion_actual;
        }
        if ($senia_usd <= 0 && $senia_ars > 0 && $cotizacion_actual > 0) {
            $senia_usd = $senia_ars / $cotizacion_actual;
        }
    }

    $vehiculos[] = [
        'id_vehiculo' => $row['id_vehiculo'],
        'marca' => $row['marca'],
        'modelo' => $row['modelo'],
        'anio' => $row['anio'],
        'patente' => $row['patente'],
        'estado' => $row['estado'],
        
        'precio_compra_usd' => round($precio_compra_usd, 2),
        'precio_compra_ars' => round($precio_compra_ars, 2),
        'precio_venta_usd' => round($precio_venta_usd, 2),
        'precio_venta_ars' => round($precio_venta_ars, 2),
        
        'total_gastos_usd' => round($total_gastos_usd, 2),
        'total_gastos_ars' => round($total_gastos_ars, 2),
        
        // COSTO TOTAL (base para venta)
        'costo_total_usd' => round($costo_total_usd, 2),
        'costo_total_ars' => round($costo_total_ars, 2),

        // Seña activa
        'tiene_senia' => $tiene_senia,
        'senia_ars' => round($senia_ars, 2),
        'senia_usd' => round($senia_usd, 2),
        
        'cotizacion_alta' => (float)($row['cotizacion_alta'] ?? 0),
        'cotizacion_actual' => $cotizacion_actual
    ];
}

echo json_encode([
    'success' => true,
    'query' => $q,
    'total' => count($vehiculos),
    'results' => $vehiculos,
    'cotizacion' => $cotizacion_actual
], JSON_NUMERIC_CHECK);
