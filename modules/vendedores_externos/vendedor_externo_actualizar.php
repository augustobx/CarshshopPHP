<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { die("Acceso denegado."); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sql = "UPDATE vendedores_externos SET nombre_completo = ?, nombre_concesionaria = ?, dni = ?, telefono = ?, email_contacto = ?, direccion = ? WHERE id_vendedor_ext = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $_POST['nombre_completo'], $_POST['nombre_concesionaria'], $_POST['dni'], $_POST['telefono'], $_POST['email_contacto'], $_POST['direccion'], $_POST['id_vendedor_ext']);
    if ($stmt->execute()) { header('Location: vendedores_externos.php'); } else { echo "Error: " . $stmt->error; }
    $stmt->close(); $conn->close();
}
?>