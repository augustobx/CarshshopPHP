<?php
// /crsp/jobs/actualizar_dolar.php
// Cron seguro para actualizar el dólar blue en la tabla de config real.

require_once __DIR__ . '/../config/db.php';

// --- token simple para evitar accesos casuales (cambiá "TU_TOKEN_SEGURO") ---
$TOKEN = 'TU_TOKEN_SEGURO';
if (php_sapi_name() !== 'cli') {
  if (($_GET['token'] ?? '') !== $TOKEN) { http_response_code(403); exit('forbidden'); }
}

// === Helpers mínimos (idénticos a configuracion.php; podés moverlos a un include común) ===
function http_get_json($url){ $ch=curl_init($url); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>6,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_SSL_VERIFYPEER=>true]); $raw=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch); if($raw!==false&&$code>=200&&$code<300) return @json_decode($raw,true); return null; }
function fetch_dolar_blue_api(){
  $t=[
    ['u'=>'https://api.bluelytics.com.ar/v2/latest','p'=>fn($j)=>$j['blue']['value_sell']??$j['blue']['value']??null],
    ['u'=>'https://dolarapi.com/v1/dolares/blue',   'p'=>fn($j)=>$j['venta']??null],
    ['u'=>'https://www.dolarsi.com/api/api.php?type=valoresprincipales','p'=>function($j){foreach((array)$j as $it){if(!empty($it['casa']['nombre'])&&stripos($it['casa']['nombre'],'blue')!==false){$v=str_replace(['.',','],['','.'],$it['casa']['venta']);return (float)$v;}}return null;}],
  ];
  foreach($t as $r){ $js=http_get_json($r['u']); if(!$js) continue; $v=(float)($r['p'])($js); if($v>0) return $v; }
  return 0.0;
}
function table_exists(mysqli $c,$t){ $st=$c->prepare("SHOW TABLES LIKE ?"); $st->bind_param('s',$t); $st->execute(); $r=$st->get_result(); $ok=$r&&$r->num_rows>0; $st->close(); return $ok; }
function set_config_value_smart(mysqli $conn, $key, $value){
  $cands=[
    ['config','clave','valor'],['configuracion','clave','valor'],['configuraciones','clave','valor'],
    ['parametros','parametro','valor'],['settings','name','value'],['opciones','nombre','valor'],['sistema_config','clave','valor'],
  ];
  foreach($cands as $c){
    if(!table_exists($conn,$c[0])) continue;
    // update
    try{$st=$conn->prepare("UPDATE {$c[0]} SET {$c[2]}=? WHERE {$c[1]}=?");$st->bind_param('ss',$value,$key);$st->execute();$aff=$st->affected_rows;$st->close();if($aff>0)return true;}catch(Throwable $e){}
    // insert
    try{$st=$conn->prepare("INSERT INTO {$c[0]} ({$c[1]},{$c[2]}) VALUES(?,?)");$st->bind_param('ss',$key,$value);if($st->execute()){ $st->close(); return true;} $st->close();}catch(Throwable $e){}
  }
  return false;
}

// === Lógica ===
if (!function_exists('get_config_value')) { exit("helper faltante"); }
$prev = (float)get_config_value($conn,'dolar_blue');
$new  = fetch_dolar_blue_api();
if ($new>0 && round($new,2)!==round($prev,2)) {
  set_config_value_smart($conn,'dolar_blue',number_format($new,2,'.',''));
  echo "updated: {$prev} -> {$new}\n";
} else {
  echo "no-change ({$prev}) or api-fail\n";
}
