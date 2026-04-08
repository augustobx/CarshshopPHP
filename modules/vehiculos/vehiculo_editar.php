<?php
if (!isset($_GET['id']) && isset($_GET['id_vehiculo'])) $_GET['id'] = $_GET['id_vehiculo'];
require '../../config/db.php';
require_once '../../includes/CurrencyManager.php';

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  header('Location: ../../login.php');
  exit();
}

$id_vehiculo = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id_vehiculo) {
  header('Location: vehiculos.php');
  exit();
}

// ===== Inicializar Currency Manager =====
$currency = new CurrencyManager($conn);

/* ===============================
   Helpers
   =============================== */
// get_config_value ya definida en config/db.php
function n2($v)
{
  return (float)$v;
}

/* === Detecta columnas reales en tabla senias === */
function senia_cols($conn) {
  static $cols = null;
  if ($cols !== null) return $cols;

  // Defaults según tu esquema real
  $cols = [
    'fecha' => 'fecha',
    'cotiz' => 'cotizacion_usada',
  ];

  // ¿Existe fecha_senia?
  if ($rs = $conn->query("SHOW COLUMNS FROM senias LIKE 'fecha_senia'")) {
    if ($rs && $rs->num_rows > 0) $cols['fecha'] = 'fecha_senia';
    if ($rs) $rs->close();
  }

  // Detectar cotización: si existe 'cotizacion' la usamos, si no, caemos a 'cotizacion_usada'
  if ($rs2 = $conn->query("SHOW COLUMNS FROM senias LIKE 'cotizacion'")) {
    if ($rs2 && $rs2->num_rows > 0) $cols['cotiz'] = 'cotizacion';
    if ($rs2) $rs2->close();
  } else {
    // asegurar que exista 'cotizacion_usada'
    if ($rs3 = $conn->query("SHOW COLUMNS FROM senias LIKE 'cotizacion_usada'")) {
      if ($rs3 && $rs3->num_rows > 0) $cols['cotiz'] = 'cotizacion_usada';
      if ($rs3) $rs3->close();
    }
  }
  return $cols;
}



/* ===============================
   ENDPOINTS AJAX (tareas/gastos/estado)
   =============================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['__ajax'])) {
  header('Content-Type: application/json; charset=utf-8');
  $action = $_POST['__action'] ?? '';

  function cleanstr($s)
  {
    return trim((string)$s);
  }
  function num_or_null($v)
  {
    $v = trim((string)$v);
    if ($v === '') return null;
    return (float)$v;
  }
  function date_or_today($v)
  {
    $v = trim((string)$v);
    return $v === '' ? date('Y-m-d') : $v;
  }

  try {
    if ($action === 'list_tareas') {
      $stmt = $conn->prepare("
        SELECT 
          t.id_tarea, t.descripcion, t.estado_tarea, t.fecha_creacion,
          COALESCE(SUM(g.monto_usd),0) AS total_usd,
          COALESCE(SUM(g.monto_ars),0) AS total_ars,
          MAX(g.fecha_gasto) AS last_fecha,
          (SELECT g2.descripcion 
             FROM gastos g2 
            WHERE g2.id_tarea = t.id_tarea 
         ORDER BY g2.fecha_gasto DESC, g2.id_gasto DESC 
            LIMIT 1) AS last_desc,
          COUNT(g.id_gasto) AS cant_gastos
        FROM tareas t
        LEFT JOIN gastos g ON g.id_tarea = t.id_tarea
        WHERE t.id_vehiculo = ?
        GROUP BY t.id_tarea, t.descripcion, t.estado_tarea, t.fecha_creacion
        ORDER BY t.fecha_creacion DESC, t.id_tarea DESC
      ");
      $stmt->bind_param('i', $id_vehiculo);
      $stmt->execute();
      $res = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
      $stmt->close();
      echo json_encode(['status' => 'ok', 'data' => $res]);
      exit;
    }

    if ($action === 'add_tarea') {
      $desc = cleanstr($_POST['descripcion'] ?? '');
      if ($desc === '') {
        echo json_encode(['status' => 'error', 'message' => 'Descripción vacía']);
        exit;
      }
      $q = $conn->prepare("SELECT id_tarea, estado_tarea FROM tareas WHERE id_vehiculo=? AND LOWER(descripcion)=LOWER(?) LIMIT 1");
      $q->bind_param('is', $id_vehiculo, $desc);
      $q->execute();
      $ex = $q->get_result()->fetch_assoc();
      $q->close();
      if ($ex) {
        $id_tarea = (int)$ex['id_tarea'];
        $reopened = false;
        if ($ex['estado_tarea'] === 'Finalizada') {
          $u = $conn->prepare("UPDATE tareas SET estado_tarea='Pendiente' WHERE id_tarea=? AND id_vehiculo=?");
          $u->bind_param('ii', $id_tarea, $id_vehiculo);
          $u->execute();
          $u->close();
          $reopened = true;
        }
        echo json_encode(['status' => 'ok', 'id_tarea' => $id_tarea, 'reopened' => $reopened]);
        exit;
      } else {
        $ins = $conn->prepare("INSERT INTO tareas (id_vehiculo, descripcion, estado_tarea) VALUES (?, ?, 'Pendiente')");
        $ins->bind_param('is', $id_vehiculo, $desc);
        $ins->execute();
        $id_tarea = $ins->insert_id;
        $ins->close();
        echo json_encode(['status' => 'ok', 'id_tarea' => $id_tarea]);
        exit;
      }
    }

    if ($action === 'bulk_add') {
      $items = $_POST['items'] ?? [];
      if (!is_array($items)) $items = [];
      $added = 0;
      $check = $conn->prepare("SELECT id_tarea FROM tareas WHERE id_vehiculo=? AND LOWER(descripcion)=LOWER(?) LIMIT 1");
      $ins   = $conn->prepare("INSERT INTO tareas (id_vehiculo, descripcion, estado_tarea) VALUES (?, ?, 'Pendiente')");
      foreach ($items as $raw) {
        $desc = cleanstr($raw);
        if ($desc === '') continue;
        $check->bind_param('is', $id_vehiculo, $desc);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        if ($exists) continue;
        $ins->bind_param('is', $id_vehiculo, $desc);
        $ins->execute();
        $added++;
      }
      $check->close();
      $ins->close();
      echo json_encode(['status' => 'ok', 'added' => $added]);
      exit;
    }

    if ($action === 'finalizar_tarea') {
      $id_tarea = (int)($_POST['id_tarea'] ?? 0);
      if ($id_tarea <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'ID inválido']);
        exit;
      }
      $monto_usd = num_or_null($_POST['monto_gasto_usd'] ?? '');
      $monto_ars = num_or_null($_POST['monto_gasto_ars'] ?? '');
      $fecha_gasto = date_or_today($_POST['fecha_gasto'] ?? '');
      $desc_gasto  = cleanstr($_POST['descripcion_gasto'] ?? '');
      $u = $conn->prepare("UPDATE tareas SET estado_tarea='Finalizada' WHERE id_tarea=? AND id_vehiculo=?");
      $u->bind_param('ii', $id_tarea, $id_vehiculo);
      $u->execute();
      $u->close();
      if (!is_null($monto_usd) || !is_null($monto_ars) || $desc_gasto !== '') {
        $gi = $conn->prepare("INSERT INTO gastos (id_tarea, monto_ars, monto_usd, descripcion, fecha_gasto) VALUES (?,?,?,?,?)");
        $gi->bind_param('iddss', $id_tarea, $monto_ars, $monto_usd, $desc_gasto, $fecha_gasto);
        $gi->execute();
        $gi->close();
      }
      echo json_encode(['status' => 'ok']);
      exit;
    }

    if ($action === 'toggle_tarea') {
      $id_tarea = (int)($_POST['id_tarea'] ?? 0);
      $nuevo = ($_POST['estado'] ?? '') === 'Finalizada' ? 'Finalizada' : 'Pendiente';
      if ($id_tarea <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'ID inválido']);
        exit;
      }
      $stmt = $conn->prepare("UPDATE tareas SET estado_tarea=? WHERE id_tarea=? AND id_vehiculo=?");
      $stmt->bind_param('sii', $nuevo, $id_tarea, $id_vehiculo);
      $stmt->execute();
      $stmt->close();
      echo json_encode(['status' => 'ok']);
      exit;
    }

    if ($action === 'delete_tarea') {
      $id_tarea = (int)($_POST['id_tarea'] ?? 0);
      if ($id_tarea <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'ID inválido']);
        exit;
      }
      $stmt = $conn->prepare("DELETE FROM tareas WHERE id_tarea=? AND id_vehiculo=?");
      $stmt->bind_param('ii', $id_tarea, $id_vehiculo);
      $stmt->execute();
      $stmt->close();
      echo json_encode(['status' => 'ok']);
      exit;
    }

    if ($action === 'update_estado') {
      $nuevo = cleanstr($_POST['nuevo_estado'] ?? '');
      $permitidos = ['En Preparación', 'Listo para Venta', 'Señado', 'Vendido']; // <-- agregado Señado
      if (!in_array($nuevo, $permitidos, true)) {
        echo json_encode(['status' => 'error', 'message' => 'Estado no válido']);
        exit;
      }
      $s = $conn->prepare("UPDATE vehiculos SET estado=? WHERE id_vehiculo=?");
      $s->bind_param('si', $nuevo, $id_vehiculo);
      $s->execute();
      $s->close();
      echo json_encode(['status' => 'ok', 'nuevo' => $nuevo]);
      exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Acción no reconocida']);
  } catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit;
}

/* ===============================
   POST Señas (mismo archivo, sin endpoints nuevos)
   =============================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['__senia_action'])) {
  if (!isset($_SESSION['id_usuario'])) { header('Location: ../../login.php'); exit(); }

  $act = $_POST['__senia_action'];
  $dolar_blue = (float) get_config_value($conn, 'dolar_blue');
  $toNum = function($v) {
    $v = str_replace(',', '.', trim((string)$v));
    return ($v === '' ? null : (float)$v);
  };

if ($act === 'guardar') {
  $id_cliente  = (int)($_POST['id_cliente'] ?? 0);
  $fecha_form  = trim($_POST['fecha_senia'] ?? date('Y-m-d')); // viene del form
  $monto_ars   = $toNum($_POST['monto_ars'] ?? '');
  $monto_usd   = $toNum($_POST['monto_usd'] ?? '');
  $cotiz       = $toNum($_POST['cotizacion'] ?? '') ?? $dolar_blue;

  if ($id_cliente > 0) {
    if (($monto_ars === null || $monto_ars == 0) && $monto_usd !== null && $monto_usd > 0 && $cotiz > 0) {
      $monto_ars = $monto_usd * $cotiz;
    }
    if (($monto_usd === null || $monto_usd == 0) && $monto_ars !== null && $monto_ars > 0 && $cotiz > 0) {
      $monto_usd = $monto_ars / $cotiz;
    }

    $sc = senia_cols($conn); // columnas reales (fecha/cotiz)

$sql = "INSERT INTO senias (id_vehiculo, id_cliente, `{$sc['fecha']}`, monto_ars, monto_usd, `{$sc['cotiz']}`, estado)
        VALUES (?,?,?,?,?,?, 'Activa')";
$ins = $conn->prepare($sql);
$ins->bind_param('iissdd', $id_vehiculo, $id_cliente, $fecha_form, $monto_ars, $monto_usd, $cotiz);
$ins->execute();
$ins->close();


    // Estado a "Señado"
    $up = $conn->prepare("UPDATE vehiculos SET estado='Señado' WHERE id_vehiculo=?");
    $up->bind_param('i', $id_vehiculo);
    $up->execute();
    $up->close();
  }

  header("Location: vehiculo_editar.php?id=".$id_vehiculo."#senias");
  exit();
}


  if ($act === 'cancelar') {
    $id_senia = (int)($_POST['id_senia'] ?? 0);
    if ($id_senia > 0) {
      $up = $conn->prepare("UPDATE senias SET estado='Cancelada' WHERE id_senia=? AND id_vehiculo=?");
      $up->bind_param('ii', $id_senia, $id_vehiculo);
      $up->execute();
      $up->close();

      // Si no quedan señas activas → volver a "Listo para Venta"
      $qc = $conn->prepare("SELECT COUNT(*) AS c FROM senias WHERE id_vehiculo=? AND estado='Activa'");
      $qc->bind_param('i', $id_vehiculo);
      $qc->execute();
      $cnt = (int)($qc->get_result()->fetch_assoc()['c'] ?? 0);
      $qc->close();
      if ($cnt === 0) {
        $uv = $conn->prepare("UPDATE vehiculos SET estado='Listo para Venta' WHERE id_vehiculo=?");
        $uv->bind_param('i', $id_vehiculo);
        $uv->execute();
        $uv->close();
      }
    }
    header("Location: vehiculo_editar.php?id=".$id_vehiculo."#senias");
    exit();
  }
}

/* ===============================
   Carga de ficha
   =============================== */
