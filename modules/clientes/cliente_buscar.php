<?php
// modules/clientes/cliente_buscar.php
header('Content-Type: application/json; charset=utf-8');

require_once '../../config/db.php';

if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode([]);
    exit();
}

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
if ($q === '') {
    echo json_encode([]);
    exit();
}

$like = '%' . $q . '%';

// Usamos nombre_completo y dni porque es lo que consume tu JS
$sql = "SELECT id_cliente, nombre_completo, dni
        FROM clientes
        WHERE nombre_completo LIKE ?
           OR dni LIKE ?
        ORDER BY id_cliente DESC
        LIMIT 15";

$stmt = $conn->prepare($sql);
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$res = $stmt->get_result();

$out = [];
while ($row = $res->fetch_assoc()) {
    $out[] = [
        'id_cliente'      => (int)$row['id_cliente'],
        'nombre_completo' => (string)$row['nombre_completo'],
        'dni'             => (string)$row['dni'],
    ];
}
$stmt->close();

echo json_encode($out, JSON_UNESCAPED_UNICODE);
