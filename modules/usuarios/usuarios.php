<?php
require '../../config/db.php';

// SEGURIDAD: Solo los administradores pueden acceder a esta página.
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'Admin') {
    header('Location: index.php');
    exit();
}

// Obtener todos los usuarios
$sql = "SELECT id_usuario, nombre, email, rol FROM usuarios ORDER BY nombre ASC";
$result = $conn->query($sql);

include '../../includes/header.php';

?>

<div class="page-header">
    <h1><i class="fa-solid fa-users-cog"></i> Administración de Usuarios</h1>
    <a href="usuario_agregar.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Agregar Usuario</a>
</div>

<div class="data-container">
    <table class="data-table system-table striped align-middle">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($usuario = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['rol']); ?></td>
                        <td>
                            <a href="usuario_editar.php?id=<?php echo $usuario['id_usuario']; ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-folder-open"></i> Abrir Ficha</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4">No hay usuarios registrados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php 
$conn->close();
include '../../includes/footer.php'; 
?>