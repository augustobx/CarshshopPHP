<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { die('Acceso denegado'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id_vehiculo = (int)($_POST['id_vehiculo'] ?? 0);
  $id_cliente = (int)($_POST['id_cliente'] ?? 0);
  $precio_minimo_usd = (float)($_POST['precio_minimo_usd'] ?? 0);
  $comision_porcentaje = (float)($_POST['comision_porcentaje'] ?? 0);
  $primer_pago_usd = (float)($_POST['primer_pago_usd'] ?? 0);

  if ($id_vehiculo <= 0 || $id_cliente <= 0 || $precio_minimo_usd <= 0) {
    header('Location: consignacion_nueva.php?err=datos'); exit;
  }

  $conn->begin_transaction();
  try {
    // Validar que el vehículo NO tenga consignación activa en ninguna tabla
    $q1 = $conn->prepare("SELECT 1 FROM consignaciones WHERE id_vehiculo=? AND estado_consignacion='Activa' LIMIT 1");
    $q1->bind_param('i', $id_vehiculo); $q1->execute(); $q1->store_result();
    if ($q1->num_rows) throw new Exception('El vehículo ya está en Ventas Externas (consignación activa).');

    $q2 = $conn->prepare("SELECT 1 FROM consignaciones_agencia WHERE id_vehiculo=? AND estado='Activa' LIMIT 1");
    $q2->bind_param('i', $id_vehiculo); $q2->execute(); $q2->store_result();
    if ($q2->num_rows) throw new Exception('El vehículo ya tiene una consignación activa en la agencia.');

    // Crear consignación de agencia
    $ins = $conn->prepare("INSERT INTO consignaciones_agencia (id_vehiculo,id_cliente,precio_minimo_usd,comision_porcentaje) VALUES (?,?,?,?)");
    $ins->bind_param('iidd', $id_vehiculo, $id_cliente, $precio_minimo_usd, $comision_porcentaje);
    if (!$ins->execute()) throw new Exception('No se pudo crear la consignación');
    $id_cag = $ins->insert_id;

    // Estado del vehículo: En Consignación
    $up = $conn->prepare("UPDATE vehiculos SET estado='En Consignación' WHERE id_vehiculo=?");
    $up->bind_param('i', $id_vehiculo);
    if (!$up->execute()) throw new Exception('No se pudo actualizar el estado del vehículo');

    // Primer pago (opcional)
    if ($primer_pago_usd > 0) {
      $pp = $conn->prepare("INSERT INTO consignacion_agencia_pagos (id_consignacion_agencia, monto_pago_usd, comentario) VALUES (?,?,?)");
      $cmt = 'Primer pago';
      $pp->bind_param('ids', $id_cag, $primer_pago_usd, $cmt);
      if (!$pp->execute()) throw new Exception('No se pudo registrar el primer pago');
    }

    $conn->commit();
    header('Location: consignaciones.php?ok=1'); exit;

  } catch(Exception $e) {
    $conn->rollback();
    header('Location: consignacion_nueva.php?err='.urlencode($e->getMessage())); exit;
  }
}
die('Método no permitido');
