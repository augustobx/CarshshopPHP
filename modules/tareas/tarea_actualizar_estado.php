<?php
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id_usuario'])) {
  header('Content-Type: application/json');
  echo json_encode(['status' => 'error', 'message' => 'No autorizado.']);
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tarea = (int)$_POST['id_tarea'];
    $nuevo_estado = $_POST['estado'];

    if ($id_tarea > 0 && ($nuevo_estado == 'Pendiente' || $nuevo_estado == 'Finalizada')) {
        $sql = "UPDATE tareas SET estado_tarea = ? WHERE id_tarea = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $nuevo_estado, $id_tarea);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al actualizar.']);
        }
        $stmt->close();
    }
    $conn->close();
}
?>