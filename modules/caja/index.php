<?php
// modules/caja/index.php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }
include '../../includes/header.php';

$today = date('Y-m-d');
$fromDefault = date('Y-m-d', strtotime('-30 days'));
?>
<div class="page-header">
  <div class="header-content d-flex justify-content-between align-items-center w-100">
    <h1><i class="fa-solid fa-cash-register"></i> Caja</h1>
    <button class="btn btn-danger" id="btn-add-expense"><i class="fa-solid fa-plus"></i> Cargar Gasto</button>
  </div>
</div>

<!-- Filtros -->
<div class="form-container" style="margin-bottom:16px;">
  <div class="form-grid" >
    <div class="form-group">
      <label>Desde</label>
      <input type="date" id="r-from" value="<?php echo $fromDefault; ?>">
    </div>
    <div class="form-group">
      <label>Hasta</label>
      <input type="date" id="r-to" value="<?php echo $today; ?>">
    </div>
    <div class="form-group">
      <label>&nbsp;</label>
      <button id="btn-run" class="btn btn-primary">
        <i class="fa-solid fa-rotate"></i> Aplicar
      </button>
    </div>
    <div class="form-group">
      <label>&nbsp;</label>
      <div class="btn-group">
        <a id="r-hoy" class="btn btn-outline-secondary">Hoy</a>
        <a id="r-mes" class="btn btn-outline-secondary">Mes</a>
        <a id="r-30" class="btn btn-outline-secondary">30 días</a>
      </div>
    </div>
  </div>
</div>

<!-- KPIs (mismo estilo que el dashboard) -->
<div class="kpi-grid" id="kpis">
  <div class="kpi-card">
    <div class="card-icon" style="background-color:#27ae6040;">
      <i class="fa-solid fa-vault" style="color:#27ae60;"></i>
    </div>
    <div class="card-info">
      <h2 id="kpi-adentro-usd">U$S —</h2>
      <p>Caja Adentro</p>
      <small id="kpi-adentro-ars" class="text-muted">$ —</small>
    </div>
  </div>

  <div class="kpi-card">
    <div class="card-icon" style="background-color:#f2994a40;">
      <i class="fa-solid fa-building-columns" style="color:#f2994a;"></i>
    </div>
    <div class="card-info">
      <h2 id="kpi-afuera-usd">U$S —</h2>
      <p>Caja Afuera</p>
      <small id="kpi-afuera-ars" class="text-muted">$ —</small>
    </div>
  </div>

  <div class="kpi-card">
    <div class="card-icon" style="background-color:#2980b940;">
      <i class="fa-regular fa-credit-card" style="color:#2980b9;"></i>
    </div>
    <div class="card-info">
      <h2 id="kpi-cuotas-pend-usd">U$S —</h2>
      <p>Cuotas Pendientes</p>
      <small id="kpi-cuotas-pend-ars" class="text-muted">$ —</small>
    </div>
  </div>

  <div class="kpi-card">
    <div class="card-icon" style="background-color:#8e44ad40;">
      <i class="fa-solid fa-circle-check" style="color:#8e44ad;"></i>
    </div>
    <div class="card-info">
      <h2 id="kpi-cuotas-pag-usd">U$S —</h2>
      <p>Cuotas Pagadas</p>
      <small id="kpi-cuotas-pag-ars" class="text-muted">$ —</small>
    </div>
  </div>
</div>

