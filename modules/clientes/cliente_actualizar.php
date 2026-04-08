<?php
require '../../config/db.php';

if (!isset($_SESSION['id_usuario'])) {
    die("Acceso denegado.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_cliente = $_POST['id_cliente'];
    $nombre = $_POST['nombre_completo'];
    $dni = $_POST['dni'];
    $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];
    $domicilio = $_POST['domicilio'];
    $comentarios = $_POST['comentarios'];

    $sql = "UPDATE clientes SET nombre_completo = ?, dni = ?, fecha_nacimiento = ?, telefono = ?, email = ?, domicilio = ?, comentarios = ? WHERE id_cliente = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssi", $nombre, $dni, $fecha_nacimiento, $telefono, $email, $domicilio, $comentarios, $id_cliente);

    if ($stmt->execute()) {
        header('Location: clientes.php?status=updated');
    } else {
        // En un entorno de producción, aquí se registraría el error en un log.
        die("Error al actualizar el cliente. Por favor, contacte a soporte.");
    }
    $stmt->close();
    $conn->close();
} else {
    header('Location: clientes.php');
}
exit();
?>