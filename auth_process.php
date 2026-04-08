<?php
// auth_process.php
require 'config/db.php'; // La sesión ya se inicia en db.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Preparar la consulta para evitar inyección SQL
    $sql = "SELECT id_usuario, nombre, password, rol FROM usuarios WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verificar la contraseña hasheada
        if (password_verify($password, $user['password'])) {
            // Contraseña correcta -> Crear sesión
            $_SESSION['id_usuario'] = $user['id_usuario'];
            $_SESSION['nombre'] = $user['nombre'];
            $_SESSION['rol'] = $user['rol'];
            
            // Redirigir al dashboard
            header('Location: index.php');
            exit();
        }
    }
    
    // Si el email no existe o la contraseña es incorrecta
    header('Location: login.php?error=1');
    exit();
}
?>