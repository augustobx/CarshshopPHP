<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'Admin') { header('Location: index.php'); exit(); }

$id_usuario_vista = $_GET['id'] ?? 0;
if (!$id_usuario_vista) { header('Location: usuarios.php'); exit(); }

// Obtener datos del usuario
$sql_usuario = "SELECT * FROM usuarios WHERE id_usuario = ?";
$stmt_usuario = $conn->prepare($sql_usuario);
$stmt_usuario->bind_param("i", $id_usuario_vista);
$stmt_usuario->execute();
$usuario = $stmt_usuario->get_result()->fetch_assoc();
$stmt_usuario->close();
if (!$usuario) { header('Location: usuarios.php'); exit(); }

// Obtener historial de ventas del usuario
$sql_historial = "SELECT v.fecha_venta, v.precio_final_usd, ve.marca, ve.modelo, cl.nombre_completo AS cliente_nombre
                  FROM ventas v
                  JOIN vehiculos ve ON v.id_vehiculo = ve.id_vehiculo
                  JOIN clientes cl ON v.id_cliente = cl.id_cliente
                  WHERE v.id_vendedor_interno = ? ORDER BY v.fecha_venta DESC";
$stmt_historial = $conn->prepare($sql_historial);
$stmt_historial->bind_param("i", $id_usuario_vista);
$stmt_historial->execute();
$result_historial = $stmt_historial->get_result();

include '../../includes/header.php';
?>

<div class="page-header">
    <h1><i class="fa-solid fa-user-tag"></i> Ficha de Usuario: <?php echo htmlspecialchars($usuario['nombre']); ?></h1>
    <a href="usuarios.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Volver al Listado</a>
</div>

<div class="tab-container">
    <div class="tab-nav">
        <button class="tab-link active" data-tab="info">Información</button>
        <button class="tab-link" data-tab="historial">Historial de Actividad</button>
    </div>
    <div class="tab-content">
        <div id="info" class="tab-pane active">
            <form action="usuario_actualizar.php" method="POST">
                <input type="hidden" name="id_usuario" value="<?php echo $usuario['id_usuario']; ?>">
                <div class="form-grid">
                    <div class="form-group"><label>Nombre Completo</label><input type="text" name="nombre" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($usuario['email']); ?>" required></div>
                    <div class="form-group"><label>Rol</label>
                        <select name="rol" required>
                            <option value="Vendedor" <?php if($usuario['rol'] == 'Vendedor') echo 'selected'; ?>>Vendedor</option>
                            <option value="Admin" <?php if($usuario['rol'] == 'Admin') echo 'selected'; ?>>Admin</option>
                            <option value="RRHH" <?php if($usuario['rol'] == 'RRHH') echo 'selected'; ?>>RRHH</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Nueva Contraseña</label><input type="password" name="password" placeholder="Dejar en blanco para no cambiar"></div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Actualizar Usuario</button></div>
            </form>
        </div>
        <div id="historial" class="tab-pane">
            <div class="timeline">
                <?php if ($result_historial->num_rows > 0): ?>
                    <?php while($evento = $result_historial->fetch_assoc()): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon" style="background-color: #27ae60;"><i class="fa-solid fa-handshake"></i></div>
                            <div class="timeline-content">
                                <span class="timeline-date"><?php echo date("d/m/Y H:i", strtotime($evento['fecha_venta'])); ?></span>
                                <h4>Venta Realizada</h4>
                                <p>Registró la venta del vehículo <strong><?php echo htmlspecialchars($evento['marca'] . ' ' . $evento['modelo']); ?></strong> al cliente <strong><?php echo htmlspecialchars($evento['cliente_nombre']); ?></strong>.</p>
                                <p class="timeline-price">Monto: <strong>U$S <?php echo number_format($evento['precio_final_usd'], 2); ?></strong></p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>Este usuario no tiene actividad de ventas registrada.</p>
                <?php endif; $stmt_historial->close(); ?>
            </div>
        </div>
    </div>
</div>
<?php 
include '../../includes/footer.php'; 
?>