$stmt = $conn->prepare("SELECT * FROM vehiculos WHERE id_vehiculo = ?");
$stmt->bind_param("i", $id_vehiculo);
$stmt->execute();
$vehiculo = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$vehiculo) {
  header('Location: vehiculos.php');
  exit();
}

/* Totales de costos: USD y ARS */
$stmt_gastos = $conn->prepare("
  SELECT COALESCE(SUM(g.monto_usd),0) AS total_gastos_usd,
         COALESCE(SUM(g.monto_ars),0) AS total_gastos_ars
  FROM gastos g
  JOIN tareas t ON g.id_tarea = t.id_tarea
  WHERE t.id_vehiculo = ?
");
$stmt_gastos->bind_param("i", $id_vehiculo);
$stmt_gastos->execute();
$gastos = $stmt_gastos->get_result()->fetch_assoc();
$stmt_gastos->close();

$total_gastos_usd = n2($gastos['total_gastos_usd'] ?? 0);
$total_gastos_ars = n2($gastos['total_gastos_ars'] ?? 0);

// Usar CurrencyManager para obtener cotización
$dolar_blue = $currency->getCotizacion();

/* Normalizo precios base usando CurrencyManager */
$compra_pair = $currency->normalizePair($vehiculo['precio_compra_usd'] ?? 0, $vehiculo['precio_compra_ars'] ?? 0);
$pc_usd = $compra_pair['usd'];
$pc_ars = $compra_pair['ars'];

$venta_pair = $currency->normalizePair($vehiculo['precio_venta_usd'] ?? 0, $vehiculo['precio_venta_ars'] ?? 0);
$pv_usd = $venta_pair['usd'];
$pv_ars = $venta_pair['ars'];

/* Si faltan gastos en ARS, convertir desde USD */
if ($total_gastos_ars <= 0 && $total_gastos_usd > 0 && $dolar_blue > 0) {
  $total_gastos_ars = $total_gastos_usd * $dolar_blue;
}
/* Si faltan gastos en USD, convertir desde ARS */
if ($total_gastos_usd <= 0 && $total_gastos_ars > 0 && $dolar_blue > 0) {
  $total_gastos_usd = $total_gastos_ars / $dolar_blue;
}

$costo_total_usd     = $pc_usd + $total_gastos_usd;
$costo_total_ars     = $pc_ars + $total_gastos_ars;
$margen_estimado_usd = $pv_usd - $costo_total_usd;
$margen_estimado_ars = $pv_ars - $costo_total_ars;

/* ===============================
   Señas: activa + historial + clientes
   =============================== */
$sc = senia_cols($conn);
$stmtS = $conn->prepare("
  SELECT s.*, s.`{$sc['fecha']}` AS fecha_senia, s.`{$sc['cotiz']}` AS cotizacion, c.nombre_completo AS cliente
  FROM senias s
  JOIN clientes c ON c.id_cliente = s.id_cliente
  WHERE s.id_vehiculo=? AND s.estado='Activa'
  ORDER BY s.id_senia DESC
  LIMIT 1
");
$stmtS->bind_param('i', $id_vehiculo);
$stmtS->execute();
$senia_activa = $stmtS->get_result()->fetch_assoc();
$stmtS->close();



$senias_historial = $conn->prepare("
  SELECT s.*, s.`{$sc['fecha']}` AS fecha_senia, s.`{$sc['cotiz']}` AS cotizacion, c.nombre_completo AS cliente
  FROM senias s
  JOIN clientes c ON c.id_cliente = s.id_cliente
  WHERE s.id_vehiculo=?
  ORDER BY s.id_senia DESC
  LIMIT 200
");
$senias_historial->bind_param('i', $id_vehiculo);
$senias_historial->execute();
$senias_rs = $senias_historial->get_result();



$clientes_rs = $conn->query("SELECT id_cliente, nombre_completo FROM clientes ORDER BY nombre_completo ASC");

/* Historial consignaciones externas */
$sql_consignaciones = "SELECT c.*, ve.nombre_completo AS vendedor_nombre,
                       (SELECT SUM(monto_pago_usd) FROM consignacion_pagos WHERE id_consignacion = c.id_consignacion) AS total_pagado
                       FROM consignaciones c
                       JOIN vendedores_externos ve ON c.id_vendedor_ext = ve.id_vendedor_ext
                       WHERE c.id_vehiculo = ?
                       ORDER BY c.fecha_asignacion DESC";
$stmt_consignaciones = $conn->prepare($sql_consignaciones);
$stmt_consignaciones->bind_param("i", $id_vehiculo);
$stmt_consignaciones->execute();
$historial_consignaciones = $stmt_consignaciones->get_result();

$VEHICULO_ID_TOPBAR = $id_vehiculo;

include '../../includes/header.php';
?>
<div class="page-header">
  <h1><i class="fa-solid fa-folder-open"></i> Carpeta Digital: <?= htmlspecialchars($vehiculo['marca'] . ' ' . $vehiculo['modelo']); ?></h1>
  <a href="vehiculos.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Volver al Listado</a>
</div>

<input type="hidden" id="cotizacion_dolar_venta" value="<?= htmlspecialchars($dolar_blue, ENT_QUOTES); ?>">

<div class="tab-nav">
  <button class="tab-link active" data-tab="info"><i class="fa-solid fa-circle-info"></i> Información</button>
  <button class="tab-link" data-tab="tareas"><i class="fa-solid fa-list-check"></i> Tareas y Gastos</button>
  <button class="tab-link" data-tab="senias"><i class="fa-solid fa-file-signature"></i> Señas</button>
  <button class="tab-link" data-tab="consignacion"><i class="fa-solid fa-building"></i> Venta Externa</button>
  <button class="tab-link" data-tab="consignacion_agencia"><i class="fa-solid fa-clipboard-list"></i> Consignación</button>
  <button class="tab-link" data-tab="imagenes"><i class="fa-regular fa-images"></i> Imágenes</button>
  <button class="tab-link" data-tab="anotaciones"><i class="fa-solid fa-note-sticky"></i> Anotaciones</button>
</div>
<style>
  .cost-summary-compact {
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 12px 14px;
    background: #fff;
  }
  .cost-summary-compact h4 {
    margin: 0 0 10px 0;
  }
  .cost-summary-compact .rows {
    display: grid;
    grid-template-columns: minmax(180px,1fr) minmax(160px,auto) minmax(180px,auto);
    column-gap: 12px;
    row-gap: 6px;
    align-items: baseline;
  }
  .cost-summary-compact .label { color: #374151; white-space: nowrap; }
  .cost-summary-compact .usd, .cost-summary-compact .ars {
    text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap;
  }
  .cost-summary-compact .ars { color: #6b7280; }
  .cost-summary-compact .divider { grid-column: 1 / -1; height: 1px; background: #e5e7eb; margin: 6px 0; }
  .cost-summary-compact .total .usd, .cost-summary-compact .total .ars { font-weight: 700; }
  .cost-summary-compact .profit .usd, .cost-summary-compact .profit .ars { color: #166534; font-weight: 700; }
</style>

<div class="tab-content">
  <!-- ============ INFO ============ -->
  <div id="info" class="tab-pane active">
    <div class="section-header">
      <h2>Datos del Vehículo</h2>
      <button id="btn-toggle-edit" class="btn btn-primary"><i class="fa-solid fa-pencil"></i> Editar Información</button>
    </div>

    <!-- Vista solo lectura (USD + ARS) -->
    <div id="info-view">
      <div class="status-manager-container">
        <div class="cost-summary-compact">
          <h4>Resumen de Costos y Ganancia</h4>
          <div class="rows">
            <div class="label">Precio de Compra:</div>
            <div class="usd" id="cs-pc-usd">U$S <?= number_format($pc_usd, 2); ?></div>
            <div class="ars" id="cs-pc-ars">$ <?= number_format($pc_ars, 2, ',', '.'); ?> ARS</div>

            <div class="label">+ Inversión en Tareas:</div>
            <div class="usd" id="cs-gastos-usd">U$S <?= number_format($total_gastos_usd, 2); ?></div>
            <div class="ars" id="cs-gastos-ars">$ <?= number_format($total_gastos_ars, 2, ',', '.'); ?> ARS</div>

            <div class="divider"></div>

            <div class="label total">= Costo Total (base p/ venta):</div>
            <div class="usd total" id="cs-total-usd">U$S <?= number_format($costo_total_usd, 2); ?></div>
            <div class="ars total" id="cs-total-ars">$ <?= number_format($costo_total_ars, 2, ',', '.'); ?> ARS</div>

            <div class="label">Precio de Venta Estimado:</div>
            <div class="usd" id="cs-pv-usd">U$S <?= number_format($pv_usd, 2); ?></div>
            <div class="ars" id="cs-pv-ars">$ <?= number_format($pv_ars, 2, ',', '.'); ?> ARS</div>

            <div class="divider"></div>

            <div class="label profit">Margen Estimado:</div>
            <div class="usd profit" id="cs-margen-usd">U$S <?= number_format($margen_estimado_usd, 2); ?></div>
            <div class="ars profit" id="cs-margen-ars">$ <?= number_format($margen_estimado_ars, 2, ',', '.'); ?> ARS</div>
          </div>
        </div>

        <div class="status-actions">
          <span id="current-status-badge" class="status status-<?= strtolower(str_replace(' ', '-', $vehiculo['estado'])); ?>">
            <?= htmlspecialchars($vehiculo['estado']); ?>
          </span>
          <?php if ($vehiculo['estado'] == 'En Preparación'): ?>
            <form id="form-update-status">
              <input type="hidden" name="id_vehiculo" value="<?= $id_vehiculo; ?>">
              <input type="hidden" name="nuevo_estado" value="Listo para Venta">
              <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check-circle"></i> Marcar como "Listo para Venta"</button>
            </form>
          <?php endif; ?>

          <?php if ($vehiculo['estado'] == 'Listo para Venta'): ?>
            <button type="button" id="btn-ir-senia" class="btn btn-warning">
              <i class="fa-solid fa-pen-to-square"></i> Nueva seña
            </button>
          <?php endif; ?>

          <?php if ($vehiculo['estado'] == 'Señado' && $senia_activa): ?>
            <form method="POST" onsubmit="return confirm('¿Cancelar la seña y liberar el vehículo?');" style="display:inline-flex;gap:6px">
              <input type="hidden" name="__senia_action" value="cancelar">
              <input type="hidden" name="id_senia" value="<?= (int)$senia_activa['id_senia'] ?>">
              <button class="btn btn-secondary"><i class="fa-solid fa-ban"></i> Cancelar seña</button>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="cost-summary">
        <div class="info-grid">
          <div class="info-item price"><strong>Precio Compra:</strong>
            <span>U$S <?= number_format($pc_usd, 2); ?> &nbsp; / &nbsp; $ <?= number_format($pc_ars, 2, ',', '.'); ?> ARS</span>
          </div>
          <div class="info-item price"><strong>Precio Venta Est.:</strong>
            <span>U$S <?= number_format($pv_usd, 2); ?> &nbsp; / &nbsp; $ <?= number_format($pv_ars, 2, ',', '.'); ?> ARS</span>
          </div>
        </div>
      </div>

      <div class="cost-summary">
        <div class="info-grid">
          <div class="info-item"><strong>Marca:</strong><span><?= htmlspecialchars($vehiculo['marca'] ?? ''); ?></span></div>
          <div class="info-item"><strong>Modelo:</strong><span><?= htmlspecialchars($vehiculo['modelo'] ?? ''); ?></span></div>
          <div class="info-item"><strong>Año:</strong><span><?= (int)$vehiculo['anio']; ?></span></div>
          <div class="info-item"><strong>Patente:</strong><span><?= htmlspecialchars($vehiculo['patente'] ?? ''); ?></span></div>
          <div class="info-item"><strong>Kilometraje:</strong><span><?= number_format((int)$vehiculo['km']); ?> km</span></div>
          <div class="info-item"><strong>Motor:</strong><span><?= htmlspecialchars($vehiculo['motor'] ?? ''); ?></span></div>
          <div class="info-item"><strong>Transmisión:</strong><span><?= htmlspecialchars($vehiculo['transmision'] ?? ''); ?></span></div>
          <div class="info-item"><strong>Color:</strong><span><?= htmlspecialchars($vehiculo['color'] ?? ''); ?></span></div>
          <div class="info-item"><strong>VIN:</strong><span><?= htmlspecialchars($vehiculo['vin'] ?? ''); ?></span></div>
        </div>
      </div>
    </div>

    <!-- Form de edición -->
    <div id="info-edit-form" class="form-container" style="display:none;margin-top:20px">
      <form action="vehiculo_actualizar.php" method="POST">
        <input type="hidden" name="id_vehiculo" value="<?= $vehiculo['id_vehiculo']; ?>">

        <div class="form-grid">
          <div class="form-group"><label>Marca</label><input type="text" name="marca" value="<?= htmlspecialchars($vehiculo['marca'] ?? ''); ?>"></div>
          <div class="form-group"><label>Modelo</label><input type="text" name="modelo" value="<?= htmlspecialchars($vehiculo['modelo'] ?? ''); ?>"></div>
          <div class="form-group"><label>Año</label><input type="number" name="anio" value="<?= (int)$vehiculo['anio']; ?>"></div>
          <div class="form-group"><label>KM</label><input type="number" name="km" value="<?= (int)$vehiculo['km']; ?>"></div>
          <div class="form-group"><label>Motor</label><input type="text" name="motor" value="<?= htmlspecialchars($vehiculo['motor'] ?? ''); ?>"></div>
          <div class="form-group"><label>Patente</label><input type="text" name="patente" value="<?= htmlspecialchars($vehiculo['patente'] ?? ''); ?>"></div>
          <div class="form-group"><label>Transmisión</label>
            <select name="transmision">
              <option value="Manual" <?= ($vehiculo['transmision'] == 'Manual') ? 'selected' : ''; ?>>Manual</option>
              <option value="Automática" <?= ($vehiculo['transmision'] == 'Automática') ? 'selected' : ''; ?>>Automática</option>
            </select>
          </div>
          <div class="form-group"><label>Tracción</label><input type="text" name="traccion" value="<?= htmlspecialchars($vehiculo['traccion'] ?? ''); ?>"></div>
          <div class="form-group"><label>Puertas</label><input type="number" name="puertas" value="<?= (int)$vehiculo['puertas']; ?>"></div>
          <div class="form-group"><label>Color</label><input type="text" name="color" value="<?= htmlspecialchars($vehiculo['color'] ?? ''); ?>"></div>
          <div class="form-group"><label>VIN</label><input type="text" name="vin" value="<?= htmlspecialchars($vehiculo['vin'] ?? ''); ?>"></div>
        </div>
        <br>
        <div class="cost-summary">
          <div class="form-grid">
            <div class="form-group">
              <label>Precio Compra (USD)</label>
              <input type="number" step="0.01" name="precio_compra_usd" id="pc_usd" value="<?= $pc_usd; ?>">
            </div>
            <div class="form-group">
              <label>Precio Compra (ARS)</label>
              <input type="number" step="0.01" name="precio_compra_ars" id="pc_ars" value="<?= $pc_ars; ?>">
            </div>
            <div class="form-group">
              <label>Precio Venta Est. (USD)</label>
              <input type="number" step="0.01" name="precio_venta_usd" id="pv_usd" value="<?= $pv_usd; ?>">
            </div>
            <div class="form-group">
              <label>Precio Venta Est. (ARS)</label>
              <input type="number" step="0.01" name="precio_venta_ars" id="pv_ars" value="<?= $pv_ars; ?>">
            </div>
          </div>
        </div>

        <div class="form-actions" style="margin-top:12px; display:flex; gap:8px; flex-wrap:wrap;">
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Guardar</button>
          <button type="button" id="btn-cancel-edit" class="btn btn-secondary">Cancelar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- ============ TAREAS Y GASTOS ============ -->
  <div id="tareas" class="tab-pane">
    <div class="section-header">
      <h2>Gestión de Tareas y Gastos</h2>
    </div>

    <div class="bento-card" style="padding: 24px; margin-bottom: 24px;">
      <form id="form-agregar-tarea" onsubmit="return false;">
        <div class="form-grid">
          <div class="form-group" style="grid-column:1/-1">
            <label style="font-weight: 600; color: #334155; margin-bottom: 8px;">Descripción de la tarea *</label>
            <input type="text" id="descripcion_tarea" placeholder="Ej: Cambio de aceite y filtros" required style="border-radius: 12px; border: 1px solid #cbd5e1; padding: 12px 16px;">
          </div>
        </div>
        <div class="form-actions" style="margin-top: 16px;">
          <button type="button" id="btn-add-tarea" class="btn-v3-primary"><i class="fa-solid fa-plus"></i> Agregar tarea</button>
        </div>
      </form>
    </div>

    <div class="bento-card" style="padding: 24px;">
      <div class="b-header-line" style="margin-bottom: 16px; border-bottom: none;">
        <h3 style="font-size: 1.1rem; color: #475569;"><i class="fa-solid fa-list-check"></i> Checklist rápido (sin costo)</h3>
      </div>
      <div class="checklist-grid" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(160px,1fr));gap:12px">
        <?php
        $pred = ['Motor', 'Tren delantero', 'Tren trasero', 'Frenos', 'Chapa y pintura', 'Electronica', 'Cerraduras', 'Cubiertas', 'Agregados'];
        foreach ($pred as $i => $txt): $idc = 'predchk_' . ($i + 1); ?>
          <label for="<?= $idc; ?>" class="pred-item" style="user-select:none; display:flex; align-items:center; gap:8px; padding:8px 12px; background:#f8fafc; border-radius:8px; border:1px solid #e2e8f0; cursor:pointer;">
            <input type="checkbox" id="<?= $idc; ?>" class="pred-check" data-text="<?= htmlspecialchars($txt); ?>" style="width:18px;height:18px;margin:0;">
            <span class="pred-label" style="font-weight:600; color:#334155;"><?= htmlspecialchars($txt); ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:16px"><button id="btn-add-selected" class="btn-v3-primary"><i class="fa-solid fa-plus"></i> Agregar seleccionados</button></div>
    </div>

    <div id="lista-tareas" class="tasks-list" style="margin-top:12px"></div>
  </div>

  <!-- ============ SEÑAS ============ -->
  <div id="senias" class="tab-pane">
    <div class="section-header">
      <h2>Señas del Vehículo</h2>
    </div>

    <?php if ($senia_activa): ?>
      <div class="card" style="margin-bottom:12px">
        <div class="card-header"><strong>Seña Activa</strong></div>
        <div class="card-body">
          <div class="info-grid">
            <div class="info-item"><strong>Cliente:</strong><span><?= htmlspecialchars($senia_activa['cliente']) ?></span></div>
            <div class="info-item"><strong>Fecha:</strong><span><?= date('d/m/Y', strtotime($senia_activa['fecha_senia'])) ?></span></div>
            <div class="info-item">
              <strong>Monto:</strong>
              <span>U$S <?= number_format((float)$senia_activa['monto_usd'],2,'.',',') ?> / $ <?= number_format((float)$senia_activa['monto_ars'],2,',','.') ?> ARS</span>
            </div>
            <div class="info-item"><strong>Cotización:</strong><span><?= number_format((float)$senia_activa['cotizacion'],2,'.',',') ?></span></div>
          </div>
          <form method="POST" onsubmit="return confirm('¿Cancelar la seña y liberar el vehículo?');" style="margin-top:10px">
            <input type="hidden" name="__senia_action" value="cancelar">
            <input type="hidden" name="id_senia" value="<?= (int)$senia_activa['id_senia'] ?>">
            <button class="btn btn-secondary"><i class="fa-solid fa-ban"></i> Cancelar seña</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="form-container" style="box-shadow:none">
      <h4>Nueva Seña</h4>
      <form method="POST">
        <input type="hidden" name="__senia_action" value="guardar">
        <input type="hidden" name="cotizacion" value="<?= htmlspecialchars($dolar_blue, ENT_QUOTES) ?>">
        <div class="form-grid">
          <div class="form-group">
            <label>Cliente</label>
            <select name="id_cliente" required>
              <option value="">— Seleccionar —</option>
              <?php while($c = $clientes_rs->fetch_assoc()): ?>
                <option value="<?= (int)$c['id_cliente'] ?>"><?= htmlspecialchars($c['nombre_completo']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Fecha</label>
            <input type="date" name="fecha_senia" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="form-group">
            <label>Monto (ARS)</label>
            <input type="number" step="0.01" id="senia_ars" name="monto_ars" placeholder="0.00">
          </div>
          <div class="form-group">
            <label>Monto (USD)</label>
            <input type="number" step="0.01" id="senia_usd" name="monto_usd" placeholder="0.00">
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn-primary"><i class="fa-solid fa-save"></i> Guardar Seña</button>
        </div>
      </form>
    </div>

    <div class="table-wrapper" style="margin-top:14px">
      <h4>Historial de Señas</h4>
      <table class="system-table striped">
        <thead>
          <tr>
            <th>Fecha</th>
            <th>Cliente</th>
            <th>Monto USD</th>
            <th>Monto ARS</th>
            <th>Cotización</th>
            <th>Estado</th>
          </tr>
        </thead>
        <tbody>
        <?php if ($senias_rs->num_rows): while($s = $senias_rs->fetch_assoc()): ?>
          <tr>
            <td><?= date('d/m/Y', strtotime($s['fecha_senia'])) ?></td>
            <td><?= htmlspecialchars($s['cliente']) ?></td>
            <td class="text-right"><?= number_format((float)$s['monto_usd'],2,'.',',') ?></td>
            <td class="text-right"><?= number_format((float)$s['monto_ars'],2,',','.') ?></td>
            <td class="text-right"><?= number_format((float)$s['cotizacion'],2,'.',',') ?></td>
            <td><?= htmlspecialchars($s['estado']) ?></td>
          </tr>
        <?php endwhile; else: ?>
          <tr><td colspan="6">Sin señas registradas.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ============ VENTA EXTERNA ============ -->
  <div id="consignacion" class="tab-pane">
    <div class="section-header">
      <h2>Venta Externa (Vendedor Externo)</h2>
    </div>

    <?php if ($vehiculo['estado'] == 'Listo para Venta'): ?>
      <div class="form-container" style="box-shadow:none; padding:0; margin-bottom:30px;">
        <h4>Asignar a Vendedor Externo</h4>
        <?php $sql_vendedores = "SELECT id_vendedor_ext, nombre_completo FROM vendedores_externos ORDER BY nombre_completo ASC";
        $result_vendedores = $conn->query($sql_vendedores); ?>
        <?php if ($result_vendedores && $result_vendedores->num_rows > 0): ?>
          <form action="<?= BASE_URL ?>modules/ventas_externas/consignacion_asignar.php" method="POST">
            <input type="hidden" name="id_vehiculo" value="<?= $id_vehiculo; ?>">
            <div class="form-group">
              <label for="id_vendedor_ext">Seleccionar Vendedor Externo</label>
              <select id="id_vendedor_ext" name="id_vendedor_ext" required>
                <option value="">-- Elige un vendedor --</option>
                <?php while ($vendedor = $result_vendedores->fetch_assoc()): ?>
                  <option value="<?= $vendedor['id_vendedor_ext']; ?>"><?= htmlspecialchars($vendedor['nombre_completo']); ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-grid">
              <div class="form-group"><label for="precio_consignacion_usd">Precio de reventa (USD)</label><input type="number" step="0.01" id="precio_consignacion_usd" name="precio_consignacion_usd" required></div>
              <div class="form-group"><label for="primer_pago_usd">Primer Pago / Seña (USD)</label><input type="number" step="0.01" id="primer_pago_usd" name="primer_pago_usd" value="0"></div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary">Asignar Vehículo</button></div>
          </form>
        <?php else: ?>
          <div class="alert alert-warning"><strong>No hay vendedores externos registrados.</strong> Agregá uno para continuar.</div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <h4>Historial de Consignaciones</h4>
    <div class="timeline">
      <?php if ($historial_consignaciones->num_rows > 0): ?>
        <?php while ($evento = $historial_consignaciones->fetch_assoc()):
          $total_pagado    = (float)($evento['total_pagado'] ?? 0);
          $precio_acordado = (float)$evento['precio_consignacion_usd'];
          $saldo           = $precio_acordado - $total_pagado;
        ?>
          <div class="timeline-item">
            <div class="timeline-icon" style="background-color: <?= $evento['estado_consignacion'] == 'Activa' ? '#8e44ad' : '#6c757d'; ?>;">
              <i class="fa-solid fa-truck-ramp-box"></i>
            </div>
            <div class="timeline-content">
              <span class="timeline-date">
                Asignado el: <?= date("d/m/Y", strtotime($evento['fecha_asignacion'])); ?>
                <?php if ($evento['fecha_devolucion']): ?> | Devuelto el: <?= date("d/m/Y", strtotime($evento['fecha_devolucion'])); ?><?php endif; ?>
              </span>
              <h4><?= $evento['estado_consignacion'] == 'Activa' ? 'Consignación Activa' : 'Consignación Finalizada'; ?></h4>
              <p>Asignado a <strong><?= htmlspecialchars($evento['vendedor_nombre']); ?></strong>.</p>

              <div class="info-grid">
                <div class="info-item"><strong>Precio Acordado:</strong><span>U$S <?= number_format($precio_acordado, 2); ?></span></div>
                <div class="info-item"><strong>Total Pagado:</strong><span style="color:#27ae60;">U$S <?= number_format($total_pagado, 2); ?></span></div>
                <div class="info-item price"><strong>Saldo:</strong><span style="color: <?= $saldo > 0 ? '#c0392b' : '#27ae60'; ?>;">U$S <?= number_format($saldo, 2); ?></span></div>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <p>Este vehículo nunca ha sido asignado en consignación.</p>
      <?php endif;
      $stmt_consignaciones->close(); ?>
    </div>
  </div>

  <!-- ============ CONSIGNACIÓN AGENCIA ============ -->
  <div id="consignacion_agencia" class="tab-pane">
    <div class="section-header">
      <h2>Consignación (Propietario → Agencia)</h2>
    </div>

    <?php if (file_exists(__DIR__ . '/../consignaciones/consignacion_agencia_nueva.php')): ?>
      <a class="btn" href="<?= BASE_URL ?>modules/consignaciones/consignacion_agencia_nueva.php?prefill_vehiculo=<?= (int)$id_vehiculo ?>">
        <i class="fa-solid fa-clipboard-list"></i> Nueva Consignación
      </a>
    <?php endif; ?>

    <?php
    $stmt_ca = $conn->prepare("SELECT ca.id_consignacion_agencia, ca.precio_minimo_usd, ca.comision_porcentaje, ca.estado, ca.fecha_inicio,
                                      c.id_cliente, c.nombre_completo
                                 FROM consignaciones_agencia ca
                                 JOIN clientes c ON c.id_cliente = ca.id_cliente
                                WHERE ca.id_vehiculo = ? AND ca.estado = 'Activa' LIMIT 1");
    $stmt_ca->bind_param('i', $id_vehiculo);
    $stmt_ca->execute();
    $act = $stmt_ca->get_result()->fetch_assoc();
    $stmt_ca->close();

    $pagado_ag = 0;
    if ($act) {
      $s = $conn->prepare("SELECT COALESCE(SUM(monto_pago_usd),0) AS pagado FROM consignacion_agencia_pagos WHERE id_consignacion_agencia=?");
      $s->bind_param('i', $act['id_consignacion_agencia']);
      $s->execute();
      $pagado_ag = (float)$s->get_result()->fetch_assoc()['pagado'];
      $s->close();
    }

    $stmt_hist = $conn->prepare("SELECT id_consignacion_agencia, precio_minimo_usd, comision_porcentaje, estado, fecha_inicio, fecha_fin
                                   FROM consignaciones_agencia
                                  WHERE id_vehiculo=? AND estado='Finalizada'
                               ORDER BY fecha_inicio DESC
                                  LIMIT 50");
    $stmt_hist->bind_param('i', $id_vehiculo);
    $stmt_hist->execute();
    $histR = $stmt_hist->get_result();
    ?>

    <div class="card" style="margin-top:12px">
      <div class="card-header"><strong>Estado</strong></div>
      <div class="card-body">
        <?php if ($act): ?>
          <div style="display:grid;grid-template-columns:repeat(2,minmax(160px,1fr));gap:12px">
            <div><strong>Propietario:</strong> <?= htmlspecialchars($act['nombre_completo']) ?></div>
            <div><strong>Inicio:</strong> <?= date('d/m/Y', strtotime($act['fecha_inicio'])) ?></div>
            <div><strong>Precio mínimo (USD):</strong> <?= number_format($act['precio_minimo_usd'], 2, '.', ',') ?></div>
            <div><strong>Comisión %:</strong> <?= number_format($act['comision_porcentaje'], 2, '.', ',') ?></div>
            <div><strong>Pagado al propietario (USD):</strong> <?= number_format($pagado_ag, 2, '.', ',') ?></div>
            <div><strong>Estado:</strong> <?= htmlspecialchars($act['estado']) ?></div>
          </div>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <a class="btn btn-primary" href="<?= BASE_URL ?>modules/consignaciones/consignacion_agencia_pagos_listar.php?id=<?= (int)$act['id_consignacion_agencia'] ?>">
              <i class="fa-solid fa-receipt"></i> Ver/Agregar pagos
            </a>
            <form method="POST" action="<?= BASE_URL ?>modules/consignaciones/consignacion_agencia_finalizar.php" onsubmit="return confirm('¿Finalizar esta consignación?');">
              <input type="hidden" name="id_consignacion_agencia" value="<?= (int)$act['id_consignacion_agencia'] ?>">
              <button class="btn">Finalizar</button>
            </form>
          </div>
        <?php else: ?>
          <div class="muted">Este vehículo <strong>no tiene consignación activa en la agencia</strong>.</div>
          <?php if ($vehiculo['estado'] == 'Listo para Venta'): ?>
            <?php $clientes = $conn->query("SELECT id_cliente, nombre_completo FROM clientes ORDER BY nombre_completo ASC"); ?>
            <div class="form-container" style="box-shadow:none; padding:0; margin-top:14px">
              <h4>Nueva consignación</h4>
              <form action="<?= BASE_URL ?>modules/consignaciones/consignacion_agencia_asignar.php" method="POST">
                <input type="hidden" name="id_vehiculo" value="<?= (int)$id_vehiculo ?>">
                <div class="form-grid">
                  <div class="form-group"><label>Propietario (Cliente)</label>
                    <select name="id_cliente" required>
                      <option value="">— Seleccionar —</option>
                      <?php while ($c = $clientes->fetch_assoc()): ?>
                        <option value="<?= (int)$c['id_cliente'] ?>"><?= htmlspecialchars($c['nombre_completo']) ?></option>
                      <?php endwhile; ?>
                    </select>
                  </div>
                  <div class="form-group"><label>Precio mínimo (USD)</label><input type="number" step="0.01" name="precio_minimo_usd" required></div>
                  <div class="form-group"><label>Comisión (%)</label><input type="number" step="0.01" name="comision_porcentaje" value="5.00"></div>
                  <div class="form-group"><label>Primer pago (USD) — opcional</label><input type="number" step="0.01" name="primer_pago_usd" value="0"></div>
                </div>
                <div class="form-actions" style="margin-top:10px"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-save"></i> Guardar</button></div>
              </form>
            </div>
          <?php else: ?>
            <div class="muted">Para consignar en la agencia, el vehículo debe estar en <strong>“Listo para Venta”</strong>.</div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="table-wrapper" style="margin-top:12px">
      <table class="system-table striped">
        <thead>
          <tr>
            <th>Inicio</th>
            <th>Fin</th>
            <th>Precio mín. USD</th>
            <th>Comisión %</th>
            <th>Estado</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($histR->num_rows): while ($r = $histR->fetch_assoc()): ?>
              <tr>
                <td><?= date('d/m/Y', strtotime($r['fecha_inicio'])) ?></td>
                <td><?= $r['fecha_fin'] ? date('d/m/Y', strtotime($r['fecha_fin'])) : '—' ?></td>
                <td class="text-right"><?= number_format($r['precio_minimo_usd'], 2, '.', ',') ?></td>
                <td class="text-right"><?= number_format($r['comision_porcentaje'], 2, '.', ',') ?></td>
                <td><?= htmlspecialchars($r['estado']) ?></td>
                <td><a class="btn btn-sm" href="<?= BASE_URL ?>modules/consignaciones/consignacion_agencia_pagos_listar.php?id=<?= (int)$r['id_consignacion_agencia'] ?>">Ver pagos</a></td>
              </tr>
            <?php endwhile;
          else: ?>
            <tr>
              <td colspan="6">Sin historial.</td>
            </tr>
          <?php endif;
          $stmt_hist->close(); ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ============ IMÁGENES ============ -->
  <div id="imagenes" class="tab-pane">
    <style>
      .gallery-toolbar { display:flex; gap:10px; align-items:center; justify-content:space-between; margin:8px 0 12px }
      .gallery-grid { display:grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap:10px }
      .gallery-item { position:relative; border-radius:10px; overflow:hidden; background:#f5f5f5 }
      .gallery-item img { width:100%; height:140px; object-fit:cover; display:block }
      .gallery-item .g-actions { position:absolute; right:6px; top:6px; display:flex; gap:6px }
      .gallery-item .g-btn { background:rgba(0,0,0,.55); color:#fff; border:0; border-radius:8px; padding:6px; cursor:pointer }
      .gallery-empty { padding:16px; color:#777; text-align:center; border:1px dashed #ddd; border-radius:8px }
      .lightbox { position:fixed; inset:0; background:rgba(0,0,0,.85); display:none; align-items:center; justify-content:center; z-index:9999 }
      .lightbox img { max-width:90vw; max-height:90vh; border-radius:10px; box-shadow:0 10px 40px rgba(0,0,0,.6) }
      .dropzone { border:2px dashed #b4b4b4; border-radius:10px; padding:18px; text-align:center; color:#666; cursor:pointer }
      .dropzone.drag { border-color:#2a7bf6; background:#f0f7ff; color:#2a7bf6 }
    </style>

    <div class="section-header" style="margin-bottom:4px">
      <h2>Galería de Imágenes</h2>
    </div>

    <div class="gallery-toolbar">
      <div class="dropzone" id="dz-galeria">
        <i class="fa-solid fa-cloud-arrow-up"></i>
        <span> Soltá imágenes aquí o hacé click para seleccionar </span>
        <input type="file" id="galeria-input" multiple accept="image/*" style="display:none">
      </div>
      <div><button id="btn-refrescar-galeria" class="btn btn-secondary"><i class="fa-solid fa-rotate"></i> Refrescar</button></div>
    </div>

    <div id="galeria-grid" class="gallery-grid"></div>
    <div id="galeria-empty" class="gallery-empty" style="display:none">Sin imágenes aún.</div>

    <div class="lightbox" id="lightbox"><img id="lightbox-img" src="" alt=""></div>
  </div>

  <!-- ============ ANOTACIONES ============ -->
  <div id="anotaciones" class="tab-pane">
    <div class="section-header">
      <h2>Anotaciones de Vendedores</h2>
    </div>
    <?php
    $stmt_anot = $conn->prepare("SELECT a.anotacion, a.fecha_creacion, u.nombre AS vendedor_nombre
                                   FROM vehiculo_anotaciones a
                                   JOIN usuarios u ON a.id_usuario = u.id_usuario
                                  WHERE a.id_vehiculo = ?
                               ORDER BY a.fecha_creacion DESC");
    $stmt_anot->bind_param("i", $id_vehiculo);
    $stmt_anot->execute();
    $historial_anotaciones = $stmt_anot->get_result();
    ?>
    <div class="timeline">
      <?php if ($historial_anotaciones->num_rows > 0): ?>
        <?php while ($nota = $historial_anotaciones->fetch_assoc()): ?>
          <div class="timeline-item">
            <div class="timeline-icon"><i class="fa-solid fa-user-pen"></i></div>
            <div class="timeline-content">
              <span class="timeline-date"><?= date("d/m/Y H:i", strtotime($nota['fecha_creacion'])); ?> por <strong><?= htmlspecialchars($nota['vendedor_nombre']); ?></strong></span>
              <p><?= nl2br(htmlspecialchars($nota['anotacion'])); ?></p>
            </div>
          </div>
        <?php endwhile;
      else: ?>
        <p>No hay anotaciones de vendedores para este vehículo.</p>
      <?php endif;
      $stmt_anot->close(); ?>
    </div>
  </div>
</div> <!-- /.tab-content -->

<!-- JS Tabs -->
<script>
  document.querySelectorAll('.tab-link').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.querySelectorAll('.tab-link').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
      btn.classList.add('active');
      var pane = document.getElementById(btn.getAttribute('data-tab'));
      if (pane) pane.classList.add('active');
    });
  });
  // Si la URL trae #senias, abrir esa pestaña
  if (location.hash === '#senias') {
    document.querySelector('.tab-link[data-tab="senias"]')?.click();
  }
  // Botón “Nueva seña” desde INFO -> ir a pestaña
  document.getElementById('btn-ir-senia')?.addEventListener('click', function(){
    document.querySelector('.tab-link[data-tab="senias"]')?.click();
    location.hash = '#senias';
    setTimeout(()=>{ document.querySelector('#senias select[name="id_cliente"]')?.focus(); }, 60);
  });
</script>

<!-- JS Toggle ver/editar -->
<script>
  (function() {
    var btn = document.getElementById('btn-toggle-edit');
    var view = document.getElementById('info-view');
    var form = document.getElementById('info-edit-form');
    if (!btn || !view || !form) return;
    btn.addEventListener('click', function() {
      var showForm = (form.style.display === 'none' || form.style.display === '');
      form.style.display = showForm ? 'block' : 'none';
      view.style.display = showForm ? 'none' : 'block';
      btn.innerHTML = showForm ? '<i class="fa-solid fa-eye"></i> Ver Información' : '<i class="fa-solid fa-pencil"></i> Editar Información';
    });
    document.getElementById('btn-cancel-edit')?.addEventListener('click', function() {
      btn.click();
    });
  })();
</script>

<!-- Modal costos (debe estar ANTES de los scripts que lo referencian) -->
<div id="modal-costos" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:1000; align-items:center; justify-content:center;">
  <div style="max-width:520px; width:92%; border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,.2); overflow:hidden;" class="card">
    <div style="padding:12px 16px; border-bottom:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center">
      <strong>Finalizar tarea y registrar costo</strong>
      <button id="mc-close" class="btn btn-secondary btn-sm" type="button">✕</button>
    </div>
    <div style="padding:16px">
      <div style="margin-bottom:8px; font-size:14px; color:#374151">Tarea: <span id="mc-tarea" style="font-weight:600"></span></div>
      <input type="hidden" id="mc-id-tarea">
      <div class="form-grid">
        <div class="form-group"><label>Costo USD</label><input type="number" step="0.01" id="mc-usd" placeholder="0.00"></div>
        <div class="form-group"><label>Costo ARS</label><input type="number" step="0.01" id="mc-ars" placeholder="0.00"></div>
        <div class="form-group"><label>Fecha</label><input type="date" id="mc-fecha"></div>
        <div class="form-group" style="grid-column:1/-1"><label>Detalle (opcional)</label><input type="text" id="mc-detalle" placeholder="Detalle del gasto (proveedor, ticket, etc.)"></div>
      </div>
    </div>
    <div style="padding:12px 16px; border-top:1px solid #e5e7eb; display:flex; gap:8px; justify-content:flex-end">
      <button id="mc-cancel" class="btn btn-secondary" type="button">Cancelar</button>
      <button id="mc-save" class="btn btn-primary" type="button"><i class="fa-solid fa-check"></i> Finalizar y guardar</button>
    </div>
  </div>
</div>

<!-- JS Tareas/Gastos + Estado (igual que tenías) -->
<script>
  var VEH_EDIT_URL = location.pathname + location.search;
  async function tareasFetch(action, payload) {
    payload = payload || {};
    var fd = new FormData();
    fd.append('__ajax', '1');
    fd.append('__action', action);
    Object.keys(payload).forEach(function(k) {
      var v = payload[k];
      if (Array.isArray(v)) v.forEach(function(val) {
        fd.append(k + '[]', val);
      });
      else fd.append(k, (v == null ? '' : v));
    });
    var res = await fetch(VEH_EDIT_URL, {
      method: 'POST',
      body: fd
    });
    return res.json();
  }

  function fmtUSD(n) {
    n = parseFloat(n || 0);
    return 'U$S ' + n.toFixed(2);
  }

  function fmtARS(n) {
    n = parseFloat(n || 0);
    return '$ ' + n.toLocaleString('es-AR', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  }

  function fmtFechaISOtoDMY(iso) {
    if (!iso) return '';
    var d = new Date(iso);
    if (isNaN(d)) return '';
    var dd = ('0' + d.getDate()).slice(-2),
      mm = ('0' + (d.getMonth() + 1)).slice(-2),
      yy = d.getFullYear();
    return dd + '/' + mm + '/' + yy;
  }

  function escapeHtml(s) {
    var d = document.createElement('div');
    d.innerText = (s || '');
    return d.innerHTML;
  }

  function escapeAttr(s) {
    return (s || '').replace(/"/g, '&quot;');
  }

  async function cargarTareas() {
    var box = document.getElementById('lista-tareas');
    if (!box) return;
    box.innerHTML = '<div class="muted">Cargando...</div>';
    var data = await tareasFetch('list_tareas');
    if (data.status !== 'ok') {
      box.innerHTML = '<div class="alert">Error cargando tareas</div>';
      return;
    }
    if (!data.data.length) {
      box.innerHTML = '<div class="muted">Sin tareas. Usá el formulario o el checklist.</div>';
      document.querySelectorAll('.pred-check').forEach(function(ch) {
        ch.checked = false;
        var lbl = ch.closest('label.pred-item').querySelector('.pred-label');
        lbl.style.textDecoration = 'none';
        lbl.style.opacity = '1';
      });
      return;
    }
    box.innerHTML = data.data.map(function(t) {
      var done = (t.estado_tarea === 'Finalizada');
      var showCost = done && ((parseFloat(t.total_usd) > 0) || (parseFloat(t.total_ars) > 0) || (parseInt(t.cant_gastos || 0) > 0));
      var lineCost = showCost ? (
        '<div class="task-meta" style="flex-basis:100%; font-size:13px; color:#475569; margin-left:36px; margin-top:8px; padding-top:12px; border-top:1px dashed #e2e8f0;">' +
        '<i class="fa-solid fa-receipt text-indigo"></i> <strong style="color:#0f172a;">Gasto:</strong> ' +
        (parseFloat(t.total_usd) > 0 ? ('<strong style="color:#10b981;">' + fmtUSD(t.total_usd) + '</strong>') : ('<span>' + fmtUSD(0) + '</span>')) +
        (parseFloat(t.total_ars) > 0 ? (' | <strong>' + fmtARS(t.total_ars) + '</strong>') : '') +
        (t.last_desc ? (' — <span>[' + escapeHtml(t.last_desc) + ']</span>') : '') +
        (t.last_fecha ? (' — <span>' + fmtFechaISOtoDMY(t.last_fecha) + '</span>') : '') +
        '</div>'
      ) : '';
      return (
        '<div class="bento-card task-row" data-id="' + t.id_tarea + '" data-desc="' + escapeAttr(t.descripcion) + '" style="display:flex;flex-wrap:wrap;gap:12px;padding:20px; margin-top:16px; align-items:center;">' +
        '<input type="checkbox" class="task-toggle" ' + (done ? 'checked' : '') + ' title="Marcar completada" style="margin:0; width:22px; height:22px; cursor:pointer;">' +
        '<div class="task-desc" style="flex:1; margin-left:4px; font-weight:700; font-size:16px; color:#0f172a; ' + (done ? 'text-decoration:line-through; color:#94a3b8;' : '') + '">' + escapeHtml(t.descripcion) + '</div>' +
        '<button class="task-del btn-v3-link" title="Eliminar" style="color:#ef4444; padding:6px 12px; font-size:13px;"><i class="fa-solid fa-trash"></i> Eliminar</button>' +
        lineCost +
        '</div>'
      );
    }).join('');

    box.querySelectorAll('.task-toggle').forEach(function(ch) {
      ch.addEventListener('change', async function(e) {
        var row = e.target.closest('.task-row');
        var id = row.getAttribute('data-id');
        var desc = row.getAttribute('data-desc');
        if (e.target.checked) {
          openCostModal(id, desc, async function(payload) {
              var r = await tareasFetch('finalizar_tarea', Object.assign({
                id_tarea: id
              }, payload));
              if (r.status === 'ok') {
                // Recargar página para actualizar el resumen de costos (PHP)
                location.reload();
              } else {
                alert(r.message || 'No se pudo finalizar.');
                e.target.checked = false;
              }
            },
            function() {
              e.target.checked = false;
            });
        } else {
          var r = await tareasFetch('toggle_tarea', {
            id_tarea: id,
            estado: 'Pendiente'
          });
          if (r.status === 'ok') {
            await cargarTareas();
          } else {
            alert(r.message || 'No se pudo cambiar el estado.');
            e.target.checked = true;
          }
        }
      });
    });
    box.querySelectorAll('.task-del').forEach(function(btn) {
      btn.addEventListener('click', async function(e) {
        var row = e.target.closest('.task-row');
        var id = row.getAttribute('data-id');
        if (!confirm('¿Eliminar esta tarea?')) return;
        var r = await tareasFetch('delete_tarea', {
          id_tarea: id
        });
        if (r.status === 'ok') row.remove();
      });
    });

    var nombres = data.data.map(function(t) {
      return (t.descripcion || '').toLowerCase();
    });
    document.querySelectorAll('.pred-check').forEach(function(ch) {
      var lbl = ch.closest('label.pred-item').querySelector('.pred-label');
      if (nombres.indexOf(ch.dataset.text.toLowerCase()) !== -1) {
        ch.checked = true;
        lbl.style.textDecoration = 'line-through';
        lbl.style.opacity = '.7';
      } else {
        ch.checked = false;
        lbl.style.textDecoration = 'none';
        lbl.style.opacity = '1';
      }
    });
  }

  document.querySelectorAll('.pred-check').forEach(function(ch) {
    ch.addEventListener('change', function() {
      var lbl = ch.closest('label.pred-item').querySelector('.pred-label');
      lbl.style.textDecoration = ch.checked ? 'line-through' : 'none';
      lbl.style.opacity = ch.checked ? '.7' : '1';
    });
  });
  document.getElementById('btn-add-selected').addEventListener('click', async function() {
    var items = Array.from(document.querySelectorAll('.pred-check:checked')).map(el => el.dataset.text);
    if (!items.length) return;
    var r = await tareasFetch('bulk_add', {
      items: items
    });
    if (r.status === 'ok') cargarTareas();
  });

  if (!window.__bindAddManual) {
    window.__bindAddManual = true;
    document.getElementById('btn-add-tarea')?.addEventListener('click', async function() {
      var inp = document.getElementById('descripcion_tarea');
      var desc = (inp.value || '').trim();
      if (!desc) return;
      var r = await tareasFetch('add_tarea', {
        descripcion: desc
      });
      if (r.status === 'ok' || r.reopened) {
        inp.value = '';
        cargarTareas();
      } else {
        alert(r.message || 'No se pudo agregar.');
      }
    });
  }

  /* Modal costos */
  var modal = document.getElementById('modal-costos');
  var mcClose = document.getElementById('mc-close');
  var mcCancel = document.getElementById('mc-cancel');
  var mcSave = document.getElementById('mc-save');
  var mcTarea = document.getElementById('mc-tarea');
  var mcId = document.getElementById('mc-id-tarea');
  var mcUSD = document.getElementById('mc-usd');
  var mcARS = document.getElementById('mc-ars');
  var mcFecha = document.getElementById('mc-fecha');
  var mcDet = document.getElementById('mc-detalle');

  function openCostModal(id_tarea, desc, onSave, onCancel) {
    mcId.value = id_tarea;
    mcTarea.textContent = desc || '';
    mcUSD.value = '';
    mcARS.value = '';
    mcDet.value = '';
    mcFecha.valueAsDate = new Date();
    modal.style.display = 'flex';
    var saveHandler = async function() {
      var payload = {
        monto_gasto_usd: mcUSD.value,
        monto_gasto_ars: mcARS.value,
        fecha_gasto: mcFecha.value,
        descripcion_gasto: mcDet.value
      };
      await onSave(payload);
      closeCostModal();
    };
    var cancelHandler = function() {
      onCancel && onCancel();
      closeCostModal();
    };
    mcSave.onclick = saveHandler;
    mcClose.onclick = cancelHandler;
    mcCancel.onclick = cancelHandler;

    function modalBackdropClose(e) {
      if (e.target === modal) cancelHandler();
    }
    modal.addEventListener('click', modalBackdropClose);
    modal._cleanup = function() {
      mcSave.onclick = null;
      mcClose.onclick = null;
      mcCancel.onclick = null;
      modal.removeEventListener('click', modalBackdropClose);
    };
  }

  function closeCostModal() {
    modal.style.display = 'none';
    if (typeof modal._cleanup === 'function') modal._cleanup();
  }

  /* Conversión USD <-> ARS (modal) */
  (function() {
    var elD = document.getElementById('cotizacion_dolar_venta');
    var dolarBlue = parseFloat(elD ? elD.value : 0) || 0;
    var lock = false;

    function toNum(v) {
      var n = parseFloat(String(v == null ? '' : v).replace(',', '.'));
      return isNaN(n) ? null : n;
    }
    if (dolarBlue > 0) {
      mcUSD.addEventListener('input', function() {
        if (lock) return;
        lock = true;
        var usd = toNum(mcUSD.value);
        mcARS.value = (usd == null || mcUSD.value === '') ? '' : (usd * dolarBlue).toFixed(2);
        lock = false;
      });
      mcARS.addEventListener('input', function() {
        if (lock) return;
        lock = true;
        var ars = toNum(mcARS.value);
        mcUSD.value = (ars == null || mcARS.value === '') ? '' : (ars / dolarBlue).toFixed(2);
        lock = false;
      });
    }
  })();

  /* Actualizar estado */
  (function() {
    var form = document.getElementById('form-update-status');
    if (!form) return;
    form.addEventListener('submit', async function(ev) {
      ev.preventDefault();
      var nuevo = (form.querySelector('input[name="nuevo_estado"]') || {}).value || 'Listo para Venta';
      var r = await tareasFetch('update_estado', {
        nuevo_estado: nuevo
      });
      if (r && r.status === 'ok') {
        var badge = document.getElementById('current-status-badge');
        if (badge) {
          badge.textContent = r.nuevo;
          badge.className = 'status status-' + r.nuevo.toLowerCase().replace(/\s+/g, '-');
        }
        form.parentNode.removeChild(form);
        alert('Estado actualizado a: ' + r.nuevo);
      } else {
        alert((r && r.message) ? r.message : 'No se pudo actualizar el estado.');
      }
    });
  })();

  /* Cargar tareas al abrir */
  cargarTareas();
</script>

<!-- Modal costos movido antes de los scripts -->

<!-- Conversión USD/ARS en el form principal -->
<script>
  (function() {
    var elD = document.getElementById('cotizacion_dolar_venta');
    var dolarBlue = parseFloat(elD ? elD.value : 0) || 0;

    var pcUSD = document.getElementById('pc_usd');
    var pcARS = document.getElementById('pc_ars');
    var pvUSD = document.getElementById('pv_usd');
    var pvARS = document.getElementById('pv_ars');
    if (!pcUSD || !pcARS || !pvUSD || !pvARS) return;

    function toNum(v) {
      var n = parseFloat(String(v == null ? '' : v).replace(',', '.'));
      return isNaN(n) ? null : n;
    }
    var lock = false;

    function linkPair(a, b, factor) {
      if (factor <= 0) return;
      a.addEventListener('input', function() {
        if (lock) return;
        lock = true;
        var n = toNum(a.value);
        b.value = (n == null || a.value === '') ? '' : (n * factor).toFixed(2);
        lock = false;
      });
      b.addEventListener('input', function() {
        if (lock) return;
        lock = true;
        var n = toNum(b.value);
        a.value = (n == null || b.value === '') ? '' : (n / factor).toFixed(2);
        lock = false;
      });
    }
    if (dolarBlue > 0) {
      linkPair(pcUSD, pcARS, dolarBlue);
      linkPair(pvUSD, pvARS, dolarBlue);
    }

    // Conversión en formulario de SEÑA
    var a = document.getElementById('senia_ars');
    var u = document.getElementById('senia_usd');
    if (a && u){
      if (dolarBlue > 0){
        var lock2=false;
        function N(v){ var n=parseFloat(String(v==null?'':v).replace(',','.')); return isNaN(n)?null:n; }
        a.addEventListener('input', function(){ if(lock2) return; lock2=true; var n=N(a.value); u.value=(n==null||a.value==='')?'':(n/dolarBlue).toFixed(2); lock2=false; });
        u.addEventListener('input', function(){ if(lock2) return; lock2=true; var n=N(u.value); a.value=(n==null||u.value==='')?'':(n*dolarBlue).toFixed(2); lock2=false; });
      }
    }
  })();
</script>

<?php include '../../includes/footer.php'; ?>
