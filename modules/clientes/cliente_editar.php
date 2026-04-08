<?php
require '../../config/db.php';
// ... (código PHP inicial sin cambios) ...
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../login.php');
    exit();
}
$id_cliente = $_GET['id'] ?? 0;
if (!$id_cliente) {
    header('Location: clientes.php');
    exit();
}
$sql = "SELECT * FROM clientes WHERE id_cliente = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_cliente);
$stmt->execute();
$result = $stmt->get_result();
$cliente = $result->fetch_assoc();
$stmt->close();
if (!$cliente) {
    header('Location: clientes.php');
    exit();
}
// --- NUEVO: OBTENER HISTORIAL DE VENTAS DEL CLIENTE ---
$sql_historial = "SELECT 
                    v.fecha_venta, 
                    v.precio_final_usd, 
                    ve.marca, 
                    ve.modelo, 
                    ve.anio
                  FROM ventas v
                  JOIN vehiculos ve ON v.id_vehiculo = ve.id_vehiculo
                  WHERE v.id_cliente = ?
                  ORDER BY v.fecha_venta DESC";

$stmt_historial = $conn->prepare($sql_historial);
$stmt_historial->bind_param("i", $id_cliente);
$stmt_historial->execute();
$result_historial = $stmt_historial->get_result();
// --- FIN DEL NUEVO BLOQUE ---

include '../../includes/header.php';

?>
<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
    <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-folder-open text-indigo"></i> Carpeta de Cliente: <?php echo htmlspecialchars($cliente['nombre_completo']); ?></h1>
    <a href="clientes.php" class="btn-v3-link" style="padding: 10px 20px; font-weight: 600;"><i class="fa-solid fa-arrow-left"></i> Volver al Listado</a>
</div>
<div class="tab-container">
    <div class="tab-nav">
        <button class="tab-link active" data-tab="info"><i class="fa-solid fa-user"></i> Información Personal</button>
        <button class="tab-link" data-tab="documentos"><i class="fa-solid fa-file-alt"></i> Documentos</button>
        <button class="tab-link" data-tab="historial"><i class="fa-solid fa-history"></i> Historial</button>
    </div>
    <div class="tab-content">
        <div id="info" class="tab-pane active">
            <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
                <div class="b-header-line" style="margin-bottom: 20px;">
                    <h2 style="font-size: 1.25rem;"><i class="fa-solid fa-address-card text-emerald"></i> Datos del Cliente</h2>
                </div>
                <form action="cliente_actualizar.php" method="POST">
                    <input type="hidden" name="id_cliente" value="<?php echo $cliente['id_cliente']; ?>">
                    <div class="form-grid">
                        <div class="form-group"><label>Nombre Completo</label><input type="text" name="nombre_completo" value="<?php echo htmlspecialchars($cliente['nombre_completo'] ?? ''); ?>" required></div>
                        <div class="form-group"><label>DNI</label><input type="text" name="dni" value="<?php echo htmlspecialchars($cliente['dni'] ?? ''); ?>" required></div>
                        <div class="form-group"><label>Fecha de Nacimiento</label><input type="date" name="fecha_nacimiento" value="<?php echo htmlspecialchars($cliente['fecha_nacimiento'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Teléfono</label><input type="tel" name="telefono" value="<?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?>"></div>
                        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($cliente['email'] ?? ''); ?>"></div>
                    </div>
                    <div class="form-group"><label>Domicilio</label><textarea name="domicilio" rows="2"><?php echo htmlspecialchars($cliente['domicilio'] ?? ''); ?></textarea></div>
                    <div class="form-group"><label>Comentarios</label><textarea name="comentarios" rows="3"><?php echo htmlspecialchars($cliente['comentarios'] ?? ''); ?></textarea></div>
                    <div class="form-actions"><button type="submit" class="btn-v3-primary"><i class="fa-solid fa-save"></i> Guardar Cambios</button></div>
                </form>
            </div>
        </div>
        <div id="documentos" class="tab-pane">
            <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
                <div class="b-header-line" style="margin-bottom: 20px;">
                    <h2 style="font-size: 1.25rem;"><i class="fa-solid fa-file-invoice text-orange"></i> Gestión de Documentos</h2>
                </div>
                <div style="padding: 0;">
                    <form id="form-upload-documento" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="id_cliente" value="<?php echo $id_cliente; ?>">
                        <div class="form-group">
                            <label for="documento_cliente">Subir nuevo documento (PDF, JPG, PNG)</label>
                            <input type="file" id="documento_cliente" name="documento_cliente" required style="border-radius: 12px; border: 1px dashed #cbd5e1; padding: 12px; background: #f8fafc; cursor: pointer;">
                        </div>
                        <div class="form-actions">
                            <button type="submit" id="btn-subir-documento" class="btn-v3-primary"><i class="fa-solid fa-upload"></i> Subir Archivo</button>
                        </div>
                    </form>
                </div>
            </div>
            <h4>Documentos Subidos</h4>
            <div id="lista-documentos" class="document-list"></div>
        </div>
        <div id="historial" class="tab-pane">
            <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
                <div class="b-header-line" style="margin-bottom: 20px;">
                    <h2 style="font-size: 1.25rem;"><i class="fa-solid fa-clock-rotate-left text-purple"></i> Historial de Actividad</h2>
                </div>
                <div class="timeline">
                    <?php if ($result_historial->num_rows > 0): ?>
                        <?php while ($evento = $result_historial->fetch_assoc()): ?>
                            <div class="timeline-item">
                                <div class="timeline-icon">
                                    <i class="fa-solid fa-car"></i>
                                </div>
                                <div class="timeline-content">
                                    <span class="timeline-date"><?php echo date("d/m/Y", strtotime($evento['fecha_venta'])); ?></span>
                                    <h4>Compra de Vehículo</h4>
                                    <p>
                                        Adquirió el vehículo <strong><?php echo htmlspecialchars($evento['marca'] . ' ' . $evento['modelo'] . ' (' . $evento['anio'] . ')'); ?></strong>.
                                    </p>
                                    <p class="timeline-price">
                                        Monto de la operación: <strong>U$S <?php echo number_format($evento['precio_final_usd'], 2); ?></strong>
                                    </p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>Este cliente aún no tiene historial de compras registrado.</p>
                    <?php endif; ?>
                    <?php $stmt_historial->close(); ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php 
include '../../includes/footer.php'; 
?>