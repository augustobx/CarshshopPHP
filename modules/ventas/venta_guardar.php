<?php
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

// jredirect ahora es redirect() en helpers.php
// Helpers ahora vienen de config/helpers.php (cargado por db.php)

/* =========================
   HELPERS DE ESQUEMA (sin IF NOT EXISTS)
   ========================= */
function column_exists(mysqli $conn, $table, $column){
  $sql = "SELECT COUNT(*) AS c
            FROM information_schema.COLUMNS
           WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME   = ?
             AND COLUMN_NAME  = ?";
  $st = $conn->prepare($sql);
  $st->bind_param('ss', $table, $column);
  $st->execute();
  $res = $st->get_result()->fetch_assoc();
  $st->close();
  return (int)($res['c'] ?? 0) > 0;
}
function ensure_column(mysqli $conn, $table, $column, $definition) {
  if (!column_exists($conn, $table, $column)) {
    $sql = "ALTER TABLE `$table` ADD COLUMN `$column` $definition";
    $conn->query($sql);
  }
}
function ensure_ventas_financieras(mysqli $conn) {
  ensure_column($conn, 'ventas', 'cantidad_cuotas', 'INT NULL');
  ensure_column($conn, 'ventas', 'interes_mensual', 'DECIMAL(5,2) NULL');
  ensure_column($conn, 'ventas', 'tna', 'DECIMAL(5,2) NULL');
  ensure_column($conn, 'ventas', 'valor_cuota_usd', 'DECIMAL(12,2) NULL');
}
/* =========================
   CAPTURAR DATOS DEL FORM
   ========================= */
$id_venta         = post_int('id_venta');
$id_vehiculo      = post_int('id_vehiculo');
$id_cliente       = post_int('id_cliente');
$fecha_venta      = post_val('fecha_venta') ?: date('Y-m-d');
$forma_pago       = post_val('forma_pago') ?: 'Contado';
$precio_final_usd = post_num('precio_final_usd') ?? 0;
$precio_final_ars = post_num('precio_final_ars') ?? 0;
$cotizacion       = post_num('cotizacion_dolar_venta') ?? 0;

/* Anticipo = seña activa + anticipo adicional */
$senia_monto_usd  = post_num('senia_monto_usd') ?? 0;
$senia_monto_ars  = post_num('senia_monto_ars') ?? 0;
$anticipo_ars_in  = post_num('anticipo_ars') ?? 0;

// Convertir anticipo ARS a USD
$anticipo_usd_in = ($anticipo_ars_in > 0 && $cotizacion > 0) ? ($anticipo_ars_in / $cotizacion) : 0;

// Total entrega (lo que se guarda en senia_usd del registro de venta)
$senia_usd = round($senia_monto_usd + $anticipo_usd_in, 2);

/* Info financiación (cuota se almacenará en USD, pero se calcula en ARS en el front) */
$cantidad_cuotas    = post_int('cantidad_cuotas');
$valor_cuota_usd    = post_num('valor_cuota_usd') ?? post_num('cuota_mensual_usd') ?? 0;
$fecha_inicio_cobro = post_val('fecha_inicio_cobro') ?: $fecha_venta;

/* Tasas */
$tna_mensual_in     = post_num('tna_mensual');
$tna_anual_in       = post_num('tna_anual');
$interes_mensual_in = post_num('interes_mensual');

if ($tna_mensual_in !== null && $tna_mensual_in > 0) {
  $interes_mensual = (float)$tna_mensual_in;
  $tna_anual       = (float)($tna_mensual_in * 12.0);
} elseif ($tna_anual_in !== null && $tna_anual_in > 0) {
  $tna_anual       = (float)$tna_anual_in;
  $interes_mensual = (float)($tna_anual_in / 12.0);
} else {
  $interes_mensual = (float)($interes_mensual_in ?? 0);
  $tna_anual       = $interes_mensual > 0 ? ($interes_mensual * 12.0) : 0.0;
}

/* Plan desde front (opcional) */
$cuotas_json = post_val('cuotas_json');

/* Validaciones mínimas */
if (!$id_vehiculo || !$id_cliente) {
  $_SESSION['flash_error'] = 'Faltan datos de cliente o vehículo.';
  redirect('venta_registrar.php'.($id_venta ? ('?id='.$id_venta) : ''));
}

/* =========================
   CUOTAS con venta_cuotas
   ========================= */
function cuotas_delete_by_venta(mysqli $conn, $venta_id){
  $del = $conn->prepare("DELETE FROM venta_cuotas WHERE id_venta=?");
  $del->bind_param('i', $venta_id);
  $del->execute();
  $del->close();
}
function cuotas_insert(mysqli $conn, $venta_id, $nro, $venc_ymd, $monto_usd, $estado = 'Pendiente'){
  $sql = "INSERT INTO venta_cuotas (id_venta, numero_cuota, fecha_vencimiento, monto_usd, estado)
          VALUES (?,?,?,?,?)";
  $ins = $conn->prepare($sql);
  $ins->bind_param('iisds', $venta_id, $nro, $venc_ymd, $monto_usd, $estado);
  $ins->execute();
  $ins->close();
}
function regenerar_cuotas_fijas(mysqli $conn, $venta_id, $fecha_inicio, $cantidad, $monto_cuota_usd) {
  cuotas_delete_by_venta($conn, $venta_id);
  if ($cantidad <= 0 || $monto_cuota_usd <= 0) return;

  $dt = DateTime::createFromFormat('Y-m-d', $fecha_inicio);
  if (!$dt) $dt = new DateTime();

  for ($i = 1; $i <= $cantidad; $i++) {
    $vto = clone $dt;
    if ($i > 1) { $vto->modify('+' . ($i - 1) . ' month'); }
    cuotas_insert($conn, $venta_id, $i, $vto->format('Y-m-d'), (float)$monto_cuota_usd, 'Pendiente');
  }
}
function regenerar_cuotas_desde_json(mysqli $conn, $venta_id, array $cuotas) {
  cuotas_delete_by_venta($conn, $venta_id);
  foreach ($cuotas as $q) {
    $nro = (int)($q['nro'] ?? 0);
    $vto = (string)($q['vencimiento'] ?? '');
    $mn  = (float)($q['monto_usd'] ?? 0);
    if ($nro <= 0 || $vto === '' || $mn <= 0) continue;
    cuotas_insert($conn, $venta_id, $nro, $vto, $mn, 'Pendiente');
  }
}

