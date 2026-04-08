<?php
// modules/tutoriales/tutoriales_api.php
require '../../config/db.php';

header('Content-Type: application/json; charset=utf-8');

// Seguridad
if (!isset($_SESSION['id_usuario'])) {
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'forbidden']); exit;
}
if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); }

// --- Paths base (robustos) ---
$projectRoot = dirname(dirname(__DIR__)); // /crsp
$baseDir     = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tutoriales';
$baseUrl     = rtrim(BASE_URL ?? '', '/') . '/uploads/tutoriales'; // sólo para servir archivos

// -------- Helpers --------
function resp($arr){ echo json_encode($arr, JSON_UNESCAPED_UNICODE); exit; }

function safe_folder($name) {
  $name = trim((string)$name);
  $name = str_replace(['..','/','\\'], '-', $name);
  $name = preg_replace('/[<>:"\|\?\*]/', '-', $name);
  if ($name === '') $name = 'Carpeta';
  return $name;
}
function is_video_ext($ext) {
  $ext = strtolower($ext);
  return in_array($ext, ['mp4','webm','ogg','ogv','mov','m4v'], true);
}
function resolve_collision($dir, $filename) {
  $path = $dir . DIRECTORY_SEPARATOR . $filename;
  if (!file_exists($path)) return $filename;
  $pi = pathinfo($filename);
  $name = $pi['filename'];
  $ext  = isset($pi['extension']) && $pi['extension'] !== '' ? ('.'.$pi['extension']) : '';
  $i = 1;
  do {
    $candidate = $name . ' (' . $i . ')' . $ext;
    $path = $dir . DIRECTORY_SEPARATOR . $candidate;
    $i++;
  } while (file_exists($path));
  return $candidate;
}
function last_err(){
  $e = error_get_last();
  return $e ? ($e['message'] ?? 'unknown') : '';
}
function safe_mkdir($dir){
  if (is_dir($dir)) return true;
  $parent = dirname($dir);
  if (!is_dir($parent) && !safe_mkdir($parent)) return false;
  // Probar con modos típicos en hosting compartido
  foreach ([0755, 0775, 0777] as $mode){
    if (@mkdir($dir, $mode, true)) return true;
  }
  return false;
}
function ensure_base_dir($dir){
  if (!is_dir($dir)){
    if (!safe_mkdir($dir)){
      return ['ok'=>false, 'error'=>'mkdir_failed', 'detail'=>last_err(), 'dir'=>$dir, 'parent_writable'=>is_writable(dirname($dir))];
    }
  }
  if (!is_writable($dir)){
    // intentar aflojar permisos (si el servidor lo permite)
    @chmod($dir, 0775);
    if (!is_writable($dir)) @chmod($dir, 0777);
  }
  if (!is_writable($dir)){
    return ['ok'=>false, 'error'=>'not_writable', 'dir'=>$dir, 'owner'=>@fileowner($dir), 'perms'=>substr(sprintf('%o', @fileperms($dir)), -4)];
  }
  return ['ok'=>true];
}
function rrmdir($dir) {
  if (!is_dir($dir)) return;
  $items = scandir($dir);
  foreach ($items as $item) {
    if ($item === '.' || $item === '..') continue;
    $path = $dir . DIRECTORY_SEPARATOR . $item;
    if (is_dir($path)) rrmdir($path);
    else @unlink($path);
  }
  @rmdir($dir);
}

