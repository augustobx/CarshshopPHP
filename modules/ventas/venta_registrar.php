<?php
require_once '../../config/db.php';

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  header('Location: ../../login.php');
  exit();
}

// get_config_value ya definida en config/db.php

$dolar_blue = (float) get_config_value($conn, 'dolar_blue');
$tna_anual_cfg = (float) (get_config_value($conn, 'tna') ?: 0);
$tna_mensual_sugerida = $tna_anual_cfg > 0 ? ($tna_anual_cfg / 12.0) : 0.0;

include '../../includes/header.php';
?>
<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
  <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-handshake text-indigo"></i> Registrar Nueva Venta</h1>
</div>


<form action="venta_guardar.php" method="POST" id="form-venta">
  <div class="sale-container">
    <div class="sale-main">

      <!-- HIDDEN para backend -->
      <input type="hidden" name="precio_final_usd" id="precio_final_usd">
      <input type="hidden" name="precio_final_ars" id="precio_final_ars">
      <input type="hidden" name="saldo_financiar_usd" id="saldo_financiar_usd_hidden">
      <input type="hidden" name="valor_cuota_usd" id="valor_cuota_usd">
      <input type="hidden" name="cotizacion_dolar_venta" value="<?php echo $dolar_blue; ?>">
      <input type="hidden" name="senia_monto_ars" id="senia_monto_ars" value="0">
      <input type="hidden" name="senia_monto_usd" id="senia_monto_usd" value="0">

      <!-- =================== BÚSQUEDAS =================== -->
      <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
        <div class="b-header-line" style="margin-bottom: 20px;">
          <h2 style="font-size: 1.25rem;"><i class="fa-solid fa-search text-slate"></i> Selección de Entidades</h2>
        </div>
        <div class="search-container">
          <label style="font-weight: 600; color: #334155; display:block; margin-bottom: 8px;">1. Vehículo Seleccionado</label>
          <div id="vehiculo_seleccionado_box" style="padding: 16px; border: 1px dashed #cbd5e1; border-radius: 12px; background: #f8fafc; margin-bottom: 12px; transition: all 0.2s;">
             <span id="vehiculo_seleccionado_text" class="text-muted">Ningún vehículo seleccionado</span>
          </div>
          <button type="button" class="btn-v3-outline-secondary" onclick="document.getElementById('modal-buscar-vehiculo').style.display='flex'" style="width:100%; justify-content:center;">
              <i class="fa-solid fa-magnifying-glass"></i> Buscar Vehículo
          </button>
          <input type="hidden" name="id_vehiculo" id="id_vehiculo">
        </div>

        <div class="search-container" style="margin-top: 24px;">
          <label style="font-weight: 600; color: #334155; display:block; margin-bottom: 8px;">2. Cliente Seleccionado</label>
          <div id="cliente_seleccionado_box" style="padding: 16px; border: 1px dashed #cbd5e1; border-radius: 12px; background: #f8fafc; margin-bottom: 12px; transition: all 0.2s;">
             <span id="cliente_seleccionado_text" class="text-muted">Ningún cliente seleccionado</span>
          </div>
          <button type="button" class="btn-v3-outline-secondary" onclick="document.getElementById('modal-buscar-cliente').style.display='flex'" style="width:100%; justify-content:center;">
              <i class="fa-solid fa-magnifying-glass"></i> Buscar Cliente
          </button>
          <input type="hidden" name="id_cliente" id="id_cliente">
        </div>
      </div>

      <!-- =================== DETALLES =================== -->
      <div class="bento-card" style="padding: 24px;">
        <div class="b-header-line" style="margin-bottom: 20px;">
          <h2 style="font-size: 1.25rem;"><i class="fa-solid fa-money-bill-wave text-emerald"></i> 3. Detalles de la Operación</h2>
        </div>

        <!-- ARS como moneda principal -->
        <div class="form-grid">
          <div class="form-group">
            <label>Precio de Lista (ARS)</label>
            <input type="text" id="precio_lista_ars" class="form-control" placeholder="0,00" autocomplete="off">
            <small class="text-muted" id="precio_lista_usd_label">U$S 0.00 (ref)</small>
          </div>
          <div class="form-group">
            <label>Descuento (ARS)</label>
            <input type="text" id="descuento_ars" name="descuento_ars" value="0" class="form-control" autocomplete="off">
            <small class="text-muted" id="descuento_usd_label">U$S 0.00 (ref)</small>
          </div>
          <div class="form-group">
            <label>Anticipo (ARS)</label>
            <input type="text" id="anticipo_ars" name="anticipo_ars" value="0" class="form-control" autocomplete="off">
            <small class="text-muted" id="anticipo_usd_label">U$S 0.00 (ref)</small>
          </div>
        </div>

        <!-- Seña activa (se muestra solo si el vehículo tiene seña) -->
        <div id="senia-box" style="display:none; margin: 12px 0; padding: 14px 18px; background: linear-gradient(135deg, #fff8e1, #fff3cd); border: 1px solid #ffc107; border-radius: 10px;">
          <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
            <i class="fa-solid fa-hand-holding-dollar" style="font-size:1.2rem; color:#d4920a;"></i>
            <strong style="color:#8a6200;">Seña Activa</strong>
          </div>
          <div class="form-grid" style="grid-template-columns: 1fr 1fr 1fr;">
            <div>
              <small style="color:#666;">Monto Seña</small>
              <div style="font-size:1.1rem; font-weight:600; color:#8a6200;" id="senia_display_ars">$ 0,00</div>
              <small class="text-muted" id="senia_display_usd">U$S 0.00</small>
            </div>
            <div>
              <small style="color:#666;">Anticipo Adicional</small>
              <div style="font-size:1.1rem; font-weight:600;" id="anticipo_adicional_display">$ 0,00</div>
            </div>
            <div>
              <small style="color:#666;">Total Entrega (Seña + Anticipo)</small>
              <div style="font-size:1.2rem; font-weight:700; color:#2e7d32;" id="total_entrega_display">$ 0,00</div>
              <small class="text-muted" id="total_entrega_usd_label">U$S 0.00</small>
            </div>
          </div>
        </div>

        <div class="form-group">
          <label for="forma_pago">Forma de Pago</label>
          <select id="forma_pago" name="forma_pago" class="form-select">
            <option value="Contado">Contado</option>
            <option value="Cuotas">Cuotas</option>
          </select>
        </div>

        <!-- =================== CUOTAS (calculo en ARS) =================== -->
        <div id="cuotas-box" style="display:none; margin-top: 20px;">
          <div class="card-panel" style="background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 12px; padding: 20px;">
            <h5 style="margin-top:0; margin-bottom: 15px; color: var(--color-primary); font-weight: 600;">
              <i class="fa-solid fa-calculator"></i> Calculadora de Cuotas
            </h5>
            
            <div class="form-grid" style="grid-template-columns: 1fr 1fr;">
              <div class="form-group">
                <label for="cantidad_cuotas">Cantidad de Cuotas</label>
                <input type="number" id="cantidad_cuotas" name="cantidad_cuotas" class="form-control" value="12" min="1">
              </div>
              <div class="form-group">
                <label for="fecha_inicio_cobro">Inicio de Cobro</label>
                <input type="date" id="fecha_inicio_cobro" name="fecha_inicio_cobro" class="form-control">
                <small class="text-muted">Fecha de la 1° cuota. Por defecto: hoy.</small>
              </div>
            </div>

            <div class="form-grid" style="grid-template-columns: 1fr 1fr 1fr;">
              <div class="form-group">
                <label for="tna_anual">TNA Anual (%)</label>
                <input type="number" id="tna_anual" name="tna_anual" class="form-control" step="0.01" placeholder="Ej: 48.00">
                <small class="text-muted">Si no hay TNA mensual, se usa esta / 12.</small>
              </div>
              <div class="form-group">
                <label for="tna_mensual">TNA Mensual (%)</label>
                <input type="number" id="tna_mensual" name="tna_mensual" class="form-control" step="0.01" placeholder="Opcional">
                <small class="text-muted">Prioridad sobre anual.</small>
              </div>
              <div class="form-group">
                <label for="interes_mensual">% Interés Directo (Mensual)</label>
                <input type="number" id="interes_mensual" name="interes_mensual" class="form-control" step="0.01" placeholder="Opcional">
                <small class="text-muted">Alternativa a TNA (interés simple).</small>
              </div>
            </div>

            <div class="form-grid" style="grid-template-columns: 1fr;">
              <div class="form-group">
                <label for="ganancia_porcentaje">% Ganancia (sobre saldo)</label>
                <input type="number" id="ganancia_porcentaje" name="ganancia_porcentaje" class="form-control" step="0.01" placeholder="Ej: 10">
                <small class="text-muted">Se suma al capital antes de calcular cuota.</small>
              </div>
            </div>

            <hr style="margin: 15px 0; border-color: #e0e0e0;">

            <div class="form-group" style="padding: 15px; border-radius: 8px; border: 1px solid #d0d0d0; text-align: center;">
              <label style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; color: #666;">Valor de la Cuota (ARS)</label>
              <div style="font-size: 1.8rem; font-weight: 700; color: var(--color-primary); margin: 5px 0;">
                <span id="display_valor_cuota">$ 0,00</span>
              </div>
              <div id="valor_cuota_usd_label" class="text-muted" style="font-size: 0.9rem;">U$S 0.00</div>
              <input type="hidden" id="valor_cuota_ars" name="valor_cuota_ars">
            </div>
            
            <div class="form-group">
                <label>Saldo a Financiar (ARS)</label>
                <input type="text" id="saldo_financiar_ars" class="form-control" readonly>
                <small class="text-muted" id="saldo_financiar_usd_label">U$S 0.00 (ref)</small>
            </div>
          </div>
        </div>

        <!-- Campos ocultos que se completan al enviar (USD para backend) -->
        <input type="hidden" name="cuota_mensual_usd" id="hid_cuota_mensual_usd">
        <input type="hidden" name="total_a_pagar_usd" id="hid_total_a_pagar_usd">
        <input type="hidden" name="total_intereses_usd" id="hid_total_intereses_usd">
        <input type="hidden" name="ganancia_usd" id="hid_ganancia_usd">
      </div>
    </div>

    <!-- =================== RESUMEN =================== -->
    <div class="sale-summary">
      <div class="summary-container" style="background: transparent; box-shadow: none; padding: 0;">
        <h4 style="margin-bottom: 16px; font-size: 1.25rem; font-weight: 800; color: #0f172a;">Resumen de la Venta</h4>
        
        <!-- Tarjeta Vehículo -->
        <div class="selected-vehicle" style="border-color:#3b82f6; background:#fff; margin-bottom:16px; border-radius:12px; overflow:hidden;">
          <div class="summary-header" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8); padding:12px 16px;">
            <h4 style="margin:0; font-size:1rem; color:#fff;"><i class="fa-solid fa-car"></i> Vehículo Seleccionado</h4>
          </div>
          <div id="summary-vehiculo" style="padding:16px;">
            <p class="text-muted" style="margin:0;">Esperando selección...</p>
          </div>
        </div>

        <!-- Tarjeta Cliente -->
        <div class="selected-vehicle" style="border-color:#10b981; background:#fff; margin-bottom:16px; border-radius:12px; overflow:hidden;">
          <div class="summary-header" style="background:linear-gradient(135deg,#10b981,#047857); padding:12px 16px;">
            <h4 style="margin:0; font-size:1rem; color:#fff;"><i class="fa-solid fa-user"></i> Cliente Seleccionado</h4>
          </div>
          <div id="summary-cliente" style="padding:16px;">
            <p class="text-muted" style="margin:0;">Esperando selección...</p>
          </div>
        </div>
        
        <div id="summary-financiero" class="selected-vehicle" style="border-color:#1565C0; background:linear-gradient(135deg,#e3f2fd,#fff); margin-top:16px;">
          <div class="summary-header" style="background:linear-gradient(135deg,#1565C0,#0D47A1);">
            <h4><i class="fa-solid fa-file-invoice-dollar"></i> Detalle Financiero</h4>
          </div>
          <div class="summary-content" style="padding:16px;">
            <div class="cost-summary" style="gap:6px;">

              <!-- Precio Final -->
              <div class="cost-item" style="font-size:15px;">
                <span>Precio Final</span>
                <strong id="summary_precio_final_ars">$ 0,00</strong>
              </div>
              <div class="cost-item usd" style="justify-content:flex-end;">
                <small id="summary_precio_final_usd">U$S 0.00</small>
              </div>

              <!-- Seña (visible solo si tiene) -->
              <div id="summary-senia-row" class="cost-item" style="display:none; color:#8a6200;">
                <span><i class="fa-solid fa-hand-holding-dollar" style="margin-right:6px;"></i>Seña Activa</span>
                <strong id="summary_senia_ars" style="color:#8a6200;">− $ 0,00</strong>
              </div>

              <!-- Anticipo -->
              <div id="summary-anticipo-row" class="cost-item" style="display:none;">
                <span>Anticipo</span>
                <strong id="summary_anticipo_ars">− $ 0,00</strong>
              </div>

              <!-- Total Entrega (Seña + Anticipo) -->
              <div id="summary-entrega-row" class="cost-item total" style="display:none; border-top-color:#1565C0;">
                <span style="color:#1565C0;">Total Entrega</span>
                <strong id="summary_total_entrega_ars" style="color:#1565C0;">$ 0,00</strong>
              </div>

              <!-- Ganancia Estimada -->
              <div id="summary-ganancia-row" class="cost-item" style="margin-top: 8px; border-top: 1px dashed #cbd5e1; padding-top: 8px;">
                <span><i class="fa-solid fa-chart-line text-emerald" style="margin-right:6px;"></i>Ganancia Estimada</span>
                <strong id="summary_ganancia_estimada_ars" class="text-emerald">$ 0,00</strong>
              </div>

              <!-- Saldo a Financiar -->
              <div id="summary-saldo-row" style="display:none;">
                <div class="cost-item" style="padding-top:10px; font-size:15px;">
                  <span><strong>Saldo a Financiar</strong></span>
                  <strong id="summary_saldo_ars" style="color:#1565C0; font-size:16px;">$ 0,00</strong>
                </div>
                <div class="cost-item usd" style="justify-content:flex-end;">
                  <small id="summary_saldo_usd">U$S 0.00</small>
                </div>
              </div>
            </div>

            <!-- Detalles de cuotas -->
            <div id="summary-details-finance" style="display:none; margin-top:14px; padding-top:14px; border-top:2px solid #e0e0e0;">
              <div style="font-size:0.8rem; text-transform:uppercase; letter-spacing:1px; color:#888; margin-bottom:8px;">Financiación</div>
              <div class="cost-summary" style="gap:4px;">
                <div class="cost-item"><span>Cuota Mensual</span><strong id="summary_cuota_mensual_ars">$ 0,00</strong></div>
                <div class="cost-item secondary"><span>Total Intereses</span><strong id="summary_total_intereses_ars">$ 0,00</strong></div>
                <div class="cost-item total"><span>Total a Pagar</span><strong id="summary_total_a_pagar_ars">$ 0,00</strong></div>
              </div>
            </div>
          </div>
        </div>

        <button type="submit" class="btn-v3-primary" style="width: 100%; justify-content: center; padding: 14px; font-size: 16px; font-weight: 700; margin-top: 16px;">
          <i class="fa-solid fa-check"></i> Finalizar Venta
        </button>
      </div>
    </div>
  </div>
