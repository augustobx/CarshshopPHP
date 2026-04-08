<?php
require '../../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['status'=>'error','message'=>'No autorizado']); exit();
}

function getDolar($conn){ $v=(float)get_config_value($conn,'dolar_blue'); return $v>0?$v:0.0; }
function ars($usd,$D){ return round(($usd*($D?:0)),2); }
function columnExists($conn,$table,$column){
  $table=$conn->real_escape_string($table);
  $column=$conn->real_escape_string($column);
  $sql="SELECT COUNT(*) c FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$table}' AND COLUMN_NAME='{$column}'";
  $r=$conn->query($sql); if(!$r) return false;
  $row=$r->fetch_assoc(); return !empty($row['c']);
}
function andFecha($campo,$f,$t){ return " AND $campo>='$f' AND $campo<='$t' "; }

// Rango
$today=date('Y-m-d');
$default_from=date('Y-m-d',strtotime('-30 days'));
$from=isset($_GET['from'])&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['from'])?$_GET['from']:$default_from;
$to  =isset($_GET['to'])  &&preg_match('/^\d{4}-\d{2}-\d{2}$/',$_GET['to'])  ?$_GET['to']  :$today;
$fromDT="$from 00:00:00"; $toDT="$to 23:59:59";
$D=getDolar($conn);

