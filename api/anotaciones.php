<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json');

// Verificar autenticación
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // --- GUARDAR UNA NUEVA ANOTACIÓN ---
    $data = json_decode(file_get_contents('php://input'), true);
    $id_vehiculo = (int)($data['id_vehiculo'] ?? 0);
    $id_usuario = (int)($data['id_usuario'] ?? 0); // El ID del vendedor logueado
    $anotacion = trim($data['anotacion'] ?? '');

    if ($id_vehiculo > 0 && $id_usuario > 0 && !empty($anotacion)) {
        $sql = "INSERT INTO vehiculo_anotaciones (id_vehiculo, id_usuario, anotacion) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $id_vehiculo, $id_usuario, $anotacion);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Anotación guardada.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'No se pudo guardar la anotación.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Datos incompletos.']);
    }

} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // --- OBTENER ANOTACIONES DE UN VEHÍCULO ---
    $id_vehiculo = (int)($_GET['id_vehiculo'] ?? 0);
    if ($id_vehiculo > 0) {
        $sql = "SELECT a.anotacion, a.fecha_creacion, u.nombre AS vendedor_nombre 
                FROM vehiculo_anotaciones a
                JOIN usuarios u ON a.id_usuario = u.id_usuario
                WHERE a.id_vehiculo = ? ORDER BY a.fecha_creacion DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_vehiculo);
        $stmt->execute();
        $result = $stmt->get_result();
        $anotaciones = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['status' => 'success', 'anotaciones' => $anotaciones]);
        $stmt->close();
    }
}

$conn->close();
?>