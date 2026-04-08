<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'Admin') { die("Acceso denegado."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    $password_plana = $_POST['password'];
    $rol = $_POST['rol'];

    // HASHEAR LA CONTRASEÑA - ¡NUNCA GUARDAR CONTRASEÑAS EN TEXTO PLANO!
    $password_hash = password_hash($password_plana, PASSWORD_DEFAULT);

    $sql = "INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $nombre, $email, $password_hash, $rol);

    if ($stmt->execute()) {
        header('Location: usuarios.php');
    } else {
        echo "Error al guardar el usuario: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();
}
?>