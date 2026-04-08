<?php
require '../../config/db.php';

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  header('Location: ../../login.php');
  exit();
}

/* =========================
   Helpers
   ========================= */
// get_config_value ya definida en config/db.php

/** Normaliza par USD/ARS con dólar actual - PRIORIDAD ARS */
function normalize_pair($usd, $ars, $dolar) {
  $usd = is_numeric($usd) ? (float)$usd : 0.0;
  $ars = is_numeric($ars) ? (float)$ars : 0.0;
  
  // SIEMPRE priorizar ARS - recalcular USD desde ARS
  if ($ars > 0 && $dolar > 0) {
    $usd = $ars / $dolar;
  }
  // Solo si NO hay ARS, calcular ARS desde USD
  else if ($usd > 0 && $dolar > 0) {
    $ars = $usd * $dolar;
  }
  
  return [$usd, $ars];
}

/* =========================
   Tabs / Vista / Orden
   ========================= */
$tab  = isset($_GET['tab']) ? $_GET['tab'] : null;
$view = $_GET['view'] ?? 'lista';

if ($tab === null && isset($_GET['estado'])) {
  switch ($_GET['estado']) {
    case 'En Preparación':   $tab = 'en_preparacion'; break;
    case 'Listo para Venta': $tab = 'listos'; break;
    case 'En Consignación':  $tab = 'consignacion'; break;
    case 'Señado':           $tab = 'senados'; break; // ⭐ nuevo
    case 'Vendido':          $tab = 'vendidos'; break;
    default:                 $tab = 'en_preparacion'; break;
  }
}
if ($tab === null) $tab = 'en_preparacion';

/* ===== Orden (incluye N° asc/desc) ===== */
$orden = isset($_GET['orden']) ? strtolower(trim($_GET['orden'])) : 'az';
switch ($orden) {
  case 'az':
  default:
    $orden = 'az';
    $orderSql = "v.marca ASC, v.modelo ASC, v.anio DESC, v.fecha_ingreso DESC, v.id_vehiculo DESC";
    break;
  case 'za':
    $orderSql = "v.marca DESC, v.modelo DESC, v.anio DESC, v.fecha_ingreso DESC, v.id_vehiculo DESC";
    break;
  case 'viejos':
    $orderSql = "v.fecha_ingreso ASC, v.id_vehiculo ASC";
    break;
  case 'nro_asc':
  case 'nro_desc':
    $orderSql = "v.fecha_ingreso DESC, v.id_vehiculo DESC";
    break;
  case 'nuevos':
    $orderSql = "v.fecha_ingreso DESC, v.id_vehiculo DESC";
    break;
}

/* =========================
   Filtros
   ========================= */
$filtro_marca  = $_GET['marca']  ?? '';
$filtro_modelo = $_GET['modelo'] ?? '';
$filtro_anio   = $_GET['anio']   ?? '';

$where_clauses = [];
$params = [];
$param_types = '';

/* existe tabla? (cache) */
$__table_exists_cache = [];
function table_exists_safe($conn, $table) {
  global $__table_exists_cache;
  if (isset($__table_exists_cache[$table])) return $__table_exists_cache[$table];
  $stmt = $conn->prepare("
    SELECT 1 
    FROM information_schema.tables 
    WHERE table_schema = DATABASE() AND table_name = ?
    LIMIT 1
  ");
  $stmt->bind_param('s', $table);
  $stmt->execute();
  $ok = (bool)$stmt->get_result()->num_rows;
  $stmt->close();
  $__table_exists_cache[$table] = $ok;
  return $ok;
}
$has_agencia = table_exists_safe($conn, 'consignaciones_agencia');

/* Filtro por pestaña */
switch ($tab) {
  case 'en_preparacion':
    $where_clauses[] = "v.estado = ?";
    $params[] = 'En Preparación';
    $param_types .= 's';
    break;
  case 'listos':
    $where_clauses[] = "v.estado = ?";
    $params[] = 'Listo para Venta';
    $param_types .= 's';
    break;
  case 'consignacion':
    if ($has_agencia) {
      $where_clauses[] = "EXISTS (
        SELECT 1 FROM consignaciones_agencia ca 
        WHERE ca.id_vehiculo = v.id_vehiculo AND ca.estado = 'Activa'
      )";
    } else {
      $where_clauses[] = "v.estado = ?";
      $params[] = 'En Consignación';
      $param_types .= 's';
    }
    break;
  case 'venta_externa':
    $where_clauses[] = "EXISTS (
      SELECT 1 FROM consignaciones c 
      WHERE c.id_vehiculo = v.id_vehiculo AND c.estado_consignacion = 'Activa'
    )";
    break;
