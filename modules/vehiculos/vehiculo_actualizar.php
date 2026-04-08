<?php
require '../../config/db.php';
require_once '../../includes/CurrencyManager.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: vehiculos.php');
    exit();
}

// ===== Inicializar Currency Manager =====
$currency = new CurrencyManager($conn);

// ===== Helpers =====
function column_exists($conn, $table, $column) {
    $sql = "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param("ss", $table, $column);
    $st->execute();
    $res = $st->get_result()->fetch_assoc();
    $st->close();
    return (bool)$res;
}

// ===== Campos =====
$id_vehiculo = (int)($_POST['id_vehiculo'] ?? 0);

if ($id_vehiculo <= 0) {
    die("ERROR: ID de vehículo inválido");
}

$marca = trim($_POST['marca'] ?? '');
$modelo = trim($_POST['modelo'] ?? '');
$anio = (int)($_POST['anio'] ?? 0);

// Opcionales → NULL si están vacíos
$transmision = trim($_POST['transmision'] ?? '');
$transmision = $transmision === '' ? null : $transmision;

$traccion = trim($_POST['traccion'] ?? '');
$traccion = $traccion === '' ? null : $traccion;

$motor = trim($_POST['motor'] ?? '');
$motor = $motor === '' ? null : $motor;

$color = trim($_POST['color'] ?? '');
$color = $color === '' ? null : $color;

$tmp_puertas = trim($_POST['puertas'] ?? '');
$puertas = $tmp_puertas === '' ? null : (int)$tmp_puertas;

$tmp_km = trim($_POST['km'] ?? '');
$km = $tmp_km === '' ? null : (int)$tmp_km;

$patente = strtoupper(trim($_POST['patente'] ?? ''));
$patente = $patente === '' ? null : $patente;

$vin = strtoupper(trim($_POST['vin'] ?? ''));
$vin = $vin === '' ? null : $vin;

$estado = trim($_POST['estado'] ?? '');
if ($estado === '') $estado = 'En Preparación';

// ===== NUEVA LÓGICA DE PRECIOS CON CURRENCYMANAGER =====
$raw_pc_ars = $_POST['precio_compra_ars'] ?? '';
$raw_pc_usd = $_POST['precio_compra_usd'] ?? '';
$raw_pv_ars = $_POST['precio_venta_ars'] ?? '';
$raw_pv_usd = $_POST['precio_venta_usd'] ?? '';

// Normalizar precio de COMPRA (ARS tiene prioridad)
$compra = $currency->normalizeInput($raw_pc_ars, $raw_pc_usd);
$precio_compra_ars = $compra['ars'];
$precio_compra_usd = $compra['usd'];

// Normalizar precio de VENTA (ARS tiene prioridad)
$venta = $currency->normalizeInput($raw_pv_ars, $raw_pv_usd);
$precio_venta_ars = $venta['ars'];
$precio_venta_usd = $venta['usd'];

// Obtener cotización actual
$cotizacion_actual = $currency->getCotizacion();

// Conservar cotizacion_alta original o establecer nueva si no existe
$cotizacion_alta = 0.0;
try {
    $q = $conn->prepare("SELECT cotizacion_alta FROM vehiculos WHERE id_vehiculo=? LIMIT 1");
    $q->bind_param('i', $id_vehiculo);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();
    $q->close();
    $cotizacion_alta = isset($row['cotizacion_alta']) ? (float)$row['cotizacion_alta'] : 0.0;
} catch (Throwable $e) {}

// Si no tenía cotizacion_alta, usar la actual
if ($cotizacion_alta <= 0 && $cotizacion_actual > 0) {
    $cotizacion_alta = $cotizacion_actual;
}

// === Validaciones mínimas ===
if ($marca === '' || $modelo === '' || $anio <= 1900) {
    header('Location: vehiculo_editar.php?id='.$id_vehiculo.'&err=datos_obligatorios');
    exit();
}

// Duplicados VIN/Patente (excluyendo el mismo ID)
if ($vin !== null) {
    $chk = $conn->prepare("SELECT 1 FROM vehiculos WHERE vin = ? AND id_vehiculo <> ? LIMIT 1");
    $chk->bind_param("si", $vin, $id_vehiculo);
    $chk->execute();
    if ($chk->get_result()->num_rows) {
        $chk->close();
        header('Location: vehiculo_editar.php?id='.$id_vehiculo.'&err=vin_duplicado');
        exit();
    }
    $chk->close();
}

if ($patente !== null) {
    $chk2 = $conn->prepare("SELECT 1 FROM vehiculos WHERE patente = ? AND id_vehiculo <> ? LIMIT 1");
    $chk2->bind_param("si", $patente, $id_vehiculo);
    $chk2->execute();
    if ($chk2->get_result()->num_rows) {
        $chk2->close();
        header('Location: vehiculo_editar.php?id='.$id_vehiculo.'&err=patente_duplicada');
        exit();
    }
    $chk2->close();
}

// === UPDATE ===
try {
    $sql = "UPDATE vehiculos
               SET marca=?,
                   modelo=?,
                   anio=?,
                   transmision=?,
                   traccion=?,
                   puertas=?,
                   motor=?,
                   color=?,
                   km=?,
                   patente=?,
                   vin=?,
                   precio_compra_usd=?,
                   precio_compra_ars=?,
                   precio_venta_usd=?,
                   precio_venta_ars=?,
                   cotizacion_alta=?
             WHERE id_vehiculo=?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Prepare failed: '.$conn->error);
    }

    // 17 parámetros
    $stmt->bind_param(
        "ssissississdddddi",
        $marca,
        $modelo,
        $anio,
        $transmision,
        $traccion,
        $puertas,
        $motor,
        $color,
        $km,
        $patente,
        $vin,
        $precio_compra_usd,
        $precio_compra_ars,
        $precio_venta_usd,
        $precio_venta_ars,
        $cotizacion_alta,
        $id_vehiculo
    );

    $stmt->execute();
    $stmt->close();

    header('Location: vehiculo_editar.php?id='.$id_vehiculo.'&updated=1');
    exit();
} catch (Throwable $e) {
    $msg = urlencode('error_actualizar: '.substr($e->getMessage(), 0, 180));
    header('Location: vehiculo_editar.php?id='.$id_vehiculo.'&'.$msg);
    exit();
}