// Asegurar carpeta base antes de cualquier acción
$check = ensure_base_dir($baseDir);
if (!$check['ok']) {
  resp(['ok'=>false, 'error'=>'base_dir_unavailable', 'diagnostic'=>$check]);
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ---- Endpoint opcional de diagnóstico (útil si vuelve a fallar) ----
// Llamar con: modules/tutoriales/tutoriales_api.php?action=diag (logueado)
if ($action === 'diag') {
  resp([
    'ok'=>true,
    'root'=>$projectRoot,
    'baseDir'=>$baseDir,
    'exists'=>is_dir($baseDir),
    'writable'=>is_writable($baseDir),
    'open_basedir'=>ini_get('open_basedir'),
    'uid'=>function_exists('posix_geteuid') ? @posix_geteuid() : null,
    'perms'=>is_dir($baseDir) ? substr(sprintf('%o', @fileperms($baseDir)), -4) : null
  ]);
}

// ================== ACCIONES ==================
try {
  // Listar carpetas
  if ($action === 'list_folders') {
    $items = [];
    foreach (scandir($baseDir) as $f) {
      if ($f === '.' || $f === '..') continue;
      $p = $baseDir . DIRECTORY_SEPARATOR . $f;
      if (is_dir($p)) $items[] = ['name'=>$f];
    }
    usort($items, fn($a,$b)=> strcasecmp($a['name'], $b['name']));
    resp(['ok'=>true, 'folders'=>$items]);
  }

  // Crear carpeta
  if ($action === 'create_folder') {
    $name = safe_folder($_POST['name'] ?? '');
    if ($name === '') resp(['ok'=>false,'error'=>'missing_name']);

    // Colisión de nombres a nivel de carpeta
    $finalName = resolve_collision($baseDir, $name);
    $dir = $baseDir . DIRECTORY_SEPARATOR . $finalName;

    if (!safe_mkdir($dir)){
      resp([
        'ok'=>false,
        'error'=>'mkdir_failed',
        'dir'=>$dir,
        'detail'=>last_err(),
        'parent_writable'=>is_writable(dirname($dir))
      ]);
    }
    // Por si acaso, asegurar permisos amigables
    @chmod($dir, 0755);

    resp(['ok'=>true, 'name'=>$finalName]);
  }

  // Renombrar carpeta
  if ($action === 'rename_folder') {
    $old = safe_folder($_POST['name'] ?? '');
    $new = safe_folder($_POST['new_name'] ?? '');
    if ($old === '' || $new === '') resp(['ok'=>false,'error'=>'missing_params']);

    $oldDir = $baseDir . DIRECTORY_SEPARATOR . $old;
    if (!is_dir($oldDir)) resp(['ok'=>false,'error'=>'not_found']);

    $finalName = $new;
    $target = $baseDir . DIRECTORY_SEPARATOR . $finalName;
    if ($finalName !== $old && is_dir($target)) {
      $finalName = resolve_collision($baseDir, $finalName);
      $target = $baseDir . DIRECTORY_SEPARATOR . $finalName;
    }
    if (@rename($oldDir, $target)) resp(['ok'=>true,'name'=>$finalName]);
    resp(['ok'=>false,'error'=>'rename_failed','detail'=>last_err()]);
  }

  // Eliminar carpeta (recursivo)
  if ($action === 'delete_folder') {
    $name = safe_folder($_POST['name'] ?? '');
    if ($name === '') resp(['ok'=>false,'error'=>'missing_name']);
    $dir = $baseDir . DIRECTORY_SEPARATOR . $name;
    if (!is_dir($dir)) resp(['ok'=>false,'error'=>'not_found']);
    rrmdir($dir);
    resp(['ok'=>true]);
  }

  // Listar videos de una carpeta
  if ($action === 'list_videos') {
    $folder = safe_folder($_POST['folder'] ?? $_GET['folder'] ?? '');
    if ($folder === '') resp(['ok'=>false,'error'=>'missing_folder']);

    $dir = $baseDir . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($dir)) resp(['ok'=>true,'files'=>[]]);

    $out = [];
    foreach (scandir($dir) as $f) {
      if ($f === '.' || $f === '..') continue;
      $path = $dir . DIRECTORY_SEPARATOR . $f;
      if (!is_file($path)) continue;
      $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
      if (!is_video_ext($ext)) continue;
      $out[] = [
        'name' => $f,
        'url'  => $baseUrl . '/' . rawurlencode($folder) . '/' . rawurlencode($f),
        'size' => filesize($path),
        'time' => filemtime($path),
      ];
    }
    usort($out, fn($a,$b)=> $b['time'] <=> $a['time']);
    resp(['ok'=>true, 'files'=>$out]);
  }

  // Subir videos a una carpeta
  if ($action === 'upload_videos') {
    $folder = safe_folder($_POST['folder'] ?? '');
    if ($folder === '') resp(['ok'=>false,'error'=>'missing_folder']);
    if (empty($_FILES['videos'])) resp(['ok'=>false,'error'=>'no_files']);

    $dir = $baseDir . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($dir) && !safe_mkdir($dir)){
      resp(['ok'=>false,'error'=>'mkdir_failed','dir'=>$dir,'detail'=>last_err()]);
    }

    $saved = [];
    $errors = [];

    $names = $_FILES['videos']['name'];
    $tmps  = $_FILES['videos']['tmp_name'];
    $errs  = $_FILES['videos']['error'];

    foreach ($tmps as $i => $tmp) {
      if (!is_uploaded_file($tmp)) { $errors[]='upload_invalid'; continue; }
      $orig = $names[$i] ?? 'video';
      $orig = basename(str_replace(['..','/','\\'], '-', $orig));
      $ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
      if (!is_video_ext($ext)) { $errors[]='ext_invalid:'.$orig; continue; }

      $final = resolve_collision($dir, $orig);
      $dest  = $dir . DIRECTORY_SEPARATOR . $final;
      if (@move_uploaded_file($tmp, $dest)) {
        @chmod($dest, 0644);
        $saved[] = [
          'name' => $final,
          'url'  => $baseUrl . '/' . rawurlencode($folder) . '/' . rawurlencode($final)
        ];
      } else {
        $errors[] = 'move_failed:'.$orig.' ('.last_err().')';
      }
    }

    resp(['ok'=>true, 'saved'=>$saved, 'errors'=>$errors]);
  }

  // Renombrar video
  if ($action === 'rename_video') {
    $folder = safe_folder($_POST['folder'] ?? '');
    $name = basename(str_replace(['..','/','\\'],'-', $_POST['name'] ?? ''));
    $new  = basename(str_replace(['..','/','\\'],'-', $_POST['new_name'] ?? ''));
    if ($folder === '' || $name === '' || $new === '') resp(['ok'=>false,'error'=>'missing_params']);

    $dir = $baseDir . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($dir)) resp(['ok'=>false,'error'=>'folder_not_found']);

    $oldPath = $dir . DIRECTORY_SEPARATOR . $name;
    if (!is_file($oldPath)) resp(['ok'=>false,'error'=>'file_not_found']);

    $oldExt = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $newExt = strtolower(pathinfo($new,  PATHINFO_EXTENSION));
    if ($newExt === '') $new .= ($oldExt ? ('.'.$oldExt) : '');
    if ($oldExt && $newExt && $newExt !== $oldExt) resp(['ok'=>false,'error'=>'ext_mismatch']);
    if ($oldExt && !is_video_ext($oldExt)) resp(['ok'=>false,'error'=>'ext_invalid']);

    $new = resolve_collision($dir, $new);
    $newPath = $dir . DIRECTORY_SEPARATOR . $new;

    if (@rename($oldPath, $newPath)) resp(['ok'=>true,'name'=>$new]);
    resp(['ok'=>false,'error'=>'rename_failed','detail'=>last_err()]);
  }

  // Eliminar video
  if ($action === 'delete_video') {
    $folder = safe_folder($_POST['folder'] ?? '');
    $name = basename(str_replace(['..','/','\\'],'-', $_POST['name'] ?? ''));
    if ($folder === '' || $name === '') resp(['ok'=>false,'error'=>'missing_params']);

    $dir = $baseDir . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($dir)) resp(['ok'=>false,'error'=>'folder_not_found']);

    $path = $dir . DIRECTORY_SEPARATOR . $name;
    if (!is_file($path)) resp(['ok'=>false,'error'=>'file_not_found']);

    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!is_video_ext($ext)) resp(['ok'=>false,'error'=>'ext_invalid']);

    if (@unlink($path)) resp(['ok'=>true]);
    resp(['ok'=>false,'error'=>'delete_failed','detail'=>last_err()]);
  }

  resp(['ok'=>false, 'error'=>'unknown_action']);
} catch (Throwable $e) {
  resp(['ok'=>false, 'error'=>'server_error', 'detail'=>$e->getMessage()]);
}