case 'senados': // ⭐ nuevo robusto
  // si existe la tabla senias, usamos EXISTS para cubrir vehículos con seña activa aunque estado no esté en 'Señado'
  if (table_exists_safe($conn, 'senias')) {
    $where_clauses[] = "(v.estado = ? OR EXISTS (SELECT 1 FROM senias s WHERE s.id_vehiculo = v.id_vehiculo AND s.estado = 'Activa'))";
    $params[] = 'Señado';
    $param_types .= 's';
  } else {
    // fallback si la tabla no existe
    $where_clauses[] = "v.estado = ?";
    $params[] = 'Señado';
    $param_types .= 's';
  }
  break;

  case 'vendidos':
    $where_clauses[] = "v.estado = ?";
    $params[] = 'Vendido';
    $param_types .= 's';
    break;
  default:
    $where_clauses[] = "v.estado = ?";
    $params[] = 'En Preparación';
    $param_types .= 's';
    $tab = 'en_preparacion';
    break;
}

/* =========================
   Consulta (una sola lista) + N° secuencial
   ========================= */
$innerNoOrder = "
  SELECT 
    v.id_vehiculo, v.marca, v.modelo, v.anio, v.transmision, v.traccion, v.puertas, v.motor, v.color,
    v.km, v.patente, v.vin,
    v.precio_compra_usd, v.precio_compra_ars,
    v.precio_venta_usd,  v.precio_venta_ars,
    v.estado, v.fecha_ingreso,
    COUNT(CASE WHEN t.estado_tarea = 'Pendiente' THEN 1 END) AS tareas_pendientes,
    EXISTS (
      SELECT 1 FROM consignaciones c
      WHERE c.id_vehiculo = v.id_vehiculo AND c.estado_consignacion = 'Activa'
    ) AS venta_externa_activa
  FROM vehiculos v
  LEFT JOIN tareas t ON v.id_vehiculo = t.id_vehiculo
  ".(count($where_clauses) ? "WHERE ".implode(" AND ", $where_clauses) : "")."
  GROUP BY v.id_vehiculo
";

