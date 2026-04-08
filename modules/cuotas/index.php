<?php
require '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'listado';
$paramTipo = isset($_GET['origen']) ? $_GET['origen'] : '';
$paramId   = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$cotiz_global = (float) get_config_value($conn, 'dolar_blue');

include '../../includes/header.php';
?>
<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
  <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-calendar-check text-emerald"></i> Gestión de Cuotas</h1>
</div>

<!-- FILTROS LISTADO PLANES -->
<?php if ($activeTab === 'listado'): 
  $searchQ = htmlspecialchars($_GET['search'] ?? '');
  $tipoFiltro = htmlspecialchars($_GET['tipo_plan'] ?? '');
?>
<div class="bento-card" style="margin-bottom: 20px; padding: 16px 20px;">
  <form method="GET" action="index.php" class="row g-3 align-items-end">
    <input type="hidden" name="tab" value="listado">
    <div class="col-md-3">
      <label class="form-label" style="font-size: 13px; color: #555; font-weight: 600;">Tipo de Plan</label>
      <select name="tipo_plan" class="form-select" onchange="this.form.submit()">
        <option value="" <?= $tipoFiltro === '' ? 'selected' : '' ?>>Todos</option>
        <option value="Venta" <?= $tipoFiltro === 'Venta' ? 'selected' : '' ?>>Ventas de Vehículos</option>
        <option value="Prestamo" <?= $tipoFiltro === 'Prestamo' ? 'selected' : '' ?>>Préstamos Personales</option>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label" style="font-size: 13px; color: #555; font-weight: 600;">Buscar Cliente, Vehículo o ID</label>
      <input type="text" name="search" class="form-control" placeholder="Ej. Juan Perez, Kangoo, 123..." value="<?= $searchQ ?>">
    </div>
    <div class="col-md-3">
      <button type="submit" class="btn-v3-primary" style="width: 100%; justify-content:center;"><i class="fa-solid fa-magnifying-glass"></i> Filtrar</button>
    </div>
  </form>
</div>
<?php endif; ?>

