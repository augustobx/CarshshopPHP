<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { die('Acceso denegado'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int)($_POST['id_consignacion_agencia'] ?? 0);
  if ($id <= 0) { header('Location: consignaciones.php?err=sel'); exit; }

  $conn->begin_transaction();
  try {
    // Obtener vehículo
    $q = $conn->prepare("SELECT id_vehiculo FROM consignaciones_agencia WHERE id_consignacion_agencia=? AND estado='Activa'");
    $q->bind_param('i', $id); $q->execute();
    $res = $q->get_result(); 
    if (!$res->num_rows) throw new Exception('No encontrada/ya finalizada');
    $row = $res->fetch_assoc();
    $id_vehiculo = (int)$row['id_vehiculo'];

    // Finalizar
    $up1 = $conn->prepare("UPDATE consignaciones_agencia SET estado='Finalizada', fecha_fin=NOW() WHERE id_consignacion_agencia=?");
    $up1->bind_param('i', $id); if (!$up1->execute()) throw new Exception('No se pudo cerrar');

    // Devolver a stock (si no está vendido)
    $up2 = $conn->prepare("UPDATE vehiculos SET estado='Listo para Venta' WHERE id_vehiculo=? AND estado<>'Vendido'");
    $up2->bind_param('i', $id_vehiculo); $up2->execute();

    $conn->commit();
    header('Location: consignaciones.php?ok=2'); exit;
  } catch(Exception $e) {
    $conn->rollback();
    header('Location: consignaciones.php?err='.urlencode($e->getMessage())); exit;
  }
}
die('Método no permitido');