/* armamos el SQL final segun orden */
if ($orden === 'nro_asc' || $orden === 'nro_desc') {
  $orderedBase = "
    SELECT * FROM ( $innerNoOrder ) x
    ORDER BY ".str_replace('v.','x.',$orderSql)."
  ";
  $withRn = "
    SELECT (@rn:=@rn+1) AS nro, y.*
    FROM ( $orderedBase ) y
    CROSS JOIN (SELECT @rn:=0) vars
  ";
  $sql = "
    SELECT * FROM ( $withRn ) z
    ORDER BY z.nro ".($orden === 'nro_desc' ? 'DESC' : 'ASC')."
  ";
} else {
  $orderSqlOuter = str_replace('v.','x.',$orderSql);
  $sql = "
    SELECT (@rn:=@rn+1) AS nro, x.*
    FROM ( $innerNoOrder ) x
    CROSS JOIN (SELECT @rn:=0) vars
    ORDER BY $orderSqlOuter
  ";
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
  $stmt->bind_param($param_types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
if ($result) {
  while ($r = $result->fetch_assoc()) $rows[] = $r;
}

/* =========================
   Dólar
   ========================= */
$dolar_blue = (float) get_config_value($conn, 'dolar_blue');

include '../../includes/header.php';
?>

<div class="page-header" style="border-bottom: none; margin-bottom: 24px;">
  <h1 style="font-size: 2rem; font-weight: 800; color: #0f172a;"><i class="fa-solid fa-car text-indigo"></i> Gestión de Vehículos</h1>
  <a href="vehiculo_agregar.php" class="btn-v3-primary"><i class="fa-solid fa-plus"></i> Agregar Vehículo</a>
</div>

<div class="bento-card" style="padding: 24px;">

<!-- Tabs -->
<div class="tab-container" style="margin-bottom: 20px;">
  <div class="tab-nav">
    <a href="vehiculos.php?tab=en_preparacion&view=<?= urlencode($view) ?>&orden=<?= urlencode($orden) ?>" class="tab-link <?= $tab === 'en_preparacion' ? 'active' : '' ?>">Ingresados (En Preparación)</a>
    <a href="vehiculos.php?tab=listos&view=<?= urlencode($view) ?>&orden=<?= urlencode($orden) ?>" class="tab-link <?= $tab === 'listos' ? 'active' : '' ?>">Listos para Venta</a>
    <a href="vehiculos.php?tab=consignacion&view=<?= urlencode($view) ?>&orden=<?= urlencode($orden) ?>" class="tab-link <?= $tab === 'consignacion' ? 'active' : '' ?>">En Consignación</a>
    <a href="vehiculos.php?tab=venta_externa&view=<?= urlencode($view) ?>&orden=<?= urlencode($orden) ?>" class="tab-link <?= $tab === 'venta_externa' ? 'active' : '' ?>">Reventa</a>
    <!-- ⭐ NUEVO -->
    <a href="vehiculos.php?tab=senados&view=<?= urlencode($view) ?>&orden=<?= urlencode($orden) ?>" class="tab-link <?= $tab === 'senados' ? 'active' : '' ?>">Señados</a>
    <a href="vehiculos.php?tab=vendidos&view=<?= urlencode($view) ?>&orden=<?= urlencode($orden) ?>" class="tab-link <?= $tab === 'vendidos' ? 'active' : '' ?>">Vendidos</a>
  </div>
</div>

<!-- Filtros -->
<!-- Filtros y Herramientas Consolinados -->
<div class="filters-container" style="margin-bottom: 12px; display:flex; flex-direction:column; gap:16px;">
  <!-- Fila 1: Filtros de Búsqueda -->
  <form action="vehiculos.php" id="filterForm" method="GET" class="filter-form" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
    <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
    <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
    
    <div class="filter-group">
      <label for="marca">Marca</label>
      <input type="text" name="marca" id="marca" placeholder="Buscar por marca..." value="<?= htmlspecialchars($filtro_marca) ?>">
    </div>
    <div class="filter-group">
      <label for="modelo">Modelo</label>
      <input type="text" name="modelo" id="modelo" placeholder="Buscar por modelo..." value="<?= htmlspecialchars($filtro_modelo) ?>">
    </div>
    <div class="filter-group">
      <label for="anio">Año</label>
      <input type="number" name="anio" id="anio" placeholder="Año exacto..." value="<?= htmlspecialchars($filtro_anio) ?>">
    </div>
    <div class="filter-actions" style="display:flex; gap:8px;">
      <button type="submit" class="btn-v3-primary" style="padding: 8px 16px;"><i class="fa-solid fa-filter"></i> Filtrar</button>
      <a href="vehiculos.php?tab=<?= urlencode($tab) ?>&view=<?= urlencode($view) ?>&orden=<?= urlencode($orden) ?>" class="btn-v3-link" style="padding: 8px 16px;">Limpiar</a>
    </div>
  </form>

  <?php
  $qs = $_GET; $qs['tab'] = $tab;
  $toggle = ($view === 'lista') ? 'cards' : 'lista';
  $qs['view'] = $toggle;
  $toggleUrl = 'vehiculos.php?' . http_build_query($qs);
  ?>
  <!-- Fila 2: Herramientas de Vista (Separador sutil) -->
  <div style="border-top: 1px solid var(--border); padding-top: 12px; display:flex; gap:12px; align-items:center; flex-wrap:wrap; justify-content:space-between;">
    <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
      <a href="<?= htmlspecialchars($toggleUrl) ?>" class="btn btn-outline-secondary btn-sm">
        <i class="fa-solid <?= $view === 'lista' ? 'fa-grip' : 'fa-list' ?>"></i>
        <?= $view === 'lista' ? 'Ver en tarjetas' : 'Ver en lista' ?>
      </a>

      <!-- Orden -->
      <div style="display:flex; align-items:center; gap:8px;">
        <label for="orden_selector" style="font-weight:600; font-size:0.85rem; color:var(--color-text-dark);">Orden:</label>
        <select id="orden_selector" name="orden" form="filterForm" onchange="document.getElementById('filterForm').submit()" style="padding:6px 12px; border-radius:6px; border:1px solid var(--border); font-size:0.85rem;">
          <option value="nuevos"  <?= $orden==='nuevos'  ?'selected':''; ?>>Más nuevos</option>
          <option value="viejos"  <?= $orden==='viejos'  ?'selected':''; ?>>Más viejos</option>
          <option value="az"      <?= $orden==='az'      ?'selected':''; ?>>A → Z</option>
          <option value="za"      <?= $orden==='za'      ?'selected':''; ?>>Z → A</option>
          <option value="nro_asc" <?= $orden==='nro_asc' ?'selected':''; ?>>N° (Menor → Mayor)</option>
          <option value="nro_desc"<?= $orden==='nro_desc'?'selected':''; ?>>N° (Mayor → Menor)</option>
        </select>
      </div>
    </div>

    <?php if ($view === 'lista'): ?>
      <div class="dropdown" style="position:relative;">
        <button type="button" class="btn btn-secondary btn-sm" id="btnCols">
          <i class="fa-solid fa-columns"></i> Columnas
        </button>
        <div id="colsPanel" class="dropdown-panel" style="position:absolute; top:110%; right:0; min-width:260px; background:var(--surface,#fff); border:1px solid #e5e7eb; border-radius:10px; padding:10px; display:none; box-shadow:0 8px 20px rgba(0,0,0,.08); z-index:5;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <strong>Columnas</strong>
            <div style="display:flex; gap:8px;">
              <button type="button" class="btn btn-sm btn-light" id="showAllCols">Mostrar</button>
              <button type="button" class="btn btn-sm btn-light" id="hideAllCols">Ocultar</button>
            </div>
          </div>
          <div id="colsChecks" style="display:grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap:6px;"></div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if ($view === 'lista'): ?>

  <?php if (!empty($rows)): ?>
    <div class="table-responsive" style="overflow:auto; border-radius:12px; border:1px solid transparent;">
      <table id="vehiculosTable" class="table" style="width:100%; min-width:1400px;">
        <thead>
          <tr>
            <th data-col="nro">N°</th><!-- consecutivo -->
            <th data-col="fecha_ingreso">Fecha ingreso</th>
            <th data-col="marca">Marca</th>
            <th data-col="modelo">Modelo</th>
            <th data-col="anio">Año</th>
            <th data-col="transmision">Transmisión</th>
            <th data-col="traccion">Tracción</th>
            <th data-col="puertas">Puertas</th>
            <th data-col="motor">Motor</th>
            <th data-col="color">Color</th>
            <th data-col="km">KM</th>
            <th data-col="patente">Patente</th>
            <th data-col="vin">VIN</th>
            <th data-col="precio_compra_usd">Compra</th>
            <th data-col="precio_venta_usd">Venta</th>
            <th data-col="precio_ars">Precio ARS</th>
            <th data-col="estado">Estado</th>
            <th data-col="tareas_pendientes">Tareas Pend.</th>
            <th data-col="venta_externa_activa">Venta Externa</th>
            <th data-col="acciones">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $tot_usd = 0.0; $tot_ars = 0.0;
          foreach ($rows as $r):
            $is_consig = ($r['tipo_ingreso'] ?? '') === 'Consignacion';
            $consig_badge = $is_consig ? ' <span class="v3-badge" style="background:rgba(192,38,211,0.1); color:#c026d3;">CONSIGNADO</span>' : '';
            
            list($compra_usd, $compra_ars) = normalize_pair($r['precio_compra_usd'] ?? 0, $r['precio_compra_ars'] ?? 0, $dolar_blue);
            list($venta_usd,  $venta_ars ) = normalize_pair($r['precio_venta_usd']  ?? 0, $r['precio_venta_ars']  ?? 0, $dolar_blue);
            $tot_usd += (float)$venta_usd;
            $tot_ars += (float)$venta_ars;
            $km = isset($r['km']) ? number_format((float)$r['km'], 0, ',', '.') : '0';
          ?>
          <tr>
            <td data-col="nro"><?= (int)$r['nro'] ?></td>
            <td data-col="fecha_ingreso"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($r['fecha_ingreso'] ?? ''))) ?></td>
            <td data-col="marca"><?= htmlspecialchars($r['marca']) . $consig_badge ?></td>
            <td data-col="modelo"><?= htmlspecialchars($r['modelo']) ?></td>
            <td data-col="anio"><?= htmlspecialchars($r['anio']) ?></td>
            <td data-col="transmision"><?= htmlspecialchars($r['transmision']) ?></td>
            <td data-col="traccion"><?= htmlspecialchars($r['traccion']) ?></td>
            <td data-col="puertas"><?= htmlspecialchars($r['puertas']) ?></td>
            <td data-col="motor"><?= htmlspecialchars($r['motor']) ?></td>
            <td data-col="color"><?= htmlspecialchars($r['color']) ?></td>
            <td data-col="km"><?= $km ?></td>
            <td data-col="patente"><span class="font-mono"><?= htmlspecialchars($r['patente']) ?></span></td>
            <td data-col="vin"><span class="font-mono"><?= htmlspecialchars($r['vin']) ?></span></td>
            <td data-col="precio_compra_usd">
              <?php if ($is_consig): ?>
                <div class="text-muted small"><em>Comisión: <?= number_format((float)($r['comision_consignacion_pct'] ?? 0), 2) ?>%</em></div>
                <div class="text-muted small" style="font-size:0.75em">Costo: N/A</div>
              <?php else: ?>
                <strong>U$S <?= number_format($compra_usd, 0, ',', '.') ?></strong><br>
                <small class="text-muted">$ <?= number_format($compra_ars, 0, ',', '.') ?> ARS</small>
              <?php endif; ?>
            </td>
            <td data-col="precio_venta_usd">
              <strong>U$S <?= number_format($venta_usd, 0, ',', '.') ?></strong><br>
              <small class="text-muted">$ <?= number_format($venta_ars, 0, ',', '.') ?> ARS</small>
            </td>
            <td data-col="precio_ars">$ <?= number_format($venta_ars, 0, ',', '.') ?></td>
            <td data-col="estado"><?= htmlspecialchars($r['estado']) ?></td>
            <td data-col="tareas_pendientes"><?= (int)($r['tareas_pendientes'] ?? 0) ?></td>
            <td data-col="venta_externa_activa"><?= !empty($r['venta_externa_activa']) ? 'Sí' : 'No' ?></td>
            <td data-col="acciones">
              <a class="btn btn-sm btn-outline-primary" href="vehiculo_editar.php?id=<?= (int)$r['id_vehiculo'] ?>">
                <i class="fa-solid fa-folder-open"></i> Abrir Carpeta
              </a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr>
            <th data-col="nro" colspan="13" style="text-align:right;">Totales (<?= count($rows) ?> vehículos):</th>
            <th data-col="precio_venta_usd"><?= '$ ' . number_format($tot_usd, 0, ',', '.') ?></th>
            <th data-col="precio_ars"><?= '$ ' . number_format($tot_ars, 0, ',', '.') ?></th>
            <th data-col="estado" colspan="4"></th>
          </tr>
        </tfoot>
      </table>
    </div>
  <?php else: ?>
    <div class="no-results-container"><p>No hay vehículos con los filtros actuales.</p></div>
  <?php endif; ?>