<!-- Tabs -->
<div class="tab-container" style="margin-top:16px;">
  <div class="tab-nav">
    <button class="tab-link active" data-tab="tab-resumen"><i class="fa-solid fa-scale-balanced"></i> Resumen</button>
    <button class="tab-link" data-tab="tab-cuotas"><i class="fa-regular fa-credit-card"></i> Cuotas</button>
    <button class="tab-link" data-tab="tab-costos"><i class="fa-solid fa-sack-dollar"></i> Costos</button>
    <button class="tab-link" data-tab="tab-margen"><i class="fa-solid fa-chart-line"></i> Márgenes</button>
  </div>

  <div class="tab-content">
    <!-- Resumen -->
    <div id="tab-resumen" class="tab-pane active">
      <div class="form-container">
        <div class="section-header"><h2>Caja</h2></div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr><th></th><th class="text-end">USD</th><th class="text-end">ARS</th></tr>
            </thead>
            <tbody id="tb-caja">
              <tr><td>Adentro</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Afuera</td> <td class="text-end">—</td><td class="text-end">—</td></tr>
            </tbody>
          </table>
        </div>

        <div class="section-header" style="margin-top:10px;"><h3>Detalle de ingresos</h3></div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr><th>Concepto</th><th class="text-end">USD</th><th class="text-end">ARS</th></tr>
            </thead>
            <tbody id="tb-detalle">
              <tr><td>Ventas Contado</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Anticipos</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Cuotas Pagadas</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Cuotas Pendientes</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Pagos Consignación</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Saldos Consignación</td><td class="text-end">—</td><td class="text-end">—</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Cuotas -->
    <div id="tab-cuotas" class="tab-pane">
      <div class="form-container">
        <div class="section-header"><h2>Cuotas</h2></div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr><th></th><th class="text-end">Cantidad</th><th class="text-end">USD</th><th class="text-end">ARS</th></tr>
            </thead>
            <tbody id="tb-cuotas">
              <tr><td>Pendientes</td><td class="text-end">—</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Pagadas</td>   <td class="text-end">—</td><td class="text-end">—</td><td class="text-end">—</td></tr>
            </tbody>
          </table>
        </div>
        <a class="btn btn-outline-primary" href="../cuotas/index.php" target="_blank">
          <i class="fa-regular fa-credit-card"></i> Ir al módulo de Cuotas
        </a>
      </div>
    </div>

    <!-- Costos -->
    <div id="tab-costos" class="tab-pane">
      <div class="form-container" style="margin-bottom: 24px;">
        <div class="section-header"><h2>Costos y Gastos Totales</h2></div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light"><tr><th>Concepto</th><th class="text-end">USD</th><th class="text-end">ARS</th></tr></thead>
            <tbody id="tb-costos">
              <tr><td><strong>Gastos Generales</strong> (Local, etc)</td><td class="text-end text-danger">—</td><td class="text-end text-danger">—</td></tr>
              <tr><td>Ventas — Compra</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Ventas — Gastos (Preparación)</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td><strong>Ventas — Total</strong></td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Stock — Compra</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Stock — Gastos (Preparación)</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td><strong>Stock — Total</strong></td><td class="text-end">—</td><td class="text-end">—</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="form-container">
        <div class="section-header"><h2><i class="fa-solid fa-list"></i> Detalle de Gastos Generales</h2></div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr>
                <th>Fecha</th>
                <th>Descripción</th>
                <th class="text-end">USD</th>
                <th class="text-end">ARS</th>
              </tr>
            </thead>
            <tbody id="tb-gastos-detalle">
              <tr><td colspan="4" class="text-center text-muted">Cargando detalles...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Márgenes -->
    <div id="tab-margen" class="tab-pane">
      <div class="form-container">
        <div class="section-header"><h2>Márgenes</h2></div>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light"><tr><th></th><th class="text-end">USD</th><th class="text-end">ARS</th></tr></thead>
            <tbody id="tb-margen">
              <tr><td>Neto Cobrado</td><td class="text-end">—</td><td class="text-end">—</td></tr>
              <tr><td>Neto Proyectado</td><td class="text-end">—</td><td class="text-end">—</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</div>

