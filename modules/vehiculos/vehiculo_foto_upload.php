<?php
// modules/vehiculos/vehiculo_foto_upload.php
require '../../config/db.php';

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'forbidden']); exit;
}
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

$id_vehiculo = isset($_POST['id_vehiculo']) ? (int)$_POST['id_vehiculo'] : 0;
if ($id_vehiculo <= 0) { echo json_encode(['ok'=>false,'error'=>'missing_id']); exit; }
if (empty($_FILES['files'])) { echo json_encode(['ok'=>false,'error'=>'no_files']); exit; }

// Directorio de destino
$baseDir = realpath(__DIR__ . '/../../'); // raíz de crsp
$relDir  = 'uploads/vehiculos/' . $id_vehiculo;
$destDir = $baseDir . DIRECTORY_SEPARATOR . $relDir;

if (!is_dir($destDir)) { @mkdir($destDir, 0775, true); }

// Extensiones permitidas
$allowed = ['jpg','jpeg','png','webp','gif'];
$uploaded = [];

foreach ($_FILES['files']['tmp_name'] as $i => $tmp) {
  if (!is_uploaded_file($tmp)) continue;

  $name = $_FILES['files']['name'][$i] ?? 'file';
  $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  if (!in_array($ext, $allowed, true)) continue;

  // Normalizar nombre
  $safe = preg_replace('/[^a-zA-Z0-9_\-.]+/','_', pathinfo($name, PATHINFO_FILENAME));
  $finalName = date('Ymd_His') . '_' . substr(md5($safe . microtime(true)), 0, 8) . '.' . $ext;
  $finalPath = $destDir . DIRECTORY_SEPARATOR . $finalName;

  if (move_uploaded_file($tmp, $finalPath)) {
    // URL pública
    $baseUrl = rtrim(BASE_URL, '/') . '/';
    $url = $baseUrl . $relDir . '/' . $finalName;
    $uploaded[] = ['name'=>$finalName, 'url'=>$url];
  }
}

echo json_encode(['ok'=>true, 'files'=>$uploaded]);
