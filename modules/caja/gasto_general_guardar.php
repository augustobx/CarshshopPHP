<?php
require_once __DIR__ . '/../../config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $descripcion_gasto = trim($_POST['descripcion_gasto'] ?? '');
    $monto_ars = (float)($_POST['monto_ars'] ?? 0);
    $fecha_gasto = trim($_POST['fecha_gasto'] ?? date('Y-m-d'));

    if (empty($fecha_gasto)) {
        $fecha_gasto = date('Y-m-d');
    }

    $dolar_blue = (float)get_config_value($conn, 'dolar_blue');
    if ($dolar_blue <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'El valor del Dólar Blue no está configurado o es inválido.']);
        exit();
    }

    $monto_usd = $monto_ars / $dolar_blue;

    if (!empty($descripcion_gasto) && $monto_ars > 0) {
        $sql = "INSERT INTO gastos (id_tarea, descripcion, monto_ars, monto_usd, fecha_gasto) VALUES (NULL, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdds", $descripcion_gasto, $monto_ars, $monto_usd, $fecha_gasto);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al guardar el gasto general.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Faltan datos obligatorios.']);
    }
    $conn->close();
}
?>
