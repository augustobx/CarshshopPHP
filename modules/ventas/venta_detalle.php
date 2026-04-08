<?php
require_once '../../config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

$id_venta = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_venta <= 0) { header('Location: index.php'); exit(); }

/* ========================= CONSULTAR DATOS ========================= */
$sql = "SELECT v.*,
               ve.marca, ve.modelo, ve.anio, ve.patente, ve.estado AS estado_vehiculo,
               ve.precio_compra_ars, ve.precio_compra_usd, ve.cotizacion_alta,
               c.nombre_completo, c.dni, c.telefono, c.email,
               COALESCE(
                 (SELECT SUM(g.monto_ars) FROM tareas t JOIN gastos g ON g.id_tarea = t.id_tarea WHERE t.id_vehiculo = v.id_vehiculo),
                 0
               ) AS total_gastos_ars,
               COALESCE(
                 (SELECT SUM(g.monto_usd) FROM tareas t JOIN gastos g ON g.id_tarea = t.id_tarea WHERE t.id_vehiculo = v.id_vehiculo),
                 0
               ) AS total_gastos_usd
        FROM ventas v
        LEFT JOIN vehiculos ve ON v.id_vehiculo = ve.id_vehiculo
        LEFT JOIN clientes c   ON v.id_cliente  = c.id_cliente
        WHERE v.id_venta = ?";
$st = $conn->prepare($sql);
$st->bind_param('i', $id_venta);
$st->execute();
$venta = $st->get_result()->fetch_assoc();
$st->close();

if (!$venta) {
    $_SESSION['flash_error'] = 'Venta no encontrada.';
    header('Location: index.php');
    exit();
}

/* Cuotas */
$cuotas = [];
$sqlC = "SELECT * FROM venta_cuotas WHERE id_venta = ? ORDER BY numero_cuota ASC";
$stC = $conn->prepare($sqlC);
$stC->bind_param('i', $id_venta);
$stC->execute();
$resC = $stC->get_result();
while ($row = $resC->fetch_assoc()) { $cuotas[] = $row; }
$stC->close();

/* Seña activa del vehículo (si existe) */
$senia = null;
$stS = $conn->prepare("SELECT s.*, c.nombre_completo AS senia_cliente FROM senias s LEFT JOIN clientes c ON s.id_cliente = c.id_cliente WHERE s.id_vehiculo = ? AND s.estado = 'Activa' LIMIT 1");
$stS->bind_param('i', $venta['id_vehiculo']);
$stS->execute();
$senia = $stS->get_result()->fetch_assoc();
$stS->close();

/* Helpers */
$cotiz = (float)($venta['cotizacion_dolar_venta'] ?? 0);
$precioFinalArs = (float)($venta['precio_final_ars'] ?? 0);
$precioFinalUsd = (float)($venta['precio_final_usd'] ?? 0);
$seniaUsd = (float)($venta['senia_usd'] ?? 0);
$seniaArs = $cotiz > 0 ? $seniaUsd * $cotiz : 0;
$saldoArs = max(0, $precioFinalArs - $seniaArs);
$saldoUsd = max(0, $precioFinalUsd - $seniaUsd);
$totalGastosArs = (float)($venta['total_gastos_ars'] ?? 0);
$costoBase = (float)($venta['precio_compra_ars'] ?? 0) + $totalGastosArs;
$ganancia = $precioFinalArs - $costoBase;
$margenPct = $costoBase > 0 ? ($ganancia / $costoBase) * 100 : 0;

function fmtARS($v) { return '$ ' . number_format((float)$v, 2, ',', '.'); }
function fmtUSD($v) { return 'U$S ' . number_format((float)$v, 2, '.', ','); }

$isNew = isset($_GET['new']);
$pageTitle = $isNew ? 'Venta Registrada' : 'Detalle de Venta #' . $id_venta;

include '../../includes/header.php';
?>

