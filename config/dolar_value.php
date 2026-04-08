<?php
// config/dolar_value.php — devuelve dólar actual según preferencia (source/field) con fallback
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

function cfg_get($conn, $clave) {
  $sql = "SELECT valor FROM configuracion WHERE clave = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $clave);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($row = $res->fetch_assoc()) return $row['valor'];
  return null;
}

$source = strtolower((string)(cfg_get($conn, 'dolar_source') ?: 'blue'));
$field  = strtolower((string)(cfg_get($conn, 'dolar_field')  ?: 'venta'));

// Orden de prioridad:
// 1) dolar_{source}_{field} (ej: dolar_blue_venta)
// 2) dolar_{source}        (ej: dolar_blue)
// 3) dolar                 (valor legacy que usan los PHP)
$keys = array_unique([
  "dolar_{$source}_{$field}",
  "dolar_{$source}",
  "dolar",
]);

$value = 0.0;
$found_key = null;
foreach ($keys as $k) {
  $raw = cfg_get($conn, $k);
  if ($raw !== null && $raw !== '' && is_numeric($raw)) {
    $value = (float)$raw;
    $found_key = $k;
    break;
  }
}

echo json_encode([
  'value'       => $value,
  'source'      => $source,
  'field'       => $field,
  'resolved_by' => $found_key,
  'keys_tried'  => $keys,
  'ts'          => time()
]);
