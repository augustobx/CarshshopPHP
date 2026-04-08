<?php
require '../../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado.']);
    exit();
}

$id_consignacion = (int)($_GET['id_consignacion'] ?? 0);

if ($id_consignacion > 0) {
    $sql = "SELECT monto_pago_usd, fecha_pago, comentario FROM consignacion_pagos WHERE id_consignacion = ? ORDER BY fecha_pago ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_consignacion);
    $stmt->execute();
    $pagos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    echo json_encode(['status' => 'success', 'pagos' => $pagos]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'ID de consignación no válido.']);
}
$conn->close();
?>