<style>
  .detalle-venta-page { max-width: 900px; margin: 0 auto; padding: 20px; }

  .success-banner {
    background: linear-gradient(135deg, #4CAF50, #45a049);
    color: white; padding: 24px 30px; border-radius: 14px;
    margin-bottom: 24px; display: flex; align-items: center; gap: 18px;
    box-shadow: 0 6px 20px rgba(76,175,80,0.3);
    animation: slideDown 0.4s ease-out;
  }
  .success-banner i { font-size: 36px; opacity: 0.9; }
  .success-banner h2 { margin: 0; font-size: 22px; font-weight: 700; }
  .success-banner p { margin: 4px 0 0; opacity: 0.9; font-size: 14px; }

  @keyframes slideDown { from { opacity:0; transform:translateY(-15px); } to { opacity:1; transform:translateY(0); } }

  .info-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;
  }
  .info-item { padding: 4px 0; }
  .info-label { font-size: 12px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
  .info-value { font-size: 16px; font-weight: 700; color: #0f172a; }

  .finance-table { width: 100%; border-collapse: collapse; }
  .finance-table td { padding: 12px 0; font-size: 14px; font-weight: 500; color: #475569; }
  .finance-table td:last-child { text-align: right; font-weight: 700; color: #0f172a; }
  .finance-table tr.divider td { border-top: 2px dashed #e2e8f0; padding-top: 16px; margin-top: 4px; }
  .finance-table tr.sub td { color: #888; font-size: 13px; padding: 2px 0; font-weight: 400; }
  .finance-table tr.total td { font-size: 16px; font-weight: 800; color: #0f172a; }
  .finance-table tr.total td:last-child { color: #0f172a; }
  .finance-table tr.negative td:last-child { color: #f59e0b; }

  .cuotas-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; font-size: 14px; }
  .cuotas-table th {
    padding: 10px 16px; text-align: left;
    font-size: 12px; text-transform: uppercase; font-weight: 700;
    color: #64748b; border: none;
  }
  .cuotas-table td { padding: 14px 16px; background: #f8fafc; border: none; }
  .cuotas-table td:first-child { border-radius: 12px 0 0 12px; }
  .cuotas-table td:last-child { border-radius: 0 12px 12px 0; }
  .cuotas-table tr:hover td { background: #f1f5f9; }

  .export-bar {
    display: flex; gap: 12px; justify-content: flex-end;
    align-items: center; margin-bottom: 20px; flex-wrap: wrap;
  }
  .btn-export {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 20px; border-radius: 10px; font-weight: 600;
    font-size: 14px; cursor: pointer; border: none;
    transition: all 0.2s; text-decoration: none;
  }
  .btn-export:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
  .btn-pdf { background: #c62828; color: white; }
  .btn-excel { background: #2e7d32; color: white; }
  .btn-back { background: #f5f5f5; color: #555; border: 1px solid #ddd; }
  .btn-back:hover { background: #e0e0e0; }
  .btn-print { background: #1565C0; color: white; }

  .margin-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 8px; font-weight: 600; font-size: 13px;
  }
  .margin-badge.good { background: #e8f5e9; color: #2e7d32; }
  .margin-badge.ok { background: #fff3e0; color: #e65100; }
  .margin-badge.loss { background: #ffebee; color: #c62828; }

  @media print {
    .export-bar, .sidebar, .header, .btn-export, nav { display: none !important; }
    .detalle-venta-page { max-width: 100%; padding: 0; }
    .detalle-card { box-shadow: none; border: 1px solid #ccc; break-inside: avoid; }
    .success-banner { display: none; }
  }
  @media (max-width: 600px) {
    .info-grid { grid-template-columns: 1fr; }
    .export-bar { justify-content: center; }
  }
</style>

<div class="detalle-venta-page" id="printable-area">

  <?php if ($isNew): ?>
  <div class="success-banner">
    <i class="fa-solid fa-circle-check"></i>
    <div>
      <h2>¡Venta Registrada Exitosamente!</h2>
      <p>Venta #<?= $id_venta ?> — <?= date('d/m/Y H:i', strtotime($venta['fecha_venta'])) ?></p>
    </div>
  </div>
  <?php endif; ?>

  <!-- Barra de exportación -->
  <div class="export-bar">
    <a href="index.php" class="btn-export btn-back"><i class="fa-solid fa-arrow-left"></i> Volver</a>
    <button class="btn-export btn-print" onclick="window.print()"><i class="fa-solid fa-print"></i> Imprimir</button>
    <button class="btn-export btn-pdf" onclick="exportPDF()"><i class="fa-solid fa-file-pdf"></i> Exportar PDF</button>
    <button class="btn-export btn-excel" onclick="exportExcel()"><i class="fa-solid fa-file-excel"></i> Exportar Excel</button>
  </div>

  <!-- VEHÍCULO -->
  <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
    <div class="b-header-line">
      <h3 style="font-size: 1.25rem;"><i class="fa-solid fa-car text-emerald"></i> Vehículo</h3>
    </div>
    <div class="info-grid">
      <div class="info-item">
        <div class="info-label">Vehículo</div>
        <div class="info-value"><?= htmlspecialchars(($venta['marca'] ?? '') . ' ' . ($venta['modelo'] ?? '')) ?></div>
      </div>
      <div class="info-item">
        <div class="info-label">Año</div>
        <div class="info-value"><?= htmlspecialchars($venta['anio'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="info-label">Patente</div>
        <div class="info-value" style="font-family:monospace; letter-spacing:2px;"><?= htmlspecialchars($venta['patente'] ?? 'S/P') ?></div>
      </div>
      <div class="info-item">
        <div class="info-label">Costo Base</div>
        <div class="info-value"><?= fmtARS($costoBase) ?></div>
      </div>
    </div>
  </div>

  <!-- CLIENTE -->
  <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
    <div class="b-header-line">
      <h3 style="font-size: 1.25rem;"><i class="fa-solid fa-user text-indigo"></i> Cliente</h3>
    </div>
    <div class="info-grid">
      <div class="info-item">
        <div class="info-label">Nombre</div>
        <div class="info-value"><?= htmlspecialchars($venta['nombre_completo'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="info-label">DNI</div>
        <div class="info-value"><?= htmlspecialchars($venta['dni'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="info-label">Teléfono</div>
        <div class="info-value"><?= htmlspecialchars($venta['telefono'] ?? 'N/A') ?></div>
      </div>
      <div class="info-item">
        <div class="info-label">Email</div>
        <div class="info-value"><?= htmlspecialchars($venta['email'] ?? 'N/A') ?></div>
      </div>
    </div>
  </div>

  <!-- DETALLE FINANCIERO -->
  <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
    <div class="b-header-line">
      <h3 style="font-size: 1.25rem;"><i class="fa-solid fa-file-invoice-dollar text-purple"></i> Detalle Financiero</h3>
    </div>
    <div style="padding-top: 8px;">
      <table class="finance-table">
        <tr>
          <td>Fecha de Venta</td>
          <td><?= date('d/m/Y', strtotime($venta['fecha_venta'])) ?></td>
        </tr>
        <tr>
          <td>Forma de Pago</td>
          <td><span class="v3-badge" style="background:rgba(59,130,246,0.1);color:#3b82f6;"><?= htmlspecialchars($venta['forma_pago'] ?? 'Contado') ?></span></td>
        </tr>
        <tr>
          <td>Cotización Dólar</td>
          <td><?= fmtARS($cotiz) ?></td>
        </tr>
        <tr class="divider total">
          <td>Precio Final</td>
          <td><?= fmtARS($precioFinalArs) ?></td>
        </tr>
        <tr class="sub">
          <td></td>
          <td><?= fmtUSD($precioFinalUsd) ?></td>
        </tr>

        <?php if ($seniaUsd > 0): ?>
        <?php
          // Desglosar seña vs anticipo
          $seniaActivaUsd = $senia ? (float)($senia['monto_usd'] ?? 0) : 0;
          $seniaActivaArs = $senia ? (float)($senia['monto_ars'] ?? 0) : 0;
          $anticipoUsd = max(0, $seniaUsd - $seniaActivaUsd);
          $anticipoArs = $cotiz > 0 ? $anticipoUsd * $cotiz : 0;
        ?>
          <?php if ($seniaActivaUsd > 0): ?>
          <tr class="negative">
            <td><i class="fa-solid fa-hand-holding-dollar" style="margin-right:6px; color:#f59e0b;"></i>Seña Activa</td>
            <td>− <?= fmtARS($seniaActivaArs) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ($anticipoUsd > 0): ?>
          <tr class="negative">
            <td>Anticipo</td>
            <td>− <?= fmtARS($anticipoArs) ?></td>
          </tr>
          <?php endif; ?>
          <tr style="font-size:14px; font-weight:700; color:#3b82f6;">
            <td>Total Entrega</td>
            <td><?= fmtARS($seniaArs) ?></td>
          </tr>
          <tr class="divider total">
            <td>Saldo a Financiar</td>
            <td><?= fmtARS($saldoArs) ?></td>
          </tr>
          <tr class="sub">
            <td></td>
            <td><?= fmtUSD($saldoUsd) ?></td>
          </tr>
        <?php endif; ?>
      </table>

      <!-- Margen -->
      <div style="margin-top:24px; text-align:right;">
        <?php
          $mClass = $margenPct >= 15 ? 'good' : ($margenPct >= 0 ? 'ok' : 'loss');
          $mIcon = $margenPct >= 15 ? '🎯' : ($margenPct >= 0 ? '⚠️' : '📉');
        ?>
        <div class="bento-card" style="display:inline-flex; align-items:center; gap:8px; padding:12px 20px; border-radius:12px; border:1px solid #e2e8f0; background:#f8fafc; font-weight:700; font-size:15px;">
          <span><?= $mIcon ?> Ganancia: <span style="color:#0f172a;"><?= fmtARS($ganancia) ?></span></span>
          <span style="font-size:13px; color:#64748b; font-weight:600;">(<?= number_format($margenPct, 1) ?>%)</span>
        </div>
      </div>
    </div>
  </div>

  <!-- CUOTAS (si aplica) -->
  <?php if ($venta['forma_pago'] === 'Cuotas' && !empty($cuotas)): ?>
  <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
    <div class="b-header-line">
      <h3 style="font-size: 1.25rem;"><i class="fa-solid fa-calendar-days text-orange"></i> Plan de Cuotas</h3>
      <span style="margin-left:auto; font-size:13px; font-weight:600; color:#64748b; background:#f1f5f9; padding:4px 10px; border-radius:20px;">
        <?= count($cuotas) ?> cuotas | TNA <?= number_format((float)($venta['tna'] ?? 0), 2) ?>%
      </span>
    </div>
    <div style="padding-top:8px;">
      <table class="cuotas-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Vencimiento</th>
            <th>Monto (USD)</th>
            <th>Monto (ARS)</th>
            <th>Estado</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $totalCuotasUsd = 0;
            $totalCuotasArs = 0;
            foreach ($cuotas as $q):
              $montoUsd = (float)($q['monto_usd'] ?? 0);
              $montoArs = $cotiz > 0 ? $montoUsd * $cotiz : 0;
              $totalCuotasUsd += $montoUsd;
              $totalCuotasArs += $montoArs;
              $estadoClass = 'pendiente';
              if (($q['estado'] ?? '') === 'Pagada') $estadoClass = 'pagada';
              elseif (($q['estado'] ?? '') === 'Vencida') $estadoClass = 'vencida';
          ?>
          <tr>
            <td><strong><?= $q['numero_cuota'] ?></strong></td>
            <td><?= date('d/m/Y', strtotime($q['fecha_vencimiento'])) ?></td>
            <td><?= fmtUSD($montoUsd) ?></td>
            <td><?= fmtARS($montoArs) ?></td>
            <td>
              <?php if($estadoClass==='pagada'): ?>
                <span class="v3-badge" style="background:rgba(16,185,129,0.1);color:#10b981;">Pagada</span>
              <?php elseif($estadoClass==='vencida'): ?>
                <span class="v3-badge" style="background:rgba(239,68,68,0.1);color:#ef4444;">Vencida</span>
              <?php else: ?>
                <span class="v3-badge" style="background:rgba(245,158,11,0.1);color:#f59e0b;">Pendiente</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr style="background:#f8f9fa; font-weight:700;">
            <td colspan="2">TOTAL</td>
            <td><?= fmtUSD($totalCuotasUsd) ?></td>
            <td><?= fmtARS($totalCuotasArs) ?></td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>
  <?php endif; ?>

</div>

<!-- =================== EXPORT SCRIPTS =================== -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
function exportPDF() {
  var el = document.getElementById('printable-area');
  // Ocultar botones
  var bar = document.querySelector('.export-bar');
  var banner = document.querySelector('.success-banner');
  if (bar) bar.style.display = 'none';
  if (banner) banner.style.display = 'none';

  var opt = {
    margin:       [10, 10, 10, 10],
    filename:     'Venta_<?= $id_venta ?>_<?= date('Ymd') ?>.pdf',
    image:        { type: 'jpeg', quality: 0.98 },
    html2canvas:  { scale: 2, useCORS: true, logging: false },
    jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
  };

  html2pdf().set(opt).from(el).save().then(function() {
    if (bar) bar.style.display = 'flex';
    if (banner) banner.style.display = 'flex';
  });
}

function exportExcel() {
  var wb = XLSX.utils.book_new();

  // Hoja 1: Detalle de Venta
  var ventaData = [
    ['DETALLE DE VENTA #<?= $id_venta ?>'],
    [],
    ['Fecha', '<?= date('d/m/Y', strtotime($venta['fecha_venta'])) ?>'],
    ['Forma de Pago', '<?= addslashes($venta['forma_pago'] ?? 'Contado') ?>'],
    ['Cotización Dólar', <?= $cotiz ?>],
    [],
    ['VEHÍCULO'],
    ['Marca/Modelo', '<?= addslashes(($venta['marca'] ?? '') . ' ' . ($venta['modelo'] ?? '')) ?>'],
    ['Año', '<?= addslashes($venta['anio'] ?? '') ?>'],
    ['Patente', '<?= addslashes($venta['patente'] ?? '') ?>'],
    ['Costo Base (ARS)', <?= $costoBase ?>],
    [],
    ['CLIENTE'],
    ['Nombre', '<?= addslashes($venta['nombre_completo'] ?? '') ?>'],
    ['DNI', '<?= addslashes($venta['dni'] ?? '') ?>'],
    ['Teléfono', '<?= addslashes($venta['telefono'] ?? '') ?>'],
    [],
    ['FINANCIERO'],
    ['Precio Final (ARS)', <?= $precioFinalArs ?>],
    ['Precio Final (USD)', <?= $precioFinalUsd ?>],
    ['Entrega Total (USD)', <?= $seniaUsd ?>],
    ['Entrega Total (ARS)', <?= $seniaArs ?>],
    ['Saldo a Financiar (ARS)', <?= $saldoArs ?>],
    ['Saldo a Financiar (USD)', <?= $saldoUsd ?>],
    ['Ganancia (ARS)', <?= $ganancia ?>],
    ['Margen (%)', <?= round($margenPct, 2) ?>]
  ];
  var ws = XLSX.utils.aoa_to_sheet(ventaData);

  // Column widths
  ws['!cols'] = [{wch: 25}, {wch: 30}];
  XLSX.utils.book_append_sheet(wb, ws, 'Detalle');

  <?php if (!empty($cuotas)): ?>
  // Hoja 2: Cuotas
  var cuotasData = [
    ['#', 'Vencimiento', 'Monto USD', 'Monto ARS (ref)', 'Estado']
  ];
  <?php foreach ($cuotas as $q):
    $mUsd = (float)($q['monto_usd'] ?? 0);
    $mArs = $cotiz > 0 ? $mUsd * $cotiz : 0;
  ?>
  cuotasData.push([<?= $q['numero_cuota'] ?>, '<?= date('d/m/Y', strtotime($q['fecha_vencimiento'])) ?>', <?= $mUsd ?>, <?= round($mArs, 2) ?>, '<?= $q['estado'] ?? 'Pendiente' ?>']);
  <?php endforeach; ?>
  cuotasData.push(['TOTAL', '', <?= $totalCuotasUsd ?? 0 ?>, <?= $totalCuotasArs ?? 0 ?>, '']);

  var ws2 = XLSX.utils.aoa_to_sheet(cuotasData);
  ws2['!cols'] = [{wch:5}, {wch:15}, {wch:15}, {wch:18}, {wch:12}];
  XLSX.utils.book_append_sheet(wb, ws2, 'Cuotas');
  <?php endif; ?>

  XLSX.writeFile(wb, 'Venta_<?= $id_venta ?>_<?= date('Ymd') ?>.xlsx');
}
</script>

<?php include '../../includes/footer.php'; ?>
