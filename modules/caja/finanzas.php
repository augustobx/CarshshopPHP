<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

$today = date('Y-m-d');
$default_from = date('Y-m-d', strtotime('-30 days'));
$from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : $default_from;
$to   = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])   ? $_GET['to']   : $today;

include '../../includes/header.php';
?>

<div class="page-header">
  <h1><i class="fa-solid fa-chart-pie"></i> Reporte Financiero</h1>
</div>

<div class="form-container" style="margin-bottom:16px;">
  <div class="form-grid" >
    <div class="form-group">
      <label>Desde</label>
      <input type="date" id="f-from" value="<?php echo htmlspecialchars($from); ?>">
    </div>
    <div class="form-group">
      <label>Hasta</label>
      <input type="date" id="f-to" value="<?php echo htmlspecialchars($to); ?>">
    </div>
    <div class="form-group">
      <label>&nbsp;</label>
      <button id="btn-aplicar" class="btn btn-primary"><i class="fa-solid fa-rotate"></i> Aplicar</button>
    </div>
    <div class="form-group">
      <label>&nbsp;</label>
      <a id="btn-hoy" class="btn btn-outline-secondary">Hoy</a>
      <a id="btn-mes" class="btn btn-outline-secondary">Mes</a>
      <a id="btn-30" class="btn btn-outline-secondary">30 días</a>
    </div>
  </div>
</div>

