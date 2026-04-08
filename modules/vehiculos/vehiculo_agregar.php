<?php
require '../../config/db.php';

// Seguridad: Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../login.php');
    exit();
}

include '../../includes/header.php';
?>

<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
    <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-car text-indigo"></i> Agregar Nuevo Vehículo</h1>
</div>

<div class="bento-card" style="padding: 24px;">
    <form action="vehiculo_guardar.php" method="POST">
    <div class="form-grid">
        <div class="form-group">
            <label for="marca">Marca</label>
            <input type="text" id="marca" name="marca" required>
        </div>
        <div class="form-group">
            <label for="modelo">Modelo</label>
            <input type="text" id="modelo" name="modelo" required>
        </div>
        <div class="form-group">
            <label for="anio">Año</label>
            <input type="number" id="anio" name="anio" required>
        </div>
        <div class="form-group">
            <label for="km">Kilometraje</label>
            <input type="number" id="km" name="km" required>
        </div>
        <div class="form-group">
            <label for="motor">Motor</label>
            <input type="text" id="motor" name="motor">
        </div>
        <div class="form-group">
            <label for="patente">Patente</label>
            <input type="text" id="patente" name="patente" required>
        </div>

        <div class="form-group">
            <label for="transmision">Transmisión</label>
            <select id="transmision" name="transmision">
                <option value="Manual">Manual</option>
                <option value="Automática">Automática</option>
            </select>
        </div>
        <div class="form-group">
            <label for="traccion">Tracción</label>
            <input type="text" id="traccion" name="traccion">
        </div>
        <div class="form-group">
            <label for="puertas">Puertas</label>
            <input type="number" id="puertas" name="puertas">
        </div>
        <div class="form-group">
            <label for="color">Color</label>
            <input type="text" id="color" name="color">
        </div>
        <div class="form-group">
            <label for="vin">VIN (N° de Chasis)</label>
            <input type="text" id="vin" name="vin">
        </div>
    </div>

    <hr class="form-divider">

    <div class="form-grid">
        <div class="form-group">
            <label for="precio_compra_usd">Precio de Compra (USD)</label>
            <input type="number" step="0.01" id="precio_compra_usd" name="precio_compra_usd" required>
        </div>
        <div class="form-group">
            <label for="precio_venta_usd">Precio de Venta Estimado (USD)</label>
            <input type="number" step="0.01" id="precio_venta_usd" name="precio_venta_usd" required>
        </div>
    </div>

    <div class="form-grid">
        <div class="form-group">
            <label for="precio_compra_ars">Precio de Compra (ARS)</label>
            <input type="number" step="0.01" id="precio_compra_ars" name="precio_compra_ars">
        </div>
        <div class="form-group">
            <label for="precio_venta_ars">Precio de Venta Estimado (ARS)</label>
            <input type="number" step="0.01" id="precio_venta_ars" name="precio_venta_ars">
        </div>
    </div>

    <small class="text-muted">Tip: si completás USD o ARS, el otro se completa automáticamente según el dólar activo.</small>

    <div class="form-actions" style="margin-top: 24px;">
        <button type="submit" class="btn-v3-primary"><i class="fa-solid fa-save"></i> Guardar Vehículo</button>
        <a href="vehiculos.php" class="btn-v3-link">Cancelar</a>
    </div>
    </form>
</div>

<script>
  (function(){
    function toNum(v){ v = String(v||'').replace(/\./g,'').replace(',', '.'); var n = parseFloat(v); return isFinite(n)?n:0; }
    function fmt2(n){ return (isFinite(n)?n:0).toFixed(2); }
    var usdCompra = document.getElementById('precio_compra_usd');
    var usdVenta  = document.getElementById('precio_venta_usd');
    var arsCompra = document.getElementById('precio_compra_ars');
    var arsVenta  = document.getElementById('precio_venta_ars');
    var D = Number(window.COTIZACION_DOLAR||0);
    function syncFromUSD(){
      var d = Number(window.COTIZACION_DOLAR||0) || D;
      if(d>0){
        if(usdCompra && arsCompra && toNum(arsCompra.value)<=0 && toNum(usdCompra.value)>0){
          arsCompra.value = fmt2(toNum(usdCompra.value) * d);
        }
        if(usdVenta && arsVenta && toNum(arsVenta.value)<=0 && toNum(usdVenta.value)>0){
          arsVenta.value = fmt2(toNum(usdVenta.value) * d);
        }
      }
    }
    function syncFromARS(){
      var d = Number(window.COTIZACION_DOLAR||0) || D;
      if(d>0){
        if(usdCompra && arsCompra && toNum(usdCompra.value)<=0 && toNum(arsCompra.value)>0){
          usdCompra.value = fmt2(toNum(arsCompra.value) / d);
        }
        if(usdVenta && arsVenta && toNum(usdVenta.value)<=0 && toNum(arsVenta.value)>0){
          usdVenta.value = fmt2(toNum(arsVenta.value) / d);
        }
      }
    }
    if(usdCompra) usdCompra.addEventListener('change', syncFromUSD);
    if(usdVenta)  usdVenta.addEventListener('change', syncFromUSD);
    if(arsCompra) arsCompra.addEventListener('change', syncFromARS);
    if(arsVenta)  arsVenta.addEventListener('change', syncFromARS);
  })();
</script>

<?php 
include '../../includes/footer.php'; 
?>