<!-- Modal Cargar Gasto -->
<div id="modalGasto" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(15,23,42,0.6); z-index:9999; align-items:center; justify-content:center; padding: 20px; backdrop-filter: blur(2px);">
  <div class="bento-card" style="width: 100%; max-width: 500px; display: flex; flex-direction: column; padding: 0; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
    <div style="padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
      <h5 style="margin: 0; font-size: 1.25rem; font-weight: 700; color: #0f172a;"><i class="fa-solid fa-file-invoice" style="color: #e51010;"></i> Cargar Gasto General</h5>
      <button type="button" class="btn-v3-link" onclick="document.getElementById('modalGasto').style.display='none'" style="padding: 4px; color: #64748b; background: transparent; border: none; font-size: 1.5rem; cursor: pointer;"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div style="padding: 24px; background: #fff;">
        <form id="formGasto">
          <div class="form-group mb-3">
            <label style="font-weight: 600; color: #334155;">Descripción del Gasto *</label>
            <input type="text" id="g-desc" class="form-control" placeholder="Ej: Luz, Alquiler" required autocomplete="off">
          </div>
          <div class="form-group mb-3">
            <label style="font-weight: 600; color: #334155;">Monto (ARS) *</label>
            <input type="number" id="g-monto" class="form-control" step="0.01" required autocomplete="off">
          </div>
          <div class="form-group mb-3">
            <label style="font-weight: 600; color: #334155;">Fecha del Gasto</label>
            <input type="date" id="g-fecha" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
        </form>
    </div>
    <div style="padding: 16px 24px; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: flex-end; gap: 12px;">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('modalGasto').style.display='none'">Cancelar</button>
        <button type="button" class="btn btn-primary" id="btn-save-gasto"><i class="fa-solid fa-save"></i> Guardar</button>
    </div>
  </div>
</div>

<!-- Custom Toast -->
<div id="custom-toast" style="display:none; position:fixed; bottom:24px; right:24px; background-color:#10b981; color:white; padding:16px 24px; border-radius:12px; box-shadow:0 10px 15px -3px rgba(0,0,0,0.1), 0 4px 6px -2px rgba(0,0,0,0.05); z-index:10000; font-weight:600; font-size:16px; align-items:center; gap:12px; transition:opacity 0.3s ease;">
  <i id="custom-toast-icon" class="fa-solid fa-circle-check" style="font-size:1.4rem;"></i>
  <span id="custom-toast-msg">Guardado correctamente.</span>
</div>

<script>
function showToast(msg, isError = false) {
  var t = document.getElementById('custom-toast');
  var m = document.getElementById('custom-toast-msg');
  var i = document.getElementById('custom-toast-icon');
  if(!t || !m) return;
  
  m.textContent = msg;
  t.style.backgroundColor = isError ? '#ef4444' : '#10b981';
  if(i) i.className = isError ? 'fa-solid fa-circle-xmark' : 'fa-solid fa-circle-check';
  
  t.style.opacity = '0';
  t.style.display = 'flex';
  setTimeout(() => t.style.opacity = '1', 10);
  
  setTimeout(() => {
    t.style.opacity = '0';
    setTimeout(() => t.style.display = 'none', 300);
  }, 3500);
}

