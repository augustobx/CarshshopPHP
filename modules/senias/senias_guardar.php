<?php
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

function val($k){ return isset($_POST[$k]) ? trim((string)$_POST[$k]) : ''; }
function fnum($k){ $v=str_replace(',','.',val($k)); return ($v===''?0:(float)$v); }

$id_vehiculo = (int)($_POST['id_vehiculo'] ?? 0);
$id_cliente  = (int)($_POST['id_cliente'] ?? 0);

/* El form puede mandar 'fecha_senia'; la tabla usa 'fecha' */
$fecha = val('fecha_senia');
if ($fecha === '') $fecha = val('fecha');
if ($fecha === '') $fecha = date('Y-m-d');

$monto_ars = fnum('monto_ars');
$monto_usd = fnum('monto_usd');

/* El form puede mandar 'cotizacion'; la tabla usa 'cotizacion_usada' */
$cotiz = fnum('cotizacion');
if ($cotiz <= 0) $cotiz = fnum('cotizacion_usada');

$comentario = val('comentario');

if ($id_vehiculo<=0 || $id_cliente<=0) {
  $_SESSION['flash_error']='Datos inválidos.';
  header("Location: ../vehiculos/vehiculo_editar.php?id=".$id_vehiculo."#senias");
  exit();
}

/* Normalizo montos con la cotización si falta uno */
if ($monto_ars<=0 && $monto_usd>0 && $cotiz>0) $monto_ars = $monto_usd*$cotiz;
if ($monto_usd<=0 && $monto_ars>0 && $cotiz>0) $monto_usd = $monto_ars/$cotiz;

/* INSERT con nombres REALES de columnas */
$ins = $conn->prepare("
  INSERT INTO senias
    (id_vehiculo, id_cliente, fecha, monto_ars, monto_usd, cotizacion_usada, estado, comentario)
  VALUES
    (?,?,?,?,?,?, 'Activa', ?)
");
$ins->bind_param(
  'iisddds',
  $id_vehiculo,     // i
  $id_cliente,      // i
  $fecha,           // s
  $monto_ars,       // d
  $monto_usd,       // d
  $cotiz,           // d
  $comentario       // s
);
$ins->execute();
$ins->close();

/* Al crear seña → marcar vehículo como “Señado” */
$u = $conn->prepare("UPDATE vehiculos SET estado='Señado' WHERE id_vehiculo=?");
$u->bind_param('i',$id_vehiculo);
$u->execute();
$u->close();

$_SESSION['flash_ok']='Seña registrada.';
header("Location: ../vehiculos/vehiculo_editar.php?id=".$id_vehiculo."#senias");
