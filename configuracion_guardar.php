<?php
// configuracion_guardar.php
require_once __DIR__ . '/config/db.php';
if (!isset($_SESSION['id_usuario'])) { header('Location: login.php'); exit; }
// Solo administradores pueden modificar la configuración
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Admin') {
    header('Location: configuracion.php?error=permisos');
    exit;
}

function normalize_num($s){
  $s = trim((string)$s);
  if ($s==='') return '';
  // soporta "1.234,56" y "1234.56"
  $s = str_replace(['.', ','], ['', '.'], $s);
  return is_numeric($s) ? number_format((float)$s, 2, '.', '') : '';
}

// Entradas esperadas
$dolar_blue     = isset($_POST['dolar_blue']) ? normalize_num($_POST['dolar_blue']) : '';
$dolar_source   = isset($_POST['dolar_source']) ? strtolower(trim($_POST['dolar_source'])) : 'blue';
$dolar_field    = isset($_POST['dolar_field'])  ? strtolower(trim($_POST['dolar_field']))  : 'venta';
$tna            = isset($_POST['tna']) ? normalize_num($_POST['tna']) : '';

// Upsert helper
function cfg_set($conn, $clave, $valor){
  $sql = "INSERT INTO configuracion (clave, valor) VALUES (?,?)
          ON DUPLICATE KEY UPDATE valor=VALUES(valor)";
  $st = $conn->prepare($sql);
  $st->bind_param("ss", $clave, $valor);
  $ok = $st->execute();
  $st->close();
  return $ok;
}

$ok = true;
// Guardar dólar “legacy” para compatibilidad (si viene)
if ($dolar_blue !== '') {
  $ok = $ok && cfg_set($conn, 'dolar_blue', $dolar_blue);
  $ok = $ok && cfg_set($conn, 'dolar',      $dolar_blue);
  $ok = $ok && cfg_set($conn, 'dolar_blue_venta', $dolar_blue);
}
// Preferencias fuente/campo
$ok = $ok && cfg_set($conn, 'dolar_source', $dolar_source);
$ok = $ok && cfg_set($conn, 'dolar_field',  $dolar_field);
// TNA
if ($tna !== '') $ok = $ok && cfg_set($conn, 'tna', $tna);

// Tema
if (isset($_POST['action_theme']) && $_POST['action_theme'] === 'save' && isset($_POST['theme_mode'])) {
    $theme = in_array($_POST['theme_mode'], ['light', 'dark', 'thematic']) ? $_POST['theme_mode'] : 'light';
    $ok = $ok && cfg_set($conn, 'theme_mode', $theme);
}

// Procesamiento de Imagen de Fondo
if (isset($_POST['action_bg'])) {
    if ($_POST['action_bg'] === 'delete') {
        $old_bg = get_config_value($conn, 'bg_image');
        if (!empty($old_bg) && file_exists(__DIR__ . '/' . $old_bg)) {
            @unlink(__DIR__ . '/' . $old_bg);
        }
        $ok = $ok && cfg_set($conn, 'bg_image', '');
    } elseif ($_POST['action_bg'] === 'upload' && isset($_FILES['bg_image']) && $_FILES['bg_image']['error'] === UPLOAD_ERR_OK) {
        $tmp_name = $_FILES['bg_image']['tmp_name'];
        $name = $_FILES['bg_image']['name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        
        // Validar extensión
        $allowed = ['jpg','jpeg','png','webp'];
        if (in_array($ext, $allowed)) {
            $upload_dir = 'assets/img/backgrounds/';
            if (!is_dir(__DIR__ . '/' . $upload_dir)) {
                mkdir(__DIR__ . '/' . $upload_dir, 0755, true);
            }
            // Eliminar fondo anterior si existe
            $old_bg = get_config_value($conn, 'bg_image');
            if (!empty($old_bg) && file_exists(__DIR__ . '/' . $old_bg)) {
                @unlink(__DIR__ . '/' . $old_bg);
            }
            
            // Generar nuevo nombre y mover
            $new_filename = 'bg_' . time() . '_' . rand(100,999) . '.' . $ext;
            $dest = $upload_dir . $new_filename;
            
            if (move_uploaded_file($tmp_name, __DIR__ . '/' . $dest)) {
                $ok = $ok && cfg_set($conn, 'bg_image', $dest);
            }
        }
    }
}

header('Location: configuracion.php?'.($ok?'saved=1':'error=1'));
exit;
