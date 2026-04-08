<?php
// api/config_public.php — expone configuración necesaria a la PWA (USD venta + TNA)
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Config público: no requiere autenticación (dolar y TNA no son datos sensibles)

// Helpers
function cfg_get($conn, $clave) {
  $sql = "SELECT valor FROM configuracion WHERE clave = ?";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("s", $clave);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($row = $res->fetch_assoc()) return $row['valor'];
  return null;
}

// 1) Dólar venta coherente con tu lógica de sistema
// Reutilizamos la “info” de config/dolar_value.php para no duplicar lógica
function dolar_value_current($conn) {
  // Preferencias de origen/campo guardadas
  $source = cfg_get($conn, 'dolar_source') ?: '';
  $field  = cfg_get($conn, 'dolar_field')  ?: '';
  $keys = [];

  // Si el usuario configuró clave fija (ej: 'dolar_blue'), usala primero
  if ($source === 'config' && $field) { $keys[] = $field; }

  // Claves comunes en tu sistema
  $keys = array_merge($keys, [
    'dolar_blue', 'usd_blue', 'dolar_venta', 'usd_venta'
  ]);

  foreach ($keys as $k) {
    $raw = cfg_get($conn, $k);
    if ($raw !== null && $raw !== '' && is_numeric($raw)) {
      return (float)$raw;
    }
  }

  // Fallback 0 si no hay valor persistido
  return 0.0;
}

// 2) TNA por defecto
function tna_current($conn) {
  $raw = cfg_get($conn, 'tna');
  if ($raw !== null && $raw !== '' && is_numeric($raw)) return (float)$raw;
  return 0.0;
}

echo json_encode([
  'ok'          => true,
  'dolar_venta' => dolar_value_current($conn),
  'tna'         => tna_current($conn),
], JSON_UNESCAPED_UNICODE);
