<?php
// modules/vehiculos/vehiculo_fotos.php
require '../../config/db.php';

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'forbidden']); exit;
}
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$action = $_REQUEST['action'] ?? 'list';
$id_vehiculo = isset($_REQUEST['id_vehiculo']) ? (int)$_REQUEST['id_vehiculo'] : 0;
if ($id_vehiculo <= 0) { echo json_encode(['ok'=>false,'error'=>'missing_id']); exit; }

$baseDir = realpath(__DIR__ . '/../../'); // raíz
$relDir  = 'uploads/vehiculos/' . $id_vehiculo;
$dir     = $baseDir . DIRECTORY_SEPARATOR . $relDir;
$baseUrl = rtrim(BASE_URL, '/') . '/';

if ($action === 'list') {
  $out = [];
  if (is_dir($dir)) {
    foreach (scandir($dir) as $f) {
      if ($f === '.' || $f === '..') continue;
      $path = $dir . DIRECTORY_SEPARATOR . $f;
      if (!is_file($path)) continue;
      $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
      if (!in_array($ext, ['jpg','jpeg','png','webp','gif'], true)) continue;
      $out[] = [
        'name' => $f,
        'url'  => $baseUrl . $relDir . '/' . $f,
        'size' => filesize($path),
        'time' => filemtime($path),
      ];
    }
    // Ordenar por fecha desc
    usort($out, function($a,$b){ return $b['time'] <=> $a['time']; });
  }
  echo json_encode(['ok'=>true, 'files'=>$out]); exit;
}

if ($action === 'delete') {
  $name = $_REQUEST['name'] ?? '';
  $name = basename($name); // sanitizar
  if (!$name) { echo json_encode(['ok'=>false,'error'=>'missing_name']); exit; }
  $path = $dir . DIRECTORY_SEPARATOR . $name;
  if (is_file($path)) { @unlink($path); }
  echo json_encode(['ok'=>true]); exit;
}

echo json_encode(['ok'=>false,'error'=>'unknown_action']);