<div class="tab-container">
  <div class="tab-nav">
    <button class="tab-link <?php echo $activeTab === 'listado' ? 'active' : ''; ?>" data-tab="tab-listado"><i class="fa-solid fa-list-check"></i> Planes de Financiación</button>
    <button class="tab-link <?php echo $activeTab === 'cuotas' ? 'active' : ''; ?>" data-tab="tab-cuotas"><i class="fa-solid fa-receipt"></i> Detalle de Cuotas</button>
  </div>

  <div class="tab-content">
    
    <!-- ================== TAB LISTADO DE PLANES ================== -->
    <div id="tab-listado" class="tab-pane <?php echo $activeTab === 'listado' ? 'active' : ''; ?>">
      <div class="bento-card" style="padding: 24px;">
        <div class="table-responsive" style="overflow:auto; border-radius:12px; border:1px solid transparent;">
          <table class="table system-table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th style="width:60px;">#ID</th>
                <th style="width:100px;">Tipo</th>
                <th style="width:110px;">Fecha</th>
                <th>Vehículo / Detalle</th>
                <th>Cliente</th>
                <th style="width:120px;" class="text-center">Cuotas</th>
                <th style="width:140px;" class="text-end">Cuota (Referencia)</th>
                <th style="width:120px;" class="text-center">Estado</th>
                <th class="text-center" style="width:120px;">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $sqlUnida = "
                SELECT 
                  'Venta' AS origen_tipo, 
                  v.id_venta AS id_origen, 
                  v.fecha_venta AS fecha, 
                  v.estado_venta AS estado_origen,
                  c.nombre_completo AS cliente, 
                  veh.marca, veh.modelo, veh.patente,
                  v.cotizacion_dolar_venta,
                  v.cantidad_cuotas AS total_cuotas,
                  v.valor_cuota_usd,
                  (SELECT COUNT(*) FROM venta_cuotas WHERE id_venta=v.id_venta AND estado='Pagada') AS cuotas_pagadas,
                  (SELECT COUNT(*) FROM venta_cuotas WHERE id_venta=v.id_venta AND estado='Pendiente') AS cuotas_pendientes
                FROM ventas v
                LEFT JOIN clientes c ON v.id_cliente=c.id_cliente
                LEFT JOIN vehiculos veh ON v.id_vehiculo=veh.id_vehiculo
                WHERE v.forma_pago = 'Cuotas'

                UNION ALL

                SELECT 
                  'Prestamo' AS origen_tipo, 
                  p.id_prestamo AS id_origen, 
                  p.fecha_creacion AS fecha, 
                  p.estado AS estado_origen,
                  c.nombre_completo AS cliente, 
                  'Préstamo' AS marca, 'Personal' AS modelo, '' AS patente,
                  $cotiz_global AS cotizacion_dolar_venta,
                  p.cantidad_cuotas AS total_cuotas,
                  p.valor_cuota_usd,
                  (SELECT COUNT(*) FROM prestamo_cuotas WHERE id_prestamo=p.id_prestamo AND estado='Pagada') AS cuotas_pagadas,
                  (SELECT COUNT(*) FROM prestamo_cuotas WHERE id_prestamo=p.id_prestamo AND estado='Pendiente') AS cuotas_pendientes
                FROM prestamos p
                LEFT JOIN clientes c ON p.id_cliente=c.id_cliente
              ";

              $sqlFinal = "SELECT * FROM ($sqlUnida) as t WHERE 1=1 ";
              if (!empty($_GET['tipo_plan'])) {
                  $tp = $conn->real_escape_string($_GET['tipo_plan']);
                  $sqlFinal .= " AND t.origen_tipo = '$tp' ";
              }
              if (!empty($_GET['search'])) {
                  $sq = $conn->real_escape_string($_GET['search']);
                  $sqlFinal .= " AND (t.cliente LIKE '%$sq%' OR t.marca LIKE '%$sq%' OR t.modelo LIKE '%$sq%' OR t.patente LIKE '%$sq%' OR t.id_origen LIKE '%$sq%') ";
              }
              $sqlFinal .= " ORDER BY t.fecha DESC, t.id_origen DESC LIMIT 200";

              $res = $conn->query($sqlFinal);

              if ($res && $res->num_rows > 0):
                while ($row = $res->fetch_assoc()):
                  $cot = (float)($row['cotizacion_dolar_venta'] ?? 0);
                  $vc_usd = (float)($row['valor_cuota_usd'] ?? 0);
                  $vc_ars = $vc_usd * $cot;

                  $isPendiente = ((int)$row['cuotas_pendientes'] > 0);
                  $estadoStr = $isPendiente ? 'Activo' : 'Finalizado';
                  if ($row['estado_origen'] === 'Finalizada' || $row['estado_origen'] === 'Finalizado') $estadoStr = 'Finalizado';

                  $badge = $estadoStr === 'Finalizado'
                    ? '<span class="v3-badge" style="background:rgba(16,185,129,0.1);color:#10b981;">Finalizado</span>'
                    : '<span class="v3-badge" style="background:rgba(245,158,11,0.1);color:#f59e0b;">Activo ('.$row['cuotas_pendientes'].')</span>';

                  $tipoBadge = $row['origen_tipo'] === 'Venta' 
                    ? '<span style="color:#6366f1; font-weight:600;"><i class="fa-solid fa-car"></i> Venta</span>' 
                    : '<span style="color:#10b981; font-weight:600;"><i class="fa-solid fa-hand-holding-dollar"></i> Préstamo</span>';
              ?>
                <tr>
                  <td><strong>#<?php echo $row['id_origen']; ?></strong></td>
                  <td><?php echo $tipoBadge; ?></td>
                  <td><?php echo $row['fecha'] ? date('d/m/Y', strtotime($row['fecha'])) : ''; ?></td>
                  <td>
                    <?php echo htmlspecialchars(trim($row['marca'].' '.$row['modelo']) ?: '-'); ?>
                    <?php if (!empty($row['patente'])): ?>
                      <div class="text-muted small" style="font-family:monospace;"><?php echo htmlspecialchars($row['patente']); ?></div>
                    <?php endif; ?>
                  </td>
                  <td><?php echo htmlspecialchars($row['cliente'] ?? '-'); ?></td>
                  <td class="text-center">
                     <strong style="color:#0f172a;"><?php echo (int)$row['cuotas_pagadas']; ?></strong> 
                     <span class="text-muted">/ <?php echo (int)$row['total_cuotas']; ?></span>
                  </td>
                  <td class="text-end">
                     <?php if($vc_ars > 0): ?>
                       <strong style="color:#10b981;"><?php echo fmt_ars($vc_ars); ?></strong><br>
                       <small class="text-muted"><?php echo fmt_usd($vc_usd); ?></small>
                     <?php else: ?>
                       —
                     <?php endif; ?>
                  </td>
                  <td class="text-center"><?php echo $badge; ?></td>
                  <td class="text-center">
                      <a class="btn-v3-primary" style="padding:6px 14px; font-size:13px; text-decoration:none;" href="index.php?tab=cuotas&origen=<?php echo $row['origen_tipo']; ?>&id=<?php echo $row['id_origen']; ?>">
                        <i class="fa-solid fa-receipt"></i> Ver Cuotas
                      </a>
                  </td>
                </tr>
              <?php 
                endwhile; 
              else: 
              ?>
                <tr><td colspan="9" class="text-center text-muted">No se encontraron planes de financiación.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>


    <!-- ================== TAB DETALLE DE CUOTAS ================== -->
    <div id="tab-cuotas" class="tab-pane <?php echo $activeTab === 'cuotas' ? 'active' : ''; ?>">
      <div class="bento-card" style="padding: 24px;">
        <div class="section-header" style="border-bottom: 1px solid #f1f5f9; padding-bottom: 16px; margin-bottom: 16px; display:flex; justify-content:space-between; align-items:center;">
          <h2 style="font-size: 1.25rem; font-weight: 700; color: #0f172a;"><i class="fa-solid fa-list-ul text-emerald"></i> Panel de Cobranza</h2>
          <button class="btn-v3-outline-secondary" onclick="window.location='index.php?tab=listado'"><i class="fa-solid fa-arrow-left"></i> Volver a Planes</button>
        </div>

        <div id="cuotas-header" class="bento-grid-4" style="margin-bottom: 24px; padding: 16px; background:#f8fafc; border-radius:12px;">
          <div class="info-item"><strong>Origen</strong><span id="c-origen">—</span></div>
          <div class="info-item"><strong>Cliente</strong><span id="c-cliente">—</span></div>
          <div class="info-item"><strong>Concepto</strong><span id="c-vehiculo">—</span></div>
          <div class="info-item"><strong>Moneda</strong><span id="c-estado">ARS/USD</span></div>
        </div>

        <h5 class="mt-3" style="font-weight: 700; color:#334155;">Cuotas Activas (Pendientes)</h5>
        <div class="table-responsive" style="overflow:auto; border-radius:12px; border:1px solid transparent; margin-bottom: 24px;">
          <table class="table system-table align-middle" id="tabla-cuotas-pend">
            <thead class="table-light">
              <tr>
                <th class="text-center" style="width:80px;">#Cuota</th>
                <th style="width:150px;">Vencimiento</th>
                <th class="text-end" style="width:160px;">Monto Cuota</th>
                <th class="text-center" style="width:160px;">Acción de Cobro</th>
              </tr>
            </thead>
            <tbody>
              <tr><td colspan="4" class="text-center text-muted">Seleccione un plan desde la pestaña anterior.</td></tr>
            </tbody>
          </table>
        </div>

        <h5 class="mt-4" style="font-weight: 700; color:#334155;">Historial de Cobros (Completadas)</h5>
        <div class="table-responsive" style="overflow:auto; border-radius:12px; border:1px solid transparent;">
          <table class="table system-table align-middle" id="tabla-cuotas-pagas">
            <thead class="table-light">
              <tr>
                <th class="text-center" style="width:80px;">#Cuota</th>
                <th style="width:150px;">Fecha de Pago</th>
                <th class="text-end" style="width:160px;">Monto Cobrado</th>
                <th class="text-center" style="width:160px;">Gestión</th>
              </tr>
            </thead>
            <tbody>
              <tr><td colspan="4" class="text-center text-muted">—</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    
  </div>
