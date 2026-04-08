<?php
require '../../config/db.php';
require_once '../../includes/CurrencyManager.php';

if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

$currency = new CurrencyManager($conn);
$dolar_blue = $currency->getCotizacion();

include '../../includes/header.php';

/* Clientes */
$cli = $conn->query("SELECT id_cliente, nombre_completo FROM clientes ORDER BY nombre_completo ASC");
?>
<div class="page-header">
  <h1><i class="fa-solid fa-car-side"></i> Registrar Vehículo en Consignación</h1>
  <p class="text-muted">Da de alta un vehículo de un tercero para su venta. No contabiliza como capital invertido de la agencia.</p>
</div>

<div class="form-container">
  <form method="POST" action="../vehiculos/vehiculo_guardar.php">
    <!-- Flag invisible para que el backend sepa que es consignacion -->
    <input type="hidden" name="tipo_ingreso" value="Consignacion">
    
    <div class="form-grid">
      <!-- Propietario -->
      <div class="form-group" style="grid-column: span 2;">
        <label>Propietario (Cliente Titular) <span class="text-danger">*</span></label>
        <select name="id_cliente_consignacion" required>
          <option value="">— Seleccionar Cliente —</option>
          <?php while($c = $cli->fetch_assoc()): ?>
          <option value="<?= (int)$c['id_cliente'] ?>"><?= htmlspecialchars($c['nombre_completo']) ?></option>
          <?php endwhile; ?>
        </select>
        <small class="text-muted">Si no existe, dalo de alta primero en el módulo de Clientes.</small>
      </div>

      <!-- Datos del Vehiculo -->
      <div class="form-group">
        <label>Marca <span class="text-danger">*</span></label>
        <input type="text" name="marca" required placeholder="Ej: Volkswagen">
      </div>
      <div class="form-group">
        <label>Modelo <span class="text-danger">*</span></label>
        <input type="text" name="modelo" required placeholder="Ej: Gol Trend">
      </div>
      <div class="form-group">
        <label>Año <span class="text-danger">*</span></label>
        <input type="number" name="anio" required min="1950" max="<?= date('Y')+1 ?>">
      </div>
      <div class="form-group">
        <label>Patente</label>
        <input type="text" name="patente" placeholder="AAA111 o AB123CD">
      </div>
      <div class="form-group">
        <label>Color</label>
        <input type="text" name="color">
      </div>
      <div class="form-group">
        <label>Kilómetros</label>
        <input type="number" name="km">
      </div>
      <div class="form-group">
        <label>Transmisión</label>
        <select name="transmision">
          <option value="">— Seleccionar —</option>
          <option value="Manual">Manual</option>
          <option value="Automática">Automática</option>
        </select>
      </div>
      <div class="form-group">
        <label>Motor</label>
        <input type="text" name="motor" placeholder="Ej: 1.6 MSI">
      </div>

      <!-- Seccion Comercial (SIN precio de compra) -->
      <div class="form-group" style="grid-column: span 2; margin-top: 15px; border-top: 1px solid #eee; padding-top: 15px;">
        <h4 style="margin-bottom: 15px; color:#1e293b;"><i class="fa-solid fa-hand-holding-dollar"></i> Acuerdo Comercial</h4>
      </div>

      <div class="form-group">
        <label>Precio Venta Público (USD)</label>
        <input type="number" step="0.01" name="precio_venta_usd" placeholder="Opcional">
        <small class="text-muted">A qué precio lo ofrece la agencia</small>
      </div>
      <div class="form-group">
        <label>Precio Venta Público (ARS)</label>
        <input type="number" step="0.01" name="precio_venta_ars" placeholder="Opcional">
      </div>
      
      <div class="form-group" style="padding: 10px; border-radius: 6px; border: 1px dashed #ccc;">
        <label class="text-primary"><strong>Comisión Agencia (%) <span class="text-danger">*</span></strong></label>
        <input type="number" step="0.01" name="comision_consignacion_pct" id="comision_consignacion_pct" required value="5.00" style="border-color:#0d6efd;">
        <small class="text-muted">Porcentaje que le queda a la agencia al vender.</small>
      </div>
      
      <div class="form-group" style="grid-column: span 2; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; display:flex; gap: 30px; align-items:center;">
         <div>
            <label style="color:#64748b; font-size:0.9rem; font-weight:600; text-transform:uppercase;">Ganancia Estimada Agencia</label>
            <div id="display_ganancia_usd" style="font-size: 1.5rem; font-weight: 800; color: #10b981;">U$S 0.00</div>
         </div>
         <div>
            <label style="color:#64748b; font-size:0.9rem; font-weight:600; text-transform:uppercase;">A Saldar con Dueño</label>
            <div id="display_saldar_usd" style="font-size: 1.5rem; font-weight: 800; color: #f59e0b;">U$S 0.00</div>
         </div>
      </div>
      
      <div class="form-group" style="grid-column: span 2">
        <label>Estado Inicial</label>
        <select name="estado">
          <option value="En Consignación" selected>En Consignación (Publicado)</option>
          <option value="En Preparación">En Preparación (Reparación/Estética)</option>
        </select>
      </div>

    </div>

    <div class="form-actions" style="margin-top:20px">
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-save"></i> Registrar Consignación</button>
      <a class="btn" href="consignaciones.php">Cancelar</a>
    </div>
  </form>
</div>

<input type="hidden" id="dolar_blue" value="<?= htmlspecialchars($dolar_blue) ?>">
<script>
document.addEventListener('DOMContentLoaded', function() {
    var inPrecioUsd = document.querySelector('input[name="precio_venta_usd"]');
    var inComision = document.getElementById('comision_consignacion_pct');
    var valGanancia = document.getElementById('display_ganancia_usd');
    var valSaldar = document.getElementById('display_saldar_usd');
    var cotizObj = document.getElementById('dolar_blue');
    var cotiz = cotizObj ? parseFloat(cotizObj.value) || 0 : 0;

    function recalc() {
        var precio = parseFloat(inPrecioUsd.value) || 0;
        var comision = parseFloat(inComision.value) || 0;
        
        var ganancia = (precio * comision) / 100;
        var aSaldar = precio - ganancia;

        var gArs = ganancia * cotiz;
        var sArs = Math.max(0, aSaldar) * cotiz;

        valGanancia.innerHTML = 'U$S ' + ganancia.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) + 
            '<div style="font-size: 0.9rem; color: #64748b; font-weight: normal;">$ ' + gArs.toLocaleString('es-AR', {minimumFractionDigits:0, maximumFractionDigits:0}) + ' ARS</div>';
        
        valSaldar.innerHTML = 'U$S ' + Math.max(0, aSaldar).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}) + 
            '<div style="font-size: 0.9rem; color: #64748b; font-weight: normal;">$ ' + sArs.toLocaleString('es-AR', {minimumFractionDigits:0, maximumFractionDigits:0}) + ' ARS</div>';
    }

    if (inPrecioUsd && inComision) {
        inPrecioUsd.addEventListener('input', recalc);
        inComision.addEventListener('input', recalc);
        recalc();
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
