<?php
// Guarda cotizaciones que manda la PWA.
// NO toca nada existente: crea tabla si no existe y inserta.
// Respuesta JSON { ok: true, id: <id_cotizacion> }

header('Content-Type: application/json; charset=utf-8');

try {
  require_once __DIR__ . '/../config/db.php';
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'DB include failed: '.$e->getMessage()]);
  exit;
}

// Verificar autenticación
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado']);
    exit;
}

// Leer JSON
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'JSON inválido']);
  exit;
}

// Helpers
function fstr($a, $k, $max = 255) {
  $v = isset($a[$k]) ? trim((string)$a[$k]) : '';
  if ($max && strlen($v) > $max) $v = substr($v, 0, $max);
  return $v;
}
function fnum($a, $k) {
  if (!isset($a[$k]) || $a[$k] === '' || $a[$k] === null) return null;
  $v = str_replace(',', '.', (string)$a[$k]);
  if ($v === '') return null;
  return (float)$v;
}
function fint($a, $k) {
  if (!isset($a[$k]) || $a[$k] === '' || $a[$k] === null) return null;
  return (int)$a[$k];
}

// Normalizar valores
$id_vehiculo         = fint($data, 'id_vehiculo');
$nombre_cliente      = fstr($data, 'nombre_cliente', 120);
$fecha_inicio        = fstr($data, 'fecha_inicio', 32);
$cantidad_cuotas     = fint($data, 'cantidad_cuotas');
$tna                 = fnum($data, 'tna');
$precio_usd          = fnum($data, 'precio_usd');
$anticipo_usd        = fnum($data, 'anticipo_usd');
$dolar               = fnum($data, 'dolar');
$saldo_financiar_usd = fnum($data, 'saldo_financiar_usd');
$cuota_mensual_usd   = fnum($data, 'cuota_mensual_usd');
$cuota_mensual_ars   = fnum($data, 'cuota_mensual_ars');
$total_a_pagar_usd   = fnum($data, 'total_a_pagar_usd');
$total_a_pagar_ars   = fnum($data, 'total_a_pagar_ars');

// Tabla (segura, no rompe si ya existe)
$create = "
CREATE TABLE IF NOT EXISTS cotizaciones (
  id_cotizacion INT AUTO_INCREMENT PRIMARY KEY,
  id_vehiculo INT NULL,
  nombre_cliente VARCHAR(120) NULL,
  fecha_inicio DATE NULL,
  cantidad_cuotas INT NULL,
  tna DECIMAL(10,2) NULL,
  precio_usd DECIMAL(15,2) NULL,
  anticipo_usd DECIMAL(15,2) NULL,
  dolar DECIMAL(15,2) NULL,
  saldo_financiar_usd DECIMAL(15,2) NULL,
  cuota_mensual_usd DECIMAL(15,2) NULL,
  cuota_mensual_ars DECIMAL(15,2) NULL,
  total_a_pagar_usd DECIMAL(15,2) NULL,
  total_a_pagar_ars DECIMAL(15,2) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";
if (!$conn->query($create)) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'No se pudo preparar la tabla de cotizaciones']);
  exit;
}

// Insert
$sql = "INSERT INTO cotizaciones
  (id_vehiculo, nombre_cliente, fecha_inicio, cantidad_cuotas, tna, precio_usd, anticipo_usd, dolar, saldo_financiar_usd, cuota_mensual_usd, cuota_mensual_ars, total_a_pagar_usd, total_a_pagar_ars)
  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
$stmt = $conn->prepare($sql);
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'Prepare failed']);
  exit;
}

// Tipos: i=INT, d=DOUBLE, s=STRING
$stmt->bind_param(
  'issiddddddddd',
  $id_vehiculo,
  $nombre_cliente,
  $fecha_inicio,
  $cantidad_cuotas,
  $tna,
  $precio_usd,
  $anticipo_usd,
  $dolar,
  $saldo_financiar_usd,
  $cuota_mensual_usd,
  $cuota_mensual_ars,
  $total_a_pagar_usd,
  $total_a_pagar_ars
);

$ok = $stmt->execute();
if (!$ok) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'Execute failed: '.$stmt->error]);
  $stmt->close();
  exit;
}
$id = $stmt->insert_id;
$stmt->close();

// Respuesta OK
echo json_encode(['ok' => true, 'id' => (int)$id]);
