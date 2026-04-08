<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

// Se añade `nombre_concesionaria` a la consulta
$sql = "SELECT id_vendedor_ext, nombre_completo, nombre_concesionaria, dni, telefono FROM vendedores_externos ORDER BY nombre_completo ASC";
$result = $conn->query($sql);

include '../../includes/header.php';
?>
<div class="page-header">
    <h1><i class="fa-solid fa-users-line"></i> Vendedores Externos</h1>
    <a href="vendedor_externo_agregar.php" class="btn btn-primary"><i class="fa-solid fa-user-plus"></i> Agregar Vendedor</a>
</div>
<div class="data-container">
    <table class="data-table system-table striped align-middle">
        <thead>
            <tr>
                <th>Nombre Completo</th>
                <th>Concesionaria</th>
                <th>DNI</th>
                <th>Teléfono</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while($vendedor = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($vendedor['nombre_completo']); ?></td>
                        <td><?php echo htmlspecialchars($vendedor['nombre_concesionaria'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($vendedor['dni']); ?></td>
                        <td><?php echo htmlspecialchars($vendedor['telefono']); ?></td>
                        <td>
                            <a href="vendedor_externo_editar.php?id=<?php echo $vendedor['id_vendedor_ext']; ?>" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pencil"></i> Editar Ficha</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No hay vendedores externos registrados.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php 
$conn->close();
include '../../includes/footer.php'; 
?>