<?php else: ?>

  <!-- Tarjetas -->
  <div class="vehicle-grid">
    <?php if (!empty($rows)): ?>
      <?php foreach ($rows as $vehiculo):
        list($pv_usd, $pv_ars) = normalize_pair($vehiculo['precio_venta_usd'] ?? 0, $vehiculo['precio_venta_ars'] ?? 0, $dolar_blue);
        $km = (int)($vehiculo['km'] ?? 0);
      ?>
      <div class="vehicle-card">
        <div class="vehicle-info">
          <div class="vehicle-header">
            <h3><?= htmlspecialchars($vehiculo['marca']).' '.htmlspecialchars($vehiculo['modelo']); ?></h3>
            <span class="v3-badge" style="background:#f1f5f9; color:#475569;">
              <?= htmlspecialchars($vehiculo['estado']); ?>
            </span>
            <?php
            if ($vehiculo['tipo_ingreso'] === 'Consignacion') {
              echo '<span class="v3-badge" style="margin-left:8px;background:rgba(192,38,211,0.1);color:#c026d3;">Consignación</span>';
            } elseif ($tab === 'venta_externa') {
              echo '<span class="v3-badge" style="margin-left:8px;background:rgba(14,165,233,0.1);color:#0ea5e9;">Reventa</span>';
            } elseif ($tab === 'senados') {
              echo '<span class="v3-badge" style="margin-left:8px;background:rgba(245,158,11,0.1);color:#f59e0b;">Señado</span>';
            }
            ?>
          </div>

          <p class="vehicle-subtitle">
            <?= htmlspecialchars((string)$vehiculo['anio']); ?> - <?= number_format($km, 0, ',', '.'); ?> km
          </p>

          <div class="vehicle-details">
            <div class="detail-item">
              <i class="fa-solid fa-list-check"></i>
              <span><strong><?= (int)$vehiculo['tareas_pendientes']; ?></strong> Tareas Pendientes</span>
            </div>
            <div class="detail-item price">
              <i class="fa-solid fa-tag"></i>
              <span><strong>U$S <?= number_format($pv_usd, 0, ',', '.'); ?></strong></span>
            </div>
            <div class="detail-item ars-price">
              <i class="fa-solid fa-money-bill-wave"></i>
              <span>$ <?= number_format($pv_ars, 0, ',', '.'); ?> (ARS)</span>
            </div>
          </div>
        </div>

        <div class="vehicle-actions">
          <a href="vehiculo_editar.php?id=<?= (int)$vehiculo['id_vehiculo']; ?>" class="btn-v3-primary" style="width:100%; justify-content:center;">
            <i class="fa-solid fa-folder-open"></i> Abrir Carpeta
          </a>
        </div>
      </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="no-results-container"><p>No se encontraron vehículos.</p></div>
    <?php endif; ?>
  </div>

