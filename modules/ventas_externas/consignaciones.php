<?php
require '../../config/db.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../login.php');
    exit();
}

// --- LÓGICA DE FILTROS ---
$filtro_vendedor = $_GET['vendedor'] ?? '';

// Obtener la lista de todos los vendedores externos para el dropdown del filtro
$sql_vendedores = "SELECT id_vendedor_ext, nombre_completo FROM vendedores_externos ORDER BY nombre_completo ASC";
$result_vendedores = $conn->query($sql_vendedores);


// --- CONSULTA PRINCIPAL MODIFICADA PARA FILTRAR ---
$params = [];
$param_types = '';

$sql = "SELECT 
            c.id_consignacion,
            c.fecha_asignacion,
            v.id_vehiculo,
            v.marca,
            v.modelo,
            v.anio,
            v.patente,
            ve.nombre_completo AS vendedor_nombre
        FROM consignaciones c
        JOIN vehiculos v ON c.id_vehiculo = v.id_vehiculo
        JOIN vendedores_externos ve ON c.id_vendedor_ext = ve.id_vendedor_ext
        WHERE c.estado_consignacion = 'Activa'";

if (!empty($filtro_vendedor)) {
    $sql .= " AND ve.id_vendedor_ext = ?";
    $params[] = $filtro_vendedor;
    $param_types .= 'i';
}

$sql .= " ORDER BY c.fecha_asignacion DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

include '../../includes/header.php';

?>

<div class="page-header">
    <h1><i class="fa-solid fa-building"></i> Ventas Externas</h1>
    <a href="consignacion_nueva.php" class="btn btn-primary">
        <i class="fa-solid fa-plus"></i> Nueva Asignación
    </a>
</div>


<div class="filters-container">
    <form action="consignaciones.php" method="GET" class="filter-form">
        <div class="filter-group">
            <label for="vendedor">Filtrar por Vendedor</label>
            <select name="vendedor" id="vendedor">
                <option value="">-- Todos los Vendedores --</option>
                <?php if ($result_vendedores->num_rows > 0): ?>
                    <?php while ($vendedor = $result_vendedores->fetch_assoc()): ?>
                        <option value="<?php echo $vendedor['id_vendedor_ext']; ?>" <?php if ($filtro_vendedor == $vendedor['id_vendedor_ext']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($vendedor['nombre_completo']); ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filtrar</button>
            <a href="consignaciones.php" class="btn btn-secondary">Limpiar</a>
        </div>
    </form>
</div>

<div class="data-container">
    <table class="data-table system-table striped align-middle">
        <thead>
            <tr>
                <th>Vehículo</th>
                <th>Patente</th>
                <th>Asignado a</th>
                <th>Fecha de Asignación</th>
                <th style="width: 200px;">Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($item = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['marca'] . ' ' . $item['modelo'] . ' (' . $item['anio'] . ')'); ?></td>
                        <td><?php echo htmlspecialchars($item['patente']); ?></td>
                        <td><?php echo htmlspecialchars($item['vendedor_nombre']); ?></td>
                        <td><?php echo date("d/m/Y", strtotime($item['fecha_asignacion'])); ?></td>

                        <td class="action-buttons">
                            <a href="../vehiculos/vehiculo_editar.php?id=<?php echo $item['id_vehiculo']; ?>#consignacion" class="btn btn-primary btn-sm"><i class="fa-solid fa-folder-open"></i> Ver</a>
                            <form action="consignacion_finalizar.php" method="POST" onsubmit="return confirm('¿Estás seguro de que quieres finalizar esta consignación y devolver el vehículo al stock?');">
                                <input type="hidden" name="id_consignacion" value="<?php echo $item['id_consignacion']; ?>">
                                <button type="submit" class="btn btn-secondary btn-sm">Finalizar</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No hay vehículos en consignación que coincidan con los filtros.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
$conn->close();
include '../../includes/footer.php';
?>