<?php
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

$id_senia = (int)($_POST['id_senia'] ?? 0);
if ($id_senia<=0){
  $_SESSION['flash_error']='ID inválido.';
  header('Location: ../vehiculos/vehiculos.php'); exit();
}

/* Traer id_vehiculo de la seña */
$st = $conn->prepare("SELECT id_vehiculo FROM senias WHERE id_senia=? LIMIT 1");
$st->bind_param('i',$id_senia);
$st->execute();
$row = $st->get_result()->fetch_assoc();
$st->close();

if(!$row){
  $_SESSION['flash_error']='Seña no encontrada.';
  header('Location: ../vehiculos/vehiculos.php'); exit();
}

$id_vehiculo = (int)$row['id_vehiculo'];

/* Cancelar la seña */
$u = $conn->prepare("UPDATE senias SET estado='Cancelada' WHERE id_senia=?");
$u->bind_param('i',$id_senia);
$u->execute();
$u->close();

/* Si no quedan señas activas para el vehículo → volver a “Listo para Venta” */
$q = $conn->prepare("SELECT COUNT(*) c FROM senias WHERE id_vehiculo=? AND estado='Activa'");
$q->bind_param('i',$id_vehiculo);
$q->execute();
$c = (int)($q->get_result()->fetch_assoc()['c'] ?? 0);
$q->close();

if ($c===0){
  $v = $conn->prepare("UPDATE vehiculos SET estado='Listo para Venta' WHERE id_vehiculo=?");
  $v->bind_param('i',$id_vehiculo);
  $v->execute();
  $v->close();
}

$_SESSION['flash_ok']='Seña cancelada y vehículo liberado.';
header("Location: ../vehiculos/vehiculo_editar.php?id=".$id_vehiculo."#senias");
