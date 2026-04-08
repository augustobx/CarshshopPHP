<?php
require '../../config/db.php';
require_once '../../includes/CurrencyManager.php';

if (!isset($_SESSION['id_usuario'])) { die("Acceso denegado."); }

// ===== Helpers =====
function cfg_get($conn, $key){
  $sql="SELECT valor FROM configuracion WHERE clave=?"; $st=$conn->prepare($sql);
  $st->bind_param("s",$key); $st->execute(); $r=$st->get_result(); $row=$r->fetch_assoc();
  $st->close(); return $row ? $row['valor'] : null;
}

function column_exists($conn,$table,$column){
  $sql="SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
  $st=$conn->prepare($sql); $st->bind_param("ss",$table,$column); $st->execute(); $res=$st->get_result()->fetch_assoc();
  $st->close(); return (bool)$res;
}

if ($_SERVER['REQUEST_METHOD']!=='POST') { header('Location: vehiculos.php'); exit(); }

// ===== Inicializar Currency Manager =====
$currency = new CurrencyManager($conn);

// ===== Campos Básicos =====
$marca  = isset($_POST['marca'])  ? trim($_POST['marca'])   : '';
$modelo = isset($_POST['modelo']) ? trim($_POST['modelo'])  : '';
$anio   = (int)($_POST['anio'] ?? 0);

// strings opcionales ('' -> NULL)
$transmision = isset($_POST['transmision']) ? trim($_POST['transmision']) : null; if ($transmision==='') $transmision = null;
$traccion    = isset($_POST['traccion'])    ? trim($_POST['traccion'])    : null; if ($traccion==='')    $traccion = null;
$motor       = isset($_POST['motor'])       ? trim($_POST['motor'])       : null; if ($motor==='')       $motor = null;
$color       = isset($_POST['color'])       ? trim($_POST['color'])       : null; if ($color==='')       $color = null;

// num opcionales ('' -> NULL)
if (array_key_exists('puertas', $_POST)) {
  $tmp = trim((string)$_POST['puertas']);
  $puertas = ($tmp==='') ? null : (int)$tmp;
} else { $puertas = null; }

if (array_key_exists('km', $_POST)) {
  $tmp = trim((string)$_POST['km']);
  $km = ($tmp==='') ? null : (int)$tmp;
} else { $km = null; }

// patente / vin: trim + upper, '' -> NULL (evita UNIQUE en '')
$patente = isset($_POST['patente']) ? strtoupper(trim($_POST['patente'])) : null;
if ($patente==='') $patente = null;

$vin = isset($_POST['vin']) ? strtoupper(trim($_POST['vin'])) : null;
if ($vin==='') $vin = null;

$estado = isset($_POST['estado']) ? trim($_POST['estado']) : 'En Preparación';
if ($estado==='') $estado = 'En Preparación';

// ===== NUEVA LÓGICA DE PRECIOS CON CURRENCYMANAGER =====
// Obtener valores raw del POST
$raw_pc_ars = $_POST['precio_compra_ars'] ?? '';
$raw_pc_usd = $_POST['precio_compra_usd'] ?? '';
$raw_pv_ars = $_POST['precio_venta_ars']  ?? '';
$raw_pv_usd = $_POST['precio_venta_usd']  ?? '';

// Normalizar precio de COMPRA (ARS tiene prioridad)
$compra = $currency->normalizeInput($raw_pc_ars, $raw_pc_usd);
$precio_compra_ars = $compra['ars'];
$precio_compra_usd = $compra['usd'];

// Normalizar precio de VENTA (ARS tiene prioridad)
$venta = $currency->normalizeInput($raw_pv_ars, $raw_pv_usd);
$precio_venta_ars = $venta['ars'];
$precio_venta_usd = $venta['usd'];

// ===== NUEVOS CAMPOS DE CONSIGNACIÓN =====
$tipo_ingreso = isset($_POST['tipo_ingreso']) && $_POST['tipo_ingreso'] === 'Consignacion' ? 'Consignacion' : 'Propio';

$id_cliente_consignacion = null;
$comision_consignacion_pct = null;

if ($tipo_ingreso === 'Consignacion') {
    // Si es consignación, la agencia NO TIENE costo de compra propio.
    $precio_compra_ars = 0.00;
    $precio_compra_usd = 0.00;
    
    if (isset($_POST['id_cliente_consignacion']) && (int)$_POST['id_cliente_consignacion'] > 0) {
        $id_cliente_consignacion = (int)$_POST['id_cliente_consignacion'];
    }
    
    if (isset($_POST['comision_consignacion_pct'])) {
        $comision_consignacion_pct = (float)$_POST['comision_consignacion_pct'];
    }
}

// Cotización usada al momento del alta
$cotizacion_alta = $currency->getCotizacion();