</form>

<!-- MODAL VEHICULOS -->
<div id="modal-buscar-vehiculo" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15,23,42,0.6); z-index:9999; align-items:center; justify-content:center; padding: 20px; backdrop-filter: blur(2px);">
    <div class="bento-card" style="width: 100%; max-width: 900px; max-height: 90vh; display: flex; flex-direction: column; padding: 0; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
        <div style="padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a;"><i class="fa-solid fa-car text-indigo"></i> Buscar Vehículo</h3>
            <button type="button" class="btn-v3-link" onclick="document.getElementById('modal-buscar-vehiculo').style.display='none'" style="padding: 4px; color: #64748b; background: transparent;"><i class="fa-solid fa-xmark" style="font-size: 1.5rem;"></i></button>
        </div>
        <div style="padding: 20px 24px; border-bottom: 1px solid #e2e8f0;">
            <input type="text" id="modal_input_vehiculo" placeholder="Buscar por marca, modelo o patente..." style="width: 100%; border-radius: 12px; border: 2px solid #cbd5e1; padding: 14px 18px; font-size: 16px; outline: none; transition: border-color 0.2s; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);" onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#cbd5e1'" autocomplete="off">
        </div>
        <div id="modal_results_vehiculo" style="padding: 24px; overflow-y: auto; flex: 1; background: #f1f5f9;">
            <!-- Resultados JS -->
        </div>
    </div>
