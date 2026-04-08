<?php
require '../../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_vehiculo = (int)($_POST['id_vehiculo'] ?? 0);
    $nuevo_estado = $_POST['nuevo_estado'] ?? '';

    // Lista de estados válidos para evitar datos incorrectos
    $estados_validos = ['En Preparación', 'Listo para Venta', 'En Consignación', 'Vendido'];

    if ($id_vehiculo > 0 && in_array($nuevo_estado, $estados_validos)) {
        $sql = "UPDATE vehiculos SET estado = ? WHERE id_vehiculo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $nuevo_estado, $id_vehiculo);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'nuevo_estado' => $nuevo_estado]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al actualizar el estado.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Datos inválidos.']);
    }
    $conn->close();
}
?>