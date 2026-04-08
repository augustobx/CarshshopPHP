<?php
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id_usuario'])) {
  header('Content-Type: application/json');
  echo json_encode(['status' => 'error', 'message' => 'No autorizado.']);
  exit();
}
// Este archivo asume que la sesión ya está validada por la página que lo llama.

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_vehiculo = (int)$_POST['id_vehiculo'];
    $descripcion = trim($_POST['descripcion_tarea']);

    if ($id_vehiculo > 0 && !empty($descripcion)) {
        $sql = "INSERT INTO tareas (id_vehiculo, descripcion) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $id_vehiculo, $descripcion);
        
        if ($stmt->execute()) {
            // Éxito
            echo json_encode(['status' => 'success', 'id_tarea' => $stmt->insert_id]);
        } else {
            // Error
            echo json_encode(['status' => 'error', 'message' => 'Error al guardar la tarea.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Datos incompletos.']);
    }
    $conn->close();
}
?>