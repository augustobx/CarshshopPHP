<?php
/**
 * Helpers Globales del Sistema
 * Funciones compartidas para parseo, formateo y validación
 */

// ============================================================
// PARSEO DE NÚMEROS
// ============================================================

/**
 * Parsea un número desde string, soportando formato ARS y estándar
 * @param mixed $value - String, float o null
 * @return float|null
 */
function parse_number($value) {
  if ($value === null || $value === '') return null;
  if (is_numeric($value)) return (float)$value;
  
  $str = trim((string)$value);
  if ($str === '') return null;
  
  // Formato ARS: 1.234,56 o 1.234.567,89
  // Estrategia: Si tiene coma, quitar puntos y cambiar coma por punto
  if (strpos($str, ',') !== false) {
    $str = str_replace('.', '', $str);  // Eliminar separadores de miles
    $str = str_replace(',', '.', $str); // Coma decimal → punto decimal
  }
  // Formato estándar: 12345.67
  // Ya está en formato correcto, no hacer nada
  
  $result = filter_var($str, FILTER_VALIDATE_FLOAT);
  return $result !== false ? $result : 0.0;
}

// ============================================================
// FORMATEO DE MONTOS
// ============================================================

/**
 * Formatea un número como monto en ARS (pesos argentinos)
 * Ejemplo: 12345.67 → "$ 12.345,67"
 */
function fmt_ars($num) {
  return '$ ' . number_format((float)$num, 2, ',', '.');
}

/**
 * Formatea un número como monto en USD (dólares)
 * Ejemplo: 12345.67 → "U$S 12,345.67"
 */
function fmt_usd($num) {
  return 'U$S ' . number_format((float)$num, 2, '.', ',');
}

// ============================================================
// VALIDACIÓN Y SEGURIDAD
// ============================================================

/**
 * Verifica que el usuario esté logueado, redirecciona si no
 */
function require_login() {
  if (!isset($_SESSION['id_usuario'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
  }
}

/**
 * Sanitiza y devuelve un valor de $_POST
 */
function post_val($key, $default = '') {
  return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

/**
 * Obtiene un número desde $_POST
 */
function post_num($key) {
  return parse_number(post_val($key));
}

/**
 * Obtiene un entero desde $_POST
 */
function post_int($key, $default = 0) {
  $val = post_val($key);
  return $val !== '' ? (int)$val : $default;
}

/**
 * Sanitiza y devuelve un valor de $_GET
 */
function get_val($key, $default = '') {
  return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
}

/**
 * Obtiene un entero desde $_GET
 */
function get_int($key, $default = 0) {
  $val = get_val($key);
  return $val !== '' ? (int)$val : $default;
}

// ============================================================
// UTILIDADES
// ============================================================

/**
 * Redirección con exit
 */
function redirect($url) {
  header("Location: $url");
  exit();
}

/**
 * Establece mensaje flash de éxito
 */
function flash_success($message) {
  $_SESSION['flash_success'] = $message;
}

/**
 * Establece mensaje flash de error
 */
function flash_error($message) {
  $_SESSION['flash_error'] = $message;
}

/**
 * Devuelve y limpia mensaje flash
 */
function get_flash($type) {
  $key = 'flash_' . $type;
  if (isset($_SESSION[$key])) {
    $msg = $_SESSION[$key];
    unset($_SESSION[$key]);
    return $msg;
  }
  return null;
}
?>
