<?php
require_once __DIR__ . '/config/db.php';
header('Content-Type: application/json');

// Verificar autenticación
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_tarea = (int)($_POST['id_tarea'] ?? 0);
    $descripcion_gasto = trim($_POST['descripcion_gasto'] ?? '');
    $monto_ars = (float)($_POST['monto_ars'] ?? 0);

    // Obtener el valor del dólar blue
    $dolar_blue = (float)get_config_value($conn, 'dolar_blue');
    if ($dolar_blue <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'El valor del Dólar Blue no está configurado o es inválido.']);
        exit();
    }

    // Calcular monto en USD
    $monto_usd = $monto_ars / $dolar_blue;

    if ($id_tarea > 0 && !empty($descripcion_gasto) && $monto_ars > 0) {
        $sql = "INSERT INTO gastos (id_tarea, descripcion, monto_ars, monto_usd, fecha_gasto) VALUES (?, ?, ?, ?, CURDATE())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isdd", $id_tarea, $descripcion_gasto, $monto_ars, $monto_usd);

        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error al guardar el gasto.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Datos incompletos.']);
    }
    $conn->close();
}
?>