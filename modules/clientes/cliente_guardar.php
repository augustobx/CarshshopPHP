<?php
require '../../config/db.php';

if (!isset($_SESSION['id_usuario'])) {
    die("Acceso denegado.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre     = $_POST['nombre_completo'] ?? '';
    $dni        = $_POST['dni'] ?? '';
    $telefono   = $_POST['telefono'] ?? '';
    $email      = $_POST['email'] ?? '';
    $domicilio  = $_POST['domicilio'] ?? '';
    $comentarios= $_POST['comentarios'] ?? '';

    // Normalizamos fecha (puede venir vacía)
    $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;

    $sql = "INSERT INTO clientes (nombre_completo, dni, fecha_nacimiento, telefono, email, domicilio, comentarios)
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    // 's' strings, 's' para fecha (enviada como string 'YYYY-MM-DD') o null con ->bind_param requiere trick:
    // Cuando puede ser NULL, usamos bind_param normal y seteamos null por referencia con type 's' igual.
    $stmt->bind_param("sssssss", $nombre, $dni, $fecha_nacimiento, $telefono, $email, $domicilio, $comentarios);

    if ($stmt->execute()) {
        header('Location: clientes.php?status=created');
    } else {
        echo "Error al guardar el cliente: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();
}
?>
