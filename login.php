<?php
session_start();
// Si ya hay una sesión activa, redirigir al dashboard
if (isset($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso - Sistema de Agencia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page-body">
    <div class="login-wrapper">
        <div class="login-container">
            <div class="login-header">
                <div class="login-icon">
                    <i class="fa-solid fa-car-side"></i>
                </div>
                <h2>Bienvenido</h2>
                <p>Ingresa tus credenciales para continuar</p>
            </div>
            
            <form action="auth_process.php" method="POST" class="login-form">
                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="admin@ejemplo.com" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
                </div>
                <button type="submit" class="login-btn">
                    <i class="fa-solid fa-arrow-right-to-bracket" style="margin-right: 8px;"></i> Ingresar al Sistema
                </button>
            </form>

            <?php
            // Mostrar mensaje de error si existe
            if (isset($_GET['error'])) {
                echo '<div class="login-error"><i class="fa-solid fa-circle-exclamation" style="margin-right: 6px;"></i> Email o contraseña incorrectos.</div>';
            }
            ?>
        </div>
    </div>
</body>
</html>