(function(){
  // Tabs
  function openTab(id){
    document.querySelectorAll('.tab-link').forEach(b=>b.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));
    var btn=document.querySelector('.tab-link[data-tab="'+id+'"]');
    var pane=document.getElementById(id);
    if(btn) btn.classList.add('active');
    if(pane) pane.classList.add('active');
  }
  document.querySelectorAll('.tab-link').forEach(b=>b.addEventListener('click',()=>openTab(b.getAttribute('data-tab'))));

  // Formatters
  function moneyUSD(n){ return 'U$S '+Number(n||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2}); }
  function moneyARS(n){ return '$ '+new Intl.NumberFormat('es-AR',{minimumFractionDigits:2,maximumFractionDigits:2}).format(Number(n||0)); }

  // Helpers de tabla
  function setRow(tbody,rowIdx,usd,ars){
    var tr=tbody.querySelectorAll('tr')[rowIdx]; if(!tr) return;
    tr.querySelectorAll('td')[1].textContent = moneyUSD(usd);
    tr.querySelectorAll('td')[2].textContent = moneyARS(ars);
  }
  function setRow4(tbody,rowIdx,cnt,usd,ars){
    var tr=tbody.querySelectorAll('tr')[rowIdx]; if(!tr) return;
    tr.querySelectorAll('td')[1].textContent = Number(cnt||0).toLocaleString('es-AR');
    tr.querySelectorAll('td')[2].textContent = moneyUSD(usd);
    tr.querySelectorAll('td')[3].textContent = moneyARS(ars);
  }

  // KPIs
  function setKPI(idUsd, idArs, usd, ars){
    var u=document.getElementById(idUsd), a=document.getElementById(idArs);
    if(u) u.textContent = moneyUSD(usd);
    if(a) a.textContent = moneyARS(ars);
  }

  // Presets de fechas
  document.getElementById('r-hoy').addEventListener('click',function(){
    var h=new Date().toISOString().slice(0,10);
    document.getElementById('r-from').value=h;
    document.getElementById('r-to').value=h;
    run();
  });
  document.getElementById('r-mes').addEventListener('click',function(){
    var d=new Date(), y=d.getFullYear(), m=d.getMonth();
    document.getElementById('r-from').value=new Date(y,m,1).toISOString().slice(0,10);
    document.getElementById('r-to').value  =new Date(y,m+1,0).toISOString().slice(0,10);
    run();
  });
  document.getElementById('r-30').addEventListener('click',function(){
    var t=new Date(), f=new Date(t.getTime()-29*24*3600*1000);
    document.getElementById('r-from').value=f.toISOString().slice(0,10);
    document.getElementById('r-to').value  =t.toISOString().slice(0,10);
    run();
  });

  // Modal Gasto
  var modalGasto = document.getElementById('modalGasto');
  document.getElementById('btn-add-expense').addEventListener('click', function(){
    document.getElementById('formGasto').reset();
    document.getElementById('g-fecha').value = new Date().toISOString().slice(0,10);
    modalGasto.style.display = 'flex';
  });

  document.getElementById('btn-save-gasto').addEventListener('click', function(){
    var desc = document.getElementById('g-desc').value.trim();
    var monto = document.getElementById('g-monto').value;
    var fecha = document.getElementById('g-fecha').value;
    if(!desc || !monto){
        showToast('Debe completar la descripción y el monto.', true);
        return;
    }
    
    var fd = new FormData();
    fd.append('descripcion_gasto', desc);
    fd.append('monto_ars', monto);
    fd.append('fecha_gasto', fecha);

    fetch('gasto_general_guardar.php', { method: 'POST', body: fd })
      .then(r => r.json())
      .then(d => {
          if(d.status === 'success'){
              showToast('Gasto guardado correctamente.');
              modalGasto.style.display = 'none';
              run();
          } else {
              showToast(d.message || 'Ocurrió un error', true);
          }
      }).catch(e => showToast(e.message, true));
  });

  // Carga de datos
  function run(){
    var f=document.getElementById('r-from').value, t=document.getElementById('r-to').value;
    fetch('finanzas_datos.php?from='+encodeURIComponent(f)+'&to='+encodeURIComponent(t))
      .then(r=>r.text())
      .then(txt=>{ try { return JSON.parse(txt); } catch(e){ throw new Error('Respuesta no JSON: '+txt.slice(0,300)); } })
      .then(d=>{
        if(!(d && d.status==='success')) throw new Error(d && d.message ? d.message : 'Error');

        // KPIs
        setKPI('kpi-adentro-usd','kpi-adentro-ars', d.totales.usd.adentro, d.totales.ars.adentro);
        setKPI('kpi-afuera-usd','kpi-afuera-ars',   d.totales.usd.afuera,  d.totales.ars.afuera);
        setKPI('kpi-cuotas-pend-usd','kpi-cuotas-pend-ars', d.cuotas.pendientes.usd, d.cuotas.pendientes.ars);
        setKPI('kpi-cuotas-pag-usd','kpi-cuotas-pag-ars',   d.cuotas.pagadas.usd,    d.cuotas.pagadas.ars);

        // Caja
        var tbC=document.getElementById('tb-caja');
        setRow(tbC,0,d.totales.usd.adentro,d.totales.ars.adentro);
        setRow(tbC,1,d.totales.usd.afuera ,d.totales.ars.afuera );

        // Detalle
        var tbD=document.getElementById('tb-detalle');
        setRow(tbD,0,d.detalle.usd.ventas_contado    ,d.detalle.ars.ventas_contado);
        setRow(tbD,1,d.detalle.usd.anticipos         ,d.detalle.ars.anticipos);
        setRow(tbD,2,d.detalle.usd.cuotas_pagadas    ,d.detalle.ars.cuotas_pagadas);
        setRow(tbD,3,d.detalle.usd.cuotas_pendientes ,d.detalle.ars.cuotas_pendientes);
        setRow(tbD,4,d.detalle.usd.consignacion_pagos,d.detalle.ars.consignacion_pagos);
        setRow(tbD,5,d.detalle.usd.consignacion_saldos,d.detalle.ars.consignacion_saldos);

        // Cuotas
        var tbQ=document.getElementById('tb-cuotas');
        setRow4(tbQ,0,d.cuotas.pendientes.count,d.cuotas.pendientes.usd,d.cuotas.pendientes.ars);
        setRow4(tbQ,1,d.cuotas.pagadas.count   ,d.cuotas.pagadas.usd   ,d.cuotas.pagadas.ars);

        // Costos
        var tbK=document.getElementById('tb-costos');
        setRow(tbK,0,d.costos.usd.gastos_generales,d.costos.ars.gastos_generales);
        setRow(tbK,1,d.costos.usd.ventas_compra,d.costos.ars.ventas_compra);
        setRow(tbK,2,d.costos.usd.ventas_gastos,d.costos.ars.ventas_gastos);
        setRow(tbK,3,d.costos.usd.ventas_total ,d.costos.ars.ventas_total );
        setRow(tbK,4,d.costos.usd.stock_compra ,d.costos.ars.stock_compra );
        setRow(tbK,5,d.costos.usd.stock_gastos ,d.costos.ars.stock_gastos );
        setRow(tbK,6,d.costos.usd.stock_total  ,d.costos.ars.stock_total  );

        // Detalle Gastos
        var tbGd = document.getElementById('tb-gastos-detalle');
        tbGd.innerHTML = '';
        if (d.costos.detalle_gastos && d.costos.detalle_gastos.length > 0) {
            d.costos.detalle_gastos.forEach(gasto => {
                var localDate = new Date(gasto.fecha + 'T00:00:00');
                var fDate = localDate.toLocaleDateString('es-AR');
                tbGd.innerHTML += `
                    <tr>
                        <td>${fDate}</td>
                        <td><strong>${gasto.descripcion}</strong></td>
                        <td class="text-end text-danger">${moneyUSD(gasto.monto_usd)}</td>
                        <td class="text-end text-danger">${moneyARS(gasto.monto_ars)}</td>
                    </tr>
                `;
            });
        } else {
            tbGd.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No se registraron gastos generales en este periodo.</td></tr>';
        }

        // Márgenes
        var tbM=document.getElementById('tb-margen');
        setRow(tbM,0,d.margen.usd.neto_cobrado   ,d.margen.ars.neto_cobrado);
        setRow(tbM,1,d.margen.usd.neto_proyectado,d.margen.ars.neto_proyectado);
      })
      .catch(err=>alert(err.message));
  }

  document.getElementById('btn-run').addEventListener('click',run);
  // Primera carga
  run();
})();
</script>

<?php include '../../includes/footer.php'; ?>
