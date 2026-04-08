<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'Admin') { die("Acceso denegado."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $_POST['id_usuario'];
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $rol = $_POST['rol'];
    $password_plana = $_POST['password'];

    // Lógica para la contraseña: solo se actualiza si el campo no está vacío
    if (!empty($password_plana)) {
        $password_hash = password_hash($password_plana, PASSWORD_DEFAULT);
        $sql = "UPDATE usuarios SET nombre = ?, email = ?, rol = ?, password = ? WHERE id_usuario = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $nombre, $email, $rol, $password_hash, $id_usuario);
    } else {
        $sql = "UPDATE usuarios SET nombre = ?, email = ?, rol = ? WHERE id_usuario = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $nombre, $email, $rol, $id_usuario);
    }

    if ($stmt->execute()) {
        header('Location: usuarios.php');
    } else {
        echo "Error al actualizar el usuario: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();
}
?>