<div class="tab-container">
  <div class="tab-nav">
    <button class="tab-link active" data-tab="tab-resumen"><i class="fa-solid fa-gauge-high"></i> Resumen</button>
    <button class="tab-link" data-tab="tab-detalle"><i class="fa-solid fa-table-list"></i> Detalle</button>
    <button class="tab-link" data-tab="tab-margenes"><i class="fa-solid fa-scale-balanced"></i> Costos & Márgenes</button>
  </div>

  <div class="tab-content">
    <!-- RESUMEN -->
    <div id="tab-resumen" class="tab-pane active">
      <div class="form-container">
        <div class="info-grid" >
          <div class="info-item"><strong>Rango</strong><span id="r-range">—</span></div>
          <div class="info-item"><strong>Dólar (venta)</strong><span id="r-dolar">—</span></div>
          <div class="info-item"><strong>USD Adentro</strong><span id="r-usd-in">—</span></div>
          <div class="info-item"><strong>USD Afuera</strong><span id="r-usd-out">—</span></div>
        </div>

        <div class="info-grid" >
          <div class="info-item"><strong>Saldo Neto USD</strong><span id="r-usd-net">—</span></div>
          <div class="info-item"><strong>ARS Adentro</strong><span id="r-ars-in">—</span></div>
          <div class="info-item"><strong>ARS Afuera</strong><span id="r-ars-out">—</span></div>
        </div>
        <div class="info-grid" >
          <div class="info-item"><strong>Saldo Neto ARS</strong><span id="r-ars-net">—</span></div>
        </div>
      </div>
    </div>

    <!-- DETALLE -->
    <div id="tab-detalle" class="tab-pane">
      <div class="form-container">
        <h4>Detalle en USD</h4>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr><th>Concepto</th><th class="text-end">Adentro (USD)</th><th class="text-end">Afuera (USD)</th></tr>
            </thead>
            <tbody id="t-usd"></tbody>
          </table>
        </div>

        <h4 class="mt-4">Detalle en ARS</h4>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr><th>Concepto</th><th class="text-end">Adentro (ARS)</th><th class="text-end">Afuera (ARS)</th></tr>
            </thead>
            <tbody id="t-ars"></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- COSTOS & MÁRGENES -->
    <div id="tab-margenes" class="tab-pane">
      <div class="form-container">
        <div class="section-header">
          <h2><i class="fa-solid fa-scale-balanced"></i> Costos y Márgenes</h2>
        </div>

        <div class="info-grid" >
          <div class="info-item"><strong>Costos de Ventas (USD)</strong><span id="m-costos-ventas-usd">—</span></div>
          <div class="info-item"><strong>Neto Cobrado (USD)</strong><span id="m-neto-cobrado-usd">—</span></div>
          <div class="info-item"><strong>Neto Proyectado (USD)</strong><span id="m-neto-proy-usd">—</span></div>
        </div>

        <div class="info-grid" >
          <div class="info-item"><strong>Costos de Ventas (ARS)</strong><span id="m-costos-ventas-ars">—</span></div>
          <div class="info-item"><strong>Neto Cobrado (ARS)</strong><span id="m-neto-cobrado-ars">—</span></div>
          <div class="info-item"><strong>Neto Proyectado (ARS)</strong><span id="m-neto-proy-ars">—</span></div>
        </div>

        <h5 class="mt-4">Desglose de Costos (Ventas)</h5>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr>
                <th>Concepto</th>
                <th class="text-end">USD</th>
                <th class="text-end">ARS</th>
              </tr>
            </thead>
            <tbody id="t-costos"></tbody>
          </table>
        </div>

        <h5 class="mt-4">Stock (Costo acumulado no vendido)</h5>
        <div class="table-responsive">
          <table class="table table-sm table-striped align-middle system-table striped">
            <thead class="table-light">
              <tr>
                <th>Concepto</th>
                <th class="text-end">USD</th>
                <th class="text-end">ARS</th>
              </tr>
            </thead>
            <tbody id="t-stock"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  function openTab(id){
    document.querySelectorAll('.tab-link').forEach(b=>b.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(p=>p.classList.remove('active'));
    var btn=document.querySelector('.tab-link[data-tab="'+id+'"]');
    var pane=document.getElementById(id);
    if(btn) btn.classList.add('active');
    if(pane) pane.classList.add('active');
  }
  document.querySelectorAll('.tab-link').forEach(function(b){
    b.addEventListener('click', function(){ openTab(b.getAttribute('data-tab')); });
  });

  function moneyUSD(n){ return 'U$S '+Number(n||0).toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2}); }
  function moneyARS(n){ return '$ '+new Intl.NumberFormat('es-AR',{minimumFractionDigits:2, maximumFractionDigits:2}).format(Number(n||0)); }

  function td3(label, usd, ars){
    return '<tr>'
      +'<td>'+label+'</td>'
      +'<td class="text-end">'+moneyUSD(usd)+'</td>'
      +'<td class="text-end">'+moneyARS(ars)+'</td>'
      +'</tr>';
  }
  function td2(label, inV, outV, isUsd){
    return '<tr>'
      +'<td>'+label+'</td>'
      +'<td class="text-end">'+(isUsd?moneyUSD(inV):moneyARS(inV))+'</td>'
      +'<td class="text-end">'+(isUsd?moneyUSD(outV):moneyARS(outV))+'</td>'
      +'</tr>';
  }

  function render(d){
    var D = d.dolar_blue || 0;
    var rang = d.range ? (d.range.from+' → '+d.range.to) : '—';
    document.getElementById('r-range').textContent = rang;

    // --- Resumen
    var usdIn = d.totales.usd.adentro || 0;
    var usdOut= d.totales.usd.afuera  || 0;
    var arsIn = d.totales.ars.adentro || 0;
    var arsOut= d.totales.ars.afuera  || 0;

    document.getElementById('r-dolar').textContent = D ? moneyARS(D) : '—';
    document.getElementById('r-usd-in').textContent = moneyUSD(usdIn);
    document.getElementById('r-usd-out').textContent= moneyUSD(usdOut);
    document.getElementById('r-usd-net').textContent= moneyUSD(usdIn - usdOut);
    document.getElementById('r-ars-in').textContent = moneyARS(arsIn);
    document.getElementById('r-ars-out').textContent= moneyARS(arsOut);
    document.getElementById('r-ars-net').textContent= moneyARS(arsIn - arsOut);

    // --- Detalle Ingresos
    var du = d.detalle.usd, da = d.detalle.ars;
    document.getElementById('t-usd').innerHTML =
      td2('Ventas contado', du.ventas_contado, 0, true) +
      td2('Anticipos (cuotas)', du.anticipos, 0, true) +
      td2('Cuotas pagadas', du.cuotas_pagadas, 0, true) +
      td2('Cuotas pendientes', 0, du.cuotas_pendientes, true) +
      td2('Consignación - pagos', du.consignacion_pagos, 0, true) +
      td2('Consignación - saldo', 0, du.consignacion_saldos, true);

    document.getElementById('t-ars').innerHTML =
      td2('Ventas contado', da.ventas_contado, 0, false) +
      td2('Anticipos (cuotas)', da.anticipos, 0, false) +
      td2('Cuotas pagadas', da.cuotas_pagadas, 0, false) +
      td2('Cuotas pendientes', 0, da.cuotas_pendientes, false) +
      td2('Consignación - pagos', da.consignacion_pagos, 0, false) +
      td2('Consignación - saldo', 0, da.consignacion_saldos, false);

    // --- Costos & Márgenes
    var cu = d.costos.usd, ca = d.costos.ars;
    var mu = d.margen.usd, ma = d.margen.ars;

    document.getElementById('m-costos-ventas-usd').textContent = moneyUSD(cu.ventas_total || 0);
    document.getElementById('m-costos-ventas-ars').textContent = moneyARS(ca.ventas_total || 0);

    document.getElementById('m-neto-cobrado-usd').textContent = moneyUSD(mu.neto_cobrado || 0);
    document.getElementById('m-neto-proy-usd').textContent    = moneyUSD(mu.neto_proyectado || 0);
    document.getElementById('m-neto-cobrado-ars').textContent = moneyARS(ma.neto_cobrado || 0);
    document.getElementById('m-neto-proy-ars').textContent    = moneyARS(ma.neto_proyectado || 0);

    document.getElementById('t-costos').innerHTML =
      td3('Compra (vehículos vendidos)', cu.ventas_compra, ca.ventas_compra) +
      td3('Gastos (vehículos vendidos)', cu.ventas_gastos, ca.ventas_gastos) +
      '<tr class="table-secondary"><td><strong>Total costos ventas</strong></td><td class="text-end"><strong>'+moneyUSD(cu.ventas_total)+'</strong></td><td class="text-end"><strong>'+moneyARS(ca.ventas_total)+'</strong></td></tr>';

    document.getElementById('t-stock').innerHTML =
      td3('Compra (stock)', cu.stock_compra, ca.stock_compra) +
      td3('Gastos (stock)', cu.stock_gastos, ca.stock_gastos) +
      '<tr class="table-secondary"><td><strong>Total stock</strong></td><td class="text-end"><strong>'+moneyUSD(cu.stock_total)+'</strong></td><td class="text-end"><strong>'+moneyARS(ca.stock_total)+'</strong></td></tr>';
  }

  function loadData(){
    var f = document.getElementById('f-from').value;
    var t = document.getElementById('f-to').value;
    var qs = '?from='+encodeURIComponent(f)+'&to='+encodeURIComponent(t);
    fetch('finanzas_datos.php'+qs)
      .then(r=>r.text())
      .then(txt=>{ try{return JSON.parse(txt);}catch(e){ throw new Error('Respuesta no JSON: '+txt.slice(0,300)); } })
      .then(function(d){ if(!(d&&d.status==='success')) throw new Error(d && d.message ? d.message : 'Error'); render(d); })
      .catch(err=>{ alert(err.message); });
  }

  // Rápidos
  document.getElementById('btn-aplicar').addEventListener('click', loadData);
  document.getElementById('btn-hoy').addEventListener('click', function(){
    var hoy = new Date().toISOString().slice(0,10);
    document.getElementById('f-from').value = hoy;
    document.getElementById('f-to').value   = hoy;
    loadData();
  });
  document.getElementById('btn-mes').addEventListener('click', function(){
    var d = new Date(); var y=d.getFullYear(), m=d.getMonth();
    var from = new Date(y,m,1).toISOString().slice(0,10);
    var to   = new Date(y,m+1,0).toISOString().slice(0,10);
    document.getElementById('f-from').value = from;
    document.getElementById('f-to').value   = to;
    loadData();
  });
  document.getElementById('btn-30').addEventListener('click', function(){
    var to = new Date(); var from = new Date(to.getTime() - 29*24*3600*1000);
    document.getElementById('f-from').value = from.toISOString().slice(0,10);
    document.getElementById('f-to').value   = to.toISOString().slice(0,10);
    loadData();
  });

  // Init
  loadData();
})();
</script>

<?php include '../../includes/footer.php'; ?>
