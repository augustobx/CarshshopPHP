<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }
include '../../includes/header.php';

/* Vehículos disponibles para consignar (no en consignación externa ni ya en agencia) */
$veh = $conn->query("
  SELECT v.id_vehiculo, CONCAT(v.marca,' ',v.modelo,' (',v.anio,') - ',IFNULL(v.patente,'')) AS label
  FROM vehiculos v
  WHERE v.estado IN ('Listo para Venta','En Preparación')
  ORDER BY v.fecha_ingreso DESC
");
/* Clientes */
$cli = $conn->query("SELECT id_cliente, nombre_completo FROM clientes ORDER BY nombre_completo ASC");
?>
<div class="page-header">
  <h1><i class="fa-solid fa-plus"></i> Nueva consignación (propietario → agencia)</h1>
</div>

<div class="form-container">
  <form method="POST" action="consignacion_agencia_asignar.php">
    <div class="form-grid">
      <div class="form-group">
        <label>Vehículo</label>
        <select name="id_vehiculo" required>
          <option value="">— Seleccionar —</option>
          <?php while($v = $veh->fetch_assoc()): ?>
          <option value="<?= (int)$v['id_vehiculo'] ?>"><?= htmlspecialchars($v['label']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Propietario (Cliente)</label>
        <select name="id_cliente" required>
          <option value="">— Seleccionar —</option>
          <?php while($c = $cli->fetch_assoc()): ?>
          <option value="<?= (int)$c['id_cliente'] ?>"><?= htmlspecialchars($c['nombre_completo']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Precio mínimo acordado (USD)</label>
        <input type="number" step="0.01" name="precio_minimo_usd" required>
      </div>
      <div class="form-group">
        <label>Comisión (%)</label>
        <input type="number" step="0.01" name="comision_porcentaje" value="5.00">
      </div>
      <div class="form-group">
        <label>Primer pago al propietario (USD) — opcional</label>
        <input type="number" step="0.01" name="primer_pago_usd">
      </div>
    </div>

    <div class="form-actions" style="margin-top:12px">
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-save"></i> Guardar</button>
      <a class="btn" href="consignaciones.php">Cancelar</a>
    </div>
  </form>
</div>

<?php include '../../includes/footer.php'; ?>
