<?php
require '../config/db.php'; // Subimos un nivel
header('Content-Type: application/json');

// Obtenemos los datos enviados por la PWA
$data = json_decode(file_get_contents('php://input'), true);

$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (empty($email) || empty($password)) {
    echo json_encode(['status' => 'error', 'message' => 'Email y contraseña son requeridos.']);
    exit();
}

// Buscamos al usuario por email
$sql = "SELECT id_usuario, nombre, password, rol FROM usuarios WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    // Verificamos la contraseña y el rol
    if (password_verify($password, $user['password']) && ($user['rol'] == 'Vendedor' || $user['rol'] == 'Admin')) {
        // En una app real, aquí se generaría un token JWT.
        // Para simplicidad, solo confirmamos el éxito.
        echo json_encode([
            'status' => 'success',
            'message' => 'Login exitoso.',
            'usuario' => [
                'id' => $user['id_usuario'],
                'nombre' => $user['nombre']
            ]
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Credenciales incorrectas.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Usuario no encontrado.']);
}

$stmt->close();
$conn->close();
?>