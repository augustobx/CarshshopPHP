<?php
// modules/clientes/cliente_documento_subir.php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../../config/db.php'; // Debe definir $conn (mysqli) y BASE_URL si lo usás en el resto

/* Helpers */
function respond_ok($data = []) {
  // Devolvemos ambas formas: success + status:"success"
  echo json_encode([
    "success" => true,
    "status"  => "success",
    "ok"      => true,             // compat
  ] + $data, JSON_UNESCAPED_UNICODE);
  exit;
}
function respond_error($msg, $http=400, $extra=[]) {
  http_response_code($http);
  echo json_encode([
    "success" => false,
    "status"  => "error",
    "message" => $msg,
  ] + $extra, JSON_UNESCAPED_UNICODE);
  exit;
}

/* Aceptar varios names de input */
function get_first_uploaded_file() {
  $candidates = ['archivo','documento','file'];
  foreach ($candidates as $key) {
    if (!isset($_FILES[$key])) continue;
    $f = $_FILES[$key];
    if (!is_array($f['name'])) return $f; // simple
    // múltiple archivo[]
    foreach ($f['name'] as $i=>$name) {
      if ($f['error'][$i] === UPLOAD_ERR_OK && !empty($f['tmp_name'][$i])) {
        return [
          'name'=>$f['name'][$i],'type'=>$f['type'][$i],'tmp_name'=>$f['tmp_name'][$i],
          'error'=>$f['error'][$i],'size'=>$f['size'][$i]
        ];
      }
    }
  }
  // último intento: primera entrada válida en $_FILES
  foreach ($_FILES as $f) {
    if (isset($f['error']) && $f['error'] === UPLOAD_ERR_OK) return $f;
    if (is_array($f['error'])) {
      foreach ($f['error'] as $i=>$e) {
        if ($e === UPLOAD_ERR_OK) {
          return [
            'name'=>$f['name'][$i],'type'=>$f['type'][$i],'tmp_name'=>$f['tmp_name'][$i],
            'error'=>$f['error'][$i],'size'=>$f['size'][$i]
          ];
        }
      }
    }
  }
  return null;
}

/* Validaciones */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond_error('Método no permitido', 405);

$id_cliente = isset($_POST['id_cliente']) ? (int)$_POST['id_cliente'] : 0;
if ($id_cliente <= 0) respond_error('Falta id_cliente');

$file = get_first_uploaded_file();
if (!$file) {
  respond_error('No se recibió archivo válido. Revisá name="archivo" y enctype="multipart/form-data".', 400, ['_FILES_keys'=>implode(', ', array_keys($_FILES))]);
}
if (!empty($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
  $map = [
    UPLOAD_ERR_INI_SIZE=>'El archivo excede upload_max_filesize',
    UPLOAD_ERR_FORM_SIZE=>'El archivo excede MAX_FILE_SIZE del form',
    UPLOAD_ERR_PARTIAL=>'El archivo se subió parcialmente',
    UPLOAD_ERR_NO_FILE=>'No se subió archivo',
    UPLOAD_ERR_NO_TMP_DIR=>'Falta carpeta temporal (upload_tmp_dir)',
    UPLOAD_ERR_CANT_WRITE=>'No se pudo escribir en disco',
    UPLOAD_ERR_EXTENSION=>'Bloqueado por extensión'
  ];
  respond_error('Error de subida: '.($map[$file['error']] ?? ('código '.$file['error'])));
}
if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
  respond_error('Archivo temporal inválido (posible límite de tamaño o tmp dir).');
}

/* Rutas absolutas */
$ROOT = dirname(__DIR__, 2); // .../public_html/crsp
$UPLOAD_DIR = $ROOT . '/uploads/clientes';
$REL_DIR = 'uploads/clientes';

if (!is_dir($UPLOAD_DIR) && !mkdir($UPLOAD_DIR, 0755, true)) {
  respond_error('No se pudo crear la carpeta uploads/clientes. Revisá permisos.');
}
if (!is_writable($UPLOAD_DIR)) {
  respond_error('La carpeta uploads/clientes no es escribible. Asigná permisos 755.');
}

/* Saneado de nombre */
$origName = trim($file['name'] ?? 'documento');
if (function_exists('iconv')) {
  $tmp = @iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$origName);
  if ($tmp !== false) $origName = $tmp;
}
$basename = preg_replace('/[^\w\.\-]+/u','_', $origName);
$basename = preg_replace('/_+/','_', $basename);
$basename = trim($basename, '_');

$ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
$allowed = ['pdf','jpg','jpeg','png','doc','docx','xls','xlsx'];
if (!in_array($ext, $allowed)) respond_error('Extensión no permitida: '.$ext);

/* Nombre final + mover */
$finalName = $id_cliente . '_' . time() . '_' . $basename;
$destAbs = $UPLOAD_DIR . '/' . $finalName;
$destRel = $REL_DIR . '/' . $finalName;

if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
  respond_error('Error al mover el archivo. Verificá permisos y ruta.');
}
@chmod($destAbs, 0644);

/* Verificación extra por hosting */
if (!file_exists($destAbs)) {
  respond_error('El archivo no quedó en destino (file_exists falló). Revisar open_basedir/permisos.');
}

/* Insert en BD (si hay conexión) */
$id_documento = null;
if (isset($conn) && $conn) {
  $stmt = $conn->prepare("INSERT INTO cliente_documentos (id_cliente, nombre_archivo, path_archivo) VALUES (?, ?, ?)");
  if (!$stmt) {
    @unlink($destAbs);
    respond_error('No se pudo preparar INSERT en cliente_documentos');
  }
  $nombre_archivo = $basename;
  $stmt->bind_param('iss', $id_cliente, $nombre_archivo, $destRel);
  if (!$stmt->execute()) {
    @unlink($destAbs);
    respond_error('No se pudo guardar el registro en BD');
  }
  $id_documento = $stmt->insert_id;
}

/* URL pública (si tenés BASE_URL definida en tu app) */
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL,'/').'/' : (
  (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://')
  . $_SERVER['HTTP_HOST']
  . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/../../' // subir a /crsp/
);
$publicUrl = $baseUrl . $destRel;

/* Respuesta final compatible con tu UI */
respond_ok([
  "id_cliente"     => $id_cliente,
  "id_documento"   => $id_documento,
  "nombre_archivo" => $basename,
  "path_archivo"   => $destRel,
  "url_publica"    => $publicUrl
]);
