<?php
// api/sync_dolar.php — guarda preferencia y sincroniza claves en tabla configuracion
// Recibe: source=blue|bolsa|contadoconliqui|oficial|...  field=venta|compra  value=<numero>
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// Verificar autenticación y rol Admin
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado']);
    exit;
}
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Solo administradores pueden modificar cotizaciones']);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

function cfg_set($conn, $clave, $valor) {
  $sql = "SELECT COUNT(*) AS n FROM configuracion WHERE clave = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $clave);
  $stmt->execute();
  $n = (int)$stmt->get_result()->fetch_assoc()['n'];

  $v = (string)$valor;
  if ($n > 0) {
    $sql = "UPDATE configuracion SET valor = ? WHERE clave = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $v, $clave);
  } else {
    $sql = "INSERT INTO configuracion (clave, valor) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $clave, $v);
  }
  return $stmt->execute();
}

$source = strtolower(trim($_REQUEST['source'] ?? 'blue'));
$field  = strtolower(trim($_REQUEST['field']  ?? 'venta'));
$value  = isset($_REQUEST['value']) ? (float)$_REQUEST['value'] : 0.0;

if (!is_finite($value) || $value <= 0) {
  echo json_encode(['ok'=>false,'error'=>'missing_or_invalid_value','detail'=>'Enviar value numérico (>0)']);
  exit;
}

// Guardar preferencias
$ok1 = cfg_set($conn, 'dolar_source', $source);
$ok2 = cfg_set($conn, 'dolar_field',  $field);

// Sincronizar todas las claves relevantes
$ok3 = cfg_set($conn, 'dolar',                      $value);                 // legacy para PHP existentes
$ok4 = cfg_set($conn, "dolar_{$source}",            $value);                 // ej: dolar_blue
$ok5 = cfg_set($conn, "dolar_{$source}_{$field}",   $value);                 // ej: dolar_blue_venta

echo json_encode([
  'ok'     => (bool)($ok1 && $ok2 && $ok3 && $ok4 && $ok5),
  'value'  => $value,
  'saved'  => ($ok3 ? 'yes' : 'no'),
  'source' => $source,
  'field'  => $field,
  'ts'     => time()
]);
