<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

// Verificar autenticación
if (!isset($_SESSION['id_usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

function cfg_get_api($conn, $key){
  $sql="SELECT valor FROM configuracion WHERE clave=?"; $st=$conn->prepare($sql);
  $st->bind_param("s",$key); $st->execute(); $res=$st->get_result(); $row=$res->fetch_assoc();
  $st->close(); return $row?$row['valor']:null;
}
function dolar_activo($conn){
  $src=strtolower((string)(cfg_get_api($conn,'dolar_source')?:'blue'));
  $fld=strtolower((string)(cfg_get_api($conn,'dolar_field') ?: 'venta'));
  foreach(["dolar_{$src}_{$fld}","dolar_{$src}","dolar"] as $k){
    $v=cfg_get_api($conn,$k); if($v!==null && $v!=='' && is_numeric($v)) return (float)$v;
  }
  return 0.0;
}

$term = isset($_GET['search']) ? trim($_GET['search']) : '';
$sql = "SELECT id_vehiculo, marca, modelo, anio, km, patente, vin,
               precio_venta_usd, precio_venta_ars, estado
        FROM vehiculos
        WHERE estado IN ('Listo para Venta','En Preparación','En Consignación')";

$params = []; $types = '';
if ($term !== '') {
  $sql .= " AND (marca LIKE ? OR modelo LIKE ? OR patente LIKE ?)";
  $like = "%{$term}%";
  $params = [$like,$like,$like]; $types='sss';
}
$sql .= " ORDER BY marca, modelo";

$st = $conn->prepare($sql);
if ($types) $st->bind_param($types, ...$params);
$st->execute();
$rs = $st->get_result();

$usd_ars = dolar_activo($conn);

// Función de normalización - PRIORIDAD ARS
function normalize_pair($usd, $ars, $dolar) {
  $usd = is_numeric($usd) ? (float)$usd : 0.0;
  $ars = is_numeric($ars) ? (float)$ars : 0.0;
  
  // SIEMPRE priorizar ARS - recalcular USD desde ARS
  if ($ars > 0 && $dolar > 0) {
    $usd = $ars / $dolar;
  }
  // Solo si NO hay ARS, calcular ARS desde USD
  else if ($usd > 0 && $dolar > 0) {
    $ars = $usd * $dolar;
  }
  
  return [$usd, $ars];
}

$out = [];
while ($r = $rs->fetch_assoc()) {
  // Normalizar precios igual que el sistema web
  list($venta_usd, $venta_ars) = normalize_pair(
    $r['precio_venta_usd'] ?? 0, 
    $r['precio_venta_ars'] ?? 0, 
    $usd_ars
  );

  $out[] = [
    'id_vehiculo'       => (int)$r['id_vehiculo'],
    'marca'             => $r['marca'],
    'modelo'            => $r['modelo'],
    'anio'              => (int)$r['anio'],
    'km'                => (int)$r['km'],
    'patente'           => $r['patente'],
    'vin'               => $r['vin'],
    'estado'            => $r['estado'],
    'precio_venta_usd'  => $venta_usd,  // Ya normalizado
    'precio_venta_ars'  => $venta_ars,  // Ya normalizado
    'cotizacion_usd_ars'=> $usd_ars
  ];
}
$st->close();
echo json_encode($out);
