<?php
require_once '../../config/db.php';

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  header('Location: ../../login.php');
  exit();
}

$dolar_blue = (float) get_config_value($conn, 'dolar_blue');
$tna_anual_cfg = (float) (get_config_value($conn, 'tna') ?: 0);
$tna_mensual_sugerida = $tna_anual_cfg > 0 ? ($tna_anual_cfg / 12.0) : 0.0;

include '../../includes/header.php';
?>
<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
  <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-hand-holding-dollar text-emerald"></i> Registrar Nuevo Préstamo</h1>
</div>

<form action="prestamo_guardar.php" method="POST" id="form-prestamo">
  <div class="sale-container">
    <div class="sale-main">

      <!-- HIDDEN para backend -->
      <input type="hidden" name="cotizacion_dolar_venta" value="<?php echo $dolar_blue; ?>">
      <!-- The USD values will be calculated for storage -->
      <input type="hidden" name="monto_capital_usd" id="monto_capital_usd">
      <input type="hidden" name="valor_cuota_usd" id="valor_cuota_usd">

      <!-- =================== BÚSQUEDAS =================== -->
      <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
        <div class="b-header-line" style="margin-bottom: 20px;">
          <h2 style="font-size: 1.25rem;"><i class="fa-solid fa-user-check text-slate"></i> Selección de Cliente</h2>
        </div>

        <div class="search-container">
          <label style="font-weight: 600; color: #334155; display:block; margin-bottom: 8px;">Cliente Seleccionado</label>
          <div id="cliente_seleccionado_box" style="padding: 16px; border: 1px dashed #cbd5e1; border-radius: 12px; background: #f8fafc; margin-bottom: 12px; transition: all 0.2s;">
             <span id="cliente_seleccionado_text" class="text-muted">Ningún cliente seleccionado</span>
          </div>
          <button type="button" class="btn-v3-outline-secondary" onclick="document.getElementById('modal-buscar-cliente').style.display='flex'" style="width:100%; justify-content:center;">
              <i class="fa-solid fa-magnifying-glass"></i> Buscar Cliente
          </button>
          <input type="hidden" name="id_cliente" id="id_cliente" required>
        </div>
      </div>

      <!-- =================== DETALLES DE CAPITAL =================== -->
      <div class="bento-card" style="padding: 24px;">
        <div class="b-header-line" style="margin-bottom: 20px;">
          <h2 style="font-size: 1.25rem;"><i class="fa-solid fa-money-bill-wave text-emerald"></i> Detalles del Préstamo</h2>
        </div>

        <!-- ARS como moneda principal -->
        <div class="form-grid">
          <div class="form-group" style="grid-column: span 2;">
            <label>Monto a Prestar / Capital (ARS)</label>
            <input type="text" id="monto_capital_ars" name="monto_capital_ars" class="form-control" placeholder="0,00" autocomplete="off" required>
            <small class="text-muted" id="monto_capital_usd_label">U$S 0.00 (cotización referencial)</small>
          </div>
        </div>

        <!-- =================== CUOTAS (calculo en ARS) =================== -->
        <div id="cuotas-box" style="margin-top: 20px;">
          <div class="card-panel" style="background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 12px; padding: 20px;">
            <h5 style="margin-top:0; margin-bottom: 15px; color: var(--color-primary); font-weight: 600;">
              <i class="fa-solid fa-calculator"></i> Calculadora de Cuotas
            </h5>
            
            <div class="form-grid" style="grid-template-columns: 1fr 1fr;">
              <div class="form-group">
                <label for="cantidad_cuotas">Cantidad de Cuotas</label>
                <input type="number" id="cantidad_cuotas" name="cantidad_cuotas" class="form-control" value="12" min="1" required>
              </div>
              <div class="form-group">
                <label for="fecha_inicio_cobro">Inicio de Cobro</label>
                <input type="date" id="fecha_inicio_cobro" name="fecha_inicio_cobro" class="form-control" required>
                <small class="text-muted">Fecha del vencimiento de la 1° cuota. Por defecto: +1 mes.</small>
              </div>
            </div>

            <div class="form-grid" style="grid-template-columns: 1fr 1fr;">
              <div class="form-group">
                <label for="tna_anual">TNA Anual (%)</label>
                <input type="number" id="tna_anual" name="tna_anual" class="form-control" step="0.01" placeholder="Ej: 48.00">
                <small class="text-muted">Tasa Nominal Anual.</small>
              </div>
              <div class="form-group">
                <label for="interes_mensual">% Interés Directo (Mensual)</label>
                <input type="number" id="interes_mensual" name="interes_mensual" class="form-control" step="0.01" placeholder="Ej: 5.00">
                <small class="text-muted">Si se llena, anula la TNA (interés directo).</small>
              </div>
            </div>

            <hr style="margin: 15px 0; border-color: #e0e0e0;">

            <div class="form-group" style="padding: 15px; border-radius: 8px; border: 1px solid #d0d0d0; text-align: center;">
              <label style="font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; color: #666;">Valor de la Cuota (ARS)</label>
              <div style="font-size: 1.8rem; font-weight: 700; color: var(--color-primary); margin: 5px 0;">
                <span id="display_valor_cuota">$ 0,00</span>
              </div>
              <div id="valor_cuota_usd_label" class="text-muted" style="font-size: 0.9rem;">U$S 0.00</div>
              <!-- Se usa para visualizacion en PHP si es necesario -->
              <input type="hidden" id="valor_cuota_ars" name="valor_cuota_ars">
            </div>
            
          </div>
        </div>

        <button type="submit" class="btn-v3-primary" style="width: 100%; justify-content: center; padding: 14px; font-size: 16px; font-weight: 700; margin-top: 16px;">
          <i class="fa-solid fa-check"></i> Generar Préstamo
        </button>
      </div>
    </div>

    <!-- =================== RESUMEN =================== -->
    <div class="sale-summary">
      <div class="summary-container" style="background: transparent; box-shadow: none; padding: 0;">
        <h4 style="margin-bottom: 16px; font-size: 1.25rem; font-weight: 800; color: #0f172a;">Resumen del Plan</h4>

        <!-- Tarjeta Cliente -->
        <div class="selected-vehicle" style="border-color:#10b981; background:#fff; margin-bottom:16px; border-radius:12px; overflow:hidden;">
          <div class="summary-header" style="background:linear-gradient(135deg,#10b981,#047857); padding:12px 16px;">
            <h4 style="margin:0; font-size:1rem; color:#fff;"><i class="fa-solid fa-user"></i> Cliente Beneficiario</h4>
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

              <!-- Capital -->
              <div class="cost-item" style="padding-top:10px; font-size:15px;">
                <span><strong>Capital Otorgado</strong></span>
                <strong id="summary_capital_ars" style="color:#1565C0; font-size:16px;">$ 0,00</strong>
              </div>
              <div class="cost-item usd" style="justify-content:flex-end;">
                <small id="summary_capital_usd">U$S 0.00</small>
              </div>
            </div>

            <!-- Detalles de cuotas -->
            <div id="summary-details-finance" style="margin-top:14px; padding-top:14px; border-top:2px solid #e0e0e0;">
              <div style="font-size:0.8rem; text-transform:uppercase; letter-spacing:1px; color:#888; margin-bottom:8px;">Plan de Amortización</div>
              <div class="cost-summary" style="gap:4px;">
                <div class="cost-item"><span>Cuota Mensual (<span id="summary_cant_cuotas">12</span>x)</span><strong id="summary_cuota_mensual_ars">$ 0,00</strong></div>
                <div class="cost-item secondary"><span>Total Intereses</span><strong id="summary_total_intereses_ars">$ 0,00</strong></div>
                <div class="cost-item total"><span>Total a Devolver</span><strong id="summary_total_a_pagar_ars">$ 0,00</strong></div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</form>

