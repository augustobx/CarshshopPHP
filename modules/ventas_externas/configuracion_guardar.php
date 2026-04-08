<?php
require '../../config/db.php';

// Seguridad: Verificar si el usuario es Admin
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'Admin') {
    die("Acceso denegado.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevo_valor_dolar = (float)($_POST['dolar_blue'] ?? 0);

    if ($nuevo_valor_dolar > 0) {
        $clave = 'dolar_blue';
        
        // Usamos un UPDATE porque el registro ya existe
        $sql = "UPDATE configuracion SET valor = ? WHERE clave = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ds", $nuevo_valor_dolar, $clave);

        if ($stmt->execute()) {
            // Redirigir con mensaje de éxito
            header('Location: configuracion.php?status=success');
        } else {
            // Manejo de error
            echo "Error al actualizar el valor.";
        }
        $stmt->close();
    } else {
        echo "El valor ingresado no es válido.";
    }
    $conn->close();
} else {
    header('Location: configuracion.php');
}
exit();
?>