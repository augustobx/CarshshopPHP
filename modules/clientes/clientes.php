<?php
require '../../config/db.php';

// Seguridad: Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../login.php');
    exit();
}

// Obtener todos los clientes
$sql = "SELECT id_cliente, nombre_completo, dni, telefono, email FROM clientes ORDER BY nombre_completo ASC";
$result = $conn->query($sql);

include '../../includes/header.php';
?>

<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
    <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-users text-indigo"></i> Gestión de Clientes</h1>
    <a href="cliente_agregar.php" class="btn-v3-primary"><i class="fa-solid fa-user-plus"></i> Agregar Cliente</a>
</div>

<div class="bento-card" style="padding: 24px;">
    <div class="table-responsive" style="overflow:auto; border-radius:12px; border:1px solid transparent;">
        <table class="table system-table align-middle mb-0">
        <thead>
            <tr>
                <th>Nombre Completo</th>
                <th>DNI</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($cliente = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cliente['nombre_completo']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['dni']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['telefono']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                        <td>
                            <a href="cliente_editar.php?id=<?php echo $cliente['id_cliente']; ?>" class="btn-v3-primary" style="padding: 6px 12px; font-size: 13px;"><i class="fa-solid fa-pencil"></i> Editar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No hay clientes registrados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php 
$conn->close();
include '../../includes/footer.php'; 
?>