<!-- MODAL CLIENTES (Reutilizado de ventas) -->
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
  window.TNA_DEFAULT = <?= json_encode($tna_anual_cfg) ?>;

  document.addEventListener('DOMContentLoaded', function() {
    var inpTnaAnual = document.getElementById('tna_anual');
    if (inpTnaAnual && (!inpTnaAnual.value || Number(inpTnaAnual.value) === 0)) {
      var tnaDef = Number(window.TNA_DEFAULT || 0);
      if (tnaDef > 0) inpTnaAnual.value = tnaDef.toFixed(2);
    }

    var cotiz = Number((document.getElementById('cotizacion_dolar_venta') || {}).value || 0) || 0;

    var montoCapitalArs = document.getElementById('monto_capital_ars');
    var montoCapitalUsdLbl = document.getElementById('monto_capital_usd_label');
    var cantCuotas = document.getElementById('cantidad_cuotas');
    var tnaAnual = document.getElementById('tna_anual');
    var interesMensual = document.getElementById('interes_mensual');
    
    var summaryCapitalArs = document.getElementById('summary_capital_ars');
    var summaryCapitalUsd = document.getElementById('summary_capital_usd');
    var sCantCuotas = document.getElementById('summary_cant_cuotas');
    var sCuotaArs = document.getElementById('summary_cuota_mensual_ars');
    var sTotArs = document.getElementById('summary_total_a_pagar_ars');
    var sIntArs = document.getElementById('summary_total_intereses_ars');

    var valorCuotaArs = document.getElementById('valor_cuota_ars');
    var displayValorCuota = document.getElementById('display_valor_cuota');
    var valorCuotaUsdLbl = document.getElementById('valor_cuota_usd_label');

    var hidCapitalUsd = document.getElementById('monto_capital_usd');
    var hidValorCuotaUsd = document.getElementById('valor_cuota_usd');

    // Default 1 month ahead
    var fechaInicio = document.getElementById('fecha_inicio_cobro');
    if (fechaInicio && !fechaInicio.value) {
        var d = new Date();
        d.setMonth(d.getMonth() + 1);
        fechaInicio.value = d.toISOString().slice(0,10);
    }

    function n(x) {
      if (typeof x === 'number') return x;
      if (!x) return 0;
      var s = String(x).trim();
      if (!s) return 0;
      if (s.indexOf(',') !== -1) { s = s.replace(/\./g, '').replace(',', '.'); } 
      else if (s.indexOf('.') !== -1) {
         var dotCount = (s.match(/\./g) || []).length;
         if (dotCount > 1) { s = s.replace(/\./g, ''); }
         else {
           var parts = s.split('.');
           if (parts[1] && parts[1].length === 3 && parts[0].length <= 3) { s = s.replace(/\./g, ''); }
         }
      }
      return parseFloat(s) || 0;
    }

    function fmtUSD(v) { return 'U$S ' + (Number(v || 0)).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function valARS(v) { return (Number(v || 0)).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function fmtARS(v) { return '$ ' + (Number(v || 0)).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    function formatInput(e) {
      var val = n(e.target.value);
      if (val !== 0 || e.target.value !== '') { e.target.value = valARS(val); }
      recalc();
    }

    function tasaMensual() {
      var im = n(interesMensual && interesMensual.value);
      if (im > 0) return im / 100.0;
      var ta = n(tnaAnual && tnaAnual.value);
      if (ta > 0) return (ta / 12.0) / 100.0;
      return 0;
    }

    function recalc() {
      var capArs = n(montoCapitalArs && montoCapitalArs.value);
      var cuo = Math.max(1, parseInt(cantCuotas && cantCuotas.value, 10) || 12);
      var t = tasaMensual();

      if (montoCapitalUsdLbl) {
          montoCapitalUsdLbl.textContent = fmtUSD(cotiz > 0 ? capArs / cotiz : 0);
      }
      if (summaryCapitalArs) summaryCapitalArs.textContent = fmtARS(capArs);
      if (summaryCapitalUsd) summaryCapitalUsd.textContent = fmtUSD(cotiz > 0 ? capArs / cotiz : 0);
      if (sCantCuotas) sCantCuotas.textContent = cuo;
      if (hidCapitalUsd) hidCapitalUsd.value = (cotiz > 0 ? (capArs / cotiz).toFixed(2) : '0.00');

      var cuotaArs = 0, totalArs = 0, interesesArs = 0;
      if (capArs > 0) {
        if (t > 0) {
            // Interés directo simple (TNA mensual * meses)
            interesesArs = capArs * t * cuo;
            totalArs = capArs + interesesArs;
            cuotaArs = totalArs / cuo;
        } else {
            cuotaArs = capArs / cuo;
            totalArs = capArs;
            interesesArs = 0;
        }
      }

      if (valorCuotaArs) valorCuotaArs.value = valARS(cuotaArs);
      if (displayValorCuota) displayValorCuota.textContent = fmtARS(cuotaArs);
      if (valorCuotaUsdLbl) valorCuotaUsdLbl.textContent = fmtUSD(cotiz > 0 ? cuotaArs / cotiz : 0);
      if (sCuotaArs) sCuotaArs.textContent = fmtARS(cuotaArs);
      if (sTotArs) sTotArs.textContent = fmtARS(totalArs);
      if (sIntArs) sIntArs.textContent = fmtARS(interesesArs);
      if (hidValorCuotaUsd) hidValorCuotaUsd.value = (cotiz > 0 ? (cuotaArs / cotiz).toFixed(2) : '0.00');
    }

    // Event listeners
    ['input', 'change'].forEach(ev => {
      [cantCuotas, tnaAnual, interesMensual].forEach(el => {
        if (el) el.addEventListener(ev, recalc);
      });
    });

    if (montoCapitalArs) {
        montoCapitalArs.addEventListener('blur', formatInput);
        // También recalcular while typing
        montoCapitalArs.addEventListener('input', recalc);
    }

    recalc();

    document.getElementById('form-prestamo').addEventListener('submit', function() {
        var capArsTexto = montoCapitalArs.value;
        var numCap = n(capArsTexto);
        // Transform user ARS string format back to unformatted numeric for submission
        montoCapitalArs.value = numCap; 
        recalc(); // asegura values en hidden (USD)
    });
  });
</script>

<script src="../../assets/js/sales-search.js?v=<?= time() ?>"></script>
<?php include '../../includes/footer.php'; ?>
