<?php
require '../../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['id_usuario'])) {
  echo json_encode(['status'=>'error','message'=>'No autorizado']); exit();
}

$today = date('Y-m-d');
$default_from = date('Y-m-d', strtotime('-30 days'));
$from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : $default_from;
$to   = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])   ? $_GET['to']   : $today;

$venta = isset($_GET['venta']) ? (int)$_GET['venta'] : 0;
$prestamo = isset($_GET['prestamo']) ? (int)$_GET['prestamo'] : 0;
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';

$fromDT = "$from 00:00:00";
$toDT   = "$to 23:59:59";

$cotiz_global = (float) get_config_value($conn, 'dolar_blue');
if($cotiz_global <= 0) $cotiz_global = 1200;

// Si buscamos por ID directo, no filtramos por fecha
$dateFilterPend = ($venta > 0 || $prestamo > 0) ? "" : " AND q.fecha_vencimiento >= '$from' AND q.fecha_vencimiento <= '$to' ";
$dateFilterPaid = ($venta > 0 || $prestamo > 0) ? "" : " AND q.fecha_pago >= '$fromDT' AND q.fecha_pago <= '$toDT' ";

// Construir condiciones de búsqueda de texto
$searchCondVenta = "";
$searchCondPrestamo = "";
if ($search !== '') {
    $searchCondVenta = " AND (cli.nombre_completo LIKE '%$search%' OR veh.marca LIKE '%$search%' OR veh.modelo LIKE '%$search%' OR veh.patente LIKE '%$search%') ";
    $searchCondPrestamo = " AND (cli.nombre_completo LIKE '%$search%') ";
}

/* =======================
   PENDIENTES
   ======================= */
$pend = [];
$sqlP = "
(
  SELECT _utf8mb4'Venta' AS tipo, q.id_cuota, q.numero_cuota, q.monto_usd, q.fecha_vencimiento,
         v.id_venta AS id_origen, v.cotizacion_dolar_venta, cli.nombre_completo AS cliente,
         veh.marca, veh.modelo, veh.patente
  FROM venta_cuotas q
  JOIN ventas v ON q.id_venta=v.id_venta
  LEFT JOIN clientes cli ON v.id_cliente=cli.id_cliente
  LEFT JOIN vehiculos veh ON v.id_vehiculo=veh.id_vehiculo
  WHERE q.estado='Pendiente' 
    $dateFilterPend
    " . ($venta > 0 ? " AND q.id_venta = $venta " : "") . ($prestamo > 0 ? " AND 1=0 " : "") . "
    $searchCondVenta
)
UNION ALL
(
  SELECT 'Prestamo' AS tipo, q.id_cuota, q.numero_cuota, q.monto_usd, q.fecha_vencimiento,
         p.id_prestamo AS id_origen, $cotiz_global AS cotizacion_dolar_venta, cli.nombre_completo AS cliente,
         'Préstamo' AS marca, 'Personal' AS modelo, '' AS patente
  FROM prestamo_cuotas q
  JOIN prestamos p ON q.id_prestamo=p.id_prestamo
  LEFT JOIN clientes cli ON p.id_cliente=cli.id_cliente
  WHERE q.estado='Pendiente' 
    $dateFilterPend
    " . ($prestamo > 0 ? " AND q.id_prestamo = $prestamo " : "") . ($venta > 0 ? " AND 1=0 " : "") . "
    $searchCondPrestamo
)
ORDER BY fecha_vencimiento ASC, numero_cuota ASC";

$r = $conn->query($sqlP);
if ($r) {
  while ($row = $r->fetch_assoc()) {
    $cot = (float)($row['cotizacion_dolar_venta'] ?? 0);
    $pend[] = [
      'tipo'          => $row['tipo'],
      'id_cuota'      => (int)$row['id_cuota'],
      'numero_cuota'  => (int)$row['numero_cuota'],
      'monto_usd'     => (float)$row['monto_usd'],
      'monto_ars'     => (float)$row['monto_usd'] * $cot,
      'fecha'         => $row['fecha_vencimiento'] ? date('d/m/Y', strtotime($row['fecha_vencimiento'])) : '',
      'id_venta'      => (int)$row['id_origen'],
      'cliente'       => $row['cliente'] ?? '',
      'vehiculo'      => trim(($row['marca'] ?? '').' '.($row['modelo'] ?? '')),
      'patente'       => $row['patente'] ?? '',
    ];
  }
}

/* =======================
   PAGADAS
   ======================= */
$paid = [];
$sqlG = "
(
  SELECT _utf8mb4'Venta' AS tipo, q.id_cuota, q.numero_cuota, q.monto_usd, q.fecha_pago,
         v.id_venta AS id_origen, v.cotizacion_dolar_venta, cli.nombre_completo AS cliente,
         veh.marca, veh.modelo, veh.patente
  FROM venta_cuotas q
  JOIN ventas v ON q.id_venta=v.id_venta
  LEFT JOIN clientes cli ON v.id_cliente=cli.id_cliente
  LEFT JOIN vehiculos veh ON v.id_vehiculo=veh.id_vehiculo
  WHERE q.estado='Pagada' 
  $dateFilterPaid 
  " . ($venta > 0 ? " AND q.id_venta = $venta " : "") . ($prestamo > 0 ? " AND 1=0 " : "") . "
  $searchCondVenta
)
UNION ALL
(
  SELECT _utf8mb4'Prestamo' AS tipo, q.id_cuota, q.numero_cuota, q.monto_usd, q.fecha_pago,
         p.id_prestamo AS id_origen, $cotiz_global AS cotizacion_dolar_venta, cli.nombre_completo AS cliente,
         _utf8mb4'Préstamo' AS marca, _utf8mb4'Personal' AS modelo, _utf8mb4'' AS patente
  FROM prestamo_cuotas q
  JOIN prestamos p ON q.id_prestamo=p.id_prestamo
  LEFT JOIN clientes cli ON p.id_cliente=cli.id_cliente
  WHERE q.estado='Pagada' 
  $dateFilterPaid 
  " . ($prestamo > 0 ? " AND q.id_prestamo = $prestamo " : "") . ($venta > 0 ? " AND 1=0 " : "") . "
  $searchCondPrestamo
)
ORDER BY fecha_pago DESC, numero_cuota ASC";

$r = $conn->query($sqlG);
if ($r) {
  while ($row = $r->fetch_assoc()) {
    $cot = (float)($row['cotizacion_dolar_venta'] ?? 0);
    $paid[] = [
      'tipo'          => $row['tipo'],
      'id_cuota'      => (int)$row['id_cuota'],
      'numero_cuota'  => (int)$row['numero_cuota'],
      'monto_usd'     => (float)$row['monto_usd'],
      'monto_ars'     => (float)$row['monto_usd'] * $cot,
      'fecha'         => $row['fecha_pago'] ? date('d/m/Y H:i', strtotime($row['fecha_pago'])) : '',
      'id_venta'      => (int)$row['id_origen'],
      'cliente'       => $row['cliente'] ?? '',
      'vehiculo'      => trim(($row['marca'] ?? '').' '.($row['modelo'] ?? '')),
      'patente'       => $row['patente'] ?? '',
    ];
  }
}

echo json_encode([
  'status' => 'success',
  'pendientes' => $pend,
  'pagadas'    => $paid
]);