<?php endif; ?>

</div> <!-- END BENTO CARD WAPPER -->

<?php
$conn->close();
include '../../includes/footer.php';
?>

<?php if ($view === 'lista'): ?>
<script>
(function(){
  const table = document.getElementById('vehiculosTable');
  if (!table) return;

  const key = 'vehiculos_list_cols_' + (<?= json_encode($tab) ?>);
  const btn = document.getElementById('btnCols');
  const panel = document.getElementById('colsPanel');
  const checksWrap = document.getElementById('colsChecks');

  btn && btn.addEventListener('click', () => {
    panel.style.display = panel.style.display === 'none' || panel.style.display === '' ? 'block' : 'none';
  });
  document.addEventListener('click', (e) => {
    if (!panel || !btn) return;
    if (panel.contains(e.target) || btn.contains(e.target)) return;
    panel.style.display = 'none';
  });

  const ths = Array.from(table.querySelectorAll('thead th'));
  const cols = ths.map(th => th.getAttribute('data-col'));

  let hidden = {};
  try { const saved = localStorage.getItem(key); if (saved) hidden = JSON.parse(saved) || {}; } catch {}

  checksWrap.innerHTML = '';
  cols.forEach(col => {
    if (!col) return;
    const id = 'check_' + col;
    const label = document.createElement('label');
    label.style.display = 'flex'; label.style.alignItems = 'center'; label.style.gap = '6px';
    const input = document.createElement('input');
    input.type = 'checkbox'; input.id = id; input.checked = !hidden[col];
    const span = document.createElement('span'); span.textContent = col;
    label.appendChild(input); label.appendChild(span); checksWrap.appendChild(label);
    input.addEventListener('change', () => {
      hidden[col] = !input.checked; applyHidden(); localStorage.setItem(key, JSON.stringify(hidden));
    });
  });

  document.getElementById('showAllCols')?.addEventListener('click', () => {
    cols.forEach(c => hidden[c] = false); syncChecks(); applyHidden(); localStorage.setItem(key, JSON.stringify(hidden));
  });
  document.getElementById('hideAllCols')?.addEventListener('click', () => {
    cols.forEach(c => { hidden[c] = (c !== 'acciones' && c !== 'nro'); });
    syncChecks(); applyHidden(); localStorage.setItem(key, JSON.stringify(hidden));
  });

  function syncChecks(){ cols.forEach(c => { const chk = document.getElementById('check_' + c); if (chk) chk.checked = !hidden[c]; }); }
  function applyHidden(){
    cols.forEach(col => {
      const cells = table.querySelectorAll(`[data-col="${col}"]`);
      cells.forEach(td => { td.style.display = hidden[col] ? 'none' : ''; });
    });
  }
  applyHidden();
})();
</script>
<?php endif; ?>

<style>
  #vehiculosTable thead th { position: sticky; top: 0; background: var(--surface, #fff); z-index: 1; }
  #vehiculosTable tfoot th { background: var(--surface-2, #f7f7f7); }
  .dropdown-panel .btn.btn-light { padding: 4px 8px; border: 1px solid #e5e7eb; }
</style>