// === Chequeos de duplicado (solo si vienen informados) ===
if ($vin !== null) {
  $chk = $conn->prepare("SELECT 1 FROM vehiculos WHERE vin = ? LIMIT 1");
  $chk->bind_param("s", $vin);
  $chk->execute();
  if ($chk->get_result()->num_rows) { $chk->close(); echo "El VIN ingresado ya existe en el sistema."; exit; }
  $chk->close();
}
if ($patente !== null) {
  $chk2 = $conn->prepare("SELECT 1 FROM vehiculos WHERE patente = ? LIMIT 1");
  $chk2->bind_param("s", $patente);
  $chk2->execute();
  if ($chk2->get_result()->num_rows) { $chk2->close(); echo "La patente ingresada ya existe en el sistema."; exit; }
  $chk2->close();
}

// ¿Existe la columna cotizacion_alta?
$has_cot_col = column_exists($conn, 'vehiculos', 'cotizacion_alta');

// ===== INSERT seguro =====
if ($has_cot_col) {
  // 20 columnas → 20 placeholders
  $sql = "INSERT INTO vehiculos
  (marca, modelo, anio, transmision, traccion, puertas, motor, color, km, patente, vin,
   precio_compra_usd, precio_compra_ars, precio_venta_usd, precio_venta_ars, estado, cotizacion_alta,
   tipo_ingreso, id_cliente_consignacion, comision_consignacion_pct)
  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
  $st = $conn->prepare($sql);
  $st->bind_param(
    "ssissississddddsssid",
    $marca,$modelo,$anio,$transmision,$traccion,$puertas,$motor,$color,$km,$patente,$vin,
    $precio_compra_usd,$precio_compra_ars,$precio_venta_usd,$precio_venta_ars,$estado,$cotizacion_alta,
    $tipo_ingreso,$id_cliente_consignacion,$comision_consignacion_pct
  );
} else {
  // 19 columnas → 19 placeholders
  $sql = "INSERT INTO vehiculos
  (marca, modelo, anio, transmision, traccion, puertas, motor, color, km, patente, vin,
   precio_compra_usd, precio_compra_ars, precio_venta_usd, precio_venta_ars, estado,
   tipo_ingreso, id_cliente_consignacion, comision_consignacion_pct)
  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
  $st = $conn->prepare($sql);
  $st->bind_param(
    "ssissississddddssid",
    $marca,$modelo,$anio,$transmision,$traccion,$puertas,$motor,$color,$km,$patente,$vin,
    $precio_compra_usd,$precio_compra_ars,$precio_venta_usd,$precio_venta_ars,$estado,
    $tipo_ingreso,$id_cliente_consignacion,$comision_consignacion_pct
  );
}

$ok = $st->execute();
$id_vehiculo = $ok ? $st->insert_id : 0;
$st->close();

if (!$ok) { echo "Error al guardar el vehículo."; exit; }

// ===== CREAR VINCULO EN consignaciones_agencia SI ES CONSIGNACION =====
if ($tipo_ingreso === 'Consignacion' && $id_cliente_consignacion > 0) {
    $ins_consig = $conn->prepare("INSERT INTO consignaciones_agencia (id_vehiculo, id_cliente, precio_minimo_usd, comision_porcentaje, estado, fecha_inicio) VALUES (?, ?, ?, ?, 'Activa', NOW())");
    $pm = $precio_venta_usd > 0 ? $precio_venta_usd : 0.00;
    $com_pct = (float)$comision_consignacion_pct;
    $ins_consig->bind_param("iidd", $id_vehiculo, $id_cliente_consignacion, $pm, $com_pct);
    $ins_consig->execute();
    $ins_consig->close();
}

// ===== Historial (si existe la tabla opcional) =====
if (column_exists($conn,'vehiculo_precios_historial','id')) {
  $hist = $conn->prepare("INSERT INTO vehiculo_precios_historial (id_vehiculo, tipo, precio_usd, precio_ars, cotizacion, motivo)
                          VALUES (?,?,?,?,?,'alta')");
  if ($precio_compra_usd>0 || $precio_compra_ars>0) {
    $tipo='compra'; $hist->bind_param("isddd",$id_vehiculo,$tipo,$precio_compra_usd,$precio_compra_ars,$cotizacion_alta); $hist->execute();
  }
  if ($precio_venta_usd>0 || $precio_venta_ars>0) {
    $tipo='venta';  $hist->bind_param("isddd",$id_vehiculo,$tipo,$precio_venta_usd,$precio_venta_ars,$cotizacion_alta);  $hist->execute();
  }
  $hist->close();
}

if ($tipo_ingreso === 'Consignacion') {
    // Si se cargó desde el módulo de consignaciones, regresa ahí con un mensaje
    header('Location: ../consignaciones/consignaciones.php?ok=1');
} else {
    // Si es un auto propio y se cargó normal, regresa a inventario
    header('Location: vehiculos.php?ok=1');
}
exit;