</div>

<!-- MODAL CLIENTES -->
<div id="modal-buscar-cliente" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15,23,42,0.6); z-index:9999; align-items:center; justify-content:center; padding: 20px; backdrop-filter: blur(2px);">
    <div class="bento-card" style="width: 100%; max-width: 900px; max-height: 90vh; display: flex; flex-direction: column; padding: 0; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
        <div style="padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a;"><i class="fa-solid fa-users text-emerald"></i> Buscar Cliente</h3>
            <button type="button" class="btn-v3-link" onclick="document.getElementById('modal-buscar-cliente').style.display='none'" style="padding: 4px; color: #64748b; background: transparent;"><i class="fa-solid fa-xmark" style="font-size: 1.5rem;"></i></button>
        </div>
        <div style="padding: 20px 24px; border-bottom: 1px solid #e2e8f0;">
            <input type="text" id="modal_input_cliente" placeholder="Buscar por nombre o DNI..." style="width: 100%; border-radius: 12px; border: 2px solid #cbd5e1; padding: 14px 18px; font-size: 16px; outline: none; transition: border-color 0.2s; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);" onfocus="this.style.borderColor='#10b981'" onblur="this.style.borderColor='#cbd5e1'" autocomplete="off">
        </div>
        <div id="modal_results_cliente" style="padding: 24px; overflow-y: auto; flex: 1; background: #f1f5f9;">
            <!-- Resultados JS -->
        </div>
    </div>
