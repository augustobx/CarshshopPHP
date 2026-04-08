<?php
// ARCHIVO DE DEPURACIÓN: consignacion_agregar_pago.php
require '../../config/db.php';
header('Content-Type: application/json');

$response = ['status' => 'error'];

if (!isset($_SESSION['id_usuario'])) {
    $response['message'] = 'Acceso denegado.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response['debug_info'] = 'Recibida petición POST.';
    $response['post_data'] = $_POST;

    $id_consignacion = (int)($_POST['id_consignacion'] ?? 0);
    $monto_pago_usd = (float)($_POST['monto_pago_usd'] ?? 0);
    $comentario = $_POST['comentario'] ?? null;

    if ($id_consignacion > 0 && $monto_pago_usd > 0) {
        $response['debug_info'] .= ' Datos validados correctamente.';
        
        $sql = "INSERT INTO consignacion_pagos (id_consignacion, monto_pago_usd, comentario) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ids", $id_consignacion, $monto_pago_usd, $comentario);
        
        if ($stmt->execute()) {
            $response['status'] = 'success';
            $response['message'] = 'Pago guardado en la base de datos.';
        } else {
            $response['message'] = 'FALLO AL EJECUTAR LA CONSULTA SQL.';
            $response['sql_error'] = $stmt->error;
        }
        $stmt->close();
    } else {
        $response['message'] = 'Datos inválidos o incompletos recibidos.';
    }
} else {
    $response['message'] = 'El método no fue POST.';
}

$conn->close();
echo json_encode($response);
exit();
?>