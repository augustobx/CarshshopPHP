<?php
// /config/db.php

// DEFINE LA URL BASE DE TU PROYECTO (auto-detecta)
if (!defined('BASE_URL')) {
    // Detectar la carpeta base automáticamente basándose en la ruta del script
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // Subir niveles hasta la raíz del proyecto (ej: /crspv2 o /carshop)
    // config/db.php está 1 nivel adentro, pages en modules/ 2 niveles, etc.
    $configDir = str_replace('\\', '/', __DIR__);
    $docRoot   = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
    $projectPath = '/' . trim(str_replace($docRoot, '', dirname($configDir)), '/') . '/';
    define('BASE_URL', $projectPath);
}

// --- Configuración de la Base de Datos ---
// --- Configuración de la Base de Datos ---
$db_host = 'localhost';     // Servidor de la base de datos
$db_user = 'c2801249_csdbv4';          // Usuario de la base de datos (por defecto en XAMPP)
$db_pass = 'rege47nuPO';              // Contraseña (por defecto en XAMPP es vacía)
$db_name = 'c2801249_csdbv4'; // Nombre de la base de datos

// --- Crear la Conexión ---
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// --- Verificar la Conexión ---
if ($conn->connect_error) {
    // Si hay un error, detener la ejecución y mostrar el error.
    die("Error de Conexión: " . $conn->connect_error);
}

// Establecer el juego de caracteres a UTF-8 para evitar problemas con acentos y ñ
$conn->set_charset("utf8mb4");

// Iniciar sesiones con configuración explícita para compatibilidad producción
if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 86400,       // 24 horas
        'path'     => '/',          // Disponible en todo el dominio
        'secure'   => $isSecure,    // Solo HTTPS si aplica
        'httponly'  => true,        // No accesible desde JS
        'samesite'  => 'Lax'       // Protección CSRF pero permite same-site
    ]);
    session_start();
}

// Función para obtener un valor de la tabla de configuración
if (!function_exists('get_config_value')) {
    function get_config_value($conn, $clave) {
        $sql = "SELECT valor FROM configuracion WHERE clave = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $clave);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            return $row['valor'];
        }
        return null; // O un valor por defecto
    }
}

// Cargar helpers globales
require_once __DIR__ . '/helpers.php';
?>