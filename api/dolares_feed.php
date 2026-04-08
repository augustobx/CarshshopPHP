<?php
// api/dolares_feed.php — Normaliza el feed a JSON válido llamando por HTTP a dolares_proxy.php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// Verificar autenticación
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'No autorizado']);
    exit;
}

// Cerramos la sesión para evitar locks durante la llamada HTTP
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

// Construir URL absoluta hacia ESTE mismo host y carpeta /api/
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$apiDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'); // p.ej. /crsp/api
$url    = $scheme . '://' . $host . $apiDir . '/dolares_proxy.php?nocache=' . time();

// Llamada HTTP (cURL si está disponible)
$response = false; $http = 0; $curl_err = null;
if (function_exists('curl_init')) {
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_HTTPHEADER     => ['Accept: application/json, text/plain, */*'],
  ]);
  $response = curl_exec($ch);
  $http     = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $curl_err = curl_error($ch);
  curl_close($ch);
} else {
  // Fallback con file_get_contents (si allow_url_fopen está habilitado)
  $ctx = stream_context_create([
    'http' => ['method' => 'GET', 'timeout' => 10, 'header' => "Accept: application/json, text/plain, */*\r\n"]
  ]);
  $response = @file_get_contents($url, false, $ctx);
  $http     = (isset($http_response_header) && preg_match('~\s(\d{3})\s~', $http_response_header[0] ?? '', $m)) ? (int)$m[1] : 0;
}

if ($response === false || $http >= 400) {
  echo json_encode(['ok'=>false, 'error'=>'http_error', 'status'=>$http, 'detail'=>$curl_err]);
  exit;
}

// Limpieza (BOM y espacios) y validación mínima
$trim = preg_replace('/^\xEF\xBB\xBF/', '', (string)$response);
$trim = trim($trim);
if ($trim === '') {
  echo json_encode(['ok'=>false, 'error'=>'empty_output']);
  exit;
}
$first = substr($trim, 0, 1);
if ($first !== '[' && $first !== '{') {
  echo json_encode(['ok'=>false, 'error'=>'not_json', 'payload'=>substr($trim, 0, 300)]);
  exit;
}

// Devolver JSON tal cual (sin tocar estructura)
echo $trim;
