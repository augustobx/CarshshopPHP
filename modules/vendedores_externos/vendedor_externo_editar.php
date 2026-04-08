<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }
$id_vendedor = $_GET['id'] ?? 0;
if (!$id_vendedor) { header('Location: vendedores_externos.php'); exit(); }

// Obtener datos del vendedor
$sql = "SELECT * FROM vendedores_externos WHERE id_vendedor_ext = ?";
$stmt = $conn->prepare($sql); $stmt->bind_param("i", $id_vendedor); $stmt->execute();
$vendedor = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$vendedor) { header('Location: vendedores_externos.php'); exit(); }

// OBTENER HISTORIAL DE CONSIGNACIONES DEL VENDEDOR
$sql_historial = "SELECT c.*, v.marca, v.modelo, v.anio, 
                  (SELECT SUM(monto_pago_usd) FROM consignacion_pagos WHERE id_consignacion = c.id_consignacion) AS total_pagado
                  FROM consignaciones c
                  JOIN vehiculos v ON c.id_vehiculo = v.id_vehiculo
                  WHERE c.id_vendedor_ext = ?
                  ORDER BY c.fecha_asignacion DESC";
$stmt_historial = $conn->prepare($sql_historial);
$stmt_historial->bind_param("i", $id_vendedor);
$stmt_historial->execute();
$historial_consignaciones = $stmt_historial->get_result();

include '../../includes/header.php';
?>
<div class="page-header">
    <h1><i class="fa-solid fa-folder-open"></i> Ficha de Vendedor: <?php echo htmlspecialchars($vendedor['nombre_completo']); ?></h1>
    <a href="vendedores_externos.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Volver al Listado</a>
</div>
<div class="tab-container">
    <div class="tab-nav">
        <button class="tab-link active" data-tab="info">Información</button>
        <button class="tab-link" data-tab="historial">Historial de Consignaciones</button>
    </div>
    <div class="tab-content">
        <div id="info" class="tab-pane active">
            <form action="vendedor_externo_actualizar.php" method="POST">
                </form>
        </div>
        <div id="historial" class="tab-pane">
            <div class="timeline">
                <?php if ($historial_consignaciones->num_rows > 0): ?>
                    <?php while($evento = $historial_consignaciones->fetch_assoc()):
                        $saldo = $evento['precio_consignacion_usd'] - ($evento['total_pagado'] ?? 0);
                    ?>
                        <div class="timeline-item">
                            <div class="timeline-icon" style="background-color: <?php echo $evento['estado_consignacion'] == 'Activa' ? '#8e44ad' : '#6c757d'; ?>;">
                                <i class="fa-solid fa-car"></i>
                            </div>
                            <div class="timeline-content">
                                <span class="timeline-date">Asignado el: <?php echo date("d/m/Y", strtotime($evento['fecha_asignacion'])); ?></span>
                                <h4><?php echo htmlspecialchars($evento['marca'] . ' ' . $evento['modelo'] . ' (' . $evento['anio'] . ')'); ?></h4>
                                <div class="info-grid" >
                                    <div class="info-item"><strong>Precio Acordado:</strong><span>U$S <?php echo number_format($evento['precio_consignacion_usd'], 2); ?></span></div>
                                    <div class="info-item"><strong>Total Pagado:</strong><span style="color: #27ae60;">U$S <?php echo number_format($evento['total_pagado'] ?? 0, 2); ?></span></div>
                                    <div class="info-item price"><strong>Saldo Pendiente:</strong><span style="color: <?php echo $saldo > 0 ? '#c0392b' : '#27ae60'; ?>;">U$S <?php echo number_format($saldo, 2); ?></span></div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>Este vendedor no tiene historial de consignaciones.</p>
                <?php endif; $stmt_historial->close(); ?>
            </div>
        </div>
    </div>
</div>
<?php 
include '../../includes/footer.php'; 
?>