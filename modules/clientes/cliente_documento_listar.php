<?php
require '../../config/db.php';
header('Content-Type: application/json');

$id_cliente = (int)($_GET['id_cliente'] ?? 0);
if ($id_cliente > 0) {
    $sql = "SELECT nombre_archivo, path_archivo, fecha_subida FROM cliente_documentos WHERE id_cliente = ? ORDER BY fecha_subida DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $documentos = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    echo json_encode($documentos);
}
?>