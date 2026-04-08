<?php
require_once __DIR__ . '/../../config/db.php';
if (!isset($_SESSION['id_usuario'])) {
  header('Content-Type: application/json');
  echo json_encode(['status' => 'error', 'message' => 'No autorizado.']);
  exit();
}
header('Content-Type: application/json');

$id_vehiculo = (int)($_GET['id_vehiculo'] ?? 0);

if ($id_vehiculo > 0) {
    // Primero, obtenemos todas las tareas
    $sql_tareas = "SELECT id_tarea, descripcion, estado_tarea FROM tareas WHERE id_vehiculo = ? ORDER BY fecha_creacion DESC";
    $stmt_tareas = $conn->prepare($sql_tareas);
    $stmt_tareas->bind_param("i", $id_vehiculo);
    $stmt_tareas->execute();
    $result_tareas = $stmt_tareas->get_result();
    $tareas = $result_tareas->fetch_all(MYSQLI_ASSOC);
    $stmt_tareas->close();

    // Luego, para cada tarea, obtenemos sus gastos
    foreach ($tareas as $key => $tarea) {
        $id_tarea = $tarea['id_tarea'];
        $sql_gastos = "SELECT id_gasto, descripcion, monto_ars, monto_usd FROM gastos WHERE id_tarea = ?";
        $stmt_gastos = $conn->prepare($sql_gastos);
        $stmt_gastos->bind_param("i", $id_tarea);
        $stmt_gastos->execute();
        $result_gastos = $stmt_gastos->get_result();
        $gastos = $result_gastos->fetch_all(MYSQLI_ASSOC);
        
        // Añadimos los gastos al array de la tarea
        $tareas[$key]['gastos'] = $gastos;
        $stmt_gastos->close();
    }

    echo json_encode($tareas);
}
$conn->close();
?>