/* ===== INGRESOS ADENTRO/AFUERA ===== */
// Contado (adentro, en rango)
$q=$conn->query("SELECT COALESCE(SUM(precio_final_usd),0) usd
                 FROM ventas WHERE LOWER(forma_pago)='contado' ".andFecha('fecha_venta',$fromDT,$toDT));
$contado_usd=(float)($q->fetch_assoc()['usd']??0);

// Anticipos de ventas en cuotas (adentro, en rango) — si columna existe
$anticipos_usd=0.0;
if(columnExists($conn,'ventas','anticipo_usd')){
  $q=$conn->query("SELECT COALESCE(SUM(anticipo_usd),0) usd
                   FROM ventas WHERE LOWER(forma_pago)='cuotas' ".andFecha('fecha_venta',$fromDT,$toDT));
  $anticipos_usd=(float)($q->fetch_assoc()['usd']??0);
}

// Cuotas pagadas (adentro, en rango por fecha_pago)
$q=$conn->query("SELECT COALESCE(SUM(monto_usd),0) usd, COUNT(*) c
                 FROM venta_cuotas WHERE estado='Pagada' ".andFecha('fecha_pago',$fromDT,$toDT));
$row=$q->fetch_assoc(); $cuotas_pagadas_usd=(float)($row['usd']??0); $cuotas_pagadas_count=(int)($row['c']??0);

// Cuotas pendientes (AFUERA, **SIN** rango — todas las vigentes)
$q=$conn->query("SELECT COALESCE(SUM(monto_usd),0) usd, COUNT(*) c
                 FROM venta_cuotas WHERE estado='Pendiente'");
$row=$q->fetch_assoc(); $cuotas_pendientes_usd=(float)($row['usd']??0); $cuotas_pendientes_count=(int)($row['c']??0);

// Consignaciones: pagos recibidos (adentro, en rango)
$q=$conn->query("SELECT COALESCE(SUM(monto_pago_usd),0) usd
                 FROM consignacion_pagos WHERE 1=1 ".andFecha('fecha_pago',$fromDT,$toDT));
$cons_pagos_usd=(float)($q->fetch_assoc()['usd']??0);

// Consignaciones: saldo pendiente (AFUERA, **SIN** rango — activas a hoy)
$q=$conn->query("
  SELECT COALESCE(SUM(GREATEST(c.precio_consignacion_usd-COALESCE(p.pagado,0),0)),0) usd,
         COUNT(*) c
  FROM consignaciones c
  LEFT JOIN (
    SELECT id_consignacion, SUM(monto_pago_usd) pagado
    FROM consignacion_pagos GROUP BY id_consignacion
  ) p ON p.id_consignacion=c.id_consignacion
  WHERE c.estado_consignacion='Activa'");
$row=$q->fetch_assoc(); $cons_saldo_pendiente_usd=(float)($row['usd']??0); $cons_activas_count=(int)($row['c']??0);

$caja_dentro_usd = $contado_usd + $anticipos_usd + $cuotas_pagadas_usd + $cons_pagos_usd;
$caja_fuera_usd  = $cuotas_pendientes_usd + $cons_saldo_pendiente_usd;

/* ===== ===== ===== ===== */

/* ===== GASTOS GENERALES EN RANGO ===== */
$q=$conn->query("SELECT COALESCE(SUM(monto_usd),0) usd, COALESCE(SUM(monto_ars),0) ars
                 FROM gastos 
                 WHERE id_tarea IS NULL " . andFecha('fecha_gasto',$fromDT,$toDT));
$row_gastos = $q->fetch_assoc();
$gastos_generales_usd = (float)($row_gastos['usd'] ?? 0);
$gastos_generales_ars = (float)($row_gastos['ars'] ?? 0);

// Detalle de Gastos Generales en rango
$gastos_generales_detalle = [];
$q_det = $conn->query("SELECT id_gasto, descripcion, monto_usd, monto_ars, fecha_gasto
                       FROM gastos 
                       WHERE id_tarea IS NULL " . andFecha('fecha_gasto',$fromDT,$toDT) . "
                       ORDER BY fecha_gasto DESC, id_gasto DESC");
while ($row_det = $q_det->fetch_assoc()) {
    $gastos_generales_detalle[] = [
        'id' => $row_det['id_gasto'],
        'descripcion' => $row_det['descripcion'],
        'monto_usd' => round((float)$row_det['monto_usd'], 2),
        'monto_ars' => round((float)$row_det['monto_ars'], 2),
        'fecha' => $row_det['fecha_gasto']
    ];
}

/* ===== COSTOS DE VENTAS EN RANGO ===== */
$soldIds=[]; $r=$conn->query("SELECT DISTINCT id_vehiculo FROM ventas WHERE id_vehiculo IS NOT NULL ".andFecha('fecha_venta',$fromDT,$toDT));
while($x=$r->fetch_assoc()) $soldIds[]=(int)$x['id_vehiculo'];
$idListSold=$soldIds?implode(',',array_map('intval',$soldIds)):'0';

$q=$conn->query("SELECT COALESCE(SUM(precio_compra_usd),0) usd FROM vehiculos WHERE id_vehiculo IN ($idListSold)");
$costos_compra_ventas_usd=(float)($q->fetch_assoc()['usd']??0);

$q=$conn->query("SELECT COALESCE(SUM(g.monto_usd),0) usd
                 FROM gastos g JOIN tareas t ON g.id_tarea=t.id_tarea
                 WHERE t.id_vehiculo IN ($idListSold)");
$costos_gastos_ventas_usd=(float)($q->fetch_assoc()['usd']??0);
$costos_ventas_total_usd=$costos_compra_ventas_usd+$costos_gastos_ventas_usd;

/* ===== COSTO EN STOCK (NO VENDIDOS) ===== */
$stockIds=[]; $r=$conn->query("SELECT id_vehiculo FROM vehiculos WHERE (estado<>'Vendido' OR estado IS NULL)");
while($x=$r->fetch_assoc()) $stockIds[]=(int)$x['id_vehiculo'];
$idListStock=$stockIds?implode(',',array_map('intval',$stockIds)):'0';

$q=$conn->query("SELECT COALESCE(SUM(precio_compra_usd),0) usd FROM vehiculos WHERE id_vehiculo IN ($idListStock)");
$costos_compra_stock_usd=(float)($q->fetch_assoc()['usd']??0);

$q=$conn->query("SELECT COALESCE(SUM(g.monto_usd),0) usd
                 FROM gastos g JOIN tareas t ON g.id_tarea=t.id_tarea
                 WHERE t.id_vehiculo IN ($idListStock)");
$costos_gastos_stock_usd=(float)($q->fetch_assoc()['usd']??0);
$costos_stock_total_usd=$costos_compra_stock_usd+$costos_gastos_stock_usd;

/* ===== MÁRGENES ===== */
// Restamos los gastos generales de los márgenes
$neto_cobrado_usd    = $caja_dentro_usd - $costos_ventas_total_usd - $gastos_generales_usd;
$neto_proyectado_usd = ($caja_dentro_usd + $caja_fuera_usd) - $costos_ventas_total_usd - $gastos_generales_usd;

/* ===== RESPUESTA ===== */
echo json_encode([
  'status'=>'success',
  'range'=>['from'=>$from,'to'=>$to],
  'dolar_blue'=>$D,

  'totales'=>[
    'usd'=>['adentro'=>round($caja_dentro_usd,2),'afuera'=>round($caja_fuera_usd,2)],
    'ars'=>['adentro'=>ars($caja_dentro_usd,$D),'afuera'=>ars($caja_fuera_usd,$D)],
  ],

  'detalle'=>[
    'usd'=>[
      'ventas_contado'=>round($contado_usd,2),
      'anticipos'=>round($anticipos_usd,2),
      'cuotas_pagadas'=>round($cuotas_pagadas_usd,2),
      'cuotas_pendientes'=>round($cuotas_pendientes_usd,2),
      'consignacion_pagos'=>round($cons_pagos_usd,2),
      'consignacion_saldos'=>round($cons_saldo_pendiente_usd,2),
    ],
    'ars'=>[
      'ventas_contado'=>ars($contado_usd,$D),
      'anticipos'=>ars($anticipos_usd,$D),
      'cuotas_pagadas'=>ars($cuotas_pagadas_usd,$D),
      'cuotas_pendientes'=>ars($cuotas_pendientes_usd,$D),
      'consignacion_pagos'=>ars($cons_pagos_usd,$D),
      'consignacion_saldos'=>ars($cons_saldo_pendiente_usd,$D),
    ],
  ],

  'cuotas'=>[
    // Pendientes: conteo total (sin rango)
    'pendientes'=>['count'=>$cuotas_pendientes_count,'usd'=>round($cuotas_pendientes_usd,2),'ars'=>ars($cuotas_pendientes_usd,$D)],
    // Pagadas: en rango
    'pagadas'   =>['count'=>$cuotas_pagadas_count   ,'usd'=>round($cuotas_pagadas_usd,2)  ,'ars'=>ars($cuotas_pagadas_usd,$D)],
  ],

  'costos'=>[
    'detalle_gastos'=>$gastos_generales_detalle,
    'usd'=>[
      'gastos_generales'=>round($gastos_generales_usd,2),
      'ventas_compra'=>round($costos_compra_ventas_usd,2),
      'ventas_gastos'=>round($costos_gastos_ventas_usd,2),
      'ventas_total'=>round($costos_ventas_total_usd,2),
      'stock_compra'=>round($costos_compra_stock_usd,2),
      'stock_gastos'=>round($costos_gastos_stock_usd,2),
      'stock_total'=>round($costos_stock_total_usd,2),
    ],
    'ars'=>[
      'gastos_generales'=>round($gastos_generales_ars,2),
      'ventas_compra'=>ars($costos_compra_ventas_usd,$D),
      'ventas_gastos'=>ars($costos_gastos_ventas_usd,$D),
      'ventas_total'=>ars($costos_ventas_total_usd,$D),
      'stock_compra'=>ars($costos_compra_stock_usd,$D),
      'stock_gastos'=>ars($costos_gastos_stock_usd,$D),
      'stock_total'=>ars($costos_stock_total_usd,$D),
    ],
  ],

  'margen'=>[
    'usd'=>['neto_cobrado'=>round($neto_cobrado_usd,2),'neto_proyectado'=>round($neto_proyectado_usd,2)],
    'ars'=>['neto_cobrado'=>ars($neto_cobrado_usd,$D),'neto_proyectado'=>ars($neto_proyectado_usd,$D)],
  ],
]);