</div>

<!-- Cotización disponible para JS -->
<input type="hidden" id="cotizacion_dolar_venta" value="<?php echo htmlspecialchars($dolar_blue, ENT_QUOTES); ?>">

<script>
  // Exponemos la TNA por si algun JS global la usa
  window.TNA_DEFAULT = <?= json_encode($tna_anual_cfg) ?>;

  document.addEventListener('DOMContentLoaded', function() {
    var forma = document.getElementById('forma_pago');
    var boxCuotas = document.getElementById('cuotas-box');

    function toggleCuotas() {
      if (!forma || !boxCuotas) return;
      boxCuotas.style.display = (String(forma.value || '') === 'Cuotas') ? 'block' : 'none';
      // Mostrar/ocultar detalles en resumen
      var sumDet = document.getElementById('summary-details-finance');
      if(sumDet) sumDet.style.display = (String(forma.value || '') === 'Cuotas') ? 'block' : 'none';
    }
    if (forma) {
      forma.addEventListener('change', toggleCuotas);
      toggleCuotas();
    }

    // TNA anual por defecto
    var inpTnaAnual = document.getElementById('tna_anual');
    if (inpTnaAnual && (!inpTnaAnual.value || Number(inpTnaAnual.value) === 0)) {
      var tnaDef = Number(window.TNA_DEFAULT || 0);
      if (tnaDef > 0) inpTnaAnual.value = tnaDef.toFixed(2);
    }

    // ===== Cálculos en ARS (USD como referencia) =====
    var cotiz = Number((document.getElementById('cotizacion_dolar_venta') || {}).value || 0) || 0;

    var precioListaArs = document.getElementById('precio_lista_ars');
    var descuentoArs = document.getElementById('descuento_ars');
    var anticipoArs = document.getElementById('anticipo_ars');

    var precioListaUsdLbl = document.getElementById('precio_lista_usd_label');
    var descuentoUsdLbl = document.getElementById('descuento_usd_label');
    var anticipoUsdLbl = document.getElementById('anticipo_usd_label');

    var summaryPfArs = document.getElementById('summary_precio_final_ars');
    var summaryPfUsd = document.getElementById('summary_precio_final_usd');

    var saldoFinArs = document.getElementById('saldo_financiar_ars');
    var saldoFinUsdLb = document.getElementById('saldo_financiar_usd_label');

    var cantCuotas = document.getElementById('cantidad_cuotas');
    var tnaMensual = document.getElementById('tna_mensual');
    var tnaAnual = document.getElementById('tna_anual');
    var interesMensual = document.getElementById('interes_mensual');
    var gananciaPct = document.getElementById('ganancia_porcentaje');

    var valorCuotaArs = document.getElementById('valor_cuota_ars');
    var displayValorCuota = document.getElementById('display_valor_cuota');
    var valorCuotaUsdLbl = document.getElementById('valor_cuota_usd_label');

    // hidden que viajan al backend
    var hidPfUsd = document.getElementById('precio_final_usd');
    var hidPfArs = document.getElementById('precio_final_ars');
    var hidSaldoUsd = document.getElementById('saldo_financiar_usd_hidden');
    var hidValorCuotaUsd = document.getElementById('valor_cuota_usd');

    // resumenes
    var sCuotaArs = document.getElementById('summary_cuota_mensual_ars');
    var sTotArs = document.getElementById('summary_total_a_pagar_ars');
    var sIntArs = document.getElementById('summary_total_intereses_ars');

    // summary: anticipo / seña / saldo
    var summSeniaRow = document.getElementById('summary-senia-row');
    var summSeniaArs = document.getElementById('summary_senia_ars');
    var summAnticipoRow = document.getElementById('summary-anticipo-row');
    var summAnticipoArs = document.getElementById('summary_anticipo_ars');
    var summEntregaRow = document.getElementById('summary-entrega-row');
    var summEntregaArs = document.getElementById('summary_total_entrega_ars');
    var summSaldoRow = document.getElementById('summary-saldo-row');
    var summSaldoArs = document.getElementById('summary_saldo_ars');
    var summSaldoUsd = document.getElementById('summary_saldo_usd');

    // Función ROBUSTA para parsear números ARS/USD
    function n(x) {
      if (typeof x === 'number') return x;
      if (!x) return 0;
      var s = String(x).trim();
      if (!s) return 0;
      
      // Si tiene coma, es formato ARS (1.234,56 o 1234,56)
      if (s.indexOf(',') !== -1) {
         // Eliminar puntos de miles y reemplazar coma por punto
         s = s.replace(/\./g, '').replace(',', '.');
      } 
      // Si NO tiene coma pero tiene punto(s)
      else if (s.indexOf('.') !== -1) {
         // Contar cuántos puntos tiene
         var dotCount = (s.match(/\./g) || []).length;
         
         // Si tiene más de un punto, son separadores de miles (1.234.567)
         if (dotCount > 1) {
           s = s.replace(/\./g, '');
         }
         // Si tiene UN solo punto, verificar si es decimal o miles
         else {
           var parts = s.split('.');
           // Si hay exactamente 2 dígitos después del punto, es decimal (123.45)
           // Si hay 3 dígitos después del punto, puede ser miles (1.234) o decimal (1.234 no tiene sentido con 3 decimales)
           // Asumiremos que 2 dígitos = decimal, 3 o más = miles
           if (parts[1] && parts[1].length === 3 && parts[0].length <= 3) {
             // Caso especial: "1.234" probablemente sean miles (mil doscientos treinta y cuatro)
             s = s.replace(/\./g, '');
           }
           // De lo contrario, dejamos el punto como decimal (30500000.00 -> 30500000.00)
         }
      }
      
      return parseFloat(s) || 0;
    }

    function fmtUSD(v) {
      return 'U$S ' + (Number(v || 0)).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    // Formatear input al perder foco
    function formatInput(e) {
      var val = n(e.target.value);
      if (val !== 0 || e.target.value !== '') {
        e.target.value = valARS(val);
      }
    }

    // Formateador para inputs (sin símbolo $)
    function valARS(v) {
      return (Number(v || 0)).toLocaleString('es-AR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function fmtARS(v) {
      return '$ ' + (Number(v || 0)).toLocaleString('es-AR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function tasaMensual() {
      var tm = n(tnaMensual && tnaMensual.value);
      if (tm > 0) return tm / 100.0;
      var ta = n(tnaAnual && tnaAnual.value);
      if (ta > 0) return (ta / 12.0) / 100.0;
      var im = n(interesMensual && interesMensual.value);
      if (im > 0) return im / 100.0;
      return 0;
    }

    // Seña vars
    var seniaArs = 0; // se setea desde sales-search.js al seleccionar vehículo
    var seniaBox = document.getElementById('senia-box');
    var seniaDisplayArs = document.getElementById('senia_display_ars');
    var seniaDisplayUsd = document.getElementById('senia_display_usd');
    var anticipoAdicionalDisplay = document.getElementById('anticipo_adicional_display');
    var totalEntregaDisplay = document.getElementById('total_entrega_display');
    var totalEntregaUsdLbl = document.getElementById('total_entrega_usd_label');
    var hidSeniaArs = document.getElementById('senia_monto_ars');
    var hidSeniaUsd = document.getElementById('senia_monto_usd');

    // Fecha inicio cobro: default = hoy
    var fechaInicio = document.getElementById('fecha_inicio_cobro');
    if (fechaInicio && !fechaInicio.value) {
      fechaInicio.value = new Date().toISOString().slice(0,10);
    }

    // Función global para que sales-search.js pueda setear la seña
    window.setSeniaActiva = function(montoArs, montoUsd) {
      seniaArs = montoArs || 0;
      if (hidSeniaArs) hidSeniaArs.value = seniaArs.toFixed(2);
      if (hidSeniaUsd) hidSeniaUsd.value = (montoUsd || 0).toFixed(2);
      if (seniaArs > 0) {
        if (seniaBox) seniaBox.style.display = 'block';
        if (seniaDisplayArs) seniaDisplayArs.textContent = fmtARS(seniaArs);
        if (seniaDisplayUsd) seniaDisplayUsd.textContent = fmtUSD(montoUsd || (cotiz > 0 ? seniaArs / cotiz : 0));
      } else {
        if (seniaBox) seniaBox.style.display = 'none';
      }
      recalc();
    };

    function recalc() {
      var plArs = n(precioListaArs && precioListaArs.value);
      var dArs = n(descuentoArs && descuentoArs.value);
      var aArs = n(anticipoArs && anticipoArs.value);
      var cuo = Math.max(0, parseInt(cantCuotas && cantCuotas.value, 10) || 0);
      var t = tasaMensual();
      var gPct = n(gananciaPct && gananciaPct.value);

      // referencias en USD
      if (precioListaUsdLbl) precioListaUsdLbl.textContent = fmtUSD(cotiz > 0 ? plArs / cotiz : 0);
      if (descuentoUsdLbl) descuentoUsdLbl.textContent = fmtUSD(cotiz > 0 ? dArs / cotiz : 0);
      if (anticipoUsdLbl) anticipoUsdLbl.textContent = fmtUSD(cotiz > 0 ? aArs / cotiz : 0);

      // Precio final ARS (descuento aplicado)
      var precioFinalArs = Math.max(0, plArs - dArs);
      if (summaryPfArs) summaryPfArs.textContent = fmtARS(precioFinalArs);
      if (summaryPfUsd) summaryPfUsd.textContent = fmtUSD(cotiz > 0 ? precioFinalArs / cotiz : 0);

      // Hidden de precio final
      if (hidPfArs) hidPfArs.value = precioFinalArs.toFixed(2);
      if (hidPfUsd) hidPfUsd.value = (cotiz > 0 ? (precioFinalArs / cotiz).toFixed(2) : '0.00');

      // Total entrega = seña + anticipo
      var totalEntregaArs = seniaArs + aArs;

      // Actualizar display de seña/anticipo/total (panel amarillo)
      if (seniaArs > 0) {
        if (anticipoAdicionalDisplay) anticipoAdicionalDisplay.textContent = fmtARS(aArs);
        if (totalEntregaDisplay) totalEntregaDisplay.textContent = fmtARS(totalEntregaArs);
        if (totalEntregaUsdLbl) totalEntregaUsdLbl.textContent = fmtUSD(cotiz > 0 ? totalEntregaArs / cotiz : 0);
      }

      // === RESUMEN FINANCIERO (card azul) ===
      if (summSeniaRow) {
        summSeniaRow.style.display = seniaArs > 0 ? '' : 'none';
        if (summSeniaArs) summSeniaArs.textContent = '− ' + fmtARS(seniaArs);
      }
      if (summAnticipoRow) {
        summAnticipoRow.style.display = aArs > 0 ? '' : 'none';
        if (summAnticipoArs) summAnticipoArs.textContent = '− ' + fmtARS(aArs);
      }
      // Total Entrega (seña + anticipo)
      if (summEntregaRow) {
        summEntregaRow.style.display = totalEntregaArs > 0 ? '' : 'none';
        if (summEntregaArs) summEntregaArs.textContent = fmtARS(totalEntregaArs);
      }

      // Saldo a financiar (precio final - seña - anticipo)
      var saldoArs = Math.max(0, precioFinalArs - totalEntregaArs);

      if (summSaldoRow) {
        summSaldoRow.style.display = totalEntregaArs > 0 ? '' : 'none';
        if (summSaldoArs) summSaldoArs.textContent = fmtARS(saldoArs);
        if (summSaldoUsd) summSaldoUsd.textContent = fmtUSD(cotiz > 0 ? saldoArs / cotiz : 0);
      }
      
      // Actualizar input saldo (formateado)
      if (saldoFinArs) saldoFinArs.value = valARS(saldoArs);
      
      if (saldoFinUsdLb) saldoFinUsdLb.textContent = fmtUSD(cotiz > 0 ? saldoArs / cotiz : 0);
      if (hidSaldoUsd) hidSaldoUsd.value = (cotiz > 0 ? (saldoArs / cotiz).toFixed(2) : '0.00');

      // Ganancia aplicada (sobre saldo)
      var ganArs = (gPct > 0 ? (saldoArs * (gPct / 100.0)) : 0);
      
      // Monto base para calcular cuota = saldo + ganancia
      var baseArs = saldoArs + ganArs;

      var cuotaArs = 0,
        totalArs = 0,
        interesesArs = 0;
      if (cuo > 0 && saldoArs > 0) {
        if (t > 0) {
          // Interés directo simple (TNA mensual * meses)
          interesesArs = baseArs * t * cuo;
          totalArs = baseArs + interesesArs;
          cuotaArs = totalArs / cuo;
        } else {
          cuotaArs = baseArs / cuo;
          totalArs = baseArs;
          interesesArs = 0;
        }
      }

      // Mostrar cuota y totales
      if (valorCuotaArs) valorCuotaArs.value = valARS(cuotaArs);
      if (displayValorCuota) displayValorCuota.textContent = fmtARS(cuotaArs);
      if (valorCuotaUsdLbl) valorCuotaUsdLbl.textContent = fmtUSD(cotiz > 0 ? cuotaArs / cotiz : 0);

      if (sTotArs) sTotArs.textContent = fmtARS(totalArs);
      if (sIntArs) sIntArs.textContent = fmtARS(interesesArs);

      // Ganancia de la Agencia
      var summaryGananciaRow = document.getElementById('summary-ganancia-row');
      var summaryGananciaArs = document.getElementById('summary_ganancia_estimada_ars');
      if (summaryGananciaRow && summaryGananciaArs) {
          var costoAuto = Number(window.vehiculoCostoTotal || 0);
          if (costoAuto > 0 && precioFinalArs > 0) {
              var gananciaNeta = precioFinalArs - costoAuto;
              summaryGananciaRow.style.display = '';
              summaryGananciaArs.textContent = fmtARS(gananciaNeta);
              summaryGananciaArs.className = gananciaNeta >= 0 ? 'text-emerald' : 'text-danger';
          } else {
              summaryGananciaRow.style.display = 'none';
          }
      }

      // Para backend (USD)
      if (hidValorCuotaUsd) hidValorCuotaUsd.value = (cotiz > 0 ? (cuotaArs / cotiz).toFixed(2) : '0.00');
    }

    // Event listeners
    ['input', 'change'].forEach(ev => {
      [precioListaArs, descuentoArs, anticipoArs, cantCuotas, tnaMensual, tnaAnual, interesMensual, gananciaPct].forEach(el => {
        if (el) el.addEventListener(ev, recalc);
      });
    });

    // Formateo on blur
    [precioListaArs, descuentoArs, anticipoArs].forEach(el => {
      if (el) el.addEventListener('blur', formatInput);
    });

    // Inicializar
    recalc();

    // Submit logic: recalc final y poblar hidden USD desde ARS
    var f = document.getElementById('form-venta');
    if (f) {
      f.addEventListener('submit', function() {
        recalc(); // asegurar que todos los hidden están actualizados

        // Calcular USD desde ARS para los campos de cuotas
        var cuotaArsVal = n(valorCuotaArs && valorCuotaArs.value);
        var hCuota = document.getElementById('hid_cuota_mensual_usd');
        var hTotal = document.getElementById('hid_total_a_pagar_usd');
        var hInter = document.getElementById('hid_total_intereses_usd');
        var hGana  = document.getElementById('hid_ganancia_usd');

        if (hCuota) hCuota.value = (cotiz > 0 ? (cuotaArsVal / cotiz).toFixed(2) : '0.00');

        var cuo = Math.max(0, parseInt(cantCuotas && cantCuotas.value, 10) || 0);
        var totalArsCalc = cuotaArsVal * cuo;
        var saldoArsCalc = n(saldoFinArs && saldoFinArs.value);
        var gPct = n(gananciaPct && gananciaPct.value);
        var ganArsCalc = gPct > 0 ? saldoArsCalc * (gPct / 100.0) : 0;
        var baseCalc = saldoArsCalc + ganArsCalc;
        var interArs = Math.max(0, totalArsCalc - baseCalc);

        if (hTotal) hTotal.value = (cotiz > 0 ? (totalArsCalc / cotiz).toFixed(2) : '0.00');
        if (hInter) hInter.value = (cotiz > 0 ? (interArs / cotiz).toFixed(2) : '0.00');
        if (hGana)  hGana.value  = (cotiz > 0 ? (ganArsCalc / cotiz).toFixed(2) : '0.00');
      });
    }
  });
</script>

<script src="../../assets/js/sales-search.js?v=<?= time() ?>"></script>
<?php
include '../../includes/footer.php';
?>