</div>

<script>
  (function() {
    function moneyUsd(n) { return 'U$S ' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function moneyArs(n) { return '$ ' + Number(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }

    function openTab(id) {
      document.querySelectorAll('.tab-link').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
      var btn = document.querySelector('.tab-link[data-tab="' + id + '"]');
      var pane = document.getElementById(id);
      if (btn) btn.classList.add('active');
      if (pane) pane.classList.add('active');
      if (window.location.hash) history.replaceState(null, null, ' ');
    }

    document.querySelectorAll('.tab-link').forEach(function(a) {
      a.addEventListener('click', function() {
        openTab(a.getAttribute('data-tab'));
      });
    });

    window.currentOrigen = '';
    window.currentId = 0;

    window.loadCuotas = function(origenSTR, idOrigen) {
      if (!idOrigen) return;
      window.currentOrigen = origenSTR;
      window.currentId = idOrigen;

      var lblOrigen = document.getElementById('c-origen');
      lblOrigen.innerHTML = origenSTR === 'Venta' 
        ? '<a href="../ventas/venta_detalle.php?id='+idOrigen+'" target="_blank" style="text-decoration:none; color:#6366f1;"><i class="fa-solid fa-car"></i> Venta #'+idOrigen+'</a>'
        : '<a href="../prestamos/index.php?search='+idOrigen+'" target="_blank" style="text-decoration:none; color:#10b981;"><i class="fa-solid fa-hand-holding-dollar"></i> Préstamo #'+idOrigen+'</a>';
      
      var endpoint = 'cuotas_datos.php?' + (origenSTR === 'Venta' ? 'venta=' : 'prestamo=') + idOrigen;

      fetch(endpoint)
        .then(r => r.text()).then(txt => { try { return JSON.parse(txt); } catch(e) { throw new Error('Respuesta no JSON'); } })
        .then(d => {
           if(d.status !== 'success') throw new Error(d.message || 'Error');
           
           var arrP = d.pendientes || [];
           var arrG = d.pagadas || [];
           
           // Actualizar headers si la DB nos devolvió el cliente (usamos el del primer registro q aparezca)
           if(arrP.length > 0) {
               document.getElementById('c-cliente').textContent = arrP[0].cliente || '—';
               document.getElementById('c-vehiculo').innerHTML = '<strong>' + arrP[0].vehiculo + '</strong> <small class="text-muted">' + arrP[0].patente + '</small>';
           } else if (arrG.length > 0) {
               document.getElementById('c-cliente').textContent = arrG[0].cliente || '—';
               document.getElementById('c-vehiculo').innerHTML = '<strong>' + arrG[0].vehiculo + '</strong> <small class="text-muted">' + arrG[0].patente + '</small>';
           }

           // Dibujar Pendientes
           var tbP = document.querySelector('#tabla-cuotas-pend tbody');
           if(!arrP.length) { tbP.innerHTML = '<tr><td colspan="4" class="text-center text-muted">No hay cuotas pendientes.</td></tr>'; }
           else {
               tbP.innerHTML = arrP.map(c => `
                 <tr>
                   <td class="text-center"><strong>${c.numero_cuota}</strong></td>
                   <td>${c.fecha}</td>
                   <td class="text-end"><strong style="color:#10b981; font-size:15px;">${moneyUsd(c.monto_usd)}</strong><br><small class="text-muted">${moneyArs(c.monto_ars)}</small></td>
                   <td class="text-center">
                      <button class="btn-v3-primary btn-toggle-cuota" style="padding:6px 14px;" data-id="${c.id_cuota}" data-act="pagar" data-tipo="${c.tipo}">
                        <i class="fa-solid fa-check"></i> Cobrar
                      </button>
                   </td>
                 </tr>
               `).join('');
           }

           // Dibujar Pagadas
           var tbG = document.querySelector('#tabla-cuotas-pagas tbody');
           if(!arrG.length) { tbG.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Aún no hay cuotas pagadas.</td></tr>'; }
           else {
               tbG.innerHTML = arrG.map(c => `
                 <tr>
                   <td class="text-center"><strong>${c.numero_cuota}</strong></td>
                   <td>${c.fecha}</td>
                   <td class="text-end"><strong style="color:#0f172a; font-size:15px;">${moneyUsd(c.monto_usd)}</strong><br><small class="text-muted">${moneyArs(c.monto_ars)}</small></td>
                   <td class="text-center">
                      <button class="btn-v3-link btn-toggle-cuota" style="color:#ef4444;" data-id="${c.id_cuota}" data-act="pendiente" data-tipo="${c.tipo}">
                        <i class="fa-solid fa-rotate-left"></i> Revertir Pago
                      </button>
                   </td>
                 </tr>
               `).join('');
           }
        })
        .catch(err => {
            alert('Error al cargar cuotas: ' + err.message);
        });
    };

    // Auto-cargador al recargar pestaña con parámetros
    var phpTab = <?php echo json_encode($activeTab); ?>;
    var phpOri = <?php echo json_encode($paramTipo); ?>;
    var phpId = <?php echo json_encode($paramId); ?>;
    if (phpTab === 'cuotas' && phpId > 0 && phpOri !== '') {
      openTab('tab-cuotas');
      window.loadCuotas(phpOri, phpId);
    }

    // Delegador de botones
    document.addEventListener('click', function(e) {
      var btn = e.target.closest('.btn-toggle-cuota');
      if (!btn) return;
      var fd = new FormData();
      fd.append('id_cuota', btn.getAttribute('data-id'));
      fd.append('action', btn.getAttribute('data-act'));
      fd.append('tipo', btn.getAttribute('data-tipo'));
      
      fetch('cuota_cambiar_estado.php', { method: 'POST', body: fd })
        .then(r => r.text()).then(txt => { try { return JSON.parse(txt); } catch(x) { throw new Error('Respuesta inválida'); } })
        .then(d => {
            if (d.status !== 'success') throw new Error(d.message || 'Error del servidor');
            if(window.currentId > 0) { window.loadCuotas(window.currentOrigen, window.currentId); }
        })
        .catch(err => alert(err.message));
    });

  })();
</script>
<?php include '../../includes/footer.php'; ?>
