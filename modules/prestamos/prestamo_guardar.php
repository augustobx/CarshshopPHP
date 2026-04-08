<?php
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

/* =========================
   CAPTURAR DATOS DEL FORM
   ========================= */
$id_cliente       = post_int('id_cliente');
$fecha_registro   = date('Y-m-d');
$cotizacion       = post_num('cotizacion_dolar_venta') ?? 0;

$monto_capital_ars = post_num('monto_capital_ars') ?? 0;
// Si el form manda el usd calculado:
$monto_capital_usd = post_num('monto_capital_usd') ?? 0;

if ($monto_capital_ars > 0 && $monto_capital_usd <= 0 && $cotizacion > 0) {
    $monto_capital_usd = $monto_capital_ars / $cotizacion;
}

/* Info financiación */
$cantidad_cuotas    = post_int('cantidad_cuotas') ?: 1;
// El valor_cuota_usd viaja hidden, pero lo podemos recalcular o confiar.
$valor_cuota_usd    = post_num('valor_cuota_usd') ?? 0;
$fecha_inicio_cobro = post_val('fecha_inicio_cobro') ?: date('Y-m-d');

/* Tasas */
$tna_anual_in       = post_num('tna_anual');
$interes_mensual_in = post_num('interes_mensual');

if ($interes_mensual_in !== null && $interes_mensual_in > 0) {
  $interes_mensual = (float)$interes_mensual_in;
  $tna_anual       = (float)($interes_mensual_in * 12.0);
} elseif ($tna_anual_in !== null && $tna_anual_in > 0) {
  $tna_anual       = (float)$tna_anual_in;
  $interes_mensual = (float)($tna_anual_in / 12.0);
} else {
  $interes_mensual = 0;
  $tna_anual       = 0;
}

/* Validaciones mínimas */
if (!$id_cliente || $monto_capital_ars <= 0) {
  $_SESSION['flash_error'] = 'Faltan datos de cliente o monto del capital a prestar.';
  redirect(BASE_URL . 'modules/prestamos/prestamo_registrar.php');
  exit;
}

/* =========================
   NUEVO PRESTAMO
   ========================= */
$sql = "INSERT INTO prestamos (id_cliente, monto_capital_usd, monto_capital_ars, cantidad_cuotas, interes_mensual, tna, valor_cuota_usd, fecha_creacion, estado)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'En curso')";
$st = $conn->prepare($sql);
$st->bind_param('iddiddds',
  $id_cliente,
  $monto_capital_usd,
  $monto_capital_ars,
  $cantidad_cuotas,
  $interes_mensual,
  $tna_anual,
  $valor_cuota_usd,
  $fecha_registro
);
$st->execute();
$id_prestamo = $st->insert_id;
$st->close();


/* =========================
   GENERAR CUOTAS
   ========================= */
function prestamo_cuotas_insert(mysqli $conn, $prestamo_id, $nro, $venc_ymd, $monto_usd, $estado = 'Pendiente'){
  $sql = "INSERT INTO prestamo_cuotas (id_prestamo, numero_cuota, fecha_vencimiento, monto_usd, estado)
          VALUES (?,?,?,?,?)";
  $ins = $conn->prepare($sql);
  $ins->bind_param('iisds', $prestamo_id, $nro, $venc_ymd, $monto_usd, $estado);
  $ins->execute();
  $ins->close();
}

$dt = DateTime::createFromFormat('Y-m-d', $fecha_inicio_cobro);
if (!$dt) $dt = new DateTime();

for ($i = 1; $i <= $cantidad_cuotas; $i++) {
  $vto = clone $dt;
  if ($i > 1) { 
      $vto->modify('+' . ($i - 1) . ' month'); 
  }
  prestamo_cuotas_insert($conn, $id_prestamo, $i, $vto->format('Y-m-d'), (float)$valor_cuota_usd, 'Pendiente');
}

$_SESSION['flash_ok'] = 'Préstamo generado y cuotas creadas correctamente.';
redirect(BASE_URL . 'modules/prestamos/index.php');