/* === ARS vigente + completar USD con cotización === */
if ($precio_final_ars > 0 && ($precio_final_usd <= 0) && $cotizacion > 0) {
  $precio_final_usd = $precio_final_ars / $cotizacion;
}
if ($precio_final_usd > 0 && ($precio_final_ars <= 0) && $cotizacion > 0) {
  $precio_final_ars = $precio_final_usd * $cotizacion;
}
$precio_final_usd = $precio_final_usd > 0 ? round($precio_final_usd, 2) : 0.00;
$precio_final_ars = $precio_final_ars > 0 ? round($precio_final_ars, 2) : 0.00;

/* Asegurar columnas (idempotente) */
ensure_column($conn, 'ventas', 'precio_final_ars', 'DECIMAL(12,2) NULL');
ensure_column($conn, 'ventas', 'cotizacion_dolar_venta', 'DECIMAL(10,2) NULL');

/* =========================
   UPDATE DE VENTA EXISTENTE
   ========================= */
if ($id_venta > 0) {
  $sql = "UPDATE ventas 
             SET id_vehiculo=?, id_cliente=?, fecha_venta=?, forma_pago=?,
                 precio_final_usd=?, precio_final_ars=?, cotizacion_dolar_venta=?, senia_usd=?
           WHERE id_venta=?";
  $st = $conn->prepare($sql);
  $st->bind_param('iissdddii',
    $id_vehiculo, $id_cliente, $fecha_venta, $forma_pago,
    $precio_final_usd, $precio_final_ars, $cotizacion, $senia_usd,
    $id_venta
  );
  $st->execute();
  $st->close();
  $venta_id = $id_venta;

  if ($forma_pago === 'Cuotas') {
    ensure_ventas_financieras($conn);

    $st = $conn->prepare("UPDATE ventas SET cantidad_cuotas=?, interes_mensual=?, tna=?, valor_cuota_usd=? WHERE id_venta=?");
    $st->bind_param('idddi', $cantidad_cuotas, $interes_mensual, $tna_anual, $valor_cuota_usd, $venta_id);
    $st->execute();
    $st->close();

    if ($cuotas_json !== '') {
      $data = json_decode($cuotas_json, true);
      if (is_array($data) && !empty($data['cuotas'])) {
        regenerar_cuotas_desde_json($conn, $venta_id, $data['cuotas']);
      } else {
        regenerar_cuotas_fijas($conn, $venta_id, $fecha_inicio_cobro, $cantidad_cuotas, $valor_cuota_usd);
      }
    } else {
      regenerar_cuotas_fijas($conn, $venta_id, $fecha_inicio_cobro, $cantidad_cuotas, $valor_cuota_usd);
    }
  }

  $_SESSION['flash_ok'] = 'Venta actualizada correctamente.';
  redirect('venta_detalle.php?id=' . $venta_id);
  exit;
}

/* =========================
   NUEVA VENTA
   ========================= */
$sql = "INSERT INTO ventas (id_vehiculo, id_cliente, fecha_venta, forma_pago,
                            precio_final_usd, precio_final_ars, cotizacion_dolar_venta, senia_usd, estado_venta)
        VALUES (?,?,?,?,?,?,?,?, 'En curso')";
$st = $conn->prepare($sql);
$st->bind_param('iissdddi',
  $id_vehiculo, $id_cliente, $fecha_venta, $forma_pago,
  $precio_final_usd, $precio_final_ars, $cotizacion, $senia_usd
);
$st->execute();
$venta_id = $st->insert_id;
$st->close();

/* Si es en cuotas, guardar info y crear cuotas */
if ($forma_pago === 'Cuotas') {
  ensure_ventas_financieras($conn);

  $u = $conn->prepare("UPDATE ventas SET cantidad_cuotas=?, interes_mensual=?, tna=?, valor_cuota_usd=? WHERE id_venta=?");
  $u->bind_param('idddi', $cantidad_cuotas, $interes_mensual, $tna_anual, $valor_cuota_usd, $venta_id);
  $u->execute();
  $u->close();

  if ($cuotas_json !== '') {
    $data = json_decode($cuotas_json, true);
    if (is_array($data) && !empty($data['cuotas'])) {
      regenerar_cuotas_desde_json($conn, $venta_id, $data['cuotas']);
    } else {
      regenerar_cuotas_fijas($conn, $venta_id, $fecha_inicio_cobro, $cantidad_cuotas, $valor_cuota_usd);
    }
  } else {
    regenerar_cuotas_fijas($conn, $venta_id, $fecha_inicio_cobro, $cantidad_cuotas, $valor_cuota_usd);
  }
}

/* Cambiar estado del vehículo a “Vendido” */
$ve = $conn->prepare("UPDATE vehiculos SET estado='Vendido' WHERE id_vehiculo=?");
$ve->bind_param('i', $id_vehiculo);
$ve->execute();
$ve->close();

$_SESSION['flash_ok'] = 'Venta registrada correctamente.';
redirect('venta_detalle.php?id=' . $venta_id . '&new=1');
