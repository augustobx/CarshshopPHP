<?php
// modules/api/dolares_proxy.php
require '../config/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// Proxy dólar: datos públicos, no requiere autenticación

$TTL    = 60;
$API    = 'https://dolarapi.com/v1/dolares';
$root   = realpath(__DIR__ . '/../../');
$cacheD = $root . '/cache';
$cacheF = $cacheD . '/dolares.json';

if (!is_dir($cacheD)) { @mkdir($cacheD, 0775, true); }

// cache fresco
if (file_exists($cacheF) && (time() - filemtime($cacheF)) < $TTL) {
    $cached = @file_get_contents($cacheF);
    $data = json_decode($cached, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        echo json_encode(['status'=>'success','source'=>'cache','data'=>$data], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

// ---- intento con cURL ----
$ok = false; $data = null; $errMsg = null; $http = 0;

if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $API,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'CRSP/1.0 (+nanolabs.com.ar)',
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 2,
        // algunos hostings viejos fallan con SSL: desactivar como último recurso
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    $res = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($res !== false && $http >= 200 && $http < 300) {
        $tmp = json_decode($res, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) {
            $ok = true; $data = $tmp;
        } else {
            $errMsg = 'JSON inválido desde API';
        }
    } else {
        $errMsg = 'cURL error: '.curl_error($ch).' (HTTP '.$http.')';
    }
    curl_close($ch);
}

// ---- fallback con file_get_contents ----
if (!$ok) {
    $ctx = stream_context_create([
        'http' => ['method'=>'GET','timeout'=>10,'header'=>"User-Agent: CRSP/1.0\r\n"],
        'ssl'  => ['verify_peer'=>false, 'verify_peer_name'=>false],
    ]);
    $res = @file_get_contents($API, false, $ctx);
    if ($res !== false) {
        $tmp = json_decode($res, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) {
            $ok = true; $data = $tmp;
        } else {
            $errMsg = 'JSON inválido (stream)';
        }
    } else {
        $errMsg = $errMsg ?: 'No se pudo conectar (stream)';
    }
}

if ($ok && is_array($data)) {
    @file_put_contents($cacheF, json_encode($data, JSON_UNESCAPED_UNICODE));
    echo json_encode(['status'=>'success','source'=>'live','data'=>$data], JSON_UNESCAPED_UNICODE);
    exit();
}

// si llegamos acá: usar cache viejo si existe
if (file_exists($cacheF)) {
    $cached = @file_get_contents($cacheF);
    $tmp = json_decode($cached, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($tmp)) {
        echo json_encode([
            'status'=>'success','source'=>'stale-cache','data'=>$tmp,
            'warning'=>$errMsg ?: 'Fallo API externo'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

http_response_code($http ?: 502);
echo json_encode(['status'=>'error','message'=>$errMsg ?: 'No se pudo obtener la cotización'], JSON_UNESCAPED_UNICODE);
